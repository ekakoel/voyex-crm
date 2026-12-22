# Modal UI Standard

Last Updated: 2026-12-21

Gunakan komponen Blade bersama `<x-modal>` untuk modal aplikasi agar posisi, overlay, perilaku keyboard, dan penguncian scroll konsisten di seluruh modul. Jangan membuat `<dialog>` native atau wrapper modal khusus untuk fitur baru.

## Struktur Wajib

Modal baru memakai tiga area:

```blade
<x-modal name="example-modal" title-id="example-modal-title" max-width="2xl" focusable>
    <x-slot name="header">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="example-modal-title" class="text-lg font-semibold">{{ ui_phrase('Modal title') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ ui_phrase('Short context for this action.') }}</p>
            </div>
            <button type="button" class="btn-secondary-sm" x-on:click="$dispatch('close-modal', 'example-modal')" aria-label="{{ ui_phrase('Close') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
    </x-slot>

    <div class="p-5 sm:p-6">
        {{-- Form fields and modal content --}}
    </div>

    <x-slot name="footer">
        <div class="flex justify-end gap-2">
            <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'example-modal')">{{ ui_phrase('Cancel') }}</button>
            <button type="button" class="btn-primary">{{ ui_phrase('Save') }}</button>
        </div>
    </x-slot>
</x-modal>
```

- `header` contains a visible title, optional short description, and close control. Set `title-id` to the title element ID for accessible dialog labeling.
- The default slot is the body. Put form fields and validation feedback here. It scrolls independently when content exceeds the viewport.
- `footer` contains the primary action and any secondary actions. Keep it concise and place actions at the right on desktop.
- Put user-facing labels through `ui_phrase()`.

## Position and Behavior

- The shared component positions the panel horizontally and vertically in the viewport and constrains its height to the viewport.
- Header and footer stay visible while the body scrolls.
- The component provides the overlay, Escape and backdrop dismissal, focus handling when `focusable` is set, dialog semantics, and background scroll locking.
- Choose a supported `max-width`: `sm`, `md`, `lg`, `xl`, `2xl`, `3xl`, or `4xl`.
- Keep the modal usable on small screens with responsive padding and controls. Do not add a second scroll container around the entire modal.
- Open and close it through the component events: `$dispatch('open-modal', 'example-modal')` and `$dispatch('close-modal', 'example-modal')`.

## Existing Modals

`<x-modal>` continues to support existing single-slot callers. When updating an existing modal, move it to the header/body/footer slots. All new modals must use all three areas. The shared component owns centering and panel scrolling; do not override these with page-specific modal wrappers.

