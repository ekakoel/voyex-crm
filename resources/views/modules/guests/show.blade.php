@extends('layouts.master')

@section('page_title', ui_phrase('Guest Details'))
@section('page_subtitle', ui_phrase('View guest information and identity document.'))
@section('page_actions')
    <a href="{{ route('guests.index') }}" class="btn-ghost">{{ ui_phrase('Back') }}</a>
    @can('update', $guest)
        <a href="{{ route('guests.edit', $guest) }}" class="btn-primary">{{ ui_phrase('Edit Guest') }}</a>
    @endcan
@endsection

@section('content')
    <div class="space-y-6 module-page module-page--guests">
        <div class="app-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $guest->guest_name }}</h2>
                    @if (trim((string) ($guest->mandarin_name ?? '')) !== '')
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $guest->mandarin_name }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900/30 dark:text-gray-300">
                        {{ $guestTypeLabels[$guest->guest_type] ?? $guest->guest_type }}
                    </span>
                    <span class="inline-flex rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700 dark:border-sky-700/40 dark:bg-sky-900/20 dark:text-sky-300">
                        {{ $genderLabels[$guest->gender] ?? $guest->gender }}
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="app-card p-6">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Guest Information') }}</h3>
                <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Guest Name') }}</dt>
                        <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $guest->guest_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Mandarin Name') }}</dt>
                        <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $guest->mandarin_name ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Gender') }}</dt>
                        <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $genderLabels[$guest->gender] ?? $guest->gender }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Guest Type') }}</dt>
                        <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $guestTypeLabels[$guest->guest_type] ?? $guest->guest_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Contact') }}</dt>
                        <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $guest->contact ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('ID Type') }}</dt>
                        <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $idTypeLabels[$guest->id_type] ?? $guest->id_type }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('ID Number') }}</dt>
                        <dd class="mt-1 font-medium text-gray-800 dark:text-gray-100">{{ $guest->id_number }}</dd>
                    </div>
                </dl>
            </div>

            <div class="app-card p-6">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Linked Quotation') }}</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Quotation Number') }}</dt>
                        <dd class="text-right font-medium text-gray-800 dark:text-gray-100">{{ $quotation?->quotation_number ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Order Number') }}</dt>
                        <dd class="text-right font-medium text-gray-800 dark:text-gray-100">{{ $quotation?->order_number ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Customer') }}</dt>
                        <dd class="text-right font-medium text-gray-800 dark:text-gray-100">{{ $quotation?->inquiry?->customer?->name ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Service Date') }}</dt>
                        <dd class="text-right font-medium text-gray-800 dark:text-gray-100">{{ $quotation?->service_date?->format('Y-m-d') ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Quotation Status') }}</dt>
                        <dd class="text-right font-medium text-gray-800 dark:text-gray-100">{{ $quotation?->status ? ui_phrase((string) $quotation->status) : '-' }}</dd>
                    </div>
                </dl>
                @if ($quotation && $canViewQuotation)
                    <a href="{{ route('quotations.show', $quotation) }}" class="mt-4 inline-flex text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-300">
                        {{ ui_phrase('View Quotation') }}
                    </a>
                @endif
            </div>
        </div>

        <div class="app-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Identity Document') }}</h3>
                @if ($documentUrl)
                    <a href="{{ $documentUrl }}" target="_blank" rel="noopener" class="btn-secondary-sm">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        <span>{{ ui_phrase('Open Document') }}</span>
                    </a>
                @endif
            </div>
            @if ($documentUrl)
                <div class="mt-4 overflow-hidden rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/30">
                    <img src="{{ $documentUrl }}" alt="{{ ui_phrase('Identity document preview') }}" class="mx-auto max-h-[520px] w-auto max-w-full rounded-lg object-contain">
                </div>
            @else
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('No identity document is stored for this guest.') }}</p>
            @endif
        </div>

        <div class="app-card p-6">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Record Information') }}</h3>
            <dl class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Created') }}</dt>
                    <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $guest->created_at?->format('d M Y H:i') ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Last Updated') }}</dt>
                    <dd class="mt-1 text-gray-800 dark:text-gray-100">{{ $guest->updated_at?->format('d M Y H:i') ?: '-' }}</dd>
                </div>
            </dl>
        </div>
    </div>
@endsection
