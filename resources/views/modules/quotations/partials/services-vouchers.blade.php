@php
    $voucherGroups = collect($quotationVoucherGroups ?? []);
    $issuedGroupCount = $voucherGroups->filter(fn ($group) => ! empty($group['voucher']))->count();
    $pendingGroupCount = $voucherGroups->filter(fn ($group) => empty($group['voucher']))->count();
    $canManageQuotationVouchers = (bool) ($canManageQuotationVouchers ?? false);
    $quotationVouchersApproved = (bool) ($quotationVouchersApproved ?? false);
@endphp

<div class="app-card p-6 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Services & Vouchers') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                {{ ui_phrase('Generate one official service voucher for each provider. Services from different providers are never combined.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 dark:border-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300">
                {{ ui_phrase('Issued') }}: {{ $issuedGroupCount }}
            </span>
            <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 font-semibold text-amber-700 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
                {{ ui_phrase('Pending') }}: {{ $pendingGroupCount }}
            </span>
        </div>
    </div>

    @if (! $quotationVouchersApproved)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
            {{ ui_phrase('Service vouchers can only be generated after the quotation is approved.') }}
        </div>
    @endif

    @if ($voucherGroups->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
            {{ ui_phrase('No services available for voucher generation.') }}
        </div>
    @else
        <div class="space-y-4">
            @foreach ($voucherGroups as $group)
                @php
                    $voucher = $group['voucher'] ?? null;
                    $providerContact = trim((string) ($group['provider_contact'] ?? ''));
                    $providerAddress = trim((string) ($group['provider_address'] ?? ''));
                    $groupWarnings = collect($group['warnings'] ?? [])->filter()->values();
                    $canGenerate = (bool) ($group['can_generate'] ?? false) && $canManageQuotationVouchers;
                @endphp
                <div class="rounded-xl border border-gray-200 dark:border-gray-700">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $group['provider_name'] ?? '-' }}</p>
                                <span class="inline-flex rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600 dark:border-gray-700 dark:bg-gray-900/30 dark:text-gray-300">
                                    {{ $group['provider_type_label'] ?? ui_phrase('Service Provider') }}
                                </span>
                                @if ($voucher)
                                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:border-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300">
                                        {{ ui_phrase('Voucher Issued') }}
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
                                        {{ ui_phrase('Voucher Pending') }}
                                    </span>
                                @endif
                            </div>
                            <div class="mt-1 space-y-0.5 text-xs text-gray-500 dark:text-gray-400">
                                <div>{{ $providerAddress !== '' ? $providerAddress : ui_phrase('Address not available') }}</div>
                                <div>{{ $providerContact !== '' ? $providerContact : ui_phrase('Contact not available') }}</div>
                                @if ($voucher)
                                    <div class="font-medium text-emerald-700 dark:text-emerald-300">
                                        {{ ui_phrase('Voucher No') }}: {{ $voucher->voucher_number }}
                                        @if ($voucher->issued_at)
                                            - {{ ui_phrase('Issued') }} <x-local-time :value="$voucher->issued_at" />
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($voucher)
                                <a href="{{ route('quotations.vouchers.pdf', ['quotation' => $quotation, 'voucher' => $voucher]) }}" target="_blank" rel="noopener" class="btn-outline inline-flex items-center gap-2">
                                    <i class="fa-solid fa-file-pdf"></i>
                                    <span>{{ ui_phrase('View PDF') }}</span>
                                </a>
                                <a href="{{ route('quotations.vouchers.download', ['quotation' => $quotation, 'voucher' => $voucher]) }}" class="btn-primary inline-flex items-center gap-2">
                                    <i class="fa-solid fa-download"></i>
                                    <span>{{ ui_phrase('Download PDF') }}</span>
                                </a>
                            @elseif ($canGenerate)
                                <form
                                    method="POST"
                                    action="{{ route('quotations.items.voucher.generate', ['quotation' => $quotation, 'item' => $group['generate_item_id']]) }}"
                                    class="inline-flex"
                                    onsubmit="return confirm('{{ ui_phrase('Generate a service voucher for this provider?') }}');"
                                >
                                    @csrf
                                    <button type="submit" class="btn-primary inline-flex items-center gap-2">
                                        <i class="fa-solid fa-file-signature"></i>
                                        <span>{{ ui_phrase('Generate Voucher') }}</span>
                                    </button>
                                </form>
                            @else
                                <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-600 dark:border-gray-700 dark:bg-gray-900/30 dark:text-gray-300">
                                    {{ ! $quotationVouchersApproved ? ui_phrase('Waiting Approval') : (! $canManageQuotationVouchers ? ui_phrase('Read Only') : ui_phrase('Not Eligible')) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if ($groupWarnings->isNotEmpty())
                        <div class="space-y-1 border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-700 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300">
                            @foreach ($groupWarnings as $warning)
                                <div>{{ $warning }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="hidden md:block overflow-x-auto">
                        <table class="app-table w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead class="table-header">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Service') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Service Date') }}</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Qty') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Service Status') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Voucher Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach (($group['services'] ?? []) as $service)
                                    <tr>
                                        <td class="px-3 py-2 text-gray-800 dark:text-gray-100">
                                            <div class="font-medium">{{ $service['description'] ?? '-' }}</div>
                                            @if (! empty($service['hotel_confirmation_number']))
                                                <div class="mt-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-300">{{ ui_phrase('Hotel Confirmation No') }}: {{ $service['hotel_confirmation_number'] }}</div>
                                            @endif
                                            @if (! empty($service['warning']))
                                                <div class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-300">{{ $service['warning'] }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-gray-700 dark:text-gray-200">
                                            @if (! empty($service['service_date']))
                                                <x-ui.date-display :date="$service['service_date']" format="d M Y" />
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-200">{{ (int) ($service['qty'] ?? 0) }}</td>
                                        <td class="px-3 py-2 text-left text-gray-700 dark:text-gray-200">
                                            <x-ui.status-badge :status="(string) ($service['status'] ?? 'active')" size="xs" />
                                        </td>
                                        <td class="px-3 py-2 text-left text-gray-700 dark:text-gray-200">
                                            @if (! ($service['eligible'] ?? false))
                                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ ui_phrase('Not Eligible') }}</span>
                                            @elseif ($voucher)
                                                <span class="font-medium text-emerald-700 dark:text-emerald-300">{{ $voucher->voucher_number }}</span>
                                            @else
                                                <span class="text-xs font-medium text-amber-700 dark:text-amber-300">{{ ui_phrase('Pending') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-3 p-4 md:hidden">
                        @foreach (($group['services'] ?? []) as $service)
                            <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $service['description'] ?? '-' }}</p>
                                @if (! empty($service['hotel_confirmation_number']))
                                    <p class="mt-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-300">{{ ui_phrase('Hotel Confirmation No') }}: {{ $service['hotel_confirmation_number'] }}</p>
                                @endif
                                @if (! empty($service['warning']))
                                    <p class="mt-1 text-[11px] font-medium text-rose-600 dark:text-rose-300">{{ $service['warning'] }}</p>
                                @endif
                                <div class="mt-2 grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-300">
                                    <div>{{ ui_phrase('Service Date') }}</div>
                                    <div class="text-right">
                                        @if (! empty($service['service_date']))
                                            <x-ui.date-display :date="$service['service_date']" format="d M Y" />
                                        @else
                                            -
                                        @endif
                                    </div>
                                    <div>{{ ui_phrase('Qty') }}</div>
                                    <div class="text-right">{{ (int) ($service['qty'] ?? 0) }}</div>
                                    <div>{{ ui_phrase('Service Status') }}</div>
                                    <div class="text-right"><x-ui.status-badge :status="(string) ($service['status'] ?? 'active')" size="xs" /></div>
                                    <div>{{ ui_phrase('Voucher Status') }}</div>
                                    <div class="text-right">
                                        @if (! ($service['eligible'] ?? false))
                                            <span class="font-medium text-gray-500 dark:text-gray-400">{{ ui_phrase('Not Eligible') }}</span>
                                        @elseif ($voucher)
                                            <span class="font-medium text-emerald-700 dark:text-emerald-300">{{ $voucher->voucher_number }}</span>
                                        @else
                                            <span class="font-medium text-amber-700 dark:text-amber-300">{{ ui_phrase('Pending') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
