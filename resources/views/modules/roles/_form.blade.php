@php
    $buttonLabel = $buttonLabel ?? 'Save';
    $selectedValues = old('permissions', $selectedPermissions ?? []);
    $selectedValues = is_array($selectedValues) ? $selectedValues : [];
    $selectedTemplateRoleId = old('template_role_id', $selectedTemplateRoleId ?? null);
    $selectedTemplateRoleName = $selectedTemplateRoleName ?? null;
    $nameValue = old('name', $role->name ?? '');
    if ($nameValue === '' && $selectedTemplateRoleName) {
        $nameValue = "{$selectedTemplateRoleName} Copy";
    }
@endphp

<div class="space-y-6">
    <div class="app-card p-6">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="space-y-1.5">
            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Role Name') }}</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ $nameValue }}"
                class="app-input"
                required
            >
            @error('name')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="template_role_id" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Use Template Role') }}</label>
            <select
                id="template_role_id"
                name="template_role_id"
                class="app-input"
            >
                <option value="">{{ ui_phrase('- None -') }}</option>
                @foreach (($templateRoles ?? []) as $templateRole)
                    <option value="{{ $templateRole->id }}" @selected((string) $selectedTemplateRoleId === (string) $templateRole->id)>
                        {{ $templateRole->name }}
                    </option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Select a template role to auto-select permissions, then adjust as needed.') }}</p>
            @error('template_role_id')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="custom_permission" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Custom Permission') }}</label>
            <input
                id="custom_permission"
                name="custom_permission"
                type="text"
                value="{{ old('custom_permission') }}"
                placeholder="{{ __('example: reports.view') }}"
                class="app-input"
            >
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Use this only for permissions outside the available modules.') }}</p>
            @error('custom_permission')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
    </div>

    <div class="app-card p-6">
        <div class="mb-3 flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Permissions per Module') }}</p>
            <div class="flex items-center gap-2">
                <button type="button" id="selectAllPermissions"  class="btn-secondary-sm">{{ ui_phrase('Select all') }}</button>
                <button type="button" id="clearAllPermissions"  class="btn-secondary-sm">{{ ui_phrase('Clear all') }}</button>
                <span id="selectedPermissionsCount" class="inline-flex rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                    {{ count($selectedValues) }} selected
                </span>
            </div>
        </div>
        <div class="space-y-3">
            @forelse ($modulePermissions as $moduleName => $moduleData)
                @php
                    $modulePermissionsList = $moduleData['permissions'] ?? [];
                    $moduleSelectedCount = count(array_filter($modulePermissionsList, fn ($permission) => in_array($permission, $selectedValues, true)));
                    $permissionActions = [
                        'access' => 'Access',
                        'create' => 'Create',
                        'read' => 'Read',
                        'update' => 'Update',
                        'delete' => 'Delete',
                    ];
                @endphp
                <section class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800" data-module-card data-module-key="{{ $moduleData['key'] ?? '' }}">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $moduleName }}</p>
                            <span class="module-crud-badge hidden rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ ui_phrase('Full CRUD') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button"  class="btn-secondary-sm" data-module-toggle="all">{{ ui_phrase('All') }}</button>
                            <button type="button"  class="btn-secondary-sm" data-module-toggle="none">{{ ui_phrase('None') }}</button>
                            <span class="module-counter text-xs text-gray-500 dark:text-gray-400">{{ $moduleSelectedCount }}/{{ count($modulePermissionsList) }}</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($permissionActions as $action => $label)
                            @php
                                $permissionName = $modulePermissionsList[$action] ?? null;
                            @endphp
                            @if ($permissionName)
                                @include('modules.roles.partials._permission-option', [
                                    'permissionName' => $permissionName,
                                    'permissionLabel' => $permissionLabels[$permissionName] ?? $label,
                                    'isSelected' => in_array($permissionName, $selectedValues, true),
                                    'moduleAction' => $action,
                                ])
                            @endif
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('No module permissions available yet.') }}</p>
            @endforelse
        </div>
    </div>

    @if (! empty($otherPermissionGroups))
        <section class="space-y-3">
            <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Other Permissions') }}</h2>
            <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                @foreach ($otherPermissionGroups as $permissionGroupName => $permissions)
                    <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800" data-other-permission-group="{{ Str::slug($permissionGroupName) }}">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase($permissionGroupName) }}</h3>
                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ count($permissions) }} {{ ui_phrase('permissions') }}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                            @foreach ($permissions as $permission)
                                @include('modules.roles.partials._permission-option', [
                                    'permissionName' => $permission,
                                    'permissionLabel' => $permissionLabels[$permission] ?? $permission,
                                    'isSelected' => in_array($permission, $selectedValues, true),
                                ])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @error('permissions')
        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('permissions.*')
        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
    @enderror

    <div class="flex items-center gap-2 pt-1">
        <button
            type="submit"
            class="btn-primary"
        >
            {{ $buttonLabel }}
        </button>

        <a
            href="{{ route('roles.index') }}"
            class="btn-secondary"
        >
            Cancel
        </a>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const selectedCountEl = document.getElementById('selectedPermissionsCount');
        const templateSelect = document.getElementById('template_role_id');
        const nameInput = document.getElementById('name');
        const selectAllButton = document.getElementById('selectAllPermissions');
        const clearAllButton = document.getElementById('clearAllPermissions');
        const permissionInputs = Array.from(document.querySelectorAll('input[name="permissions[]"]'));
        const permissionsByRole = @json($rolePermissionMap ?? []);
        const templateNameById = @json(collect($templateRoles ?? [])->mapWithKeys(fn ($role) => [$role->id => $role->name])->all());
        let nameTouched = false;

        const updateSelectedCount = () => {
            if (!selectedCountEl) return;
            const count = permissionInputs.filter(input => input.checked).length;
            selectedCountEl.textContent = `${count} selected`;
        };

        const setPermissions = (permissions) => {
            const set = new Set(permissions || []);
            permissionInputs.forEach(input => {
                input.checked = set.has(input.value);
            });
            updateSelectedCount();
            updateAllModuleBadges();
        };

        const setNameFromTemplate = (roleId) => {
            if (!nameInput) return;
            if (nameTouched && nameInput.value.trim() !== '') return;
            const roleName = templateNameById[roleId];
            if (!roleName) return;
            nameInput.value = `${roleName} Copy`;
        };

        if (nameInput) {
            nameInput.addEventListener('input', () => {
                nameTouched = true;
            });
        }

        permissionInputs.forEach(input => {
            input.addEventListener('change', updateSelectedCount);
        });

        const permissionInfoItems = Array.from(document.querySelectorAll('[data-permission-info]'));
        const setPermissionInfoOpen = (container, isOpen) => {
            const trigger = container.querySelector('[data-permission-info-trigger]');
            const popup = container.querySelector('[data-permission-info-popup]');
            if (!trigger || !popup) return;
            popup.classList.toggle('hidden', !isOpen);
            trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        };

        permissionInfoItems.forEach((container) => {
            const trigger = container.querySelector('[data-permission-info-trigger]');
            if (!trigger) return;
            trigger.addEventListener('mouseenter', () => setPermissionInfoOpen(container, true));
            trigger.addEventListener('focus', () => setPermissionInfoOpen(container, true));
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                const isOpen = trigger.getAttribute('aria-expanded') === 'true';
                const wasOpenedByClick = container.dataset.openByClick === 'true';
                permissionInfoItems.forEach((item) => {
                    item.dataset.openByClick = 'false';
                    setPermissionInfoOpen(item, false);
                });
                container.dataset.openByClick = wasOpenedByClick && isOpen ? 'false' : 'true';
                setPermissionInfoOpen(container, container.dataset.openByClick === 'true');
            });
            container.addEventListener('mouseleave', () => {
                if (container.dataset.openByClick !== 'true' && !container.contains(document.activeElement)) {
                    setPermissionInfoOpen(container, false);
                }
            });
            container.addEventListener('focusout', (event) => {
                if (container.dataset.openByClick !== 'true' && !container.contains(event.relatedTarget)) {
                    setPermissionInfoOpen(container, false);
                }
            });
        });

        document.addEventListener('click', (event) => {
            if (event.target.closest('[data-permission-info]')) return;
            permissionInfoItems.forEach((item) => {
                item.dataset.openByClick = 'false';
                setPermissionInfoOpen(item, false);
            });
        });
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            permissionInfoItems.forEach((item) => {
                item.dataset.openByClick = 'false';
                setPermissionInfoOpen(item, false);
            });
        });

        const moduleCards = Array.from(document.querySelectorAll('[data-module-card]'));

        const updateModuleBadge = (card) => {
            const badge = card.querySelector('.module-crud-badge');
            if (!badge) return;
            const access = card.querySelector('input[data-module-action="access"]');
            const create = card.querySelector('input[data-module-action="create"]');
            const read = card.querySelector('input[data-module-action="read"]');
            const update = card.querySelector('input[data-module-action="update"]');
            const del = card.querySelector('input[data-module-action="delete"]');
            const allChecked = [access, create, read, update, del].every(input => input && input.checked);
            badge.classList.toggle('hidden', !allChecked);
        };

        const updateModuleCounter = (card) => {
            const counter = card.querySelector('.module-counter');
            if (!counter) return;
            const inputs = Array.from(card.querySelectorAll('input[data-module-action]'));
            const checked = inputs.filter(input => input.checked).length;
            counter.textContent = `${checked}/${inputs.length}`;
        };

        const updateModuleAccess = (card) => {
            const accessInput = card.querySelector('input[data-module-action="access"]');
            if (!accessInput) return;
            const otherInputs = Array.from(card.querySelectorAll('input[data-module-action]'))
                .filter(input => input !== accessInput);
            const anyOtherChecked = otherInputs.some(input => input.checked);
            if (!anyOtherChecked && accessInput.checked) {
                accessInput.checked = false;
            }
            if (anyOtherChecked && !accessInput.checked) {
                accessInput.checked = true;
            }
        };

        const updateAllModuleBadges = () => {
            moduleCards.forEach((card) => {
                updateModuleBadge(card);
                updateModuleCounter(card);
                updateModuleAccess(card);
            });
        };

        moduleCards.forEach((card) => {
            const accessInput = card.querySelector('input[data-module-action="access"]');
            const readInput = card.querySelector('input[data-module-action="read"]');
            const moduleInputs = Array.from(card.querySelectorAll('input[data-module-action]'));
            const toggleButtons = card.querySelectorAll('[data-module-toggle]');

            if (accessInput && readInput) {
                accessInput.addEventListener('change', () => {
                    if (accessInput.checked && !readInput.checked) {
                        readInput.checked = true;
                    }
                    updateModuleAccess(card);
                    updateSelectedCount();
                    updateModuleBadge(card);
                    updateModuleCounter(card);
                });
            }

            moduleInputs.forEach(input => {
                input.addEventListener('change', () => {
                    if (input.dataset.moduleAction !== 'access') {
                        updateModuleAccess(card);
                    }
                    updateSelectedCount();
                    updateModuleBadge(card);
                    updateModuleCounter(card);
                });
            });

            toggleButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const mode = button.dataset.moduleToggle;
                    moduleInputs.forEach(input => {
                        input.checked = mode === 'all';
                    });
                    if (mode === 'all' && accessInput && readInput && !readInput.checked) {
                        readInput.checked = true;
                    }
                    updateSelectedCount();
                    updateModuleBadge(card);
                    updateModuleCounter(card);
                });
            });
        });

        if (templateSelect) {
            templateSelect.addEventListener('change', (event) => {
                const roleId = event.target.value;
                if (!roleId) {
                    setPermissions([]);
                    return;
                }
                setPermissions(permissionsByRole[roleId] || []);
                setNameFromTemplate(roleId);
            });
        }

        if (selectAllButton) {
            selectAllButton.addEventListener('click', () => {
                permissionInputs.forEach(input => {
                    input.checked = true;
                });
                updateSelectedCount();
                updateAllModuleBadges();
            });
        }

        if (clearAllButton) {
            clearAllButton.addEventListener('click', () => {
                permissionInputs.forEach(input => {
                    input.checked = false;
                });
                updateSelectedCount();
                updateAllModuleBadges();
            });
        }

        updateAllModuleBadges();
    })();
</script>
@endpush


