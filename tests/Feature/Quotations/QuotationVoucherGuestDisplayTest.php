<?php

namespace Tests\Feature\Quotations;

use App\Models\Activity;
use App\Models\CompanySetting;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\QuotationVoucher;
use App\Models\Vendor;
use App\Services\QuotationVoucherPdfService;
use App\Services\QuotationVoucherService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Quotations\Concerns\CreatesQuotationGuestSchema;
use Tests\TestCase;

/** @group schema-isolated */
class QuotationVoucherGuestDisplayTest extends TestCase
{
    use CreatesQuotationGuestSchema;

    private QuotationVoucherService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');

        $this->dropQuotationGuestSchema();
        $this->createQuotationGuestSchema();

        Storage::fake('local');

        $this->mock(QuotationVoucherPdfService::class, function ($mock): void {
            $mock->shouldReceive('generatePdf')->andReturn(new class
            {
                public function setPaper(...$args)
                {
                    return $this;
                }

                public function output(): string
                {
                    return '%PDF-1.4 guest display test';
                }
            });
        });

        $this->service = new QuotationVoucherService;
    }

    protected function tearDown(): void
    {
        $this->dropQuotationGuestSchema();
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_hotel_voucher_uses_the_single_guest_name(): void
    {
        $quotation = $this->makeHotelQuotation();
        $this->makeQuotationGuest($quotation, [
            'guest_name' => 'John Smith',
            'mandarin_name' => null,
        ]);

        $voucher = $this->generateVoucher($quotation);

        $this->assertSame('Hotel', $voucher->provider_type);
        $this->assertSame('John Smith', $voucher->customer_snapshot['guest_names']);
        $this->assertCount(1, $voucher->customer_snapshot['guests']);
        $this->assertSame('John Smith', $voucher->customer_snapshot['guests'][0]['name']);

        $html = $this->renderVoucher($voucher, $quotation);

        $this->assertStringContainsString('<span class="muted guest-names">John Smith</span>', $html);
    }

    public function test_hotel_voucher_lists_multiple_guests_with_mandarin_names(): void
    {
        $quotation = $this->makeHotelQuotation();
        $this->makeQuotationGuest($quotation, [
            'guest_name' => 'John Smith',
            'mandarin_name' => '约翰·史密斯',
        ]);
        $this->makeQuotationGuest($quotation, [
            'guest_name' => 'Jane Smith',
            'mandarin_name' => '简·史密斯',
            'id_number' => 'B98765432',
        ]);

        $voucher = $this->generateVoucher($quotation);

        $expectedNames = 'John Smith (约翰·史密斯), Jane Smith (简·史密斯)';

        $this->assertSame($expectedNames, $voucher->customer_snapshot['guest_names']);
        $this->assertCount(2, $voucher->customer_snapshot['guests']);

        $html = $this->renderVoucher($voucher, $quotation);

        $this->assertStringContainsString(
            '<span class="muted guest-names">'.e($expectedNames).'</span>',
            $html
        );
    }

    public function test_hotel_voucher_snapshot_does_not_expose_identity_documents(): void
    {
        $quotation = $this->makeHotelQuotation();
        $guest = $this->makeQuotationGuest($quotation, [
            'guest_name' => 'Document Guest',
            'mandarin_name' => null,
            'id_number' => 'SECRET-PASSPORT-998877',
            'id_document_path' => 'quotation-guests/'.$quotation->id.'/secret-passport.jpg',
        ]);

        $voucher = $this->generateVoucher($quotation);
        $snapshotGuest = $voucher->customer_snapshot['guests'][0];

        $this->assertSame(['name', 'mandarin_name', 'guest_type'], array_keys($snapshotGuest));
        $this->assertArrayNotHasKey('id_number', $snapshotGuest);
        $this->assertArrayNotHasKey('id_document_path', $snapshotGuest);

        $html = $this->renderVoucher($voucher, $quotation);

        $this->assertStringNotContainsString('SECRET-PASSPORT-998877', $html);
        $this->assertStringNotContainsString($guest->id_document_path, $html);
    }

    public function test_hotel_voucher_without_guests_does_not_fall_back_to_agent_name(): void
    {
        $quotation = $this->makeHotelQuotation();

        $voucher = $this->generateVoucher($quotation);

        $this->assertSame('', $voucher->customer_snapshot['guest_names']);
        $this->assertSame([], $voucher->customer_snapshot['guests']);

        $html = $this->renderVoucher($voucher, $quotation);

        $this->assertStringNotContainsString('guest-names', $html);
        $this->assertStringNotContainsString('class="muted customer-name"', $html);
    }

    public function test_non_hotel_voucher_keeps_the_legacy_customer_name(): void
    {
        $quotation = $this->makeActivityQuotation();
        $this->makeQuotationGuest($quotation, [
            'guest_name' => 'Guest Should Not Appear',
            'mandarin_name' => null,
        ]);

        $voucher = $this->generateVoucher($quotation);

        $this->assertSame('Vendor', $voucher->provider_type);
        $this->assertSame('Guest Should Not Appear', $voucher->customer_snapshot['guest_names']);

        $html = $this->renderVoucher($voucher, $quotation);

        $this->assertStringContainsString('<span class="muted customer-name">Traveler Agent</span>', $html);
        $this->assertStringNotContainsString('guest-names', $html);
        $this->assertStringNotContainsString('Guest Should Not Appear', $html);
    }

    public function test_guest_changes_do_not_regenerate_an_existing_voucher(): void
    {
        $quotation = $this->makeHotelQuotation();
        $guest = $this->makeQuotationGuest($quotation, [
            'guest_name' => 'John Smith',
            'mandarin_name' => '约翰·史密斯',
        ]);

        $first = $this->generateVoucher($quotation);
        $firstSnapshot = $first->customer_snapshot;
        $firstPdfPath = $first->pdf_path;

        $guest->forceFill([
            'guest_name' => 'John Updated',
            'mandarin_name' => '约翰更新',
        ])->save();
        $this->makeQuotationGuest($quotation, [
            'guest_name' => 'Second Guest',
            'mandarin_name' => null,
            'id_number' => 'C11111111',
        ]);

        $quotation->refresh();
        $second = $this->service->generateForItem(
            $quotation,
            $quotation->items()->first(),
            $this->makeGuestUser()
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, QuotationVoucher::query()->count());
        $this->assertSame($firstSnapshot, $second->fresh()->customer_snapshot);
        $this->assertSame($firstPdfPath, $second->fresh()->pdf_path);
        $this->assertSame('John Smith (约翰·史密斯)', $second->fresh()->customer_snapshot['guest_names']);
    }

    public function test_vouchers_only_include_guests_from_their_own_quotation(): void
    {
        $firstQuotation = $this->makeHotelQuotation();
        $this->makeQuotationGuest($firstQuotation, [
            'guest_name' => 'First Quotation Guest',
            'mandarin_name' => null,
        ]);

        $secondQuotation = $this->makeHotelQuotation();
        $this->makeQuotationGuest($secondQuotation, [
            'guest_name' => 'Second Quotation Guest',
            'mandarin_name' => null,
            'id_number' => 'D22222222',
        ]);

        $firstVoucher = $this->generateVoucher($firstQuotation);
        $secondVoucher = $this->generateVoucher($secondQuotation);

        $this->assertSame('First Quotation Guest', $firstVoucher->customer_snapshot['guest_names']);
        $this->assertSame('Second Quotation Guest', $secondVoucher->customer_snapshot['guest_names']);
        $this->assertStringNotContainsString(
            'Second Quotation Guest',
            $firstVoucher->customer_snapshot['guest_names']
        );
        $this->assertStringNotContainsString(
            'First Quotation Guest',
            $secondVoucher->customer_snapshot['guest_names']
        );
    }

    private function makeHotelQuotation(): Quotation
    {
        $quotation = $this->makeGuestQuotation(null, ['status' => 'approved']);

        $hotel = Hotel::query()->create([
            'name' => 'Ubud Resort',
            'city' => 'Gianyar',
            'province' => 'Bali',
            'address' => 'Jl. Raya Ubud',
            'contact_person' => 'Hotel Contact',
            'phone' => '+62 361 000 000',
            'web' => 'https://ubud-resort.example.test',
        ]);

        $room = HotelRoom::query()->create([
            'hotels_id' => $hotel->id,
            'rooms' => 'Deluxe Villa',
            'view' => 'Garden',
            'capacity_adult' => 2,
            'include' => 'Breakfast',
        ]);

        $quotation->items()->create([
            'description' => 'Day 1 - Hotel: Ubud Resort',
            'qty' => 1,
            'day_number' => 1,
            'sort_order' => 1,
            'service_date' => '2026-12-10',
            'serviceable_type' => HotelRoom::class,
            'serviceable_id' => $room->id,
            'serviceable_meta' => [
                'pax_type' => 'adult',
                'hotel_confirmation_number' => 'HCN-2026-001',
            ],
            'status' => QuotationItem::STATUS_ACTIVE,
        ]);

        return $quotation->fresh(['items.serviceable', 'inquiry.customer', 'guests']);
    }

    private function makeActivityQuotation(): Quotation
    {
        $quotation = $this->makeGuestQuotation(null, ['status' => 'approved']);

        $vendor = Vendor::query()->create([
            'name' => 'Activity Vendor',
            'address' => 'Jl. Contoh No. 1',
            'city' => 'Denpasar',
            'province' => 'Bali',
            'contact_name' => 'Contact Person',
            'contact_phone' => '+62 812 0000 0000',
            'contact_email' => 'activity.vendor@example.test',
        ]);

        $activity = Activity::query()->create([
            'vendor_id' => $vendor->id,
            'name' => 'Temple Tour',
            'duration_minutes' => 120,
            'includes' => 'Guide, entrance ticket',
        ]);

        $quotation->items()->create([
            'description' => 'Day 1 - Activity: Temple Tour',
            'qty' => 1,
            'day_number' => 1,
            'sort_order' => 1,
            'service_date' => '2026-12-10',
            'serviceable_type' => Activity::class,
            'serviceable_id' => $activity->id,
            'serviceable_meta' => ['pax_type' => 'adult'],
            'status' => QuotationItem::STATUS_ACTIVE,
        ]);

        return $quotation->fresh(['items.serviceable', 'inquiry.customer', 'guests']);
    }

    private function generateVoucher(Quotation $quotation): QuotationVoucher
    {
        return $this->service->generateForItem(
            $quotation,
            $quotation->items()->firstOrFail(),
            $this->makeGuestUser()
        );
    }

    private function renderVoucher(QuotationVoucher $voucher, Quotation $quotation): string
    {
        $company = new CompanySetting([
            'company_name' => 'Bali Kami Tour',
            'address' => 'Jl. Tukad Yeh Aya No. 12',
            'city' => 'Denpasar',
            'province' => 'Bali',
            'country' => 'Indonesia',
            'contact_phone' => '+62 821 4707 0704',
            'contact_email' => 'info@balikamitours.com',
        ]);

        return view('pdf.quotation-voucher', [
            'voucher' => $voucher->fresh(),
            'quotation' => $quotation,
            'company' => $company,
        ])->render();
    }
}
