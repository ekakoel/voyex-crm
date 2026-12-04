<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\FoodBeverage;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\IslandTransfer;
use App\Models\Quotation;
use App\Models\QuotationGuest;
use App\Models\QuotationItem;
use App\Models\QuotationVoucher;
use App\Models\QuotationVoucherItem;
use App\Models\TouristAttraction;
use App\Models\TransportUnit;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Workflow\QuotationStatusNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuotationVoucherService
{
    private const INELIGIBLE_ITEM_STATUSES = [
        QuotationItem::STATUS_CANCELLED_FREE,
        QuotationItem::STATUS_CANCELLED_WITH_CHARGE,
        QuotationItem::STATUS_NOT_AVAILABLE,
        QuotationItem::STATUS_REPLACED,
        QuotationItem::STATUS_VOUCHER_GENERATED,
        QuotationItem::STATUS_USED,
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildGroups(Quotation $quotation, bool $canManage = true): array
    {
        $quotation->loadMissing([
            'items.serviceable',
            'vouchers.items',
        ]);
        $this->loadServiceableRelations($quotation);

        $approved = QuotationStatusNormalizer::isApproved((string) ($quotation->status ?? ''));
        $vouchersByProvider = $quotation->vouchers->keyBy('provider_key');
        $groups = [];

        $items = $quotation->items
            ->sortBy(fn (QuotationItem $item): string => sprintf(
                '%06d-%06d-%06d',
                (int) ($item->day_number ?? 9999),
                (int) ($item->sort_order ?? 0),
                (int) $item->id
            ));

        foreach ($items as $item) {
            $context = $this->buildItemContext($item);
            $providerKey = (string) $context['provider_key'];
            $voucher = $vouchersByProvider->get($providerKey);

            if (! isset($groups[$providerKey])) {
                $groups[$providerKey] = [
                    'provider_key' => $providerKey,
                    'provider_name' => $context['provider_name'],
                    'provider_address' => $context['provider_address'],
                    'provider_contact' => $context['provider_contact'],
                    'provider_type_label' => $context['provider_type_label'],
                    'provider_can_generate' => (bool) $context['provider_can_generate'],
                    'provider_warning' => $context['provider_warning'],
                    'voucher' => $voucher,
                    'services' => [],
                    'has_eligible_service' => false,
                    'hotel_confirmation_ready' => true,
                    'generate_item_id' => null,
                ];
            }

            $eligible = $this->isEligibleItem($item);
            $hotelConfirmationMissing = $eligible
                && ! $voucher
                && $item->isHotelService()
                && $item->hotelConfirmationNumber() === null;
            $serviceWarning = $eligible
                ? null
                : ui_phrase('This service is no longer eligible for voucher generation.');
            if ($hotelConfirmationMissing) {
                $serviceWarning = ui_phrase('Hotel confirmation number is required before voucher generation.');
            }

            $groups[$providerKey]['services'][] = [
                'item_id' => (int) $item->id,
                'description' => $context['service']['description'],
                'service_date' => $context['service']['service_date'],
                'day_number' => $context['service']['day_number'],
                'qty' => (int) $context['service']['qty'],
                'hotel_confirmation_number' => $context['service']['hotel_confirmation_number'] ?? null,
                'status' => (string) ($item->status ?? QuotationItem::STATUS_ACTIVE),
                'eligible' => $eligible,
                'warning' => $serviceWarning,
                'voucher' => $voucher,
            ];

            if ($eligible) {
                $groups[$providerKey]['has_eligible_service'] = true;
                $groups[$providerKey]['generate_item_id'] = $groups[$providerKey]['generate_item_id'] ?: (int) $item->id;
            }
            if ($hotelConfirmationMissing) {
                $groups[$providerKey]['hotel_confirmation_ready'] = false;
            }
        }

        foreach ($groups as &$group) {
            $hotelConfirmationReady = (bool) ($group['hotel_confirmation_ready'] ?? true);
            $warnings = array_filter([
                $group['provider_warning'] ?? null,
                $group['has_eligible_service'] ? null : ui_phrase('No eligible service is available in this group.'),
                ! $group['voucher'] && ! $hotelConfirmationReady
                    ? ui_phrase('Complete hotel confirmation numbers before generating this voucher.')
                    : null,
            ]);

            $group['can_generate'] = $approved
                && $canManage
                && ! $group['voucher']
                && $group['provider_can_generate']
                && (bool) $group['has_eligible_service']
                && $hotelConfirmationReady;

            $group['warnings'] = array_values(array_unique(array_filter($warnings)));
            $group['voucher_status_label'] = $group['voucher']
                ? ucfirst((string) $group['voucher']->status)
                : ui_phrase('No voucher');
        }
        unset($group);

        return array_values($groups);
    }

    public function generateForItem(Quotation $quotation, QuotationItem $item, ?User $actor = null): QuotationVoucher
    {
        if ((int) $item->quotation_id !== (int) $quotation->id) {
            throw ValidationException::withMessages([
                'quotation_item_id' => ui_phrase('The selected service does not belong to this quotation.'),
            ]);
        }

        $quotation->loadMissing([
            'inquiry.customer',
            'items.serviceable',
            'vouchers',
            'guests',
        ]);

        $this->assertApproved($quotation);

        if (! $this->isEligibleItem($item)) {
            throw ValidationException::withMessages([
                'quotation_item_id' => ui_phrase('This service is no longer eligible for voucher generation.'),
            ]);
        }

        $initialContext = $this->buildItemContext($item);
        if (! $initialContext['provider_can_generate']) {
            throw ValidationException::withMessages([
                'quotation_item_id' => ui_phrase('Provider profile is incomplete. Complete the vendor or service contact before generating the voucher.'),
            ]);
        }

        $providerKey = (string) $initialContext['provider_key'];

        return DB::transaction(function () use ($quotation, $providerKey, $actor): QuotationVoucher {
            $lockedQuotation = Quotation::query()
                ->whereKey($quotation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertApproved($lockedQuotation);

            $existing = QuotationVoucher::query()
                ->where('quotation_id', $lockedQuotation->id)
                ->where('provider_key', $providerKey)
                ->first();

            if ($existing) {
                return $existing;
            }

            $lockedQuotation->loadMissing([
                'inquiry.customer',
                'items.serviceable',
                'guests',
            ]);
            $this->loadServiceableRelations($lockedQuotation);

            $contexts = [];
            foreach ($lockedQuotation->items as $quotationItem) {
                if (! $this->isEligibleItem($quotationItem)) {
                    continue;
                }

                $context = $this->buildItemContext($quotationItem);
                if ((string) $context['provider_key'] !== $providerKey) {
                    continue;
                }

                $context['item'] = $quotationItem;
                $contexts[] = $context;
            }

            if ($contexts === []) {
                throw ValidationException::withMessages([
                    'quotation_item_id' => ui_phrase('No eligible service is available for this provider.'),
                ]);
            }

            foreach ($contexts as $context) {
                $contextItem = $context['item'];
                if ($contextItem->isHotelService() && $contextItem->hotelConfirmationNumber() === null) {
                    throw ValidationException::withMessages([
                        'quotation_item_id' => ui_phrase('Hotel confirmation number is required for :service before generating the voucher.', [
                            'service' => (string) ($context['service']['description'] ?? ui_phrase('this hotel service')),
                        ]),
                    ]);
                }
            }

            $firstContext = $contexts[0];
            $voucherNumber = $this->nextVoucherNumber();
            $customerSnapshot = $this->buildCustomerSnapshot($lockedQuotation);
            $servicesSnapshot = array_map(
                static fn (array $context): array => $context['service'],
                $contexts
            );
            $tourName = $this->buildTourName($lockedQuotation, $customerSnapshot);
            $totalPax = (int) (($lockedQuotation->pax_adult ?? 0) + ($lockedQuotation->pax_child ?? 0));
            if ($totalPax <= 0) {
                $totalPax = (int) ($servicesSnapshot[0]['qty'] ?? 0);
            }

            // Generate PDF first to ensure it works before creating voucher record
            $pdfPath = $this->generateAndStorePdf(
                $lockedQuotation,
                $voucherNumber,
                $firstContext,
                $customerSnapshot,
                $servicesSnapshot,
                $tourName,
                $totalPax,
                $actor
            );

            // Now create the voucher record with the PDF path
            $voucher = QuotationVoucher::query()->create([
                'voucher_number' => $voucherNumber,
                'confirmation_code' => $this->buildConfirmationCode($voucherNumber, $lockedQuotation),
                'quotation_id' => $lockedQuotation->id,
                'provider_key' => $providerKey,
                'provider_type' => $firstContext['provider_type'],
                'provider_id' => $firstContext['provider_id'],
                'vendor_id' => $firstContext['vendor_id'],
                'provider_name' => $firstContext['provider_name'],
                'provider_address' => $firstContext['provider_address'],
                'provider_contact' => $firstContext['provider_contact'],
                'tour_name' => $tourName,
                'total_pax' => $totalPax,
                'status' => QuotationVoucher::STATUS_GENERATED,
                'customer_snapshot' => $customerSnapshot,
                'provider_snapshot' => $firstContext['provider_snapshot'],
                'services_snapshot' => $servicesSnapshot,
                'issued_at' => now(),
                'issued_by' => $actor?->id ?? auth()->id(),
                'pdf_path' => $pdfPath,
                'source_hash' => $this->buildSourceHash($customerSnapshot, $firstContext['provider_snapshot'], $servicesSnapshot),
            ]);

            foreach ($contexts as $context) {
                $quotationItem = $context['item'];
                QuotationVoucherItem::query()->create([
                    'quotation_voucher_id' => $voucher->id,
                    'quotation_item_id' => $quotationItem->id,
                    'serviceable_type' => $quotationItem->serviceable_type,
                    'serviceable_id' => $quotationItem->serviceable_id,
                    'day_number' => $quotationItem->day_number,
                    'service_date' => $quotationItem->service_date,
                    'description' => $context['service']['description'],
                    'qty' => $quotationItem->qty,
                    'snapshot' => $context['service'],
                ]);
            }

            $lockedQuotation->logActivity('voucher.generated', $lockedQuotation, [
                'voucher_id' => (int) $voucher->id,
                'voucher_number' => (string) $voucher->voucher_number,
                'provider_key' => $providerKey,
                'provider_name' => (string) $voucher->provider_name,
                'service_item_ids' => array_map(
                    static fn (array $context): int => (int) $context['item']->id,
                    $contexts
                ),
            ]);

            return $voucher;
        });
    }

    /**
     * Generate and store PDF, returning the storage path.
     * Throws exception if PDF generation or storage fails.
     */
    private function generateAndStorePdf(
        Quotation $quotation,
        string $voucherNumber,
        array $firstContext,
        array $customerSnapshot,
        array $servicesSnapshot,
        string $tourName,
        int $totalPax,
        ?User $actor
    ): string {
        // Check GD extension availability
        if (! function_exists('imagecreatefrompng')) {
            throw new \RuntimeException('PDF generation is unavailable because the PHP GD extension is missing. No voucher has been issued. Please contact the system administrator.');
        }

        $tempPath = $this->buildTempPath($voucherNumber, $quotation->id);
        $pdfPath = $this->buildPath($voucherNumber, $quotation->id);

        try {
            $pdf = app(\App\Services\QuotationVoucherPdfService::class)->generatePdf([
                'voucher' => [
                    'voucher_number' => $voucherNumber,
                    'confirmation_code' => $this->buildConfirmationCode($voucherNumber, $quotation),
                    'quotation_id' => $quotation->id,
                    'provider_key' => $firstContext['provider_key'],
                    'provider_type' => $firstContext['provider_type'],
                    'provider_id' => $firstContext['provider_id'],
                    'vendor_id' => $firstContext['vendor_id'],
                    'provider_name' => $firstContext['provider_name'],
                    'provider_address' => $firstContext['provider_address'],
                    'provider_contact' => $firstContext['provider_contact'],
                    'tour_name' => $tourName,
                    'total_pax' => $totalPax,
                    'status' => QuotationVoucher::STATUS_GENERATED,
                    'customer_snapshot' => $customerSnapshot,
                    'provider_snapshot' => $firstContext['provider_snapshot'],
                    'services_snapshot' => $servicesSnapshot,
                    'issued_at' => now(),
                    'issued_by' => $actor?->id ?? auth()->id(),
                ],
                'quotation' => $quotation,
                'company' => \App\Support\CompanySettingsCache::get(),
            ])->setPaper('a4', 'landscape');

            $pdfContent = $pdf->output();

            if (empty($pdfContent)) {
                throw new \RuntimeException('PDF generation produced empty output.');
            }

            // Store PDF
            Storage::disk('local')->put($pdfPath, $pdfContent);

            // Verify stored file
            if (! Storage::disk('local')->exists($pdfPath)) {
                throw new \RuntimeException('PDF storage failed: file not found after write.');
            }

            // Clean up temp file if created
            if (Storage::disk('local')->exists($tempPath)) {
                Storage::disk('local')->delete($tempPath);
            }

            return $pdfPath;
        } catch (\Throwable $exception) {
            // Clean up any partial files
            if (Storage::disk('local')->exists($tempPath)) {
                Storage::disk('local')->delete($tempPath);
            }
            if (Storage::disk('local')->exists($pdfPath)) {
                Storage::disk('local')->delete($pdfPath);
            }

            report($exception);

            $message = $exception->getMessage();
            // Log the actual exception for debugging
            \Log::error('PDF generation failed', [
                'exception' => get_class($exception),
                'message' => $message,
                'trace' => $exception->getTraceAsString(),
            ]);

            if (str_contains($message, 'GD extension')) {
                throw $exception;
            }

            throw new \RuntimeException('Voucher generation failed because the PDF could not be created or stored. No voucher has been issued.');
        }
    }

    private function buildTempPath(string $voucherNumber, int $quotationId): string
    {
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', $voucherNumber) ?: 'voucher';
        return 'vouchers/quotations/' . $quotationId . '/.temp_' . $safeNumber . '.pdf';
    }

    private function buildPath(string $voucherNumber, int $quotationId): string
    {
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', $voucherNumber) ?: 'voucher';
        return 'vouchers/quotations/' . $quotationId . '/' . $safeNumber . '.pdf';
    }

    public function assertApproved(Quotation $quotation): void
    {
        if (! QuotationStatusNormalizer::isApproved((string) ($quotation->status ?? ''))) {
            throw ValidationException::withMessages([
                'quotation_id' => ui_phrase('Vouchers can only be generated for approved quotations.'),
            ]);
        }
    }

    public function isEligibleItem(QuotationItem $item): bool
    {
        if (! empty($item->replaced_by_item_id)) {
            return false;
        }

        $status = strtolower(trim((string) ($item->status ?? QuotationItem::STATUS_ACTIVE)));

        return $status === '' || ! in_array($status, self::INELIGIBLE_ITEM_STATUSES, true);
    }

    private function loadServiceableRelations(Quotation $quotation): void
    {
        $quotation->items->loadMorph('serviceable', [
            Activity::class => ['vendor'],
            FoodBeverage::class => ['vendor'],
            IslandTransfer::class => ['vendor'],
            TransportUnit::class => ['vendor'],
            HotelRoom::class => ['hotel'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildItemContext(QuotationItem $item): array
    {
        $serviceable = $item->serviceable;
        $meta = is_array($item->serviceable_meta ?? null) ? $item->serviceable_meta : [];
        $provider = $this->resolveProvider($item, $serviceable, $meta);
        $service = $this->buildServiceSnapshot($item, $serviceable, $meta);

        return array_merge($provider, [
            'service' => $service,
        ]);
    }

    /**
     * @param  mixed  $serviceable
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function resolveProvider(QuotationItem $item, $serviceable, array $meta): array
    {
        $vendor = null;
        $hotel = null;
        $providerId = null;
        $providerType = $serviceable ? class_basename($serviceable) : null;
        $providerKey = '';
        $name = '';
        $address = '';
        $phone = '';
        $email = '';
        $website = '';
        $contactPerson = '';
        $city = '';
        $province = '';

        if ($serviceable instanceof HotelRoom) {
            $hotel = $serviceable->hotel;
            $hotelId = (int) ($hotel?->id ?? $meta['end_hotel_id'] ?? 0);
            if ($hotelId <= 0 && $meta['end_hotel_id'] ?? null) {
                $hotel = Hotel::query()->find((int) $meta['end_hotel_id']);
                $hotelId = (int) ($hotel?->id ?? 0);
            }
            $providerType = 'Hotel';
            $providerId = $hotelId > 0 ? $hotelId : null;
            $providerKey = $hotelId > 0 ? 'hotel:' . $hotelId : '';
            $name = trim((string) ($hotel?->name ?? $meta['hotel_name'] ?? ''));
            $address = $this->joinLocation([
                $hotel?->address,
                $hotel?->city,
                $hotel?->province,
            ]);
            $phone = trim((string) ($hotel?->phone ?? ''));
            $website = trim((string) ($hotel?->web ?? ''));
            $contactPerson = trim((string) ($hotel?->contact_person ?? ''));
            $city = trim((string) ($hotel?->city ?? ''));
            $province = trim((string) ($hotel?->province ?? ''));
        } elseif ($serviceable instanceof TouristAttraction) {
            $providerType = 'TouristAttraction';
            $providerId = (int) $serviceable->id;
            $providerKey = 'attraction:' . (int) $serviceable->id;
            $name = trim((string) ($serviceable->name ?? $meta['vendor_name'] ?? ''));
            $address = $this->joinLocation([
                $serviceable->address,
                $serviceable->location,
                $serviceable->city,
                $serviceable->province,
            ]);
            $city = trim((string) ($serviceable->city ?? ''));
            $province = trim((string) ($serviceable->province ?? ''));
        } else {
            $providerType = 'Vendor';

            if ($serviceable && method_exists($serviceable, 'vendor')) {
                $vendor = $serviceable->vendor;
            }

            $metaVendorId = (int) ($meta['vendor_id'] ?? 0);
            if (! $vendor && $metaVendorId > 0) {
                $vendor = Vendor::query()->find($metaVendorId);
            }

            if ($vendor) {
                $providerId = (int) $vendor->id;
                $providerKey = 'vendor:' . (int) $vendor->id;
                $name = trim((string) ($vendor->name ?? ''));
                $address = $this->joinLocation([
                    $vendor->address ?: $vendor->location,
                    $vendor->city,
                    $vendor->province,
                ]);
                $phone = trim((string) ($vendor->contact_phone ?? ''));
                $email = trim((string) ($vendor->contact_email ?? ''));
                $website = trim((string) ($vendor->website ?? ''));
                $contactPerson = trim((string) ($vendor->contact_name ?? ''));
                $city = trim((string) ($vendor->city ?? ''));
                $province = trim((string) ($vendor->province ?? ''));
            }

            if ($providerKey === '' && $metaVendorId > 0) {
                $providerKey = 'vendor-ref:' . $metaVendorId;
                $providerId = $metaVendorId;
            }
        }

        $metaVendorName = trim((string) ($meta['vendor_name'] ?? ''));
        if ($name === '') {
            $name = $metaVendorName;
        }
        if ($providerKey === '' && $name !== '') {
            $providerKey = 'provider-name:' . substr(Str::slug($name), 0, 100) . ':' . substr(sha1($name), 0, 8);
        }
        if ($providerKey === '') {
            $providerKey = 'item:' . (int) $item->id;
        }

        $contact = $this->joinContact([$phone, $email, $website]);
        $canGenerate = $name !== '';
        $warning = null;
        if (! $canGenerate) {
            $warning = ui_phrase('Provider profile is incomplete or unavailable. Complete the vendor or service contact before generating the voucher.');
        } elseif ($address === '' || $contact === '') {
            $warning = ui_phrase('Provider contact details are incomplete. The voucher will use the available information.');
        }

        $providerSnapshot = [
            'name' => $name,
            'address' => $address,
            'phone' => $phone,
            'email' => $email,
            'website' => $website,
            'contact_person' => $contactPerson,
            'city' => $city,
            'province' => $province,
            'type' => $providerType,
        ];

        return [
            'provider_key' => $providerKey,
            'provider_type' => $providerType,
            'provider_id' => $providerId,
            'vendor_id' => $vendor?->id,
            'provider_name' => $name !== '' ? $name : ui_phrase('Provider unavailable'),
            'provider_address' => $address,
            'provider_contact' => $contact,
            'provider_type_label' => $this->providerTypeLabel($providerType),
            'provider_snapshot' => $providerSnapshot,
            'provider_can_generate' => $canGenerate,
            'provider_warning' => $warning,
        ];
    }

    /**
     * @param  mixed  $serviceable
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function buildServiceSnapshot(QuotationItem $item, $serviceable, array $meta): array
    {
        $description = $this->cleanDescription((string) ($item->description ?? ''));
        $details = [];

        if ($serviceable instanceof Activity) {
            $details[] = $this->detailRow(ui_phrase('Activity'), $serviceable->name);
            $details[] = $this->detailRow(ui_phrase('Duration'), $this->minutesLabel((int) ($serviceable->duration_minutes ?? 0)));
            $details[] = $this->detailRow(ui_phrase('Includes'), $this->plainText($serviceable->includes));
        } elseif ($serviceable instanceof FoodBeverage) {
            $details[] = $this->detailRow(ui_phrase('Restaurant'), $serviceable->name);
            $details[] = $this->detailRow(ui_phrase('Meal Period'), $serviceable->meal_period);
            $details[] = $this->detailRow(ui_phrase('Menu Highlights'), $this->plainText($serviceable->menu_highlights));
        } elseif ($serviceable instanceof IslandTransfer) {
            $details[] = $this->detailRow(ui_phrase('Route'), $this->joinText([
                $serviceable->departure_point_name,
                $serviceable->arrival_point_name,
            ], ' -> '));
            $details[] = $this->detailRow(ui_phrase('Duration'), $this->minutesLabel((int) ($serviceable->duration_minutes ?? 0)));
        } elseif ($serviceable instanceof TransportUnit) {
            $details[] = $this->detailRow(ui_phrase('Vehicle'), $serviceable->name);
            $details[] = $this->detailRow(ui_phrase('Capacity'), $serviceable->seat_capacity ? $serviceable->seat_capacity . ' ' . ui_phrase('seats') : null);
            $details[] = $this->detailRow(ui_phrase('Driver'), $serviceable->with_driver ? ui_phrase('Included') : null);
        } elseif ($serviceable instanceof HotelRoom) {
            $details[] = $this->detailRow(ui_phrase('Room'), $serviceable->rooms);
            $details[] = $this->detailRow(ui_phrase('View'), $serviceable->view);
            $details[] = $this->detailRow(ui_phrase('Capacity'), $this->joinText([
                $serviceable->capacity_adult ? $serviceable->capacity_adult . ' ' . ui_phrase('adults') : null,
            ]));
            $details[] = $this->detailRow(ui_phrase('Include'), $this->plainText($serviceable->include));
        } elseif ($serviceable instanceof TouristAttraction) {
            $details[] = $this->detailRow(ui_phrase('Attraction'), $serviceable->name);
            $details[] = $this->detailRow(ui_phrase('Visit Duration'), $this->minutesLabel((int) ($serviceable->ideal_visit_minutes ?? 0)));
        }

        $details[] = $this->detailRow(ui_phrase('Service Time'), $this->joinText([
            $meta['start_time'] ?? null,
            $meta['end_time'] ?? null,
        ], ' - '));
        $details[] = $this->detailRow(ui_phrase('Meeting Point'), $meta['meeting_point'] ?? null);
        $details[] = $this->detailRow(ui_phrase('Pickup'), $meta['pickup_location'] ?? null);
        $details[] = $this->detailRow(ui_phrase('Notes'), $this->plainText($meta['notes'] ?? null));
        if (! $serviceable instanceof HotelRoom) {
            $details[] = $this->detailRow(ui_phrase('Confirmation No'), $meta['confirmation_number'] ?? $meta['confirmation_code'] ?? null);
        }

        if ($description === '') {
            $description = ui_phrase('Service');
        }

        return [
            'item_id' => (int) $item->id,
            'description' => $description,
            'service_date' => $item->service_date?->toDateString(),
            'day_number' => $item->day_number ? (int) $item->day_number : null,
            'qty' => (int) ($item->qty ?? 1),
            'hotel_confirmation_number' => $serviceable instanceof HotelRoom ? $item->hotelConfirmationNumber() : null,
            'serviceable_type' => $item->serviceable_type,
            'serviceable_id' => $item->serviceable_id,
            'status' => (string) ($item->status ?? QuotationItem::STATUS_ACTIVE),
            'details' => array_values(array_filter($details)),
        ];
    }

    /**
     * @param  array<string, mixed>  $customer
     */
    private function buildTourName(Quotation $quotation, array $customer): string
    {
        $customerLabel = trim((string) (($customer['company_name'] ?? '') ?: ($customer['name'] ?? '')));
        $orderNumber = trim((string) (($quotation->order_number ?? '') ?: ($quotation->quotation_number ?? '')));

        if ($orderNumber !== '' && $customerLabel !== '') {
            return $orderNumber . ' - ' . $customerLabel;
        }

        return $orderNumber !== '' ? $orderNumber : ($customerLabel !== '' ? $customerLabel : '-');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCustomerSnapshot(Quotation $quotation): array
    {
        $customer = $quotation->inquiry?->customer;
        $guests = $quotation->relationLoaded('guests')
            ? $quotation->guests
            : $quotation->guests()->get();

        $guestSnapshot = $guests
            ->map(static fn (QuotationGuest $guest): array => [
                'name' => trim((string) ($guest->guest_name ?? '')),
                'mandarin_name' => trim((string) ($guest->mandarin_name ?? '')),
                'guest_type' => (string) ($guest->guest_type ?? ''),
            ])
            ->filter(static fn (array $guest): bool => $guest['name'] !== '' || $guest['mandarin_name'] !== '')
            ->values()
            ->all();

        return [
            'name' => trim((string) ($customer?->name ?? '')),
            'company_name' => trim((string) ($customer?->company_name ?? '')),
            'email' => trim((string) ($customer?->email ?? '')),
            'phone' => trim((string) ($customer?->phone ?? '')),
            'address' => trim((string) ($customer?->address ?? '')),
            'inquiry_number' => trim((string) ($quotation->inquiry?->inquiry_number ?? '')),
            'quotation_number' => trim((string) ($quotation->quotation_number ?? '')),
            'order_number' => trim((string) ($quotation->order_number ?? '')),
            'guests' => $guestSnapshot,
            'guest_names' => $this->formatGuestNames($guestSnapshot),
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $guests
     */
    private function formatGuestNames(array $guests): string
    {
        $names = [];

        foreach ($guests as $guest) {
            $name = trim((string) ($guest['name'] ?? ''));
            $mandarinName = trim((string) ($guest['mandarin_name'] ?? ''));

            if ($name === '' && $mandarinName === '') {
                continue;
            }

            $names[] = $name === ''
                ? $mandarinName
                : ($mandarinName !== '' ? $name . ' (' . $mandarinName . ')' : $name);
        }

        return implode(', ', $names);
    }

    private function nextVoucherNumber(): string
    {
        $dateKey = now()->format('Ymd');

        DB::table('quotation_voucher_sequences')->insertOrIgnore([
            'date_key' => $dateKey,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('quotation_voucher_sequences')
            ->where('date_key', $dateKey)
            ->lockForUpdate()
            ->first();

        $next = (int) ($sequence->last_number ?? 0) + 1;

        DB::table('quotation_voucher_sequences')
            ->where('date_key', $dateKey)
            ->update([
                'last_number' => $next,
                'updated_at' => now(),
            ]);

        return 'VCH-' . $dateKey . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function buildConfirmationCode(string $voucherNumber, Quotation $quotation): string
    {
        return strtoupper(substr(hash('sha1', $voucherNumber . '|' . (int) $quotation->id), 0, 10));
    }

    /**
     * @param  array<string, mixed>  $customer
     * @param  array<string, mixed>  $provider
     * @param  array<int, array<string, mixed>>  $services
     */
    private function buildSourceHash(array $customer, array $provider, array $services): string
    {
        return hash('sha256', json_encode([
            'customer' => $customer,
            'provider' => $provider,
            'services' => $services,
        ]) ?: '');
    }

    private function cleanDescription(string $description): string
    {
        $description = trim(strip_tags($description));
        $description = preg_replace('/^\s*Day\s+\d+\s*[-:]\s*/i', '', $description) ?? $description;
        $description = preg_replace('/^\s*Without\s+Day\s*[-:]\s*/i', '', $description) ?? $description;

        return trim($description);
    }

    private function providerTypeLabel(?string $providerType): string
    {
        return match ($providerType) {
            'Vendor' => ui_phrase('Vendor'),
            'Activity' => ui_phrase('Activity'),
            'FoodBeverage' => ui_phrase('Food & Beverage'),
            'IslandTransfer' => ui_phrase('Island Transfer'),
            'TransportUnit' => ui_phrase('Transportation'),
            'HotelRoom', 'Hotel' => ui_phrase('Hotel'),
            'TouristAttraction' => ui_phrase('Tourist Attraction'),
            default => $providerType ? Str::headline($providerType) : ui_phrase('Service Provider'),
        };
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function joinLocation(array $values): string
    {
        $parts = [];
        foreach ($values as $value) {
            $part = trim((string) ($value ?? ''));
            if ($part !== '' && ! in_array($part, $parts, true)) {
                $parts[] = $part;
            }
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function joinContact(array $values): string
    {
        $parts = [];
        foreach ($values as $value) {
            $part = trim((string) ($value ?? ''));
            if ($part !== '' && ! in_array($part, $parts, true)) {
                $parts[] = $part;
            }
        }

        return implode(' | ', $parts);
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function joinText(array $values, string $separator = ', '): ?string
    {
        $parts = [];
        foreach ($values as $value) {
            $part = trim((string) ($value ?? ''));
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return $parts !== [] ? implode($separator, $parts) : null;
    }

    /**
     * @return array{label:string,value:string}|null
     */
    private function detailRow(string $label, $value): ?array
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '') {
            return null;
        }

        return ['label' => $label, 'value' => $text];
    }

    private function plainText($value): string
    {
        if (is_array($value)) {
            $value = implode(', ', array_filter(array_map(
                static fn ($item): string => trim((string) $item),
                $value
            )));
        }

        $text = trim(strip_tags((string) ($value ?? '')));

        return Str::limit($text, 250);
    }

    private function minutesLabel(int $minutes): ?string
    {
        if ($minutes <= 0) {
            return null;
        }

        if ($minutes >= 60) {
            $hours = intdiv($minutes, 60);
            $remaining = $minutes % 60;

            return trim($hours . ' ' . ui_phrase('hour(s)') . ($remaining > 0 ? ' ' . $remaining . ' ' . ui_phrase('minute(s)') : ''));
        }

        return $minutes . ' ' . ui_phrase('minute(s)');
    }
}
