<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $voucher->voucher_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 9mm 11mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; margin: 0; }
        .outer { border: 1.5px solid #111; padding: 7px 8px 6px; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }
        .header td { padding: 0 0 4px; }
        .company-name { font-size: 15px; font-weight: 700; letter-spacing: 0.5px; }
        .company-line { font-size: 8px; line-height: 1.35; }
        .voucher-title { text-align: center; font-size: 20px; font-weight: 700; letter-spacing: 3px; line-height: 1.1; }
        .voucher-subtitle { text-align: center; font-size: 8px; margin-top: 2px; }
        .to-block { text-align: right; font-size: 8.5px; line-height: 1.35; }
        .to-label { font-weight: 700; }
        .to-name { font-size: 10px; font-weight: 700; }
        .divider { border-top: 1px solid #111; margin: 4px 0 0; }
        .meta td { border: 1px solid #111; padding: 4px 6px; font-size: 8.5px; }
        .meta-label { font-weight: 700; display: block; }
        .meta-value { display: block; margin-top: 2px; font-size: 10px; font-weight: 700; }
        .intro { margin: 6px 1px 4px; font-size: 8.5px; line-height: 1.35; }
        .services th { border: 1px solid #111; background: #f2f2f2; padding: 3px 5px; text-align: left; font-size: 8px; text-transform: uppercase; }
        .services td { border: 1px solid #111; padding: 4px 5px; font-size: 8.5px; line-height: 1.35; }
        .center { text-align: center; }
        .service-name { font-weight: 700; font-size: 9px; margin-bottom: 2px; }
        .service-detail { font-size: 8px; line-height: 1.4; }
        .service-detail-label { font-weight: 700; }
        .service-confirmation { display: inline-block; margin: 2px 0 3px; border: 1px solid #111; background: #f2f2f2; padding: 2px 5px; font-size: 8.5px; font-weight: 700; }
        .signature-table { margin-top: 6px; }
        .signature-table > tbody > tr > td { border: 1px solid #111; padding: 6px; }
        .signature-box { text-align: center; vertical-align: middle; }
        .stamp-image { height: 78px; width: auto; }
        .signature-label { margin-top: 5px; font-size: 8px; font-weight: 700; }
        .footer-note { margin-top: 5px; font-size: 7.5px; line-height: 1.3; }
        .muted { color: #444; }
        .nowrap { white-space: nowrap; }
        .page-break { page-break-inside: avoid; }
        .container-tabel{width: 100%; height: 100px; display: grid; grid-auto-flow: row; align-content: stretch; align-items: center;"}
        .item-list{height: 33.3%;}
    </style>
</head>
<body>
    @php
        $provider = is_array($voucher->provider_snapshot ?? null) ? $voucher->provider_snapshot : [];
        $customer = is_array($voucher->customer_snapshot ?? null) ? $voucher->customer_snapshot : [];
        $services = is_array($voucher->services_snapshot ?? null) ? $voucher->services_snapshot : [];

        $companyName = trim((string) ($company?->company_name ?: 'BALI KAMI TOURS'));
        $companyAddress = trim((string) collect([
            $company?->address ?: 'JL. TUKAD YEH AYA NO. 12, PADANG LINJONG, CANGGU',
            $company?->city ?: 'BADUNG',
            $company?->province ?: 'BALI',
        ])->filter(fn ($value) => trim((string) $value) !== '')->implode(', '));
        $companyPhone = trim((string) ($company?->contact_phone ?: '+62 821 4707 0704'));
        $companyEmail = trim((string) ($company?->contact_email ?: 'info@balikamitours.com'));

        $logoPath = null;
        if ($company?->logo_path && function_exists('imagecreatefrompng')) {
            $candidate = \Illuminate\Support\Facades\Storage::disk('public')->path($company->logo_path);
            if (is_file($candidate)) {
                $logoPath = str_replace('\\', '/', $candidate);
            }
        }

        $stampPath = public_path('assets/images/stempel_bali_kami.png');
        $stampPath = str_replace('\\', '/', $stampPath);
        $hasStamp = is_file($stampPath) && function_exists('imagecreatefrompng');

        $providerAddress = trim((string) ($provider['address'] ?? $voucher->provider_address ?? ''));
        $providerContact = trim((string) ($provider['phone'] ?? ''));
        if ($providerContact === '') {
            $providerContact = trim((string) ($voucher->provider_contact ?? ''));
        }
        $providerEmail = trim((string) ($provider['email'] ?? ''));
        $providerWebsite = trim((string) ($provider['website'] ?? ''));
        $contactLines = array_values(array_filter([$providerContact, $providerEmail, $providerWebsite]));

        $providerType = (string) ($voucher->provider_type ?? ($provider['type'] ?? ''));
        $isHotelVoucher = strcasecmp($providerType, 'Hotel') === 0;
        $relationGuestNames = ($quotation->guests)
            ->map(static function ($guest): string {
                if (is_string($guest)) {
                    return trim($guest);
                }
                if (! is_array($guest)) {
                    return '';
                }

                $name = trim((string) ($guest['name'] ?? $guest['guest_name'] ?? ''));
                $mandarinName = trim((string) ($guest['mandarin_name'] ?? ''));

                if ($name === '') {
                    return $mandarinName;
                }

                return $mandarinName !== '' ? $name . ' (' . $mandarinName . ')' : $name;
            })
            ->filter(static fn (string $name): bool => $name !== '')
            ->implode(', ');
        $snapshotGuestNames = trim((string) ($customer['guest_names'] ?? ''));
        $guestNames = $snapshotGuestNames !== '' ? $snapshotGuestNames : $relationGuestNames;
        $customerName = $isHotelVoucher
            ? $guestNames
            : trim((string) (($customer['company_name'] ?? '') ?: ($customer['name'] ?? '')));
        $issuedDate = optional($voucher->issued_at)->format('d-M-y') ?: now()->format('d-M-y');
        $confirmation = trim((string) ($voucher->order_number ?? ''));
    @endphp

    <div class="outer">
        <table class="header">
            <tr>
                <td style="width: 35%;">
                    @if ($logoPath)
                        <img src="{{ $logoPath }}" alt="{{ $companyName }}" style="max-height: 34px; margin-bottom: 3px;">
                    @endif
                    <div class="company-name">{{ $companyName }}</div>
                    <div class="company-line">{{ $companyAddress }}</div>
                    <div class="company-line">{{ $companyPhone }}</div>
                    <div class="company-line">E-mail : {{ $companyEmail }}</div>
                </td>
                <td style="width: 30%; vertical-align: middle;">
                    <div class="voucher-title">{{ strtoupper((string) ui_phrase('Voucher')) }}</div>
                    <div class="voucher-subtitle">{{ ui_phrase('Service Voucher') }}</div>
                </td>
                <td style="width: 35%;">
                    <div class="to-block">
                        <div><span class="to-label">{{ ui_phrase('TO') }} :</span></div>
                        <div class="to-name">{{ $voucher->provider_name }}</div>
                        <div>{{ $providerAddress !== '' ? $providerAddress : '-' }}</div>
                        @foreach ($contactLines as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                        <div style="margin-top: 3px;">
                            <span class="to-label">{{ ui_phrase('No') }} :</span>
                            <span style="font-weight: 700;">{{ $voucher->voucher_number }}</span>
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <table class="meta" style="margin-top: 5px;">
            <tr>
                <td style="width: 50%;">
                    <span class="meta-label">{{ ui_phrase('Quotation') }}</span>
                    <span class="meta-value">{{ $quotation?->quotation_number ?? ($customer['quotation_number'] ?? '-') }}</span>
                    
                </td>
                <td style="width: 50%;">
                    <span class="meta-label">{{ ui_phrase('Order No.') }}</span>
                    <span class="meta-value">{{ $quotation->order_number }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="meta-label">{{ ui_phrase('Service / Guests') }}</span>
                    <span>{{ $voucher->provider_type }}</span>
                    @if ($isHotelVoucher && $guestNames !== '')
                        <span class="muted guest-names">{{ $guestNames }}</span>
                    @elseif (! $isHotelVoucher && $customerName !== '')
                        <span class="muted customer-name">{{ $customerName }}</span>
                    @endif
                </td>
                <td>
                    <span class="meta-label">{{ ui_phrase('Issuing Date') }}</span>
                    <span class="meta-value">{{ $issuedDate }}</span>
                </td>
            </tr>
        </table>

        <div class="intro">
            <strong>{{ ui_phrase('Please provide bearer of this voucher with services as below:') }}</strong>
        </div>

        <table class="services">
            <thead>
                <tr>
                    <th style="width: 5%;" class="center">{{ ui_phrase('No') }}</th>
                    <th style="width: 13%;">{{ ui_phrase('Date') }}</th>
                    <th style="width: 82%;">{{ ui_phrase('Service Details') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($services as $index => $service)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>
                            @if (! empty($service['service_date']))
                                {{ \Carbon\Carbon::parse($service['service_date'])->format('d-M-y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <div class="service-name">{{ $service['description'] ?? ui_phrase('Service') }}</div>
                            @if (! empty($service['hotel_confirmation_number']))
                                <div class="service-confirmation">
                                    {{ ui_phrase('Hotel Confirmation No') }}: {{ $service['hotel_confirmation_number'] }}
                                </div>
                            @endif
                            <div class="service-detail">
                                @foreach (($service['details'] ?? []) as $detail)
                                    <div>
                                        <span class="service-detail-label">{{ $detail['label'] ?? '' }}:</span>
                                        {{ $detail['value'] ?? '' }}
                                    </div>
                                @endforeach
                                @if ((int) ($service['qty'] ?? 0) > 1)
                                    <div><span class="service-detail-label">{{ ui_phrase('Qty') }}:</span> {{ (int) $service['qty'] }}</div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="center">{{ ui_phrase('No service details available.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="intro">
            <strong>{{ ui_phrase("All other services not specified above are not for client's account") }}</strong>
        </div>
        <table class="signature-table page-break">
            <tr>
                <td style="width: 34%;">
                    <div class="container-tabel">
                        <div class="item-list">
    
                            <div class="service-detail-label">{{ ui_phrase('Final service to be rendered as') }} :</div>
                            <div style="margin-top: 5px;">
                                <strong>{{ ui_phrase('Confirmed By') }} :</strong> {{ $company?->company_name ?: '-' }} |
                                <i>{{ collect([$company?->city, $company?->province, $company?->country])->filter()->implode(' - ') }}</i>
                            </div>
                        </div>
                        <div class="item-list">
                            @if ($voucher->tour_guide)
                                <div style="margin-top: 6px;">
                                    <strong>{{ ui_phrase('Tour Guide') }} :</strong> {{ $voucher->tour_guide }}
                                </div>
                            @else
                                <div style="margin-top: 6px;">
                                    <strong>{{ ui_phrase('Tour Guide') }} :</strong>
                                </div>
                            @endif
                        </div>
                        <div class="item-list">
                            @if ($voucher->remarks)
                                <div style="margin-top: 4px;">
                                    <strong>{{ ui_phrase('Remarks') }} :</strong> {{ $voucher->remark }}
                                </div>
                            @else
                                <div style="margin-top: 4px;">
                                    <strong>{{ ui_phrase('Remarks') }} :</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </td>
                <td style="width: 30%;" class="signature-box">
                    @if ($hasStamp)
                        <img src="{{ $stampPath }}" alt="Official Stamp" class="stamp-image">
                    @endif
                    <div class="signature-label">{{ ui_phrase('Official Stamp') }}</div>
                </td>
                <td style="width: 30%;" class="signature-box">
                    <div style="height: 78px;"></div>
                    <div class="signature-label">{{ $companyName }}</div>
                    <div class="signature-label">{{ ui_phrase('Authorized Signature') }}</div>
                </td>
            </tr>
        </table>

        <div class="footer-note">
            {{ ui_phrase('All other services not specified above are not for client\'s account.') }}
            {{ ui_phrase('This voucher is not valid unless officially signed and stamped. Please attach the original voucher for billing.') }}
        </div>
    </div>
</body>
</html>
