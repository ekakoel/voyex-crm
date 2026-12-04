@extends('layouts.master')

@section('page_title', ui_phrase('Add Guest'))
@section('page_subtitle', ui_phrase('Create a guest record linked to an accessible quotation.'))
@section('page_actions')
    <a href="{{ route('guests.index') }}" class="btn-ghost" data-page-back-action>{{ ui_phrase('Back') }}</a>
@endsection

@section('content')
    <div class="space-y-6 module-page module-page--guests">
        <div class="module-grid-8-4">
            <div class="module-grid-main">
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <form method="POST" action="{{ route('guests.store') }}" enctype="multipart/form-data">
                        @csrf
                        @include('modules.guests._form', [
                            'guest' => null,
                            'quotations' => $quotations,
                            'genderLabels' => $genderLabels,
                            'guestTypeLabels' => $guestTypeLabels,
                            'idTypeLabels' => $idTypeLabels,
                            'documentUrl' => null,
                        ])
                    </form>
                </div>
            </div>
            <aside class="module-grid-side">
                <div class="rounded-xl border border-slate-200/80 bg-white p-5 text-sm text-slate-600 shadow-sm dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-300">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ ui_phrase('Info') }}</p>
                    <p class="mt-2">{{ ui_phrase('Guest names are used on hotel vouchers. Identity documents are stored privately and only visible to authorized staff.') }}</p>
                </div>
            </aside>
        </div>
    </div>
@endsection
