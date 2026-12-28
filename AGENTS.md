# AGENTS.md


## KPI Responsive Standard (Required)

- Follow [docs/standards/kpi-standard.md](docs/standards/kpi-standard.md) as the single KPI standard.
- Use `<x-ui.kpi-grid>` and `<x-ui.metric-card>` for every dashboard, module index, detail summary, and administrator partial KPI group.
- Mobile (`< 768px`): exactly two columns. Tablet and desktop (`>= 768px`): four columns. Do not add one-column KPI breakpoints or per-page grid overrides.
- Every KPI card must expose label, value, icon, and optional caption with shrink-safe wrapping; keep numbers tabular and use currency components for money.
- Do not introduce per-page KPI CSS or revive legacy classes (`.dashboard-kpi-grid`, `.module-kpi-grid`, `.director-kpi-card`, `.reservation-dashboard-kpi-grid`, `.sa-kpi`).
- Preserve KPI data, calculations, permission gates, routes, and workflow logic.


## User Manual Synchronization (Required)
- For every change to a module, feature, workflow, form, field, validation, status, permission, notification, integration, document output, or user-visible behavior, update the bilingual CRM User Manual in `resources/views/manual/index.blade.php` in the same change.
- Read `PROJECT_GUIDELINES.md` section **1a. User Manual & Documentation Synchronization** before work. Verify each instruction against actual routes, policies, validation, controllers/services, views/JS, translations, and tests; never document unimplemented or unverified behavior as available.
- Document prerequisites, authorized roles/permissions, navigation, end-to-end steps, field definitions, validations, outcomes, next actions, and limitations. Synchronize every affected module section and both Indonesian/English versions.
- A feature/flow change is not complete until the manual and impacted canonical module docs/knowledge/changelog are synchronized and consistency-checked. Record the documentation update in Obsidian.

## Purpose
Panduan untuk AI coding agents agar dapat membantu pengembangan dan otomasi pada project ini secara efektif, khususnya agar struktur halaman index mengikuti baseline resmi `Customers / Agents`.

## Audit Sistem Sebelum Implementasi
- Sebelum menambahkan atau mengubah fitur, wajib telusuri seluruh project untuk memastikan perilaku yang diminta belum tersedia di tempat lain. Periksa route, controller, service, model, event/listener, notification/email, job/command/schedule, Blade/component, JavaScript, test, dan dokumentasi yang relevan.
- Catat sumber implementasi yang sudah ada dan pilih untuk menggunakan atau memperluasnya. Hindari membuat endpoint, UI, notifikasi, aturan bisnis, atau penyimpanan kedua yang menyampaikan informasi sama.
- Untuk perubahan yang menyatukan alur, telusuri semua pemanggil dan referensi sebelum menghapus atau mengganti implementasi lama; pertahankan perilaku lain yang masih dipakai.

## Struktur Index Baseline (Customers / Agents)
- **Acuan utama**: `resources/views/modules/customers/index.blade.php`.
- **Urutan wajib halaman index**:
  - KPI/Summary Cards di bagian atas jika relevan.
  - Filter card compact tepat di bawah KPI.
  - List data setelah filter, dengan table desktop dan card/list mobile.
  - Pagination dan empty state berada bersama area list.
- **Larangan layout**: Jangan menambahkan sidebar kanan/kiri khusus pada halaman index modul.
- **Filter desktop**: Susun input filter dalam satu baris horizontal selama jumlah field masih wajar.
- **Konvensi**: Gunakan komponen Blade yang reusable, `data-service-filter-*` untuk AJAX filter/pagination, dan `ui_phrase()` untuk semua label agar konsisten dengan sistem i18n.

## Referensi
- [resources/views/modules/customers/index.blade.php](resources/views/modules/customers/index.blade.php)
- [app/Models/Customer.php](app/Models/Customer.php)
- [skills/laravel-expert/SKILL.md](skills/laravel-expert/SKILL.md)
- [docs/standards/itinerary-standard.md](docs/standards/itinerary-standard.md)

## Role and Permissions
- Ikuti [docs/standards/role-permission-standard.md](docs/standards/role-permission-standard.md) sebagai aturan tunggal untuk nama permission, middleware, role inti, dan proses seeding.
- Gunakan Spatie Permission dengan guard `web`; otorisasi wajib ditegakkan di route/middleware. Pemeriksaan Blade hanya untuk menyembunyikan aksi.
- Gunakan permission modul `module.{module_key}.{access|create|read|update|delete}` dan jangan membuat sistem otorisasi paralel.
- Pertahankan role `Super Admin` dan `Administrator`; role inti tidak boleh dihapus atau diganti nama.
- Halaman index Role mengikuti baseline index di atas: summary, filter ringkas, tabel desktop, kartu mobile, pagination/empty state tanpa sidebar.
- Perubahan permission bawaan harus memperbarui `PermissionSeeder`/`RolePermissionSeeder`, lalu dokumentasi standar jika aturan aksesnya berubah.
- Wizard Itinerary memakai satu partial bersama untuk create/edit; inquiry detail harus persisten di sidebar pada seluruh step, mengikuti [itinerary-standard.md](docs/standards/itinerary-standard.md).
- Flow forgot/reset password wajib mengikuti [password-reset-standard.md](docs/standards/password-reset-standard.md), termasuk privasi respons, validitas token, dan konfigurasi mail delivery.
- Semua modal baru wajib memakai komponen Blade `<x-modal>` dengan slot `header`, body, dan slot `footer`, mengikuti [modal-standard.md](docs/standards/modal-standard.md). Saat mengubah modal lama, migrasikan ke struktur yang sama; jangan membuat wrapper modal khusus.

## Testing Rules
- Every code change must include or update a relevant automated test, including additions, edits, refactors, and removals. Bug fixes must add a regression test that fails before the fix and passes after it whenever the behavior can be tested.
- Run the focused test first, then the affected module suite. This repository has schema-mutating tests: run the shared suite with `vendor/bin/phpunit --exclude-group=schema-isolated`, then run each schema-isolated test file separately after `php artisan migrate:fresh --force`, following `.github/workflows/laravel-tests.yml`. Do not run all test classes in one process because schema-isolated fixtures can remove tables needed by shared tests.
- Fix failures caused by the change and report any unrelated or environment-blocked failures clearly. Use direct PHPUnit when checking CI suite exit status.
- Do not mark a change complete based on syntax checks alone when runtime behavior can be covered by a test.
- Before removing code as dead code, search all application, route, view, job, and test references; preserve behavior covered by existing tests and remove obsolete tests only when the behavior is intentionally removed.
- Document significant behavior changes and keep test commands/results in the final implementation report.

## Database Permission — Mandatory, No Exceptions
- Before running any command, test, script, tool, or application flow that connects to or operates on any database, stop and ask the user for explicit permission. This applies to read-only queries as well as writes, migrations, seeds, imports, exports, resets, and tests that use a database.
- No task urgency, CI instruction, test workflow, local/test naming, apparent safety, backup availability, or inferred authorization overrides this rule. Do not run a database action until explicit permission for that action and target database is received.
- Never assume Artisan uses the database named in `phpunit.xml`; resolve and verify the active runtime database target before proposing an action, then state the exact target in the permission request.
- Treat `migrate:fresh`, `db:wipe`, restore/import, and equivalent commands as destructive. Never run them without explicit, action-specific user permission, even when the target appears to be a test database.

## Saran Lanjutan
- Update dokumentasi jika ada perubahan besar pada struktur baseline index atau data summary yang ditampilkan.
