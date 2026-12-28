## 2026-12-23 — Booking Voucher Auto-Generation & Automatic Reissue

- Added `BookingVoucherService::synchronize()` as the shared lock-protected entry point for voucher creation and source-change detection.
- New booked services continue to receive vouchers automatically. If an existing active voucher's source hash differs from the latest booking/service data, the service automatically archives the prior snapshot and issues the next revision instead of throwing a manual-reissue validation error.
- Refactored `reissue()` through a shared locked routine and archive the old voucher snapshot before refreshing its data. Used/cancelled voucher guards remain intact; cancelled vouchers continue through replacement generation.
- BookingController's shared voucher/proforma synchronization now calls `synchronize()` and logs generated, replacement, and automatic reissue activity with the triggering workflow.
- Provider contact synchronization runs before voucher synchronization so the source hash is calculated from the final vendor data.
- Added regression coverage in `BookingEditBladeCompilationTest` for the automatic synchronization path and provider-before-voucher ordering.
- No schema, migration, route, permission, invoice readiness, or currency behavior changed. Database-backed PHPUnit and browser QA remain pending explicit permission for database operations.

## 2026-12-23 — Tailwind CSS Scanner False Candidate

- Fixed a production asset-build CSS syntax warning caused by Tailwind scanning the literal PHP regex character class `[-:|]` in Booking Detail and Booking Edit Blade source as an arbitrary utility candidate.
- Replaced the regex character class with `(?:-|:|\\|)`, preserving equivalent hotel/room separator handling without emitting malformed CSS.
- Added a regression test covering hyphen, colon, pipe, and absence of the scanner-triggering token. Local Vite build and PHPUnit execution remain pending.

## 2026-12-23 — Booking Edit Voucher Reissue Navigation

- Fixed `BookingItemVoucherController::reissue()` to return to `bookings.edit` after successful voucher reissue, rather than redirecting to Booking Detail.
- Preserved the existing reissue service, authorization, voucher revision lifecycle, activity log, and success message. No new route, schema, or workflow state.
- Source-level review only; CI and browser QA are pending.

## 2026-12-21 — Password Reset Flow and Mail Transport Handling

- Normalized email input for password-reset requests and kept Laravel's generic account-enumeration-safe success response.
- SMTP delivery exceptions are logged and return a safe retry message instead of an unhandled server error.
- Added feature coverage for reset link generation, unknown-account response, successful one-time reset, invalid token rejection, and mail transport failure.
- Documented Gmail / Google Workspace SMTP settings and clarified that the `.env.example` Mailpit target only works when the local Docker service is running.

## 2026-12-21 — Hotel Room Rate Sync Author Fix

- Fixed quotation create/update rate synchronization for Hotel Room items: new `hotel_prices` rows now record the authenticated user in the required `author` column, and updates refresh that author consistently.
- Added a regression test using a schema where `author` is required, covering both rate creation and update.
- Added project-wide testing rules to `AGENTS.md` for code additions, edits, refactors, and removals.

## 2026-12-21 — Additional Service Date Assignment

- Added a date selector to each Additional Service row, populated only from the quotation service date and duration.
- Persisted the selected date through the existing `quotation_items.service_date` column and derived the corresponding day number.
- Added create/edit server-side validation so submitted item dates cannot fall outside the quotation's service window.
- Documented the date range and persistence contract; no schema migration is needed because `quotation_items.service_date` already exists.

## 2026-12-21 — Quotation Source Context Prefill

- Quotation create now resolves the primary inquiry linked to a preselected itinerary and uses that inquiry's customer when no explicit inquiry context was supplied.
- Direct generation from an Inquiry continues to preselect its inquiry and customer; explicit inquiry context takes precedence when both IDs are present.
- Selecting an itinerary in the form fills Inquiry and Customer only when Inquiry is empty, preserving an inquiry the user selected intentionally.
- Documented the source-context precedence and added a regression test for the form/controller contract.

## 2026-12-21 — Database Storage for Assignment Notifications

- Added Laravel's standard UUID-backed `notifications` table migration, which was missing while itinerary and inquiry assignment flows already used the database notification channel.
- Replaced references to the absent `App\\Models\\Notification` with Laravel's `DatabaseNotification` model.
- Updated notification read validation to accept the UUID notification IDs generated by Laravel.
- Apply the migration with `php artisan migrate` in each environment before using notification-backed assignment flows.

## 2026-12-21 — Itinerary Draft Lifecycle Constant Fix

- New and duplicated Itineraries now start with the model's supported `draft` status instead of the undefined `STATUS_PENDING` constant.
- Documented the complete Itinerary status set in the status matrix and added a regression test for the draft-to-review lifecycle.
- No database migration is required because the current Itinerary status column already supports the lifecycle string values.

## 2026-12-17 — Inquiry Feature Test Discovery & Authorization Fixtures

- Split the former multi-class `InquiryTest.php` into dedicated `InquiryIndexTest`, `InquiryDetailNotesTest`, `InquiryPolicyTest`, and `InquiryToggleStatusTest` files so PHPUnit discovers every test class deterministically.
- Added a shared inquiry test-access trait that enables the `inquiries` module and provisions the exact module permissions and roles required by route middleware and policy tests.
- This exposed eight previously undiscovered InquiryIndex tests; their initial failures were caused by absent Reservation role setup, not application authorization defects.
- The dedicated test files now exercise real module/permission middleware rather than bypassing it.
- Verification is pending the next CI run.

## 2026-12-17 — PHPUnit Discovery Warning Cleanup

- Renamed `tests/Feature/Inquiries/InquiryTest.php` to `InquiryIndexTest.php` to match the primary `InquiryIndexTest` class declared in the file.
- PHPUnit 10 had reported a test-runner warning because it inferred `InquiryTest` from the filename, although that class did not exist. The 96 shared tests and 127 isolated tests passed, but the warning caused PHPUnit to return a failing exit status.
- The rename removes the discovery warning without changing test behavior or production code.
- Final CI verification is pending.

## 2026-12-17 — Direct PHPUnit Invocation in CI

- The shared and schema-isolated CI suites now invoke `vendor/bin/phpunit` directly while retaining the project `phpunit.xml` bootstrap/configuration.
- The prior Artisan test wrapper reported a non-zero process exit despite the shared suite summary showing all 96 selected tests passed. Direct PHPUnit invocation removes that wrapper ambiguity and exposes PHPUnit's actual exit status.
- The latest completed isolated run passed all 127 schema-mutating tests (515 assertions). The shared suite reported 96 passed (334 assertions); its process exit status is being re-verified with direct PHPUnit.
- No production code or database schema changed.

## 2026-12-17 — Inquiry Notification Test Module Setup

- The notification feature test now explicitly enables the `inquiries` module and flushes the ModuleService cache before making the request.
- The test creates the `Reservation` role and grants `module.inquiries.access`, matching the route middleware and controller authorization contract.
- This addresses the 404 from the disabled module gate; it does not weaken or bypass production middleware.
- Verification is pending the next MariaDB CI run.

## 2026-12-17 — Missing Customer Factory

- Added `database/factories/CustomerFactory.php` because `InquiryFactory` already depends on `Customer::factory()`, while the Customer model had no matching factory class.
- The factory supplies required Customer attributes and creates the required `created_by` User relation.
- This fixes the remaining main-suite fixture error in `InquiryAttentionNotificationTest`; no production model, migration, or notification behavior changed.
- Verification is pending the next GitHub Actions run.

## 2026-12-17 — PHPUnit Schema Isolation Strategy (Correction)

- Schema-mutating test classes now carry the PHPUnit group `schema-isolated`; the shared suite runs with `--exclude-group=schema-isolated`.
- CI runs those grouped test files individually with `--group=schema-isolated`, applying `php artisan migrate:fresh --force` before each file on the dedicated MariaDB testing database.
- This replaces file-path exclusion configuration, which did not exclude the classes from the main test run as intended.
- The isolated group covers custom-schema fixtures for quotation, inquiry, destination, guest, and voucher tests. Their teardown routines disable and re-enable foreign-key checks while dropping their own fixture tables.
- No production schema or application workflow changes are part of this correction. The CI run after this grouping change is the authoritative verification.

## 2026-12-17 — PHPUnit MariaDB Isolation & Fixture Corrections

- CI now applies the project migrations to the dedicated `voyex_crm_testing` MariaDB database before running PHPUnit.
- Tests that deliberately drop/recreate shared application tables are excluded from the shared suite and executed one test file at a time, with `php artisan migrate:fresh --force` before each file. This prevents custom test schemas from leaking into unrelated test classes.
- Foreign-key checks are disabled while destructive test fixtures clean up their own schema, then re-enabled.
- Corrected the Settlement summary unit test to extend the Laravel test base so framework services (including the config repository) are bootstrapped.
- Updated lifecycle fixtures to include a valid approved quotation/inquiry and persisted paid amount; aligned the expected settlement action key with the lifecycle service.
- Updated the Inquiry/Quotation status mapping expectation for a completed quotation and added missing quotation-item validation columns to the Quotation Action Resolver fixture.
- No production schema, migration, or application workflow behavior was changed by these test-only corrections.
- Verification status: GitHub Actions is running the shared PHPUnit suite and isolated schema-mutating test files. Final counts and remaining failures will be recorded after the run completes.

Latest implementation note (2026-12-17 — MariaDB CI Schema Initialization):
- Updated `.github/workflows/laravel-tests.yml` to run `php artisan migrate --force` against the isolated `voyex_crm_testing` MariaDB service after application preparation and before PHPUnit.
- Root cause confirmed from the previous GitHub Actions run: the workflow created an empty MariaDB database but invoked `php artisan test` without first applying project migrations. This caused missing-table failures including `quotations` and `activity_logs`; the workflow also reported independent test harness/container and foreign-key teardown failures that require separate follow-up.
- No production database, local database, application schema, or application runtime behavior was changed. No destructive migration command was added.
- Verification: source/workflow review only. A new GitHub Actions run is required to validate migration execution and reveal the remaining independent test failures.

## 2026-12-17 — Booking Workflow Guards, Action Visibility & UI Cleanup

- Enforced the terminal Booking lock across main Booking updates/deletes, voucher mutations, reconciliation mutations, final invoice generation, and settlement mutations. Service-level guards and Booking row locks protect against concurrent close/mutation attempts.
- Proforma generation is blocked after reconciliation begins. Final Invoice generation requires finalized reconciliation (`reconciliation` or `invoiced` for draft refresh); UI actions are gated by workflow stage, policy, voucher readiness, payment readiness, and fresh settlement blockers.
- Booking detail is read-only and retains only Preview Voucher PDF actions. Removed the duplicate View Voucher modal and unused next-action partial, voucher send/generate/manage controls, obsolete modal data preparation, and unnecessary source-update checks from the detail controller.
- Consolidated invoice information on Booking detail with navigation to invoice detail; payment recording remains in the invoice finance workflow. Removed the duplicate invoice table from edit action panels and kept Booking detail read-only.
- Reconciliation and Settlement pages now hide unavailable mutation actions. Close Booking appears only on Settlement Review, not duplicated in edit actions. Settlement cards and Booking management action cards use explicit semantic header/body/footer regions and application light/dark theme classes.
- Booking index creation action now respects `module.bookings.create`; Booking header actions use accessible icons. Used/Not Used service rows are read-only, cancelled-voucher send controls are hidden instead of disabled, and Booking Extra edit/cancel actions use separate eligibility guards.
- Added `tests/Unit/BookingFinalLockTest.php` for closed/cancelled/non-terminal lock semantics.
- No schema or migration changes.
- Validation: Date Format Guard passed; all 3 `BookingFinalLockTest` cases passed. The full Laravel suite reported 127 passed / 96 failed. Failures include missing test-schema objects (`quotations`, `activity_logs`, `quotation_items.is_validated`), foreign-key teardown errors, and unit-test container errors (`Target class [config] does not exist`). These failures block a clean suite result and require test-environment/schema repair. No separate PHP lint, PDF rendering, or browser QA was run.

## 2026-12-17 — Booking Edit Lock: Closed Status Only

- Updated `Booking::isLockedForChanges()` so full Booking immutability is based on terminal Booking status (`closed` and `cancelled`) only.
- Removed the independent lock caused by Final Invoice statuses (`issued`, `partially_paid`, `paid`, `overpaid`, and `revised`). Financial safeguards remain in the invoice and settlement workflows.
- Updated `BookingPolicy::update()` to reject mutations for locked Booking records; delete inherits the same guard through the update policy.
- Settlement eligibility and the explicit close action are unchanged.
- Validation: source-level review only; PHP lint, PHPUnit, and browser QA were not run in this remote repository session.

## 2026-12-17 (Booking Item Voucher PDF — Clear Service Name)
- The individual Booking Item Voucher PDF now renders a distinct, bold Service Name immediately below the voucher service instruction.
- Service name comes from the related serviceable record; hotel vouchers use the hotel name. Booking Item description is the fallback for extras without a serviceable relation.
- Provider/package booking text is separated into Service Details when it differs from the actual service name; room and guest details remain intact.
- Added the new labels to English, Traditional Chinese, and Simplified Chinese UI dictionaries.
- No schema, booking, or voucher lifecycle changes.
- Verification: source-level review only. PHP lint, PDF rendering, and browser QA were not run.

## 2026-12-11 (Additional Services & Charges — Display Only)
- Replaced billing decision cards/actions with a read-only list showing #, Description, Qty, Amount (unit price), and Total, including the aggregate total.
- Removed the additional-charge status update endpoint and route; removed the Manage Charges link from Booking Detail.
- Proforma and Final Invoice calculations now sum all booking additional charges. Invoice detail displays all charge rows without Include/Exclude/Pending status.
- Preserved the legacy database status column and existing values for production compatibility; billing logic ignores them.
- Additional charges remain separate from operational Booking Items and do not generate vendor bookings, vouchers, or dispatch.
- Amounts continue to use quotation currency/rate snapshots and canonical IDR storage.
- Verification: Date Format Guard passed; focused `InvoiceServiceReconciliationTest` passed. The full Laravel suite reported 74 failures caused by missing `activity_logs` table in the CI test database (136 passed); no failure was reported for the focused invoice reconciliation test. Browser and 3-viewport QA were not run.

## 2026-12-11 (Remove Manage Operations from Edit Booking)
- Removed the per-service Manage Operations button, dispatch/issue status column, and modal workspace from Edit Booking.
- Removed the related issue-reporting UI from booking detail and lifecycle actions.
- Removed dispatch update and issue routes/controller methods, `BookingItemIssueController`, `BookingItemIssue`, the issue relation, and obsolete dispatch/driver/guide/issue permissions.
- Removed issue-specific eager loading, lifecycle counters/gates, voucher issue-state dependency, and obsolete in-app manual instructions.
- Preserved independent booking lifecycle, voucher, SPK, due-service completion, invoice, reconciliation, adjustment, and settlement flows.
- Kept legacy issue table and dispatch-related columns in the database to preserve historical data; no active application code uses issue records. Internal `dispatch_status` remains for automatic service completion only.
- Verification: source-level audit completed; Date Format Guard passed; GitHub Laravel Tests failed during the PHPUnit/MariaDB step (job summary exposes no failure detail); browser QA not run.

## 2026-12-11 (Hotel Booking Grouping by Exact Room)
- Booking Services & Operations now groups hotel nights only by the exact hotel and room combination.
- Same hotel with different room IDs creates separate booking actions and requires separate Hotel Confirmation Number submissions.
- Enforced the same condition in `BookingController::bookHotelStay()`; activity metadata now includes the room ID.
- Updated the in-app booking manual and project-level booking standards.
- No database migration; existing booking logs and vouchers remain unchanged.
- Verification: source-level review completed; PHPUnit and browser QA were not run for this remote source update.

### 2026-12-11
## 2026-12-11 (Single Voucher Preview Action on Edit Booking)
- Removed the duplicate View Voucher action, HTML modal, and associated Alpine state/data payload from Edit Booking.
- Kept Preview Voucher PDF as the sole voucher-viewing action, using the established PDF template.
- No database or voucher-generation behavior changed.
- Verification: source-level review only; PHPUnit and browser QA were not run.

# VOYEX Refactor Changelog

## 2026-12-11 (Quotation Additional Charges Separation)

- Separated quotation manual items from operational booking items.
- Added `booking_additional_charges` snapshots as display-only billable quotation items; legacy status values are retained only for database compatibility.
- Migrated existing manual booking rows into additional charges and marked legacy operational rows cancelled so they no longer block voucher readiness.
- Proforma validates vouchers only for operational booking items and includes all additional charges. Final invoice reconciliation includes all additional charges alongside used services and approved adjustments.
- Added booking edit controls and tests for Proforma eligibility and reconciliation totals.

## 2026-12-10 (Booking-Time Vendor Confirmation & Automatic Vouchers)
- Booking submission is now the single point where vendor contact and confirmation details are recorded.
- Successfully booked individual services, bulk service groups, and hotel stays generate their booking-item vouchers automatically.
- Voucher eligibility now depends on a booked, non-cancelled service and the required hotel confirmation number; no separate vendor-confirmation state is required.
- Proforma eligibility now uses booked items with generated vouchers and no longer checks a separate vendor-confirmation flag.
- Removed the post-booking Confirm Vendor / Mark Not Available actions, routes, permission, lifecycle blocker/next action, UI status columns, and vendor confirmer relation.
- Added migrations:
  - `2026_12_10_000002_remove_vendor_confirmation_from_booking_items_table.php`
  - `2026_12_10_000003_remove_vendor_confirmation_permission.php`
- Dispatch/issue management and driver/guide assignment are removed by the 2026-12-11 Manage Operations cleanup; booking logs remain available.
- Hotel Confirmation Number remains mandatory during hotel stay booking and is copied into each booked hotel item voucher.
- Voucher issuance checks PDF rendering prerequisites first; when PHP GD is unavailable, the service booking is retained but voucher issuance is blocked until GD is enabled.
- Updated booking lifecycle and voucher guard tests; invoice eligibility now follows booked-item and generated-voucher state. Workflow documentation was aligned.
- Verification: source-level review completed; PHPUnit and browser/UAT execution have not yet been run for this change.

## 2026-12-10 (Booking Lifecycle, Next Best Action & Permission Hardening)
- Scope: unify booking pipeline into canonical statuses, expose per-booking blockers and next actions, auto-advance status on operational gates, tighten route permissions, and remove dead booking code.
- Canonical booking statuses: `created`, `ready_to_operate`, `in_operation`, `service_completed`, `reconciliation`, `invoiced`, `completed_settled`, `closed`, `cancelled`; legacy statuses normalized (`vendor_confirmation`, `voucher_preparation`, `pending_confirmation`, `confirmed`, `awaiting_dp`, `dp_received`, `awaiting_balance`, `completed_unsettled`).
- Created files:
  - `app/Services/BookingLifecycleService.php` (snapshot, blockers, next action, timeline, payment gate, auto-advance)
  - `resources/views/modules/bookings/partials/_next-action.blade.php`
  - `resources/views/modules/bookings/partials/_timeline.blade.php`
  - `tests/Unit/Services/BookingLifecycleServiceTest.php`
- Updated files:
  - `app/Support/Workflow/BookingWorkflow.php`
  - `app/Models/Booking.php`
  - `app/Http/Controllers/BookingController.php`
  - `app/Http/Controllers/BookingReconciliationController.php`
  - `app/Http/Controllers/Reservation/DashboardController.php`
  - `app/Services/PaymentService.php`
  - `app/Services/SettlementService.php`
  - `app/Support/QuotationActionResolver.php`
  - `routes/web.php`
  - `resources/views/modules/bookings/index.blade.php`
  - `resources/views/modules/bookings/show.blade.php`
  - `resources/views/modules/bookings/reconciliation.blade.php`
  - `resources/views/modules/bookings/partials/_index-mobile-card.blade.php`
  - `resources/views/modules/bookings/partials/_management-actions.blade.php`
  - `tests/Unit/Workflow/BookingWorkflowTest.php`
- Removed:
  - `app/Support/Workflow/BookingItemWorkflow.php` (unused)
  - `resources/views/modules/bookings/partials/_index-sidebar.blade.php` (index must follow Customers/Agents baseline)
  - `BookingController::close()` and `bookings.close` route (closing now goes through settlement)
- Behavior notes:
  - booking list tabs, KPI metrics, and status badges use canonical stages while legacy rows remain visible through stage mapping.
  - detail page shows stepper, next best action, blockers, and merged activity/voucher timeline.
  - auto-advance: all items booked + vendor confirmed + voucher ready + payment satisfied promotes to `ready_to_operate`; resolved reconciliation items promote to `reconciliation` or `invoiced` when a final invoice exists; legacy `completed_unsettled` is canonicalized to `invoiced`.
  - mutations on bookings, invoices, vouchers, reconciliation, and operation actions require `permission:module.bookings.update`.
- Verification:
  - `php -l` on every modified PHP file.
  - `php artisan view:cache` and `php artisan route:list --name=bookings`.
  - `php artisan test tests/Unit/Services/BookingLifecycleServiceTest.php tests/Unit/Workflow/BookingWorkflowTest.php` — 14 tests, 59 assertions passed.
  - Feature settlement/payment tests cannot run locally: MySQL `voyex_crm_testing` is missing tables (`users`).

## 2026-06-24 (Vendor Multi-Type Data Model)
- Scope: expand Vendors/Providers classification from one stored type to multiple selectable types while preserving backward compatibility.
- Created migration:
  - `database/migrations/2026_06_24_121000_add_types_to_vendors_table.php`
- New vendor field:
  - `vendors.types` JSON nullable array for multiple vendor capabilities.
- Compatibility behavior:
  - existing `vendors.type` remains available as a legacy/fallback single value.
  - migration backfills `vendors.types` from existing non-empty `vendors.type` values.
  - create/update writes `vendors.types` and also stores the first selected type into `vendors.type` for older code paths.
  - `Vendor::normalizedTypes()` falls back to `type` when `types` is empty.
- Updated files:
  - `app/Models/Vendor.php`
  - `app/Http/Controllers/Admin/VendorController.php`
  - `resources/views/modules/vendors/_form.blade.php`
  - `resources/views/modules/vendors/index.blade.php`
  - `database/migrations/2026_06_24_121000_add_types_to_vendors_table.php`
  - `docs/technical/VOYEX_REFACTOR_CHANGELOG.md`
  - `docs/technical/VOYEX_UI_REFACTOR_CHANGELOG.md`
  - `PROJECT_KNOWLEDGE_BASE.md`
  - `VOYEX_CRM_SYSTEM_ROADMAP.md`
- Performance notes:
  - vendor KPI summaries are generated with one aggregate query instead of multiple cloned count queries.
  - relationship `withCount()` is only applied to the paginated row query that needs service badges.
- Verification:
  - `php -l app/Models/Vendor.php`
  - `php -l app/Http/Controllers/Admin/VendorController.php`
  - `php -l database/migrations/2026_06_24_121000_add_types_to_vendors_table.php`
  - `php artisan route:list`

## 2026-05-21
- Scope: documentation only.
- Created/updated files:
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_BLUEPRINT.md
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/blueprint/VOYEX_STATUS_MATRIX.md
  - docs/blueprint/VOYEX_MODULE_FLOW.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- No application logic changes.
- No database changes.
- No controller/model/route changes.

## 2026-05-21 (Step 2 - Workflow Status Engine)
- Scope: workflow foundation + unit test baseline.
- Created/updated files:
  - app/Support/Workflow/InquiryWorkflow.php
  - app/Support/Workflow/QuotationWorkflow.php
  - app/Support/Workflow/QuotationItemWorkflow.php
  - app/Support/Workflow/BookingWorkflow.php
  - app/Support/Workflow/BookingItemWorkflow.php
  - app/Support/Workflow/VoucherWorkflow.php
  - app/Support/Workflow/InvoiceWorkflow.php
  - tests/Unit/Workflow/QuotationWorkflowTest.php
  - tests/Unit/Workflow/BookingWorkflowTest.php
  - tests/Unit/Workflow/InvoiceWorkflowTest.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Test run:
  - `php artisan test tests/Unit/Workflow/QuotationWorkflowTest.php tests/Unit/Workflow/BookingWorkflowTest.php tests/Unit/Workflow/InvoiceWorkflowTest.php`
  - Result: 15 tests passed, 38 assertions.
- No database changes.
- No controller/model/route changes.
- No large flow refactor yet; this step only centralizes status rules in dedicated workflow classes.

## 2026-05-21 (Step 3 - Quotation Status Refactor)
- Scope: quotation lifecycle refactor (`draft -> pending_validation -> validated -> sent -> customer_approved -> booking_created`) with backward-compatible legacy status mapping.
- Updated files:
  - app/Models/Quotation.php
  - app/Support/Workflow/QuotationWorkflow.php
  - app/Http/Controllers/Sales/QuotationController.php
  - app/Http/Controllers/Sales/QuotationValidationController.php
  - app/Http/Controllers/BookingController.php
  - app/Http/Requests/StoreBookingRequest.php
  - app/Policies/QuotationPolicy.php
  - app/Services/QuotationValidationService.php
  - resources/views/modules/quotations/index.blade.php
  - resources/views/modules/quotations/show.blade.php
  - routes/web.php
  - tests/Unit/Workflow/QuotationLifecycleStep3Test.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/blueprint/VOYEX_STATUS_MATRIX.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- New quotation actions:
  - `quotations.mark-sent`
  - `quotations.mark-customer-approved`
- Booking conversion guard updated:
  - Booking can only be created from quotation status `customer_approved` (legacy `accepted` still recognized for compatibility).
- Test run:
  - `php artisan test tests/Unit/Workflow/QuotationWorkflowTest.php tests/Unit/Workflow/QuotationLifecycleStep3Test.php tests/Unit/Workflow/BookingWorkflowTest.php tests/Unit/Workflow/InvoiceWorkflowTest.php`
  - Result: 20 tests passed, 44 assertions.
- No database migration changes in this step.

## 2026-05-21 (Step 4 - Quotation Item Status)
- Scope: quotation item lifecycle structure + minimal UI/action.
- Created migration:
  - `database/migrations/2026_05_21_140000_add_operational_status_fields_to_quotation_items_table.php`
- New quotation item fields:
  - `status` (default `active`)
  - `cancellation_fee_type` (nullable)
  - `cancellation_fee_value` (nullable)
  - `cancellation_fee_amount` (nullable)
  - `cancellation_reason` (nullable)
  - `actual_used_at` (nullable)
  - `replaced_by_item_id` (nullable FK to `quotation_items.id`)
- Updated files:
  - app/Models/QuotationItem.php
  - app/Http/Controllers/Sales/QuotationController.php
  - app/Services/QuotationValidationService.php
  - resources/views/modules/quotations/show.blade.php
  - routes/web.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- New minimal item actions:
  - `quotations.items.cancel-free`
  - `quotations.items.cancel-with-charge`
- Validation sync update:
  - item becomes `validated` when item validation succeeds (unless already locked/cancelled).
- Activity log:
  - `quotation_item_status_changed` logged on item cancel status updates.
- Verification:
  - PHP lint passed on changed PHP files.
  - Workflow regression tests passed:
    - `php artisan test tests/Unit/Workflow/QuotationWorkflowTest.php tests/Unit/Workflow/QuotationLifecycleStep3Test.php`

## 2026-05-21 (Step 5 - Quotation Revision)
- Scope: quotation revision service + locked quotation edit guard + revision history UI.
- Created migration:
  - `database/migrations/2026_05_21_190000_add_current_revision_fields_to_quotations_table.php`
- New quotation revision fields:
  - `is_current_revision` (boolean, default `true`)
  - `revision_reason` (nullable text)
- Created service:
  - `app/Services/QuotationRevisionService.php`
  - Core method: `createRevisionFromQuotation(Quotation $quotation, array $payload = [])`
- Revision behavior:
  - Locked quotation status update now creates a new revision quotation instead of mutating original.
  - Original revision chain is marked non-current, new revision marked current.
  - Quotation items are copied as snapshot and then refreshed from latest submitted payload.
  - Revision status is set to `pending_validation` and validation state reset to `pending`.
- Updated files:
  - app/Http/Controllers/Sales/QuotationController.php
  - app/Models/Quotation.php
  - app/Services/QuotationItinerarySyncService.php
  - app/Support/Workflow/QuotationWorkflow.php
  - resources/views/modules/quotations/_form.blade.php
  - resources/views/modules/quotations/show.blade.php
  - app/Http/Controllers/Admin/DashboardController.php
  - app/Http/Controllers/Admin/ItineraryController.php
  - tests/Unit/Workflow/QuotationWorkflowTest.php
  - tests/Unit/Workflow/QuotationRevisionLockStep5Test.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Verification:
  - `php -l app/Services/QuotationRevisionService.php`
  - `php -l app/Http/Controllers/Sales/QuotationController.php`
  - `php -l app/Models/Quotation.php`
  - `php artisan test tests/Unit/Workflow/QuotationWorkflowTest.php tests/Unit/Workflow/QuotationLifecycleStep3Test.php tests/Unit/Workflow/QuotationRevisionLockStep5Test.php`
  - Result: 12 tests passed, 27 assertions.

## 2026-05-21 (Step 6 - Booking Creation Guard)
- Scope: booking creation guard from quotation approval + booking item snapshot initialization.
- Created migration:
  - `database/migrations/2026_05_21_210000_add_snapshot_fields_to_booking_items_table.php`
- New booking item snapshot fields:
  - `vendor_id`
  - `service_date`
  - `sell_price`
  - `contract_rate`
  - `markup_type`
  - `markup`
- Booking guard updates:
  - Eligible quotation for booking now strictly `customer_approved`.
  - Booking creation now generates booking items directly from quotation items snapshot.
  - Quotation status is set to `booking_created` after booking is created.
  - Duplicate active booking is blocked across the same revision chain (`COALESCE(revision_of_id, id)`).
- Updated files:
  - app/Http/Controllers/BookingController.php
  - app/Http/Requests/StoreBookingRequest.php
  - app/Models/Booking.php
  - app/Models/BookingItem.php
  - resources/views/modules/bookings/_form.blade.php
  - resources/views/modules/quotations/show.blade.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Verification:
  - `php -l app/Http/Controllers/BookingController.php`
  - `php -l app/Http/Requests/StoreBookingRequest.php`
  - `php -l app/Models/BookingItem.php`
  - `php -l app/Models/Booking.php`
  - `php -l database/migrations/2026_05_21_210000_add_snapshot_fields_to_booking_items_table.php`
  - `php artisan test tests/Unit/Workflow/BookingWorkflowTest.php`
  - Result: 5 tests passed, 13 assertions.

## 2026-05-21 (Step 7 - Vendor Confirmation per Booking Item)
- Scope: vendor confirmation lifecycle per booking item + voucher generation guard.
- Created migration:
  - `database/migrations/2026_05_21_220000_add_vendor_unavailable_reason_to_booking_items_table.php`
- Vendor confirmation updates:
  - Booking item lifecycle values standardized:
    - `pending_vendor`
    - `confirmed_by_vendor`
    - `not_available`
    - `replaced`
    - `cancelled`
  - Added action `markItemVendorNotAvailable` with required reason note.
  - Added route:
    - `bookings.items.vendor-not-available`
  - Existing action `confirmItemVendor` now clears unavailable reason and writes confirmer metadata.
- Voucher guard:
  - Voucher generate/upsert now requires vendor confirmed.
  - Guard enforced in `BookingVoucherService::assertVendorConfirmed()` and called from voucher controller.
  - Booking service create/update no longer auto-generates voucher unless vendor already confirmed.
- UI updates:
  - Booking detail dispatch checklist now shows vendor status badge per item.
  - Added form action to mark item vendor not available with reason.
  - Added vendor confirmation badge column in booking services table.
  - Voucher row now shows warning when blocked by pending vendor confirmation.
- Updated files:
  - app/Http/Controllers/BookingController.php
  - app/Http/Controllers/BookingItemVoucherController.php
  - app/Models/BookingItem.php
  - app/Services/BookingVoucherService.php
  - routes/web.php
  - resources/views/modules/bookings/show.blade.php
  - resources/views/modules/bookings/spk.blade.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Verification:
  - `php -l app/Http/Controllers/BookingController.php`
  - `php -l app/Models/BookingItem.php`
  - `php -l app/Services/BookingVoucherService.php`
  - `php -l app/Http/Controllers/BookingItemVoucherController.php`
  - `php -l database/migrations/2026_05_21_220000_add_vendor_unavailable_reason_to_booking_items_table.php`
  - `php artisan test tests/Unit/Workflow/BookingWorkflowTest.php`
  - Result: 5 tests passed, 13 assertions.

## 2026-05-21 (Step 8 - Voucher Lifecycle per Booking Item)
- Scope: voucher lifecycle hardening per booking item with explicit reissue flow.
- Created migration:
  - `database/migrations/2026_05_21_230000_update_booking_item_voucher_lifecycle_fields.php`
- Voucher lifecycle updates:
  - Added `revision_number` on voucher.
  - Voucher statuses standardized in model constants:
    - `draft`
    - `generated`
    - `sent_to_vendor`
    - `confirmed_by_vendor`
    - `reissued`
    - `cancelled`
    - `used`
  - Existing `issued` data mapped to `generated`.
- Guards and behavior:
  - Voucher generate/upsert remains blocked unless booking item vendor is confirmed.
  - If voucher source has changed, generate now blocks and requires explicit reissue.
  - Added explicit reissue action that increments `revision_number`, regenerates voucher number suffix `-R#`, and sets status `reissued`.
- UI updates:
  - Booking services workspace now shows voucher status badge and revision number.
  - Source-updated warning now visible and paired with reissue action.
  - Booking show page shows voucher status badge and source-updated warning.
  - Voucher blocked message shown when vendor not yet confirmed.
- Activity logs:
  - Added booking activity log events for voucher lifecycle:
    - `voucher.generated`
    - `voucher.updated`
    - `voucher.reissued`
- Updated files:
  - app/Models/BookingItemVoucher.php
  - app/Services/BookingVoucherService.php
  - app/Http/Controllers/BookingItemVoucherController.php
  - routes/web.php
  - resources/views/modules/bookings/partials/_services-workspace.blade.php
  - resources/views/modules/bookings/show.blade.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md

## 2026-05-21 (Step 9 - Cancellation Policy per Vendor/Provider)
- Scope: cancellation policy data expansion + automatic cancellation fee calculation.
- Created migration:
  - `database/migrations/2026_05_21_233000_expand_service_cancellation_policies_fields.php`
- Service cancellation policy enhancements:
  - Added policy-level fields:
    - `vendor_id`
    - `season_type`
    - `start_date`
    - `end_date`
    - `cancel_before_hours`
    - `fee_type`
    - `fee_value`
    - `description`
  - Existing `is_active`, `serviceable_type`, `serviceable_id` remain in use.
  - Fee types standardized in model constants:
    - `free`
    - `fixed`
    - `percentage`
- New service:
  - `app/Services/CancellationPolicyService.php`
  - Core method:
    - `calculateCancellationFee(BookingItem $item, Carbon $cancelledAt): float`
  - Additional resolver:
    - `resolveCancellation(...)` returns matched policy metadata for audit/UI.
- Booking cancel flow updates:
  - `BookingController::cancelServiceItem` now:
    - attempts automatic fee calculation using active policy
    - uses manual fallback input only when no matching policy applies
    - stores applied policy/manual source metadata into `cancellation_policy_snapshot.applied`
    - persists default policy only for manual fallback path
- Minimal UI update:
  - Booking services workspace now shows cancellation policy source used (`Active Policy` vs `Manual Fallback`) on cancelled item rows.
- Updated files:
  - app/Models/ServiceCancellationPolicy.php
  - app/Services/CancellationPolicyService.php
  - app/Http/Controllers/BookingController.php
  - resources/views/modules/bookings/partials/_services-workspace.blade.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Verification:
  - `php -l app/Services/CancellationPolicyService.php`
  - `php -l app/Http/Controllers/BookingController.php`
  - `php -l app/Models/ServiceCancellationPolicy.php`
  - `php -l database/migrations/2026_05_21_233000_expand_service_cancellation_policies_fields.php`
  - `php artisan test tests/Unit/Workflow/BookingWorkflowTest.php`
  - Result: 5 tests passed, 13 assertions.

## 2026-05-21 (Step 10 - Booking Adjustment Engine)
- Scope: booking adjustment structure enhancement + automatic adjustment generation from operational events.
- Created migration:
  - `database/migrations/2026_05_21_042243_expand_booking_adjustments_for_operational_engine.php`
- New/additional booking adjustment fields:
  - `quotation_id` (nullable FK)
  - `type` (normalized adjustment type alias)
  - `amount_type`
  - `percentage`
  - `calculated_amount`
  - `created_by` (nullable FK)
- New service:
  - `app/Services/BookingAdjustmentService.php`
  - Auto adjustment methods:
    - `createCancellationFeeFromItem(...)`
    - `createAddItemFromQuotationItem(...)`
    - `createReplaceItem(...)`
- Auto adjustment integration:
  - Cancellation with fee (`BookingController::cancelServiceItem`) now auto-creates `cancellation_fee` adjustment draft.
  - Added item after approval (`QuotationItem::STATUS_ADDED_AFTER_APPROVAL`) now auto-creates `add_item` adjustment draft.
  - Replacement item flow (when old quotation item points to new via `replaced_by_item_id`) now auto-creates `replace_item` adjustment draft.
  - All auto-generated adjustments write booking activity logs.
- Backward compatibility updates:
  - `BookingAdjustment` model and `AdjustmentService` now support both legacy and new type semantics (`adjustment_type` and `type`).
  - Existing lifecycle (`draft -> pending_approval -> approved -> applied`) remains unchanged.
- UI update:
  - Booking detail adjustment summary now shows recent adjustment rows (number, type, status, amount).
- Updated files:
  - app/Models/BookingAdjustment.php
  - app/Services/AdjustmentService.php
  - app/Services/BookingAdjustmentService.php
  - app/Http/Controllers/BookingController.php
  - resources/views/modules/bookings/show.blade.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Verification:
  - `php -l app/Services/BookingAdjustmentService.php`
  - `php -l app/Services/AdjustmentService.php`
  - `php -l app/Http/Controllers/BookingController.php`
  - `php -l app/Models/BookingAdjustment.php`
  - `php -l database/migrations/2026_05_21_042243_expand_booking_adjustments_for_operational_engine.php`
  - `php artisan test tests/Unit/Workflow/BookingWorkflowTest.php`
  - Result: 5 tests passed, 13 assertions.

## 2026-05-21 (Step 11 - Actual Service Reconciliation Page)
- Scope: reconciliation page and item-level actual usage controls before final invoice generation.
- New controller:
  - `app/Http/Controllers/BookingReconciliationController.php`
- New routes:
  - `GET /bookings/{booking}/reconciliation` (`bookings.reconciliation.show`)
  - `PATCH /bookings/{booking}/reconciliation/items/{bookingItem}` (`bookings.reconciliation.items.update`)
  - `POST /bookings/{booking}/reconciliation/finalize` (`bookings.reconciliation.finalize`)
- New view:
  - `resources/views/modules/bookings/reconciliation.blade.php`
- Reconciliation capabilities:
  - Show all booking items in a single reconciliation workspace.
  - Show per-item voucher status, vendor confirmation status, used/not-used status, cancellation fee, and adjustment totals.
  - Item actions:
    - `mark_used`
    - `mark_not_used`
    - `cancel_free`
    - `cancel_with_charge`
  - Finalize reconciliation:
    - booking status moved to `reconciliation` when eligible, or preserved safely per existing flow constraints.
    - item updates locked after finalized state.
- Auto-adjustment integration:
  - cancel with charge action auto-creates cancellation fee adjustment draft through `BookingAdjustmentService`.
- Activity logs added:
  - `reconciliation.item_marked_used`
  - `reconciliation.item_marked_not_used`
  - `reconciliation.item_cancelled_free`
  - `reconciliation.item_cancelled_with_charge`
  - `reconciliation.finalized`
- Additional updates:
  - `app/Models/BookingItem.php`: added status constants `used`, `not_used`.
  - `app/Models/Booking.php`: added lifecycle status options `voucher_preparation`, `reconciliation`, `invoiced`.
  - `resources/views/modules/bookings/show.blade.php`: added entry button to reconciliation page.
  - `routes/web.php`: registered reconciliation routes.
  - `docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md`: Step 11 checklist updated.
- Verification:
  - `php -l app/Http/Controllers/BookingReconciliationController.php`
  - `php -l app/Models/Booking.php`
  - `php -l app/Models/BookingItem.php`
  - `php -l resources/views/modules/bookings/reconciliation.blade.php`
  - `php artisan route:list | Select-String -Pattern "bookings/.*/reconciliation|bookings.reconciliation"`
  - `php artisan test tests/Unit/Workflow/BookingWorkflowTest.php`
  - Result: 5 tests passed, 13 assertions.

## 2026-05-21 (Step 12 - Invoice Refactor: Proforma and Final)
- Scope: split invoice generation into proforma and final based on operational reality and reconciliation outputs.
- Existing schema check:
  - `invoice_type` field already exists in invoices table (`2026_05_20_210000_harden_invoice_lifecycle_fields.php`), so no new migration required for this step.
  - `invoice_items` dedicated table is not present; this step keeps header-level invoice amount computation and stores reconciliation breakdown summary in invoice notes.
- Service refactor:
  - `app/Services/InvoiceService.php`
  - New methods:
    - `generateProformaForBooking(Booking $booking)`
    - `generateFinalForBooking(Booking $booking)`
    - `computeFinalAmountFromReconciliation(Booking $booking)`
  - Compatibility:
    - `generateForBooking()` now acts as backward-compatible wrapper to proforma generation.
- Invoice rules implemented:
  - Proforma generation requires voucher-ready items.
  - Final generation requires booking status `reconciliation`.
  - Final generation blocked when a paid final invoice already exists; follow-up must use adjustment/credit-note pattern.
  - Invoice paid protection for direct edit remains enforced via existing `isEditable()` flow.
- Final invoice formula source:
  - Used booking items total (`status = used`)
  - Plus approved/applied adjustments: `add_item`, `cancellation_fee`, `extra_charge`/`price_change`
  - Minus approved/applied adjustments: `discount`, `refund`
- Route and controller updates:
  - Added booking-level invoice actions in `routes/web.php`:
    - `POST /bookings/{booking}/invoices/proforma` (`bookings.invoices.proforma`)
    - `POST /bookings/{booking}/invoices/final` (`bookings.invoices.final`)
  - Added methods in `app/Http/Controllers/BookingController.php`:
    - `generateProformaInvoice()`
    - `generateFinalInvoice()`
  - Generating final invoice moves booking status from `reconciliation` to `invoiced`.
- UI updates:
  - `resources/views/modules/bookings/show.blade.php`:
    - Added actions `Generate Proforma` and `Generate Final Invoice`.
  - `resources/views/modules/invoices/index.blade.php` and `resources/views/modules/invoices/show.blade.php`:
    - Added clearer visual differentiation for invoice types (`proforma`, `final`, `credit_note`, others).
- Model updates:
  - `app/Models/Invoice.php`:
    - Added type options: `proforma`, `final`, `adjustment`, `credit_note` (while keeping legacy types).
- Updated files:
  - app/Services/InvoiceService.php
  - app/Http/Controllers/BookingController.php
  - app/Models/Invoice.php
  - routes/web.php
  - resources/views/modules/bookings/show.blade.php
  - resources/views/modules/invoices/index.blade.php
  - resources/views/modules/invoices/show.blade.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Verification:
  - `php -l app/Services/InvoiceService.php`
  - `php -l app/Http/Controllers/BookingController.php`
  - `php -l app/Models/Invoice.php`
  - `php -l resources/views/modules/invoices/index.blade.php`
  - `php -l resources/views/modules/invoices/show.blade.php`
  - `php -l resources/views/modules/bookings/show.blade.php`
  - `php artisan route:list | Select-String -Pattern "bookings.invoices.proforma|bookings.invoices.final"`
  - `php artisan test tests/Feature/Finance/PaymentServiceTest.php` (skipped on sqlite as expected by test guard)

## 2026-05-21 (Step 13 - UI/UX Workflow Polish)
- Scope: workflow visibility polish and action-oriented detail pages without major business-logic changes.
- Reusable components:
  - `resources/views/components/workflow-stepper.blade.php` used across modules as unified workflow progress component.
  - `resources/views/components/status-badge.blade.php` retained as reusable status visual.
- Workflow stepper added/polished on:
  - `resources/views/modules/inquiries/show.blade.php` (already present and kept)
  - `resources/views/modules/quotations/show.blade.php` (added canonical stepper block)
  - `resources/views/modules/bookings/show.blade.php` (added canonical stepper block)
  - `resources/views/modules/invoices/show.blade.php` (added canonical stepper block)
- Quotation detail improvements:
  - Added locked-stage warning banner for sent/customer-approved/booking-created/in-operation/completed/final states.
  - Existing quick action panel and revision history panel retained and aligned with stepper-first flow.
- Booking detail improvements:
  - Added locked warning banner for reconciliation/closed/cancelled stages.
  - Added quick action panel (reconciliation + proforma/final invoice generation shortcuts).
  - Added voucher status summary panel.
  - Added invoice summary panel.
  - Existing adjustment summary panel retained.
- Invoice detail improvements:
  - Added lifecycle stepper and locked warning banner.
  - Clarified post-paid behavior messaging (adjustment/credit note path).
- Index/filter polish:
  - `resources/views/modules/quotations/index.blade.php`:
    - added status filter selector using `statusFilterOptions`
    - fixed desktop empty-state rendering text
  - `resources/views/modules/bookings/index.blade.php`:
    - added status filter selector using `Booking::STATUS_OPTIONS`
- Updated files:
  - resources/views/modules/quotations/show.blade.php
  - resources/views/modules/bookings/show.blade.php
  - resources/views/modules/invoices/show.blade.php
  - resources/views/modules/quotations/index.blade.php
  - resources/views/modules/bookings/index.blade.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md
- Verification:
  - `php -l resources/views/modules/quotations/show.blade.php`
  - `php -l resources/views/modules/bookings/show.blade.php`
  - `php -l resources/views/modules/invoices/show.blade.php`
  - `php -l resources/views/modules/quotations/index.blade.php`
  - `php -l resources/views/modules/bookings/index.blade.php`
  - `php -l resources/views/components/workflow-stepper.blade.php`
  - `php -l resources/views/components/status-badge.blade.php`

## 2026-05-21 (Step 14 - Testing & QA Final)
- Scope: final QA guardrail verification for operational-commercial workflow and negative-path protection.
- New automated tests added:
  - `tests/Unit/Workflow/OperationalCommercialGuardrailsTest.php`
  - `tests/Unit/Services/BookingVoucherServiceGuardTest.php`
  - `tests/Unit/Services/InvoiceServiceReconciliationTest.php`
- Existing test suites re-run:
  - `tests/Unit/Workflow/QuotationWorkflowTest.php`
  - `tests/Unit/Workflow/QuotationLifecycleStep3Test.php`
  - `tests/Unit/Workflow/QuotationRevisionLockStep5Test.php`
  - `tests/Unit/Workflow/BookingWorkflowTest.php`
  - `tests/Unit/Workflow/InvoiceWorkflowTest.php`
  - `tests/Feature/Settlement/SettlementServiceTest.php` (environment skip on sqlite)
  - `tests/Feature/Finance/PaymentServiceTest.php` (environment skip on sqlite)
- Automated QA coverage highlights:
  - Draft quotation cannot directly become customer approved.
  - Booking transition eligibility aligns with customer-approved lifecycle path.
  - Voucher generation guard requires vendor confirmation.
  - Paid invoice is non-editable by direct edit flow.
  - Locked quotation statuses require revision path.
  - Final invoice reconciliation computation includes used items and approved/applied adjustments only.
- Manual QA checklist status:
  - Full end-to-end browser scenario (steps 1-19) is prepared and documented, but not fully executed in this headless CLI environment.
  - Recommended to execute on staging with seeded real-role users (Sales, Reservation, Finance, Manager).
- Test execution results:
  - Workflow suite: `26 passed (58 assertions)`.
  - Service suite additions: `2 passed (7 assertions)`.
  - Settlement integration suite: `5 skipped` (non-sqlite DB required).
  - Payment integration suite: `9 skipped` (non-sqlite DB required).
- Updated files:
  - tests/Unit/Workflow/OperationalCommercialGuardrailsTest.php
  - tests/Unit/Services/BookingVoucherServiceGuardTest.php
  - tests/Unit/Services/InvoiceServiceReconciliationTest.php
  - docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md
  - docs/technical/VOYEX_REFACTOR_CHANGELOG.md

### QA Summary
- Stable flow guards (automated): quotation lifecycle lock, booking eligibility path, voucher vendor-confirm gate, invoice paid lock, reconciliation amount composition.
- Remaining QA risk:
  - Full integration tests for settlement/payment remain unexecuted on sqlite (migration compatibility constraint).
  - Browser-level interaction regressions (UX/action wiring across roles) still require manual UAT pass.

## 2026-05-21 (Step 15 - UI Standardization Phase 1)
- Scope: UI standardization foundation for core operational index pages without changing business logic.
- New reusable Blade components:
  - `resources/views/components/module-status-tabs.blade.php`
  - `resources/views/components/module-empty-state.blade.php`
  - `resources/views/components/module-quick-actions.blade.php`
- Standardization applied to core modules:
  - `resources/views/modules/customers/index.blade.php`
  - `resources/views/modules/inquiries/index.blade.php`
  - `resources/views/modules/quotations/index.blade.php`
  - `resources/views/modules/bookings/index.blade.php`
  - `resources/views/modules/invoices/index.blade.php`
- Improvements delivered:
  - Consistent tabs for status/segment navigation on index pages.
  - Consistent empty-state card across desktop table and mobile card layouts.
  - Shared component structure ready for rollout to remaining modules (itineraries, vendors, service masters, user/role pages).
- Documentation updates:
  - `docs/blueprint/VOYEX_OPERATIONAL_REFACTOR_CHECKLIST.md`
  - `docs/technical/VOYEX_REFACTOR_CHANGELOG.md`
- No database changes.
- No controller/model/service logic changes.


## 2026-12-04 (Booking & Invoice Index Workflow Navigation)
- Added shared status tabs to Booking and Invoice index pages using the existing `module-status-tabs` component.
- Booking tabs group operational states into clear stages: needs confirmation, voucher preparation, ready to operate, in operation, reconciliation, invoiced, completed, and cancelled.
- Invoice tabs expose the full invoice lifecycle: draft, issued, partially paid, paid, overpaid, revised, void, and cancelled.
- Tab counts are calculated from the full filtered result set, independent of pagination.
- Booking summary metrics now use the full filtered dataset rather than only the current page.
- Duplicate status dropdowns were removed from the index filters; Booking stage tabs group related operational statuses into a simpler navigation.
- No database schema changes and no new modules.

## 2026-12-17 — Booking Extras Additional Charge Service Date

- Added a required Booking Day selector to Add Additional Charge, limited to the quotation/itinerary duration and dates resolved from the Booking travel date.
- Enforced day-range and date-resolution validation inside the locked Booking Extra service transaction; browser-supplied service dates are not accepted as authoritative.
- Persisted `day_number` and `service_date` in BookingAdjustment metadata and allowed eligible charge edits to update the assignment.
- Displayed the assigned day/date in responsive Booking Extras history, Booking Adjustment Detail, and invoice detail for the charges included in each Proforma, Adjustment, or Final Invoice. Legacy records remain readable without fabricated dates.
- Added all new UI phrases to English, Traditional Chinese, and Simplified Chinese dictionaries.
- Added `tests/Unit/BookingExtraServiceDayAssignmentTest.php` for date resolution, duration bounds, and missing travel-date validation.
- Verification: Date Format Guard passed. Laravel Tests workflow is still running; PHP lint, invoice/PDF rendering, and browser QA remain pending.

## 2026-12-23 — Inquiry First Response & Communication Log (Phase 1)

- Activated the existing `inquiry_communications` table and `InquiryCommunication` model through a permission-guarded outbound communication form on Inquiry Detail; no new schema or duplicate communication store was introduced.
- Reservation handlers, inquiry creators with update access, and authorized managers/directors can record an actual customer-facing message or call with channel, contact timestamp, and summary. Final inquiries remain read-only.
- Inquiry Detail shows communication history and calculates first-response SLA from `inquiries.created_at` with a 24-calendar-hour target. Only explicitly recorded outbound communication satisfies the SLA; assignment, internal notes, and opening the record do not.
- Inquiry Detail now loads the complete quotation history collection instead of limiting the panel to the latest quotation.
- Added synchronized English, Simplified Chinese, and Traditional Chinese phrases. Automated feature coverage is the next verification gate.
- No automatic Lost/Cancelled transition, quotation status change, or new database column was added.
- Verification: source-level review only. PHPUnit/MariaDB, PHP/Blade runtime checks, and browser QA remain pending; database tests were not run because explicit database-target permission has not been granted.

## 2026-12-23 — Inquiry First Response & Communication Log (Phase 1)

- Activated the existing `inquiry_communications` table and `InquiryCommunication` relation through a permission-guarded outbound communication form on Inquiry Detail; no new schema or duplicate communication store was introduced.
- Reservation handlers, inquiry creators with update access, and authorized managers/directors can record an actual customer-facing message or call with channel, contact timestamp, and summary. Final inquiries remain read-only.
- Inquiry Detail shows communication history and calculates first-response SLA from `inquiries.created_at` with a 24-calendar-hour target. Only explicitly recorded outbound communication satisfies the SLA; assignment, internal notes, and opening the record do not.
- Inquiry Detail now loads the complete quotation history collection instead of limiting the panel to the latest quotation.
- Added a focused feature test covering authorized logging, handler ownership, the 24-hour overdue boundary, and an on-time first response.
- No automatic Lost/Cancelled transition, quotation status change, or new database column was added.
- Verification: source-level review only. PHPUnit/MariaDB, PHP/Blade runtime checks, and browser QA remain pending; database tests were not run because explicit database-target permission has not been granted.


## 2026-12-28 — Finalization Audit Corrections

- Fixed the invalid Tailwind class `font-  semibold` in Quotation Revision History to `font-semibold`.
- Updated `InquiryCommunicationTest::test_customer_communication_required_markers_render_immediately_after_field_labels` to use whitespace-tolerant regular expressions. The previous assertion failed because valid Blade output contained line breaks/indentation between the label and control; the rendered required markers themselves were correctly positioned.
- CI evidence before correction: PHP syntax validation and Blade compilation passed; the shared PHPUnit suite reported 1 failure across 230 tests / 2,979 assertions; schema-isolated test loop completed successfully in the workflow log. Post-fix CI must be checked before release readiness.
- Clarified that Service Date determines the guest-use date, Validity Date is vendor contract price validity, and Quotation Deadline is Reservation performance-only. Direct server-side expiry guards and per-service vendor contract price validation remain explicit audit items, not assumed completed.
- No schema, production data, or deployment changes.


## 2026-12-28 — Unbooked Quotation Service Date Enforcement

- `QuotationWorkflowService::canTransition()` now blocks non-terminal status transitions when an unbooked quotation's Service Date is before the current application date. Lost, Cancelled and Rejected remain available for terminal closure.
- `BookingController::assertBookingEligibility()` independently rejects creation of a new Booking from a quotation whose Service Date has passed. Existing Booking records are returned before the guard and continue their operational/financial lifecycle.
- `QuotationActionResolver` limits expired unbooked quotation actions to View Summary. Quotation Edit and Update endpoints reject direct processing after Service Date.
- Added regression coverage to `QuotationWorkflowServicePhase5Test` for blocked sent/approved/revision transitions and permitted terminal closure.
- Vendor contract pricing by each service's Service Date remains unverified. Existing `ServiceRateHistory` is quotation/item history; it is not assumed to be a full vendor contract register. No schema was added.
- Verification: source changes committed; database-connected CI tests are pending. No production database command or deployment was run.


## 2026-12-28 — Expanded Service Date Guard Coverage

- `QuotationValidationController::isValidationLocked()` now prevents opening or mutating validation for an unbooked quotation after Service Date.
- `StoreBookingRequest` now validates the same date boundary as the controller's direct Booking generation path.
- Global discount and quotation item cancellation endpoints reject expired unbooked quotations.
- Existing Booking lifecycle is intentionally unaffected. Terminal Lost/Cancelled/Rejected outcomes remain available.
- Regression coverage exists for the central workflow transition guard; latest Laravel Tests and Date Format Guard runs are pending for the expanded implementation.


## 2026-12-28 — Manager-Controlled Quotation Deadline

- Added global permission `inquiries.set-deadline` and Manager/Director default grants; Administrator/Super Admin receive it via their full permission set.
- Added `InquiryPolicy::setDeadline`, a permission-protected `PATCH inquiries/{inquiry}/deadline` endpoint, and audit logging through the existing activity snapshot.
- Deadline updates are locked after a Quotation is linked. Reservation users cannot set or change the value; their regular Inquiry updates omit the field and preserve the stored deadline.
- Reused `inquiries.deadline`; no schema migration or database seed execution was performed.
- Added feature coverage for Manager update, Reservation denial, unchanged Inquiry status, and role-based action visibility.


## 2026-12-28 — Frontend Production Build CI Gate

- Added `npm ci` and `npm run build` to the Laravel Tests workflow so production Vite compilation is verified on pushes and pull requests to `main` alongside PHP syntax, Blade compilation, MariaDB PHPUnit and Date Format Guard.
- The build runs without connecting to or mutating the database.
- Verification of the newly added CI step is pending its first completed run.


## 2026-12-28 — Inquiry Deadline Access Correction

- Added `module.inquiries.read` to Manager and Director default permissions. The first feature test caught that module access alone did not authorize the Inquiry Detail `show` route.
- Kept Inquiry edit/delete ownership restrictions unchanged; deadline updates remain controlled by the dedicated `inquiries.set-deadline` permission and policy.


## 2026-12-28 — Quotation Deadline Measurement Logic

- Centralized active deadline work in `InquiryDeadlineReminder::pendingQuotationQuery()` and detect sent quotations via `last_sent_at`, `send_status`, with legacy status fallback.
- Draft quotations remain pending until sent; sent quotations leave the deadline watch.
- Deadline Watch includes overdue active inquiries; dashboard overdue KPI now shares the same query. H+N indicates days overdue.
- Reservation deadline email reminders now reuse the shared query and stop after Quotation send. No transaction status is mutated.
- Added `InquiryDeadlineReminderTest` for overdue, draft, and sent cases.


## 2026-12-28 — Manager Deadline KPI and Reminder Query Alignment

- Manager Dashboard overdue inquiry count now reuses the shared pending-quotation query, scoped to Manager/Marketing team ownership. Draft quotations remain overdue until actually sent.
- Reservation Dashboard overdue count and deadline watch use the same sent-state definition. The email reminder toggle controls email delivery only; it does not hide performance items from dashboards.
- Corrected the reminder command namespace import and aligned the feature test's multi-row insert fixture columns after CI exposed both issues. A fresh CI run is required.


## 2026-12-28 — Final Quotation Expiry Mutation Coverage

- Extended the Service Date guard to prevent restoring a soft-deleted unbooked quotation and prevent recording new quotation follow-ups after Service Date.
- Existing Booking records remain exempt. Customer response history can still be recorded for audit, but non-terminal approval/revision transitions remain blocked by the workflow service.
- Date Format Guard passed for the latest code commit; Laravel Tests are running.


## 2026-12-28 — Sent Quotation Price Snapshot Protection

- Added `Quotation::hasBeenSent()` to centralize sent-history detection.
- `QuotationValidationService` no longer synchronizes current master rates into a previously sent quotation. `QuotationValidationController` requires a new revision for revalidation after send.
- Any master-rate change on an unsent quotation resets validation flags and validator metadata.
- Added `QuotationSentPriceHistoryTest` for sent detection, master-rate sync suppression and validation lock behavior.
- Service Date-specific vendor contract source-of-truth remains an open release blocker.


## 2026-12-28 — Service Date / Vendor Validity Enforcement

- Added `Quotation::requiresVendorPriceRevalidation()` for missing Validity Date or `service_date > validity_date`.
- Follow-up automation now flags the condition immediately, even before the Validity Date has passed relative to today.
- Workflow transitions, BookingController and StoreBookingRequest block send/approval/Booking conversion while outside validity.
- Action resolver and Quotation Detail provide revalidation/revision guidance. Sent quotations are protected from automatic master-rate mutation and direct revalidation; a new revision is required.
- Added feature tests for missing validity, date boundary, send blocking and revalidation transition.
- Per-service vendor contract periods and service-date-specific rate source remain unresolved.


## 2026-12-28 — Sent Quotation Revalidation Revision Endpoint

- Added `POST quotations/{quotation}/revisions` and `QuotationController::createRevision()` using `QuotationRevisionService`.
- Action resolver now offers Create Revision for previously sent quotations requiring vendor-price revalidation; direct edit/validation and Booking conversion remain blocked.
- `QuotationRevisionService` accepts `force_revalidation` and resets validation state/validator metadata on all required copied items.
- The source quotation remains unchanged; revisions are blocked for existing Bookings and past Service Dates.
- Added regression coverage for forced validation reset and action resolution.


- Revision creation is allowed only from the current quotation revision. Historical/non-current revisions remain read-only with PDF preview and summary access.

- Revalidation detection also covers a Validity Date already earlier than today, including legacy quotations with no Service Date.

- Added `QuotationValidationService::invalidateItemsForVendorPriceRevalidation()` and wired it into validity automation and unsent Quotation updates. Required validated items are reset without changing their saved price values; sent source quotations remain untouched.

- Stabilized `InquiryDeadlineManagementTest` by explicitly setting `deadline = null` in the visibility fixture; `InquiryFactory` intentionally randomizes optional deadlines, so the UI label must not depend on factory randomness.

- The deadline access regression test now deliberately grants the dedicated permission to a Reservation role and verifies the role allowlist still denies the control; permission assignment alone cannot expand the authorized roles.


## 2026-12-28 — Hostinger production deployment hardening

- Added root `.htaccess` rules for Hostinger shared hosting so requests route through Laravel `public/` while dotfiles, Git metadata, source/runtime directories, Composer manifests, test files, and project documentation are denied.
- Added `HostingerRootHtaccessTest` to guard the required rewrite and source-protection rules.
- Updated GitHub Actions production deployment to run only after the complete CI test job succeeds on pushes to `main`.
- Hostinger native auto-deploy remains disabled; GitHub Actions uses a dedicated SSH key and verifies the pinned Hostinger ED25519 host-key fingerprint before connecting.
- Deployment reuses the existing domain-owned `.env` only if the current application root has none, preserves APP_KEY/database/mail credentials, and sets production-safe APP_ENV, APP_DEBUG, LOG_LEVEL, APP_TIMEZONE, and APP_URL values.
- Deployment is fail-closed for unexpected repository/branch, dirty working tree, missing credentials, incorrect existing CRM database identity, missing APP_KEY/DB_PASSWORD, or any changed database migration.
- Production deployment does not run migrations, seeders, resets, imports, or database password/key rotation.
- Added/updated `docs/technical/PRODUCTION_DEPLOYMENT_AUTOMATION.md` with the verified Hostinger setup and first-release checklist.
- Production deployment is not yet active until GitHub Actions secret `HOSTINGER_SSH_KEY` is configured and the deployment job is verified.
