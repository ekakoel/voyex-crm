@php
    $permissionId = 'permission-info-' . Str::slug($permissionName) . '-' . substr(md5($permissionName), 0, 6);
    $permissionDescription = $permissionDescriptions[$permissionName] ?? ui_phrase('Details for this permission are not available yet.');
@endphp

<div class="relative inline-flex items-center gap-1 rounded-md px-2 py-1.5 text-sm text-gray-700 transition hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700/40" data-permission-info>
    <label for="{{ $permissionId }}-checkbox" class="inline-flex min-w-0 items-center gap-2">
        <input
            id="{{ $permissionId }}-checkbox"
            type="checkbox"
            name="permissions[]"
            value="{{ $permissionName }}"
            class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
            @checked($isSelected)
            @if (! empty($moduleAction)) data-module-action="{{ $moduleAction }}" @endif
        >
        <span>{{ $permissionLabel }}</span>
    </label>
    <button
        type="button"
        class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-sky-600 hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-500 dark:text-sky-300 dark:hover:bg-sky-900/30"
        aria-label="{{ ui_phrase('Permission information') }}: {{ $permissionLabel }}"
        aria-controls="{{ $permissionId }}"
        aria-describedby="{{ $permissionId }}"
        aria-expanded="false"
        data-permission-info-trigger
    >
        <span aria-hidden="true">ⓘ</span>
    </button>
    <span
        id="{{ $permissionId }}"
        role="tooltip"
        class="absolute left-0 top-full z-40 mt-1 hidden w-64 rounded-lg border border-gray-200 bg-white p-3 text-xs font-normal leading-relaxed text-gray-700 shadow-lg dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200"
        data-permission-info-popup
    >{{ $permissionDescription }}</span>
</div>
