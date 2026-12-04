@php
    $guestRows = collect($guests ?? []);
    $canManageGuests = (bool) ($canManageGuests ?? false);
    $openGuestForm = (string) old('_guest_form', '');
    $createGuestModalOpen = $openGuestForm === 'create';
    $editingGuestId = str_starts_with($openGuestForm, 'edit-') ? (int) substr($openGuestForm, 5) : null;

    $genderLabels = [
        'male' => ui_phrase('Male'),
        'female' => ui_phrase('Female'),
    ];
    $guestTypeLabels = [
        'adult' => ui_phrase('Adult'),
        'children' => ui_phrase('Children'),
    ];
    $idTypeLabels = [
        'visa' => ui_phrase('Visa'),
        'passport' => ui_phrase('Passport'),
        'id_card' => ui_phrase('ID Card'),
        'other' => ui_phrase('Other'),
    ];
@endphp

<div class="app-card p-6 space-y-4" id="quotation-guests">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Guests') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                {{ ui_phrase('Guest names are used on hotel vouchers. Identity documents are stored privately and only visible to authorized staff.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900/30 dark:text-gray-300">
                {{ ui_phrase('Total Guests') }}: {{ $guestRows->count() }}
            </span>
            @if ($canManageGuests)
                <button
                    type="button"
                    class="btn-primary inline-flex items-center gap-2"
                    x-data
                    x-on:click.prevent="$dispatch('open-modal', 'quotation-guest-create-modal')"
                >
                    <i class="fa-solid fa-user-plus"></i>
                    <span>{{ ui_phrase('Add Guest') }}</span>
                </button>
            @endif
        </div>
    </div>

    @if ($guestRows->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
            {{ ui_phrase('No guests have been added to this quotation yet.') }}
        </div>
    @else
        <div class="hidden overflow-x-auto md:block">
            <table class="app-table w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                <thead class="table-header">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Guest Name') }}</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Gender') }}</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Guest Type') }}</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Contact') }}</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Identity') }}</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Document') }}</th>
                        @if ($canManageGuests)
                            <th class="px-3 py-2 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($guestRows as $guest)
                        <tr>
                            <td class="px-3 py-2 text-gray-800 dark:text-gray-100">
                                <div class="font-medium">{{ $guest->guest_name }}</div>
                                @if (trim((string) ($guest->mandarin_name ?? '')) !== '')
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $guest->mandarin_name }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $genderLabels[$guest->gender] ?? $guest->gender }}</td>
                            <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $guestTypeLabels[$guest->guest_type] ?? $guest->guest_type }}</td>
                            <td class="px-3 py-2 text-gray-700 dark:text-gray-200">{{ $guest->contact ?: '-' }}</td>
                            <td class="px-3 py-2 text-gray-700 dark:text-gray-200">
                                @if ($canManageGuests)
                                    <div>{{ $idTypeLabels[$guest->id_type] ?? $guest->id_type }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $guest->id_number }}</div>
                                @else
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Restricted') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-gray-700 dark:text-gray-200">
                                @if ($canManageGuests && trim((string) ($guest->id_document_path ?? '')) !== '')
                                    <a href="{{ route('quotations.guests.document', ['quotation' => $quotation, 'guest' => $guest]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:underline dark:text-sky-300">
                                        <i class="fa-solid fa-image"></i>
                                        <span>{{ ui_phrase('View Document') }}</span>
                                    </a>
                                @elseif (trim((string) ($guest->id_document_path ?? '')) !== '')
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Restricted') }}</span>
                                @else
                                    <span class="text-xs text-gray-500 dark:text-gray-400">-</span>
                                @endif
                            </td>
                            @if ($canManageGuests)
                                <td class="px-3 py-2 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            class="btn-ghost px-2 py-1 text-xs"
                                            x-data
                                            x-on:click.prevent="$dispatch('open-modal', 'quotation-guest-edit-modal-{{ $guest->id }}')"
                                        >
                                            <i class="fa-solid fa-pen"></i>
                                            <span>{{ ui_phrase('Edit') }}</span>
                                        </button>
                                        <form
                                            method="POST"
                                            action="{{ route('quotations.guests.destroy', ['quotation' => $quotation, 'guest' => $guest]) }}"
                                            class="inline-flex"
                                            onsubmit="return confirm('{{ ui_phrase('Remove this guest and the stored identity document?') }}');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-ghost px-2 py-1 text-xs text-rose-600 dark:text-rose-300">
                                                <i class="fa-solid fa-trash"></i>
                                                <span>{{ ui_phrase('Delete') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($guestRows as $guest)
                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $guest->guest_name }}</p>
                            @if (trim((string) ($guest->mandarin_name ?? '')) !== '')
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $guest->mandarin_name }}</p>
                            @endif
                        </div>
                        <span class="inline-flex rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600 dark:border-gray-700 dark:bg-gray-900/30 dark:text-gray-300">
                            {{ $guestTypeLabels[$guest->guest_type] ?? $guest->guest_type }}
                        </span>
                    </div>
                    <dl class="mt-3 grid grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-300">
                        <div>{{ ui_phrase('Gender') }}</div>
                        <div class="text-right font-medium">{{ $genderLabels[$guest->gender] ?? $guest->gender }}</div>
                        <div>{{ ui_phrase('Contact') }}</div>
                        <div class="text-right font-medium">{{ $guest->contact ?: '-' }}</div>
                        <div>{{ ui_phrase('Identity') }}</div>
                        <div class="text-right font-medium">
                            @if ($canManageGuests)
                                {{ $idTypeLabels[$guest->id_type] ?? $guest->id_type }} - {{ $guest->id_number }}
                            @else
                                {{ ui_phrase('Restricted') }}
                            @endif
                        </div>
                        <div>{{ ui_phrase('Document') }}</div>
                        <div class="text-right font-medium">
                            @if ($canManageGuests && trim((string) ($guest->id_document_path ?? '')) !== '')
                                <a href="{{ route('quotations.guests.document', ['quotation' => $quotation, 'guest' => $guest]) }}" target="_blank" rel="noopener" class="text-sky-700 hover:underline dark:text-sky-300">
                                    {{ ui_phrase('View Document') }}
                                </a>
                            @elseif (trim((string) ($guest->id_document_path ?? '')) !== '')
                                {{ ui_phrase('Restricted') }}
                            @else
                                -
                            @endif
                        </div>
                    </dl>
                    @if ($canManageGuests)
                        <div class="mt-3 flex items-center justify-end gap-2">
                            <button
                                type="button"
                                class="btn-ghost px-2 py-1 text-xs"
                                x-data
                                x-on:click.prevent="$dispatch('open-modal', 'quotation-guest-edit-modal-{{ $guest->id }}')"
                            >
                                <i class="fa-solid fa-pen"></i>
                                <span>{{ ui_phrase('Edit') }}</span>
                            </button>
                            <form
                                method="POST"
                                action="{{ route('quotations.guests.destroy', ['quotation' => $quotation, 'guest' => $guest]) }}"
                                class="inline-flex"
                                onsubmit="return confirm('{{ ui_phrase('Remove this guest and the stored identity document?') }}');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-ghost px-2 py-1 text-xs text-rose-600 dark:text-rose-300">
                                    <i class="fa-solid fa-trash"></i>
                                    <span>{{ ui_phrase('Delete') }}</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>

@if ($canManageGuests)
    <x-modal name="quotation-guest-create-modal" :show="$createGuestModalOpen" focusable maxWidth="2xl">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Add Guest') }}</h3>
                <button type="button" class="btn-ghost px-2 py-1 text-xs" x-data x-on:click.prevent="$dispatch('close-modal', 'quotation-guest-create-modal')">{{ ui_phrase('Close') }}</button>
            </div>
            <form method="POST" action="{{ route('quotations.guests.store', $quotation) }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                @csrf
                <input type="hidden" name="_guest_form" value="create">
                @include('modules.quotations.partials.guest-form-fields', [
                    'guest' => null,
                    'idTypeLabels' => $idTypeLabels,
                ])
                <div class="flex justify-end gap-2 md:col-span-2">
                    <button type="button" class="btn-secondary-sm" x-data x-on:click.prevent="$dispatch('close-modal', 'quotation-guest-create-modal')">{{ ui_phrase('Cancel') }}</button>
                    <button type="submit" class="btn-primary-sm">{{ ui_phrase('Save Guest') }}</button>
                </div>
            </form>
        </div>
    </x-modal>

    @foreach ($guestRows as $guest)
        <x-modal name="quotation-guest-edit-modal-{{ $guest->id }}" :show="$editingGuestId === (int) $guest->id" focusable maxWidth="2xl">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Edit Guest') }}</h3>
                    <button type="button" class="btn-ghost px-2 py-1 text-xs" x-data x-on:click.prevent="$dispatch('close-modal', 'quotation-guest-edit-modal-{{ $guest->id }}')">{{ ui_phrase('Close') }}</button>
                </div>
                <form method="POST" action="{{ route('quotations.guests.update', ['quotation' => $quotation, 'guest' => $guest]) }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_guest_form" value="edit-{{ $guest->id }}">
                    @include('modules.quotations.partials.guest-form-fields', [
                        'guest' => $guest,
                        'idTypeLabels' => $idTypeLabels,
                    ])
                    <div class="flex justify-end gap-2 md:col-span-2">
                        <button type="button" class="btn-secondary-sm" x-data x-on:click.prevent="$dispatch('close-modal', 'quotation-guest-edit-modal-{{ $guest->id }}')">{{ ui_phrase('Cancel') }}</button>
                        <button type="submit" class="btn-primary-sm">{{ ui_phrase('Save Changes') }}</button>
                    </div>
                </form>
            </div>
        </x-modal>
    @endforeach
@endif
