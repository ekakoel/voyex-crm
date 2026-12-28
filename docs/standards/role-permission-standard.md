# Role and Permission Standard

This document is the source of truth for role and permission changes in the CRM.

## Single authorization model

- Use Spatie Laravel Permission with the `web` guard. Assign permissions to roles and roles to users; do not add a second role/permission table or custom authorization service.
- Permission names are stable identifiers. Module permissions use `module.{module_key}.{action}`, where action is `access`, `create`, `read`, `update`, or `delete`. Other permissions use the existing dotted names declared by `PermissionSeeder`.
- Route middleware is the enforcement point. Resource routes use both the module-level access check and `module.permission:{module_key}` for CRUD checks. Blade `@can` checks only hide actions; they never replace route authorization.
- Sidebar module links use the corresponding `module.{module_key}.read` permission and the module enabled state. Payment links and read routes use `payments.view`; payment creation routes use `payments.create`. Do not maintain a separate role-name allowlist for permission-controlled links.
- Keep the `Super Admin` bypass in the existing Gate and middleware. Do not grant equivalent blanket bypasses to another role. Exception: inquiry `update`, `delete`, and `restore` policy checks enforce creator ownership for every user, including `Super Admin` and `Administrator`, so the Gate bypass does not apply to those Inquiry abilities.

## Role screen behavior

- Role create and update validate role names, permission names, and the `web` guard, then save the role and its complete permission set in one database transaction.
- Submitting no checked permissions clears permissions. A selected template preloads the form's checkboxes; the submitted checkbox list remains the final permission set. A custom permission is created only when submitted and must use letters, numbers, dots, underscores, or hyphens.
- `Super Admin` and `Administrator` are protected role names: they cannot be renamed or deleted. Non-super-admin actors cannot view or change the `Super Admin` role.
- Use Spatie's `syncPermissions` so the submitted permission list replaces the previous set. Spatie manages its permission cache; avoid manually duplicating cache invalidation.
- In the shared Role create/edit form, show module CRUD permissions in one card per module and group non-module dotted permission names into one card per first namespace segment (for example `dashboard.*`, `payments.*`, `quotations.*`, and `bookings.*`). Keep each stored permission name unchanged.
- Role index pages follow the project index baseline: summary cards, compact horizontal filters, desktop table, mobile cards, and pagination/empty state within the list area. Do not add sidebars.
- Use `ui_phrase()` for visible labels and keep create/edit forms on the same shared `_form` partial.

## Adding or changing permissions

1. Add canonical permission names to `PermissionSeeder` (module CRUD permissions are generated from `Module` records there).
2. If a permission must be assigned to a built-in role on deploy, add it to `RolePermissionSeeder`. Keep role defaults idempotent and verify that only the intended roles receive it.
3. Enforce the permission on every route that performs the protected action. For module resources, use the standard module middleware and CRUD permission middleware.
4. Add or update a human-readable label in `RoleController::friendlyPermissionLabel()` when a canonical name would be unclear. Keep display labels separate from stored names.
5. Add an explicit user-facing description to `PermissionDescriptionCatalog` for every new global/custom permission before adding it to a seeder or the Role form. The description must explain what enabling it permits and what is unavailable when it is disabled. The custom permission field rejects names without a catalog entry. Module CRUD permissions use the generated descriptions for their action; keep those generated descriptions accurate when adding a new module action.
6. Update this document when authorization behavior or naming rules change.

## Deployment and review

Seeder changes require running the project's normal baseline seed process in the target environment; do not run production database commands from a code review session. No schema migration is required for ordinary role/permission edits. Review route middleware, UI action visibility, built-in role defaults, and this standard together before merging authorization changes.


## Inquiry Quotation Deadline Permission

- `inquiries.set-deadline` is a global permission for Manager/Director roles; Administrator and Super Admin receive it through their full permission set.
- It authorizes setting or revising the internal Reservation quotation-response deadline only while the Inquiry is active and has no linked Quotation.
- It does not grant Inquiry edit, reassignment, Quotation approval, or any transaction status permission.
- The route must enforce the permission and the Inquiry policy; the UI must hide the control from users without it.


### Manager/Director Inquiry Access

- Manager and Director default roles receive `module.inquiries.access` and `module.inquiries.read` so they can review Inquiry Detail and set the internal Quotation Deadline.
- `inquiries.set-deadline` grants only the deadline action; it does not grant Inquiry CRUD update or reassignment.
