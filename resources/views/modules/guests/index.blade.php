@extends('layouts.master')

@section('page_title', ui_phrase('Guests'))
@section('page_subtitle', ui_phrase('Manage guest records and their linked quotations.'))
@section('page_actions')
    <a href="{{ route('guests.create') }}" class="btn-primary">{{ ui_phrase('Add Guest') }}</a>
@endsection

@section('content')
    <div class="space-y-6 module-page module-page--guests" data-service-filter-page data-page-spinner="off">
        <div class="module-grid-main" data-service-filter-results>
            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                @foreach ($statsCards as $stat)
                    <x-ui.metric-card :title="(string) $stat['label']" :value="(string) $stat['value']" />
                @endforeach
            </div>

            <div class="app-card p-4">
                <form method="GET" action="{{ route('guests.index') }}"
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7"
                    data-service-filter-form data-disable-submit-lock="1" data-page-spinner="off">
                    <input name="q" value="{{ request('q') }}"
                        placeholder="{{ ui_phrase('Search guest, Mandarin name, contact, or ID number') }}"
                        class="app-input sm:col-span-2 lg:col-span-2" data-service-filter-input>

                    <select name="gender" class="app-input" data-service-filter-input>
                        <option value="">{{ ui_phrase('Gender') }}</option>
                        @foreach ($genderLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('gender') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="guest_type" class="app-input" data-service-filter-input>
                        <option value="">{{ ui_phrase('Guest Type') }}</option>
                        @foreach ($guestTypeLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('guest_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="id_type" class="app-input" data-service-filter-input>
                        <option value="">{{ ui_phrase('ID Type') }}</option>
                        @foreach ($idTypeLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('id_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="per_page" class="app-input" data-service-filter-input>
                        @foreach ($perPageOptions as $size)
                            <option value="{{ $size }}" @selected((string) request('per_page', 10) === (string) $size)>
                                {{ ui_phrase(':size/page', ['size' => $size]) }}
                            </option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-2 filter-actions h-[42px]">
                        <a href="{{ route('guests.index') }}"
                            class="btn-secondary h-[42px] w-full rounded-[var(--app-radius-sm)] px-4"
                            data-service-filter-reset>{{ ui_phrase('Reset') }}</a>
                    </div>
                </form>
            </div>

            <div class="hidden md:block app-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="table-header">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">#</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Guest Name') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Mandarin Name') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Gender') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Guest Type') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Contact') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('ID Type') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('ID Number') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Quotation') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300 actions-compact">{{ ui_phrase('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($guestRows as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-800 dark:text-gray-100">{{ $row['row_number'] }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-800 dark:text-gray-100">
                                        <a href="{{ $row['show_url'] }}" class="hover:text-indigo-600 dark:hover:text-indigo-300">{{ $row['guest_name'] }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row['mandarin_name'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row['gender_label'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row['guest_type_label'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row['contact'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row['id_type_label'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $row['id_number'] }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-200">
                                        @if ($row['quotation_url'])
                                            <a href="{{ $row['quotation_url'] }}" class="font-medium text-indigo-600 hover:underline dark:text-indigo-300">{{ $row['quotation_number'] }}</a>
                                        @else
                                            {{ $row['quotation_number'] }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm actions-compact">
                                        <x-ui.table-action-dropdown :label="ui_phrase('Actions')">
                                            <a href="{{ $row['show_url'] }}"
                                                class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                                <i class="fa-solid fa-eye w-4 text-gray-500 dark:text-gray-400"></i>
                                                <span>{{ ui_phrase('View') }}</span>
                                            </a>
                                            @if ($row['document_url'])
                                                <a href="{{ $row['document_url'] }}" target="_blank" rel="noopener"
                                                    class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                                    <i class="fa-solid fa-image w-4 text-gray-500 dark:text-gray-400"></i>
                                                    <span>{{ ui_phrase('View Document') }}</span>
                                                </a>
                                            @endif
                                            @if ($row['can_update'])
                                                <a href="{{ $row['edit_url'] }}"
                                                    class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                                    <i class="fa-solid fa-pen w-4 text-gray-500 dark:text-gray-400"></i>
                                                    <span>{{ ui_phrase('Edit') }}</span>
                                                </a>
                                            @endif
                                            @if ($row['can_delete'])
                                                <div class="my-1 border-t border-gray-200 dark:border-gray-700"></div>
                                                <x-ui.confirm-action :action="$row['delete_url']" method="DELETE"
                                                    :modal-name="'guest-delete-desktop-' . $row['guest']->id"
                                                    :title="ui_phrase('Delete Guest')"
                                                    :message="ui_phrase('Remove this guest and the stored identity document?')"
                                                    :notice-message="__('confirm.notification_after_action')"
                                                    :confirm-label="ui_phrase('Delete')"
                                                    :trigger-label="ui_phrase('Delete')"
                                                    trigger-icon="fa-solid fa-trash w-4 text-rose-500"
                                                    trigger-class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-900/20"
                                                    confirm-class="btn-danger-sm" />
                                            @endif
                                        </x-ui.table-action-dropdown>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-6">
                                        <x-module-empty-state :title="ui_phrase('No guests available.')"
                                            :message="ui_phrase('Try changing filter criteria or add a new guest.')" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="md:hidden space-y-3">
                @forelse ($guestRows as $row)
                    <div class="app-card relative p-4 pt-5">
                        <div class="absolute right-3 top-3 z-10">
                            <x-ui.table-action-dropdown :label="ui_phrase('Actions')">
                                <a href="{{ $row['show_url'] }}"
                                    class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                    <i class="fa-solid fa-eye w-4 text-gray-500 dark:text-gray-400"></i>
                                    <span>{{ ui_phrase('View') }}</span>
                                </a>
                                @if ($row['document_url'])
                                    <a href="{{ $row['document_url'] }}" target="_blank" rel="noopener"
                                        class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                        <i class="fa-solid fa-image w-4 text-gray-500 dark:text-gray-400"></i>
                                        <span>{{ ui_phrase('View Document') }}</span>
                                    </a>
                                @endif
                                @if ($row['can_update'])
                                    <a href="{{ $row['edit_url'] }}"
                                        class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800">
                                        <i class="fa-solid fa-pen w-4 text-gray-500 dark:text-gray-400"></i>
                                        <span>{{ ui_phrase('Edit') }}</span>
                                    </a>
                                @endif
                                @if ($row['can_delete'])
                                    <div class="my-1 border-t border-gray-200 dark:border-gray-700"></div>
                                    <x-ui.confirm-action :action="$row['delete_url']" method="DELETE"
                                        :modal-name="'guest-delete-mobile-' . $row['guest']->id"
                                        :title="ui_phrase('Delete Guest')"
                                        :message="ui_phrase('Remove this guest and the stored identity document?')"
                                        :notice-message="__('confirm.notification_after_action')"
                                        :confirm-label="ui_phrase('Delete')"
                                        :trigger-label="ui_phrase('Delete')"
                                        trigger-icon="fa-solid fa-trash w-4 text-rose-500"
                                        trigger-class="flex w-full items-center gap-2 rounded px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-900/20"
                                        confirm-class="btn-danger-sm" />
                                @endif
                            </x-ui.table-action-dropdown>
                        </div>
                        <div class="pr-12">
                            <a href="{{ $row['show_url'] }}" class="text-sm font-semibold text-gray-800 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-300">{{ $row['guest_name'] }}</a>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $row['mandarin_name'] }}</p>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-300">
                            <div>{{ ui_phrase('Gender') }}</div>
                            <div class="text-right font-medium">{{ $row['gender_label'] }}</div>
                            <div>{{ ui_phrase('Guest Type') }}</div>
                            <div class="text-right font-medium">{{ $row['guest_type_label'] }}</div>
                            <div>{{ ui_phrase('Contact') }}</div>
                            <div class="text-right font-medium">{{ $row['contact'] }}</div>
                            <div>{{ ui_phrase('ID Type') }}</div>
                            <div class="text-right font-medium">{{ $row['id_type_label'] }}</div>
                            <div>{{ ui_phrase('ID Number') }}</div>
                            <div class="text-right font-medium">{{ $row['id_number'] }}</div>
                            <div>{{ ui_phrase('Quotation') }}</div>
                            <div class="text-right font-medium">
                                @if ($row['quotation_url'])
                                    <a href="{{ $row['quotation_url'] }}" class="text-indigo-600 hover:underline dark:text-indigo-300">{{ $row['quotation_number'] }}</a>
                                @else
                                    {{ $row['quotation_number'] }}
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <x-module-empty-state :title="ui_phrase('No guests available.')"
                        :message="ui_phrase('Try changing filter criteria or add a new guest.')" />
                @endforelse
            </div>

            <div>{{ $guests->links() }}</div>
        </div>
    </div>
@endsection
