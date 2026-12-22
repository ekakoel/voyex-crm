<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Support\PermissionDescriptionCatalog;
use App\Support\RoleOtherPermissionGroups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    private const PROTECTED_ROLE_NAMES = ['Super Admin', 'Administrator'];

    public function index(Request $request): View
    {
        $actor = $request->user();
        $isSuperAdminActor = (bool) ($actor?->isSuperAdmin());
        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
        $search = trim((string) $request->input('search', ''));

        $rolesBaseQuery = Role::query()
            ->with('permissions')
            ->when(! $isSuperAdminActor, fn ($query) => $query->where('name', '!=', 'Super Admin'));

        $roles = (clone $rolesBaseQuery)
            ->when(mb_strlen($search) >= 3, function ($query) use ($search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('name', 'like', "%{$search}%")
                        ->orWhereHas('permissions', function ($permissionQuery) use ($search): void {
                            $permissionQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $statsCards = [
            [
                'key' => 'total_roles',
                'label' => 'Total',
                'value' => (int) (clone $rolesBaseQuery)->count(),
                'caption' => 'Roles',
                'tone' => 'bg-slate-50 text-slate-700 border-slate-100',
            ],
            [
                'key' => 'total_permissions',
                'label' => 'Permissions',
                'value' => (int) Permission::query()->count(),
                'caption' => 'Available permissions',
                'tone' => 'bg-indigo-50 text-indigo-700 border-indigo-100',
            ],
        ];

        if ($this->wantsAjaxFragment($request)) {
            return response()->json([
                'html' => view('modules.roles.partials._index-results', compact('roles'))->render(),
                'url' => route('roles.index', $request->query()),
            ]);
        }

        return view('modules.roles.index', compact('roles', 'search', 'statsCards'));
    }

    public function create(Request $request): View
    {
        $isSuperAdminActor = $this->isSuperAdminActor($request);
        [$modulePermissions, $otherPermissionGroups, $permissionLabels, $permissionDescriptions] = $this->getPermissionsGrouped();
        [$templateRoles, $rolePermissionMap] = $this->getTemplateRoles($isSuperAdminActor);
        $selectedTemplateRoleId = $request->integer('template_role_id');
        $selectedTemplateRoleName = null;
        if (! $isSuperAdminActor && $selectedTemplateRoleId) {
            $selectedTemplateRoleId = null;
        }
        if ($selectedTemplateRoleId) {
            $selectedTemplateRoleName = $templateRoles
                ->firstWhere('id', $selectedTemplateRoleId)
                ?->name;
        }
        $selectedPermissions = old('permissions', $rolePermissionMap[$selectedTemplateRoleId] ?? []);

        return view('modules.roles.create', compact(
            'modulePermissions',
            'otherPermissionGroups',
            'permissionLabels',
            'permissionDescriptions',
            'templateRoles',
            'rolePermissionMap',
            'selectedPermissions',
            'selectedTemplateRoleId',
            'selectedTemplateRoleName'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedRoleData($request);
        $role = DB::transaction(fn () => $this->saveRole(new Role(['guard_name' => 'web']), $validated));

        return redirect()
            ->route('roles.index')
            ->with('success', ui_phrase('Role created successfully.'));
    }

    public function edit(Role $role): View
    {
        $isSuperAdminActor = $this->isSuperAdminActor();
        if (! $isSuperAdminActor && $role->name === 'Super Admin') {
            abort(404);
        }

        [$modulePermissions, $otherPermissionGroups, $permissionLabels, $permissionDescriptions] = $this->getPermissionsGrouped();
        $selectedPermissions = $role->permissions->pluck('name')->all();
        [$templateRoles, $rolePermissionMap] = $this->getTemplateRoles($isSuperAdminActor);

        return view('modules.roles.edit', compact(
            'role',
            'modulePermissions',
            'otherPermissionGroups',
            'permissionLabels',
            'permissionDescriptions',
            'selectedPermissions',
            'templateRoles',
            'rolePermissionMap'
        ));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $isSuperAdminActor = $this->isSuperAdminActor($request);
        if (! $isSuperAdminActor && $role->name === 'Super Admin') {
            abort(404);
        }
        $validated = $this->validatedRoleData($request, $role);
        DB::transaction(fn () => $this->saveRole($role, $validated));

        return redirect()
            ->route('roles.index')
            ->with('success', ui_phrase('Role updated successfully.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        $isSuperAdminActor = $this->isSuperAdminActor();
        if (! $isSuperAdminActor && $role->name === 'Super Admin') {
            abort(404);
        }

        if (in_array($role->name, self::PROTECTED_ROLE_NAMES, true)) {
            $blockedLabel = $role->name === 'Super Admin' && ! $isSuperAdminActor ? 'This role' : $role->name;

            return redirect()
                ->route('roles.index')
                ->with('error', ui_phrase('The :role role cannot be deleted.', ['role' => $blockedLabel]));
        }

        DB::transaction(fn () => $role->delete());

        return redirect()
            ->route('roles.index')
            ->with('success', ui_phrase('Role deleted successfully.'));
    }

    private function validatedRoleData(Request $request, ?Role $role = null): array
    {
        $protectedNameRules = $role && in_array($role->name, self::PROTECTED_ROLE_NAMES, true)
            ? [Rule::in([$role->name])]
            : [Rule::notIn($this->isSuperAdminActor($request) ? ['Administrator'] : self::PROTECTED_ROLE_NAMES)];
        $templateRoleRule = Rule::exists('roles', 'id')->where('guard_name', 'web');
        if (! $this->isSuperAdminActor($request)) {
            $templateRoleRule->where(fn ($query) => $query->where('name', '!=', 'Super Admin'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role?->id), ...$protectedNameRules],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
            'custom_permission' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_.-]+$/'],
            'template_role_id' => ['nullable', 'integer', $templateRoleRule],
        ]);

        $customPermission = trim((string) ($validated['custom_permission'] ?? ''));
        if ($customPermission !== '' && ! PermissionDescriptionCatalog::hasDescription($customPermission)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'custom_permission' => ui_phrase('Add a user-facing description for this permission before creating it.'),
            ]);
        }

        return $validated;
    }

    private function saveRole(Role $role, array $validated): Role
    {
        $role->name = $validated['name'];
        $role->guard_name = 'web';
        $role->save();

        $permissions = $validated['permissions'] ?? [];
        $customPermission = trim((string) ($validated['custom_permission'] ?? ''));
        if ($customPermission !== '') {
            $permissions[] = Permission::findOrCreate($customPermission, 'web')->name;
        }

        $role->syncPermissions(array_values(array_unique($permissions)));

        return $role;
    }

    private function getPermissionsGrouped(): array
    {
        $modulePermissions = [];
        $otherPermissions = [];
        $permissionLabels = [];
        $permissionDescriptions = [];

        $permissions = Permission::query()->orderBy('name')->get();
        $modules = Schema::hasTable('modules')
            ? Module::query()->pluck('name', 'key')->all()
            : [];
        $permissionSet = $permissions->pluck('name')->flip();

        foreach ($permissions as $permission) {
            if (! str_starts_with($permission->name, 'module.')) {
                $otherPermissions[] = $permission->name;
                $permissionLabels[$permission->name] = $this->friendlyPermissionLabel($permission->name);
                $permissionDescriptions[$permission->name] = PermissionDescriptionCatalog::for(
                    $permission->name,
                    $permissionLabels[$permission->name]
                );
            }
        }

        foreach ($modules as $moduleKey => $moduleName) {
            $permissionsForModule = [];
            $actionLabels = [
                'access' => "{$moduleName} Access",
                'create' => "Create {$moduleName}",
                'read' => "Read {$moduleName}",
                'update' => "Update {$moduleName}",
                'delete' => "Delete {$moduleName}",
            ];

            foreach ($actionLabels as $action => $label) {
                $permissionName = "module.{$moduleKey}.{$action}";
                if (! isset($permissionSet[$permissionName])) {
                    continue;
                }
                $permissionsForModule[$action] = $permissionName;
                $permissionLabels[$permissionName] = $label;
                $permissionDescriptions[$permissionName] = PermissionDescriptionCatalog::for(
                    $permissionName,
                    $label,
                    (string) $moduleName
                );
            }

            if ($permissionsForModule !== []) {
                $modulePermissions[$moduleName] = [
                    'key' => $moduleKey,
                    'permissions' => $permissionsForModule,
                ];
            }
        }

        ksort($modulePermissions);

        return [
            $modulePermissions,
            RoleOtherPermissionGroups::group($otherPermissions),
            $permissionLabels,
            $permissionDescriptions,
        ];
    }

    private function humanizePermission(string $name): string
    {
        $label = str_replace(['.', '_'], ' ', $name);
        $label = preg_replace('/\s+/', ' ', $label);

        return ucwords(trim($label));
    }

    private function friendlyPermissionLabel(string $name): string
    {
        $customLabels = [
            'services.map.view' => 'View Service Map',
            'superadmin.access_matrix.view' => 'View Access Matrix',
            'itineraries.manual_item_queue.view' => 'View Manual Item Validation Queue',
            'itineraries.manual_item_queue.validate' => 'Validate Manual Itinerary Items',
        ];

        return $customLabels[$name] ?? $this->humanizePermission($name);
    }

    private function getTemplateRoles(bool $isSuperAdminActor = false): array
    {
        $templateRoles = Role::query()
            ->with('permissions')
            ->when(! $isSuperAdminActor, fn ($query) => $query->where('name', '!=', 'Super Admin'))
            ->orderBy('name')
            ->get();

        $rolePermissionMap = $templateRoles
            ->mapWithKeys(fn (Role $role) => [$role->id => $role->permissions->pluck('name')->values()])
            ->all();

        return [$templateRoles, $rolePermissionMap];
    }

    private function wantsAjaxFragment(Request $request): bool
    {
        return $request->ajax()
            || $request->expectsJson()
            || $request->header('X-Roles-Ajax') === '1';
    }

    private function isSuperAdminActor(?Request $request = null): bool
    {
        $request = $request ?: request();
        $user = $request?->user();

        return (bool) ($user?->isSuperAdmin());
    }
}
