@extends('layouts.master')

@section('page_title', ui_phrase('Edit Guest'))
@section('page_subtitle', ui_phrase('Update guest information and identity document.'))
@section('page_actions')
    <a href="{{ route('guests.show', $guest) }}" class="btn-ghost">{{ ui_phrase('Back') }}</a>
@endsection

@section('content')
    <div class="space-y-6 module-page module-page--guests">
        <div class="module-grid-8-4">
            <div class="module-grid-main">
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <form method="POST" action="{{ route('guests.update', $guest) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @include('modules.guests._form', [
                            'guest' => $guest,
                            'quotation' => $quotation,
                            'genderLabels' => $genderLabels,
                            'guestTypeLabels' => $guestTypeLabels,
                            'idTypeLabels' => $idTypeLabels,
                            'documentUrl' => $documentUrl,
                            'buttonLabel' => ui_phrase('Update Guest'),
                            'cancelUrl' => route('guests.show', $guest),
                        ])
                    </form>
                </div>
            </div>
            <aside class="module-grid-side">
                <div class="rounded-xl border border-slate-200/80 bg-white p-5 text-sm text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-300">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ ui_phrase('Guest Info') }}</p>
                    <dl class="mt-3 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <dt>{{ ui_phrase('Quotation') }}</dt>
                            <dd class="text-right font-medium text-slate-800 dark:text-slate-100">{{ $quotation?->quotation_number ?: '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt>{{ ui_phrase('Created') }}</dt>
                            <dd class="text-right font-medium text-slate-800 dark:text-slate-100">{{ $guest->created_at?->format('d M Y H:i') ?: '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt>{{ ui_phrase('Last Updated') }}</dt>
                            <dd class="text-right font-medium text-slate-800 dark:text-slate-100">{{ $guest->updated_at?->format('d M Y H:i') ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
@endsection
