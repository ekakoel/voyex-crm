@extends('layouts.master')
@section('page_title', ui_phrase('Inquiry Detail'))
@section('page_subtitle', ui_phrase('Review complete inquiry information.'))
@section('page_actions')
    @if (auth()->user()?->can('update', $inquiry))
        @if (! $inquiry->hasLinkedQuotation() && ! $inquiry->isFinal())
            <a href="{{ route('inquiries.edit', $inquiry) }}" class="btn-secondary">
                {{ ui_phrase('Edit Inquiry') }}
            </a>
        @endif
    @endif
    @php
        $currentUserId = (int) (auth()->id() ?? 0);
        $handlerIdForGenerate = (int) ($inquiry->handled_by ?? 0);
        if ($handlerIdForGenerate <= 0) {
            $handlerIdForGenerate = (int) ($inquiry->assigned_to ?? 0);
        }
        $hasLinkedQuotation = $inquiry->hasLinkedQuotation();
        $currentUser = auth()->user();
        $canHandleInquiries = $currentUser?->hasAnyRole(['Reservation', 'Manager', 'Director'])
            && $currentUser?->can('module.inquiries.update');
        $canProcessInquiry = $canHandleInquiries
            && ! $inquiry->isFinal()
            && $handlerIdForGenerate > 0
            && $handlerIdForGenerate === $currentUserId;
    @endphp
    @if ($handlerIdForGenerate <= 0 && auth()->user()?->can('claim', $inquiry))
        <form method="POST" action="{{ route('inquiries.claim', $inquiry) }}" class="inline-flex">
            @csrf
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-hand-pointer"></i>
                <span>{{ ui_phrase('Start Processing') }}</span>
            </button>
        </form>
    @endif
    @if ($canProcessInquiry)
        <a href="{{ route('itineraries.create', ['inquiry_id' => $inquiry->id]) }}" class="btn-primary">
            <i class="fa-solid fa-route"></i>
            <span>{{ ui_phrase('Create Itinerary') }}</span>
        </a>
    @endif
    @if (! $hasLinkedQuotation && (auth()->user()?->can('module.quotations.create') ?? false) && $canProcessInquiry)
        <a href="{{ route('quotations.create', ['inquiry_id' => $inquiry->id]) }}" class="btn-secondary">
            <i class="fa-solid fa-file-invoice-dollar"></i>
            <span>{{ ui_phrase('Generate Quotation') }}</span>
        </a>
    @endif
    @if (! $inquiry->isFinal())
        @if ($inquiry->trashed() && auth()->user()?->can('restore', $inquiry))
            <x-ui.confirm-action
                :action="route('inquiries.toggle-status', $inquiry)"
                method="PATCH"
                :modal-name="'inquiry-show-restore-' . $inquiry->id"
                :title="ui_phrase('Activate Inquiry')"
                :message="ui_phrase('Are you sure you want to activate this inquiry?')"
                :notice-message="__('confirm.notification_after_action')"
                :confirm-label="ui_phrase('Activate')"
                :trigger-label="ui_phrase('Activate')"
                :trigger-icon="ui_phrase('fa-solid fa-rotate-right')"
                :trigger-class="'btn-secondary'"
                confirm-class="btn-primary-sm"
            />
        @elseif (! $inquiry->trashed() && auth()->user()?->can('delete', $inquiry))
            <x-ui.confirm-action
                :action="route('inquiries.toggle-status', $inquiry)"
                method="PATCH"
                :modal-name="'inquiry-show-toggle-' . $inquiry->id"
                :title="ui_phrase('Deactivate Inquiry')"
                :message="ui_phrase('Are you sure you want to deactivate this inquiry?')"
                :notice-message="__('confirm.notification_after_action')"
                :confirm-label="ui_phrase('Deactivate')"
                :trigger-label="ui_phrase('Deactivate')"
                :trigger-icon="ui_phrase('fa-solid fa-trash')"
                :trigger-class="'btn-outline'"
                confirm-class="btn-primary-sm"
            />
        @endif
    @endif
    @can('setDeadline', $inquiry)
        <button type="button" class="btn-secondary" x-on:click="$dispatch('open-modal', 'inquiry-deadline-modal')">
            <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
            {{ ui_phrase($inquiry->deadline ? 'Change Quotation Deadline' : 'Set Quotation Deadline') }}
        </button>
    @endcan
    <a href="{{ route('inquiries.index') }}" class="btn-ghost" data-page-back-action>{{ ui_phrase('Back') }}</a>
@endsection
@section('content')
    <div class="module-page module-page--inquiries">
        @php
            $inquiryWorkflowSteps = [
                ['key' => 'new_request', 'label' => ui_phrase('Inquiry')],
                ['key' => 'quotation_in_progress', 'label' => ui_phrase('Quotation')],
                ['key' => 'quotation_final', 'label' => ui_phrase('Approved / Closed')],
            ];
            $inquiryCurrentStep = (string) ($inquiry->status ?? 'new_request');
            $relatedItineraries = collect($itineraries ?? []);
            $relatedQuotations = collect($quotations ?? []);
            $hasRelatedRecords = $relatedItineraries->isNotEmpty() || $relatedQuotations->isNotEmpty();
        @endphp
        @if ($errors->any())
            <div
                class="rounded-lg mb-6 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-700 dark:bg-rose-900/20 dark:text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif
        <div class="module-grid-8-4">
            <div class="module-grid-side order-2">
                @if ($hasRelatedRecords)
                    <div class="app-card p-5">
                        <div class="space-y-4">
                            @if ($relatedItineraries->isNotEmpty())
                                <div>
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ ui_phrase('Related Itineraries') }}</h3>
                                    <div class="mt-2 space-y-2">
                                        @foreach ($relatedItineraries as $itinerary)
                                            @php
                                                $breakDayCount = (int) collect($itinerary->dayPoints ?? [])
                                                    ->filter(fn ($point) => filled($point->break_start_time) && filled($point->break_end_time))
                                                    ->count();
                                            @endphp
                                            <a href="{{ route('itineraries.show', $itinerary) }}"
                                                class="block rounded-lg border border-gray-200 px-3 py-2 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-900/30">
                                                <div class="flex items-center justify-between gap-3">
                                                    <p class="text-sm font-medium text-gray-800 dark:text-gray-100">
                                                        {{ $itinerary->title ?: '-' }}
                                                    </p>
                                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                                        {{ (int) ($itinerary->duration_days ?? 0) }}D
                                                    </span>
                                                </div>
                                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                    {{ ui_phrase('Break Time') }}:
                                                    {{ $breakDayCount > 0 ? $breakDayCount . ' day(s)' : '-' }}
                                                </p>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($relatedQuotations->isNotEmpty())
                                <div>
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ ui_phrase('Related Quotations') }}</h3>
                                    <div class="mt-2 space-y-2">
                                        @foreach ($relatedQuotations as $quotation)
                                            @php
                                                $quotationCardClass = 'block rounded-lg border border-gray-200 px-3 py-2 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-900/30';
                                            @endphp
                                            @if ($quotation->trashed())
                                                <div class="{{ $quotationCardClass }}">
                                            @else
                                                <a href="{{ route('quotations.show', $quotation) }}" class="{{ $quotationCardClass }}">
                                            @endif
                                                <div class="flex items-center justify-between gap-3">
                                                    <p class="text-sm font-medium text-gray-800 dark:text-gray-100">
                                                        {{ $quotation->order_number ?: ($quotation->quotation_number ?: '-') }}</p>
                                                    <x-status-badge :status="$quotation->status" size="xs" />
                                                </div>
                                            @if ($quotation->trashed())
                                                </div>
                                            @else
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
                <div class="app-card p-5">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                            {{ ui_phrase('Activity Timeline') }}</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ ui_phrase('tracking changes') }}</p>
                    </div>
                    <x-activity-timeline :activities="$activities" />
                </div>
            </div>
            <div class="module-grid-main order-1">
                <x-workflow-stepper :steps="$inquiryWorkflowSteps" :current="$inquiryCurrentStep" :title="ui_phrase('Workflow Progress')" />
                <div class="app-card p-5">
                    <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Inquiry Overview') }}
                    </h2>
                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Customer') }}:</dt>
                            <dd class="mt-1 font-medium text-gray-800 dark:text-gray-100">
                                ({{ $inquiry->customer->code ?? '-' }}) {{ $inquiry->customer->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Status') }}:</dt>
                            <dd class="mt-1"><x-status-badge :status="$inquiry->status" size="xs" /></dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Priority') }}:</dt>
                            <dd class="mt-1 font-medium text-gray-800 dark:text-gray-100">
                                {{ ui_phrase((string) $inquiry->priority) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Assigned To') }}:</dt>
                            <dd class="mt-1 font-medium text-gray-800 dark:text-gray-100">
                                {{ ui_user_name($inquiry->handledBy ?? $inquiry->assignedTo) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Source') }}:</dt>
                            <dd class="mt-1 font-medium text-gray-800 dark:text-gray-100">
                                {{ $inquiry->source ? ui_phrase((string) $inquiry->source) : '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Quotation Deadline') }}:</dt>
                            <dd class="mt-1 font-medium text-gray-800 dark:text-gray-100">
                                {{ $inquiry->deadline?->format('Y-m-d') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Reminder Email') }}:</dt>
                            <dd class="mt-1 font-medium text-gray-800 dark:text-gray-100">
                                {{ $inquiry->reminder_enabled ? ui_phrase('Enabled') : ui_phrase('Disabled') }}</dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Notes') }}:</dt>
                            <dd class="mt-1 whitespace-pre-wrap break-words font-medium text-gray-800 dark:text-gray-100">{!! filled($inquiry->notes) ? $inquiry->notes : '-' !!}</dd>
                        </div>
                    </dl>
                </div>

                <div class="app-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Customer Communication') }}</h2>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('First Response SLA') }} · 24 {{ ui_phrase('calendar hours') }}</p>
                        </div>
                        <div class="text-right">
                            <x-status-badge :status="$firstResponseStatus === 'on_time' ? 'completed' : (in_array($firstResponseStatus, ['late', 'overdue'], true) ? 'overdue' : 'pending')" size="xs" />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                @if ($firstResponseAt)
                                    {{ ui_phrase('First response') }}: {{ $firstResponseAt->format('Y-m-d H:i') }}
                                @else
                                    {{ ui_phrase('Response due') }}: {{ $firstResponseDueAt?->format('Y-m-d H:i') ?? '-' }}
                                @endif
                            </p>
                        </div>
                    </div>
                    @if ($communications->isNotEmpty())
                        <div class="mt-4 space-y-3">
                            @foreach ($communications as $communication)
                                <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                    <div class="flex flex-wrap justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                        <span>{{ ui_phrase((string) $communication->channel) }} · {{ ui_user_name($communication->creator) }}</span>
                                        <time datetime="{{ $communication->contact_at?->toIso8601String() }}">{{ $communication->contact_at?->format('Y-m-d H:i') ?? '-' }}</time>
                                    </div>
                                    <p class="mt-2 whitespace-pre-wrap break-words text-sm text-gray-800 dark:text-gray-100">{{ $communication->summary }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('No customer communication has been recorded.') }}</p>
                    @endif
                    @if (! $inquiry->isFinal() && (auth()->user()?->can('claim', $inquiry) || auth()->user()?->can('update', $inquiry) || auth()->user()?->can('reassign', $inquiry)))
                        <form method="POST" action="{{ route('inquiries.communications.store', $inquiry) }}" class="mt-5 space-y-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                            @csrf
                            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Record Outbound Communication') }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Only record a message or call that was actually sent to the customer. Assignment and internal notes do not count as a first response.') }}</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="block text-sm">
                                    <span class="mb-1 block text-gray-600 dark:text-gray-300">{{ ui_phrase('Channel') }}<span class="required-asterisk" aria-hidden="true">*</span></span>
                                    <select name="channel" class="form-select w-full" required>
                                        @foreach ($communicationChannels as $channel)
                                            <option value="{{ $channel }}" @selected(old('channel') === $channel)>{{ ui_phrase($channel) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1 block text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact At') }}</span>
                                    <input type="datetime-local" name="contact_at" value="{{ old('contact_at', now()->format('Y-m-d\\TH:i')) }}" class="form-input w-full">
                                </label>
                            </div>
                            <div class="block text-sm">
                                <label for="inquiry-communication-summary" class="mb-1 block text-gray-600 dark:text-gray-300">{{ ui_phrase('Communication Summary') }}<span class="required-asterisk" aria-hidden="true">*</span></label>
                                <textarea id="inquiry-communication-summary" name="summary" rows="3" maxlength="2000" required class="form-textarea w-full" placeholder="{{ ui_phrase('Briefly describe the message or call sent to the customer.') }}">{{ old('summary') }}</textarea>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="btn-primary">{{ ui_phrase('Save Communication') }}</button>
                            </div>
                        </form>
                    @endif
                </div>

            </div>
        </div>
    </div>

    @can('setDeadline', $inquiry)
        <x-modal name="inquiry-deadline-modal" title-id="inquiry-deadline-modal-title" max-width="md" :show="$errors->has('deadline')" focusable>
            <x-slot name="header">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="inquiry-deadline-modal-title" class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Quotation Deadline') }}</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('Internal Reservation response and quotation preparation target. This does not change transaction status.') }}</p>
                    </div>
                    <button type="button" class="btn-secondary-sm" x-on:click="$dispatch('close-modal', 'inquiry-deadline-modal')" aria-label="{{ ui_phrase('Close') }}">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            </x-slot>

            <div class="p-5 sm:p-6">
                <form id="inquiry-deadline-form" method="POST" action="{{ route('inquiries.deadline.update', $inquiry) }}">
                    @csrf
                    @method('PATCH')
                    <label for="inquiry-quotation-deadline" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Quotation Deadline') }}</label>
                    <input id="inquiry-quotation-deadline" type="date" name="deadline" value="{{ old('deadline', $inquiry->deadline?->format('Y-m-d')) }}" class="app-input w-full">
                    @error('deadline')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </form>
            </div>

            <x-slot name="footer">
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'inquiry-deadline-modal')">{{ ui_phrase('Cancel') }}</button>
                    <button type="submit" form="inquiry-deadline-form" class="btn-primary">{{ ui_phrase('Save Quotation Deadline') }}</button>
                </div>
            </x-slot>
        </x-modal>
    @endcan
@endsection
