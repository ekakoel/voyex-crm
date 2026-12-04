@php
    $isEditing = isset($guest) && $guest !== null;
    $buttonLabel = $buttonLabel ?? ($isEditing ? ui_phrase('Update Guest') : ui_phrase('Save Guest'));
    $cancelUrl = $cancelUrl ?? route('guests.index');
    $documentUrl = $documentUrl ?? null;
    $quotations = $quotations ?? collect();
@endphp

<div class="space-y-5">
    @if (! $isEditing)
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                {{ ui_phrase('Quotation') }} <span class="text-rose-600">*</span>
            </label>
            <select name="quotation_id" class="mt-1 w-full app-input" required>
                <option value="">{{ ui_phrase('Select quotation') }}</option>
                @foreach ($quotations as $quotationOption)
                    @php
                        $customerName = $quotationOption->inquiry?->customer?->name;
                        $quotationLabel = $quotationOption->quotation_number
                            . ($customerName ? ' - ' . $customerName : '');
                    @endphp
                    <option value="{{ $quotationOption->id }}" @selected((string) old('quotation_id') === (string) $quotationOption->id)>
                        {{ $quotationLabel }}
                    </option>
                @endforeach
            </select>
            @error('quotation_id')
                <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
            @enderror
            @if ($quotations->isEmpty())
                <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-700/40 dark:bg-amber-900/20 dark:text-amber-200">
                    {{ ui_phrase('No accessible quotations are available. A guest must be linked to a quotation you can access.') }}
                </p>
            @endif
        </div>
    @else
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900/30">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ ui_phrase('Linked Quotation') }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-700 dark:text-gray-200">
                <span class="font-semibold">{{ $quotation?->quotation_number ?: '-' }}</span>
                @if ($quotation?->inquiry?->customer?->name)
                    <span>{{ $quotation->inquiry->customer->name }}</span>
                @endif
                @if ($quotation && auth()->user()?->can('module.quotations.access'))
                    <a href="{{ route('quotations.show', $quotation) }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-300">
                        {{ ui_phrase('View Quotation') }}
                    </a>
                @endif
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('The linked quotation cannot be changed from this form.') }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @include('modules.quotations.partials.guest-form-fields', [
            'guest' => $guest ?? null,
            'idTypeLabels' => $idTypeLabels,
            'documentUrl' => $documentUrl,
        ])
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button type="submit" class="btn-primary">
            {{ $buttonLabel }}
        </button>
        <a href="{{ $cancelUrl }}" class="btn-secondary">
            {{ ui_phrase('Cancel') }}
        </a>
    </div>
</div>
