@php
    $isEditing = $guest !== null;
    $selectedGender = old('gender', $guest?->gender ?? 'male');
    $selectedGuestType = old('guest_type', $guest?->guest_type ?? 'adult');
    $selectedIdType = old('id_type', $guest?->id_type ?? 'passport');
    $existingDocument = $isEditing ? trim((string) ($guest?->id_document_path ?? '')) : '';
    $documentRequired = ! $isEditing || $existingDocument === '';
    $documentUrl = $documentUrl ?? null;
    if ($documentUrl === null && $isEditing && isset($quotation)) {
        $documentUrl = route('quotations.guests.document', ['quotation' => $quotation, 'guest' => $guest]);
    }
@endphp

<div>
    <label class="block text-xs text-gray-500 dark:text-gray-400">Name <span class="text-rose-600">*</span></label>
    <input
        type="text"
        name="guest_name"
        value="{{ old('guest_name', $guest?->guest_name ?? '') }}"
        class="mt-1 w-full app-input"
        maxlength="255"
        required
    >
    @error('guest_name')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="block text-xs text-gray-500 dark:text-gray-400">Mandarin Name</label>
    <input
        type="text"
        name="mandarin_name"
        value="{{ old('mandarin_name', $guest?->mandarin_name ?? '') }}"
        class="mt-1 w-full app-input"
        maxlength="255"
    >
    @error('mandarin_name')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="block text-xs text-gray-500 dark:text-gray-400">Gender <span class="text-rose-600">*</span></label>
    <select name="gender" class="mt-1 w-full app-input" required>
        <option value="male" @selected($selectedGender === 'male')>{{ ui_phrase('Male') }}</option>
        <option value="female" @selected($selectedGender === 'female')>{{ ui_phrase('Female') }}</option>
    </select>
    @error('gender')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="block text-xs text-gray-500 dark:text-gray-400">Age <span class="text-rose-600">*</span></label>
    <select name="guest_type" class="mt-1 w-full app-input" required>
        <option value="adult" @selected($selectedGuestType === 'adult')>{{ ui_phrase('Adult') }}</option>
        <option value="children" @selected($selectedGuestType === 'children')>{{ ui_phrase('Children') }}</option>
    </select>
    @error('guest_type')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="block text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Contact') }} <i>(optional)</i></label>
    <input
        type="text"
        name="contact"
        value="{{ old('contact', $guest?->contact ?? '') }}"
        class="mt-1 w-full app-input"
        maxlength="255"
        placeholder="{{ ui_phrase('Telephone') }}"
    >
    @error('contact')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="block text-xs text-gray-500 dark:text-gray-400">ID Type <span class="text-rose-600">*</span></label>
    <select name="id_type" class="mt-1 w-full app-input" required>
        @foreach ($idTypeLabels as $idTypeValue => $idTypeLabel)
            <option value="{{ $idTypeValue }}" @selected($selectedIdType === $idTypeValue)>{{ $idTypeLabel }}</option>
        @endforeach
    </select>
    @error('id_type')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="block text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('ID Number') }} <span class="text-rose-600">*</span></label>
    <input
        type="text"
        name="id_number"
        value="{{ old('id_number', $guest?->id_number ?? '') }}"
        class="mt-1 w-full app-input"
        maxlength="255"
        required
    >
    @error('id_number')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>

<div class="md:col-span-2">
    <label class="block text-xs text-gray-500 dark:text-gray-400">
        {{ ui_phrase('Upload ID') }} @if ($documentRequired)<span class="text-rose-600">*</span>@endif
    </label>
    <input
        type="file"
        name="id_document"
        accept="image/jpeg,image/png,image/webp"
        class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:text-gray-200 dark:file:bg-gray-800 dark:file:text-gray-200"
        @if ($documentRequired) required @endif
    >
    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
        {{ ui_phrase('JPEG, PNG, or WebP. Maximum 5 MB. The file is stored privately and served only through an authorized route.') }}
    </p>
    @if ($isEditing && $existingDocument !== '' && $documentUrl)
        <div class="mt-2 flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
            <i class="fa-solid fa-paperclip"></i>
            <a href="{{ $documentUrl }}" target="_blank" rel="noopener" class="font-semibold text-sky-700 hover:underline dark:text-sky-300">
                {{ ui_phrase('View Current Document') }}
            </a>
            <span class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Leave blank to keep the current document.') }}</span>
        </div>
    @endif
    @error('id_document')
        <p class="mt-1 text-xs text-rose-600 dark:text-rose-300">{{ $message }}</p>
    @enderror
</div>
