@can('bookings.operation.dispatch')
@foreach ($booking->items as $dispatchItem)
    @php
        $dispatchStatus = (string) ($dispatchItem->dispatch_status ?? 'pending');
        $dispatchModalName = 'booking-dispatch-item-' . $dispatchItem->id;
    @endphp
    <x-modal :name="$dispatchModalName" maxWidth="3xl">
                                                <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                                                    <div class="flex items-start justify-between gap-4">
                                                        <div>
                                                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Manage Service Dispatch') }}</h3>
                                                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $dispatchItem->description }}</p>
                                                        </div>
                                                        <button type="button" class="btn-ghost min-h-[31px] px-3 py-1.5 text-xs" x-on:click.prevent="$dispatch('close-modal', '{{ $dispatchModalName }}')">{{ ui_phrase('Close') }}</button>
                                                    </div>
                                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                                        <span class="ml-2 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Dispatch Status') }}</span>
                                                        <x-ui.status-badge :status="$dispatchStatus" size="xs" />
                                                    </div>
                                                </div>

                                                <div class="space-y-5 p-5">
                                                    <section class="module-card p-4">
                                                        <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Dispatch Progress') }}</h4>
                                                        <div class="flex flex-wrap gap-2">
                                                            <form method="POST" action="{{ route('bookings.items.dispatch.ready', ['booking' => $booking, 'bookingItem' => $dispatchItem]) }}">
                                                                @csrf
                                                                <button type="submit" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Mark Item Ready') }}</button>
                                                            </form>
                                                            <form method="POST" action="{{ route('bookings.items.dispatch.complete', ['booking' => $booking, 'bookingItem' => $dispatchItem]) }}">
                                                                @csrf
                                                                <button type="submit" class="btn-outline-sm min-h-[31px]">{{ ui_phrase('Mark Item Completed') }}</button>
                                                            </form>
                                                        </div>
                                                    </section>

                                                    <section class="rounded-lg border border-rose-200 bg-rose-50/50 p-4 dark:border-rose-900/60 dark:bg-rose-950/10">
                                                        <div class="mb-3">
                                                            <h4 class="text-sm font-semibold text-rose-700 dark:text-rose-300">{{ ui_phrase('Report a Problem') }}</h4>
                                                            <p class="mt-1 text-xs text-gray-500">{{ ui_phrase('Describe what went wrong with this service. The team can review and follow up here.') }}</p>
                                                        </div>
                                                        <form method="POST" action="{{ route('bookings.items.issues.store', ['booking' => $booking, 'bookingItem' => $dispatchItem]) }}" class="space-y-2">
                                                            @csrf
                                                            <textarea name="description" rows="2" class="app-input w-full" placeholder="{{ ui_phrase('Describe the problem...') }}" required></textarea>
                                                            <button type="submit" class="btn-danger min-h-[31px] w-full sm:w-auto">{{ ui_phrase('Submit Problem Report') }}</button>
                                                        </form>
                                                    </section>

                                                    @if ($dispatchItem->issues->isNotEmpty())
                                                        <section class="space-y-3">
                                                            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Problem Reports & Follow-up') }}</h4>
                                                            @foreach ($dispatchItem->issues as $issue)
                                                                @php
                                                                    $issueLabels = ['reported' => 'Reported', 'reviewing' => 'Under Review', 'in_progress' => 'Being Handled', 'resolved' => 'Resolved', 'closed' => 'Closed'];
                                                                    $issueLabel = $issueLabels[$issue->status] ?? str($issue->status)->replace('_', ' ')->title();
                                                                @endphp
                                                                <div class="module-card p-4">
                                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $issueLabel }}</span>
                                                                        <span class="text-xs text-gray-500">{{ optional($issue->created_at)->format('d M Y H:i') }}</span>
                                                                    </div>
                                                                    <p class="mt-2 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $issue->description }}</p>
                                                                    <p class="mt-1 text-xs text-gray-500">{{ ui_phrase('Reported by') }}: {{ $issue->reporter?->name ?? '-' }}</p>
                                                                    @if ($issue->assigned_to)
                                                                        <p class="mt-1 text-xs text-gray-500">{{ ui_phrase('Responsible person') }}: {{ $issue->assignee?->name ?? '-' }}</p>
                                                                    @endif
                                                                    @if ($issue->action_note)
                                                                        <p class="mt-2 text-sm"><span class="font-medium">{{ ui_phrase('Follow-up') }}:</span> {{ $issue->action_note }}</p>
                                                                    @endif
                                                                    @if ($issue->resolution_note)
                                                                        <p class="mt-2 text-sm"><span class="font-medium">{{ ui_phrase('Resolution') }}:</span> {{ $issue->resolution_note }}</p>
                                                                    @endif
                                                                    @if ($issue->status !== \App\Models\BookingItemIssue::STATUS_CLOSED)
                                                                        <form method="POST" action="{{ route('bookings.issues.update', ['booking' => $booking, 'issue' => $issue]) }}" class="mt-3 space-y-2 border-t border-gray-100 pt-3 dark:border-gray-700">
                                                                            @csrf
                                                                            @method('PATCH')
                                                                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                                                <div>
                                                                                    <label class="mb-1 block text-xs font-medium">{{ ui_phrase('Status') }}</label>
                                                                                    <select name="status" class="app-input w-full" required>
                                                                                        @foreach (['reviewing' => 'Under Review', 'in_progress' => 'Being Handled', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $statusValue => $statusText)
                                                                                            <option value="{{ $statusValue }}" @selected($issue->status === $statusValue)>{{ ui_phrase($statusText) }}</option>
                                                                                        @endforeach
                                                                                    </select>
                                                                                </div>
                                                                                <div>
                                                                                    <label class="mb-1 block text-xs font-medium">{{ ui_phrase('Responsible Person') }}</label>
                                                                                    <select name="assigned_to" class="app-input w-full">
                                                                                        <option value="">{{ ui_phrase('Select a person') }}</option>
                                                                                        @foreach ($issueAssignees as $assignee)
                                                                                            <option value="{{ $assignee->id }}" @selected((int) $issue->assigned_to === (int) $assignee->id)>{{ $assignee->name }}</option>
                                                                                        @endforeach
                                                                                    </select>
                                                                                </div>
                                                                            </div>
                                                                            <div>
                                                                                <label class="mb-1 block text-xs font-medium">{{ ui_phrase('Follow-up Notes') }}</label>
                                                                                <textarea name="action_note" rows="2" class="app-input w-full" placeholder="{{ ui_phrase('What action is being taken?') }}">{{ $issue->action_note }}</textarea>
                                                                            </div>
                                                                            <div>
                                                                                <label class="mb-1 block text-xs font-medium">{{ ui_phrase('How was it resolved?') }}</label>
                                                                                <textarea name="resolution_note" rows="2" class="app-input w-full" placeholder="{{ ui_phrase('Describe the solution before marking it resolved or closed.') }}">{{ $issue->resolution_note }}</textarea>
                                                                            </div>
                                                                            <button type="submit" class="btn-primary min-h-[31px] w-full sm:w-auto">{{ ui_phrase('Save Follow-up') }}</button>
                                                                        </form>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </section>
                                                    @else
                                                        <p class="text-xs text-gray-500">{{ ui_phrase('No problem reports for this service yet.') }}</p>
                                                    @endif
                                                </div>
                                            </x-modal>
@endforeach
@endcan
