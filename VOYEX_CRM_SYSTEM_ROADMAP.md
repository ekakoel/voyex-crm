## 2026-12-28 — Quotation Vendor Price Revalidation Revision Integrity

- [x] Keep vendor-price revalidation revisions on the existing Quotation row to preserve the required unique, non-null Inquiry relationship.
- [x] Persist immutable quotation/item commercial snapshots in quotation_revisions.metadata before changing active revision data.
- [x] Reconstruct historical revision attributes, item details, and validation progress from stored snapshots.
- [x] Reset the active revision's send_status and last_sent_at after recording the prior sent state, so the revised quotation can be validated and sent again.
- [x] Reset validation state for all required service items during vendor-price revalidation.
- [x] Add regression coverage for Inquiry uniqueness, stable quotation identity, preserved historical send state, item revalidation, and sequential revisions.
- [x] Add feature coverage for expired Service Date rejection through both direct Generate Booking and legacy booking form entry points.
- [ ] Verify the latest GitHub Actions PHPUnit and schema-isolated test results, then confirm Hostinger deployment result.

## 2026-12-23 — Booking Voucher Auto-Generation & Auto-Reissue

- [x] Generate vouchers automatically immediately after each service is booked (single, grouped, and hotel stay).
- [x] Automatically synchronize/reissue the voucher when a booked service's voucher source changes during Booking Edit.
- [x] Archive the previous voucher revision before updating the active voucher; retain revision numbering and activity history.
- [x] Synchronize provider contact data before voucher generation to prevent an immediately stale source hash.
- [x] Add regression coverage for automatic synchronization and operation ordering.
- [ ] Run focused PHPUnit test and Booking Edit browser QA after explicit approval for the test database operation.

## 2026-12-23 — Vite CSS Minifier Warning

- [x] Remove Tailwind's false utility candidate generated from the hotel room-name separator regex in Booking Detail and Booking Edit templates.
- [x] Preserve matching behavior for hyphen, colon, and pipe separators.
- [x] Add regression coverage for separator behavior and scanner-token absence.
- [ ] Confirm clean local `npm run build` and run focused PHPUnit test.

## 2026-12-23 — Booking Edit Voucher Reissue Return

- [x] Keep the user on Booking Edit after a successful voucher reissue.
- [x] Preserve existing voucher reissue lifecycle, authorization, revision numbering, activity logging, and success feedback.
- [x] No route, schema, or workflow status changes.
- [ ] Verify CI and perform browser QA for the reissue action.

## 2026-12-22 — Reservation Dashboard KPI Mobile Correction

- Corrected the nested icon positioning in Reservation Dashboard KPI cards. The generic compact KPI rules missed the icon because it is nested in the legacy flex row, leaving its absolute 80px positioning active on mobile.
- Added a page-scoped `.reservation-dashboard-kpi-grid`: 2 columns on mobile and tablet; 4 columns on desktop ≥1024px.
- Mobile icons are 28px and remain in normal grid flow. Value, label, and caption use distinct grid areas with safe wrapping. Desktop retains the original horizontal card composition and icon.
- Added regression coverage. No data, KPI calculations, permission, or workflow changes.
- Source-level implementation completed on `main`; PHPUnit, Vite build, and browser visual verification remain pending.

## 2026-12-22 — Mobile-Only Compact KPI Design

- Applied the compact two-column KPI tile redesign only to mobile viewports (≤767px), with one column below 360px.
- Restored the established KPI appearance and grid rules for tablet/desktop (≥768px); mobile styles must not alter desktop card dimensions, icon positioning, spacing, or grid columns.
- Kept the change presentation-only with no KPI data, calculations, permissions, routes, or workflow changes.

## 2026-12-22 — Global Dashboard KPI Layout Fix

- Corrected KPI icon/text collisions at the shared CSS source: `.app-card .icon-kpi` previously positioned an 80px icon absolutely over KPI content.
- Historical dashboard-only KPI contract superseded by the Global Compact KPI Design System below: compact icon/value top row, label/caption below, and two columns at all normal viewport widths (one column below 360px).
- Applied `.dashboard-kpi-grid` to Reservation Dashboard; other dashboard KPI views already use the shared grid class, including Director, Admin, Sales, Finance, Marketing, Manager, and Administrator KPI panels.
- Presentation-only: existing data, calculations, permission gates, routes, and workflows remain unchanged.
- Source-level implementation committed to `main`. Runtime build, Blade compilation, PHPUnit, and browser visual QA still require local execution.

## 2026-12-22 — Director Dashboard KPI Mobile Layout

- Refined the Director Dashboard KPI cards in `resources/views/director/dashboard.blade.php`: separated icon/eyebrow, label, value, and caption into shrink-safe regions with semantic card markup.
- Added scoped styles in `resources/css/app.css` to keep icons at a stable size, wrap long labels/captions, constrain KPI values (including currency output), and prevent content from overflowing card boundaries.
- Historical responsive KPI grid superseded by the Global Compact KPI Design System: two columns at normal widths, one below 360px.
- Preserved all existing KPI data sources, permission gates, calculations, labels, and dashboard workflows. No controller, route, model, migration, or JavaScript behavior changed.
- Verification: source-level markup/CSS update committed on `main`; runtime Blade compilation, Vite build, and browser QA remain pending.

## 2026-12-22 — Global Responsive UI Safety Baseline

- Audited the repository's documented responsive contract and existing global CSS. The project already defines mobile/tablet card variants, desktop tables, module grid breakpoints, and responsive action utilities.
- Added a global CSS safety layer in `resources/css/app.css`: shrink-safe grid/flex children, wrapping for long content, bounded media/form controls, contained table scrolling, responsive card/KPI column counts, mobile single-column layouts, and wrapping page actions.
- Preserved existing route, permission, validation, data, AJAX, and workflow behavior. No database schema, model, controller, service, route, or JavaScript workflow changes.
- Updated `docs/core/LAYOUT_GUIDE.md` with the viewport safety baseline and required device QA widths.
- This is a global hardening pass, not a claim that every individual page has been visually certified. Page-specific clipping and missing mobile/tablet card variants still require browser QA and targeted Blade fixes.
- Verification: source-level CSS and documentation update committed on `main`. Runtime asset build, PHP/Blade checks, PHPUnit, and real browser QA at mobile/tablet/desktop are not available in this GitHub-only execution context and remain pending local validation.

## 2026-12-18 — Booking Edit Workspace Refactor & Additional Charge Modals

- Refactored Booking Edit into a cleaner partial-driven page composition and removed commented audit markup.
- Decomposed the large Booking Services workspace: Booking Extra service rows/edit/cancel modals now live in `_booking-extra-service-rows.blade.php`, and its delegated JavaScript lives in `_services-workspace-scripts.blade.php`. The parent workspace now focuses on shared data preparation and quotation-service layout; business logic and action routes are unchanged.
- Added `tests/Unit/BookingEditBladeCompilationTest.php` to autoload the changed Booking Extras controller/service and compile the Booking Edit page plus its related partials through Laravel's Blade compiler.
- Removed unused eligible-quotation collection loading and serviceable eager-loading from `BookingController::edit`; the edit page only loads the booking's own quotation, service items, voucher/log data, finance relations, and the catalog categories it actually renders.
- BookingController::edit now eager-loads the polymorphic vendor/hotel relations for both quotation items and booking items. This prevents per-item serviceable-vendor lookups when `BookingVoucherService::computeSourceHash()` builds the voucher source map and when the service workspace renders.
- Unified Additional Services & Charges presentation: legacy `BookingAdditionalCharge` records remain visible, while Booking Extras additional charges are read from `BookingAdjustment` where `type=extra_charge` and `metadata.source=booking_extras`. No duplicate BookingItem or charge record is created.
- Moved Booking Extras charge Edit into the Additional Services & Charges table; added dedicated View Detail and Cancel modals. Finance & Reconciliation retains the generic adjustment overview/detail but no longer duplicates the charge edit action.
- Add/Edit/Cancel Additional Charge submit through JSON/AJAX. Successful responses re-render the workspace and totals in place; validation errors stay inside the active modal without losing entered values.
- The Additional Services & Charges table shows Day/date, description, quantity, unit amount, total, status, and icon-only View Detail/Edit/Cancel actions. It follows the responsive-data-shell standard with cards on mobile/tablet and the full table on desktop; services and charges share the global app-card-stack rhythm.
- Added `BookingExtraService::cancelAdditionalCharge()`: locks the Booking and Adjustment, verifies source/status, preserves cancellation reason/actor/timestamp in metadata, writes an activity log, and voids an editable generated draft invoice. It also checks `included_in_proforma_id`: locked/paid Proformas block direct edit/cancellation, while an editable Proforma is recalculated after a charge edit/cancellation. Charges tied to non-editable invoices or active payments cannot be changed directly.
- Added the authorized `bookings.extras.charges.cancel` endpoint. Existing quotation currency snapshot conversion, Booking Day/date validation, invoice/payment restrictions, and canonical IDR storage remain authoritative.
- No schema or migration change. GitHub Date Format Guard passed. `BookingEditBladeCompilationTest` passed within the MariaDB-backed run (128 tests / 423 assertions); the suite reports one unrelated failure in `Tests\Feature\Inquiries\InquiryIndexTest::test_index_shows_kpi_cards` (expected `Total Inquiries`, actual `inquiries`), reproduced on baseline commit `51de78e77d8cca3f6e50f6f7f35c24ea465a990b` before this Booking refactor. Local `php -l`/`php artisan view:cache` and responsive browser QA remain pending.

## 2026-12-18 — Extra Booking Description Normalization

- Booking Edit > Booking Services & Operations now detects the `(Extra Booking)` marker in a service description/name, removes that marker from the service name, and places it in the passenger segment.
- Extra Booking rows now follow the requested pattern: `Service Type: Service Name - Vendor/Hotel - Adult (Extra Booking)`, e.g. `Activity: ATV Single 250CC - Alasan Adventure - Adult (Extra Booking)`.
- The legacy raw description is suppressed for these rows so it cannot reintroduce the unformatted `ServiceName(Extra Booking)` text below the normalized description. Other service rows retain their Adult/Children counts and existing raw-description fallback.
- Verification: source-level review only; PHP lint, Blade compilation, PHPUnit/MariaDB and browser QA remain pending.

## 2026-12-18 — Booking Extras Return & Service Description Format

- After adding a scheduled/operational Booking Extra or an Additional Charge, the POST response now redirects back to the same Booking Edit page. The page reloads its current data and shows a success message; adjustment details remain accessible from Booking Finance without forcing navigation away from the edit workspace.
- Booking Services & Operations descriptions now use one consistent format for quotation-derived services and Booking Extras: `Service Type: Service Name - Vendor/Hotel - Adult: N / Children: N`.
- Service type is resolved from the linked service model/category. Hotel descriptions use the room name as the service name and the hotel name as provider. Adult/Children counts use the latest booking log when present, otherwise the quotation/booking passenger snapshot.
- No booking pricing, voucher, adjustment, invoice, or service lifecycle calculations were changed.
- Verification: source-level review only; PHP lint, Blade compilation, PHPUnit/MariaDB and browser QA remain pending.

## 2026-12-18 — Island Transfer Format Hint Translation Fix

- Fixed the Booking Extras Island Transfer format hint so the complete guidance `Vendor · Source – Destination · Transfer type` is rendered.
- The compound hint is kept as a literal UI string instead of passing through `ui_phrase()`; its suffix fallback previously resolved only the dictionary entry for `type`, causing the UI to display only “Type”.
- Other service-category hints and catalog behavior are unchanged.
- Verification: source-level review only; browser verification and runtime checks remain pending local project runtime.

## 2026-12-18 — Booking Extras Service Reference Search

- Replaced the native datalist with an in-modal searchable dropdown. Results render as accessible option buttons with service label, provider/location context, and quotation-currency reference price; the user can select a match without leaving Booking Edit.
- Search is debounced, aborts superseded requests, and queries the full typed phrase instead of only the first comma-separated token.
- BookingServiceCatalog search now matches category-specific service attributes: hotel/room/region, vendor and vendor location, island-transfer route/type, F&B meal period/service type, transport brand/model, and tourist-attraction location/destination. Results remain limited to 30 and use the existing active/date-aware catalog query.
- Reference labels are category-aware: Hotel · Room; Island Transfer Source · Destination · Type; F&B Menu · Meal Period; Transport Brand · Name. Provider and region/location remain secondary context in the dropdown.
- Added category-specific format guidance for manual entries: Hotel, Activity, Island Transfer, F&B, Transport, and Tourist Attraction.
- Existing catalog selection, quotation currency conversion, Booking Item creation and voucher workflow remain unchanged.
- Important remaining scope: a typed unmatched service still follows the existing manual Booking Extra path. Creating a new category master record and registering it in Item Validation Queue is not yet implemented by this change; it requires category-specific master-data creation and validation-queue support.
- Verification status: source-level review only. PHP lint, Blade compilation, PHPUnit/MariaDB, and browser interaction QA remain pending local runtime.

## 2026-12-18 — Booking Edit Finance Adjustment Detail Table

- Booking Edit > Finance & Reconciliation Actions now displays existing booking adjustments in a compact table when the viewer has `booking_adjustments.view` and at least one adjustment exists.
- Each row provides an icon-only eye action that opens the adjustment detail modal. The modal shows adjustment type/impact, quotation-currency amount, booking item, related/generated invoices, creator, description and reason.
- Removed the redundant View Adjustments navigation button from this workspace.
- The adjustment table is omitted when no adjustment records exist. The Finance & Reconciliation Actions card remains visible only when an adjustment is available to view or an existing invoice-generation action is currently eligible; this preserves Proforma/Final Invoice workflow actions without rendering an empty adjustment panel.
- Edit now eager-loads adjustment booking item, related invoice, payment, generated invoice and creator relations so modal content does not issue per-row queries.
- Adjustment detail table/modal uses the same presentation and fields as Booking Detail. Existing adjustment permissions, routes, financial calculations, currency snapshot and workflow behavior are unchanged.
- English, Traditional Chinese and Simplified Chinese translations added for the additional detail labels.
- Runtime PHP lint, Blade compilation, focused PHPUnit/MariaDB tests and browser QA remain pending local project runtime.

## 2026-12-18 — Booking Index Action-Required Row Highlight

- Booking index rows now carry a presentation flag derived from the canonical booking workflow status: every non-terminal status requires follow-up; Closed and Cancelled are terminal and do not require further workflow action.
- Desktop table rows and mobile booking cards use a subtle amber surface/border for Action Required. Terminal bookings retain the neutral surface.
- Added a compact legend so users can distinguish Action Required from No Action Required.
- The flag reuses the already-normalized status in the existing index row payload. No lifecycle snapshot, per-booking relationship load, additional database query, permission change, or workflow mutation was introduced.
- English, Traditional Chinese, and Simplified Chinese labels were added.
- Light/dark theme styling and existing desktop table/mobile card layouts are preserved.
- Runtime PHP/Blade checks, PHPUnit/MariaDB, and browser QA remain pending local project runtime.

## 2026-12-18 — Booking Index Action-Required Row Highlight

- Booking index rows now carry a presentation flag derived from the canonical booking workflow status: every non-terminal status requires follow-up; Closed and Cancelled are terminal and do not require further workflow action.
- Desktop table rows and mobile booking cards use a subtle amber surface/border for Action Required. Terminal bookings retain the neutral surface.
- Added a compact legend so users can distinguish Action Required from No Action Required.
- The flag reuses the already-normalized status in the existing index row payload. No lifecycle snapshot, per-booking relationship load, additional database query, permission change, or workflow mutation was introduced.
- English, Traditional Chinese, and Simplified Chinese labels were added.
- Light/dark theme styling and existing desktop table/mobile card layouts are preserved.
- Runtime PHP/Blade checks, PHPUnit/MariaDB, and browser QA remain pending local project runtime.

## 2026-12-18 — Reservation Dashboard Actionable Notifications

- Replaced the combined “Attention needed” summary sentence with separate notification cards for overdue inquiries and bookings pending closure.
- Overdue Inquiries means assigned active inquiries whose quotation deadline has passed and which do not yet have a sent quotation; an unsent draft remains pending.
- Bookings Pending Closure means assigned bookings whose travel date has passed and whose status is neither closed nor cancelled; the card directs the user to review booking status, outstanding settlement, and closure requirements.
- Each card is shown only when its own count is greater than zero. Booking notification visibility continues to require booking access; inquiry notification visibility continues to require inquiry access.
- Added English, Traditional Chinese, and Simplified Chinese phrases. No count query, workflow rule, permission, route, or database behavior was changed.
- Responsive one/two-column layout and dark-mode styling are retained.

## 2026-12-17 — Invoice Detail Payment Detail Modal

- Payment History Detail actions in Invoice Detail open a modal for the selected payment rather than navigating to another page.
- Extracted a shared payment information card used in both the modal and standalone Payment Detail page, removing duplicated information/proof markup.
- The standalone page remains because the Payments index and create/refund workflows still use its route; Invoice Impact, Booking Services, refund and lifecycle actions are retained.
- No route or schema changes.
- Source-level verification only; Blade compilation, MariaDB feature tests, and browser QA remain pending.

## 2026-12-17 — Invoice Detail Record Payment Modal

- Moved the Invoice Detail Record Payment form into a modal triggered from the page header; the form is no longer part of the page's visible content flow.
- Modal preserves existing invoice-scoped payment submission, authorization/eligibility rules, quotation currency snapshot, proof upload, pending status, and validation recovery.
- The standalone Payments > Record Payment page remains because it is used by the Payments index and Quotation workflow links. It is active functionality and is not removed.
- No migration or new route was required.
- Source-level verification only; PHP/Blade compilation, MariaDB feature tests, and browser QA remain pending local runtime validation.

## 2026-12-17 — Invoice Detail Payment Record Visibility

- Improved Invoice Detail > Payment History to show all payment records linked to the invoice, including their type, date, method, reference number, notes, optional rejection reason, amount and current status.
- Desktop uses the shared data-table pattern; mobile/tablet use responsive cards for readable details without forcing horizontal scrolling.
- Payment amounts continue to resolve from canonical `amount_idr` with the established legacy fallback and display through the linked quotation currency snapshot.
- Existing Payment Detail navigation and payment lifecycle behavior are unchanged. No migration or new endpoint was added.
- Removed unused creator/confirmer/rejector eager loading from the Invoice Detail request.
- Source-level review completed; PHP lint, PHPUnit/MariaDB tests and browser QA still require local runtime validation.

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

Latest implementation note (2026-12-17 — Booking Workflow Guards, Action Visibility & UI Cleanup):
- Kept `closed` as the only full final Booking state and `cancelled` as terminal/immutable; invoice issue/payment status no longer independently locks Booking editing.
- Enforced policy/service guards for voucher mutations, reconciliation mutations, and settlement mutations. Main Booking updates/deletes, proforma/final invoice generation, voucher operations, and settlement closure serialize on the Booking row. The Booking update transaction rechecks operational history before syncing quotation items. Voucher PDF preview remains read-only.
- Proforma generation is blocked after reconciliation begins; Final Invoice generation requires reconciliation status (`reconciliation` or an existing `invoiced` draft refresh). Both actions are hidden outside their valid workflow stages.
- Booking detail is read-only and now offers only Preview Voucher PDF per service. Removed the duplicate View Voucher modal, unused next-action partial, send/generate/manage controls, unused voucher presentation data, and unnecessary show-page source-update calculation.
- Centralized invoice listing on Booking detail with links to invoice detail; payment recording remains in the invoice finance workflow. Removed the duplicate invoice list from edit action panels and kept Booking detail read-only.
- Action buttons now follow permissions, Booking status, payment readiness, and fresh settlement blockers. Close Booking is centralized on Settlement Review rather than duplicated in Booking edit. Standardized Booking action cards and Settlement page header/body/footer regions, dark theme, and accessible header icons. Used/Not Used service rows now expose no mutation actions, cancelled-voucher send controls are hidden, and Booking Extra edit/cancel actions follow their separate eligibility rules.
- Added unit coverage in `tests/Unit/BookingFinalLockTest.php`. CI verification: Date Format Guard passed; all 3 BookingFinalLockTest cases passed. The full Laravel suite reported 127 passed / 96 failed. Failures include missing test-schema objects (`quotations`, `activity_logs`, `quotation_items.is_validated`), foreign-key teardown errors, and unit-test container errors (`Target class [config] does not exist`). These failures block a clean suite result and require test-environment/schema repair; browser QA remains pending.

Latest implementation note (2026-12-17 — Booking Edit Lock Based on Closed Status):
- Booking edit/delete and policy-authorized mutation are locked when Booking status is `closed`; `cancelled` remains immutable as a terminal state.
- Removed Final Invoice status as an independent full Booking lock. Issuing or paying a Final Invoice no longer makes the entire Booking read-only before the explicit close action.
- Settlement validation and the close workflow remain unchanged. Documentation synchronized in Project Knowledge Base and technical changelog.
- Source-level review only; automated tests and browser QA were not run in this remote repository session.

Latest implementation note (2026-12-17 — Booking Item Voucher PDF Service Name Visibility):
- Updated each Booking Item Voucher PDF to show a distinct, prominent Service Name immediately beneath “Please provide bearer of this voucher with services as below:”.
- Service names resolve from the related serviceable record; hotel vouchers use the hotel name. Booking Item description is the fallback for non-serviceable extras.
- Provider/package booking text is shown separately as Service Details when it differs; hotel room and guest details remain visible.
- Added English, Traditional Chinese, and Simplified Chinese translations. No database or voucher lifecycle changes.
- Source-level review only; PHP lint, PDF rendering, and browser QA were not run in this remote repository session.

Latest implementation note (2026-12-14 — Booking Extras & Post-Booking Adjustments):
- Added Booking Extras from Edit Booking for post-booking operational services and non-operational charges.
- Operational extras reuse Booking Items and Booking Item Booking Logs; provider details and confirmation number are required, and the existing voucher lifecycle is used. Past-date services require explicit confirmation that the service was provided and are recorded as used/completed.
- Added cancellation for unused operational extras. Item/voucher history is retained; past-date cancellation requires confirmation that the service was not provided.
- Booking Extras remain accessible during `reconciliation` only for past-dated services explicitly confirmed as already provided; `closed` and `cancelled` bookings remain immutable. Repeated cancellation and cancellation of used items/vouchers are blocked server-side.
- Non-operational charges create BookingAdjustment drafts and use the existing submit/approve/apply workflow. Approved adjustments flow into the booking Proforma before the first invoice is issued, including when the Proforma has not yet been generated; changes applied after invoice issuance create adjustment or credit-note invoices without modifying issued invoices.
- Currency input follows the linked quotation snapshot and is normalized to canonical IDR. Original quotation and quotation-derived Additional Services & Charges remain unchanged.
- When multiple invoices exist, new post-booking extras prefer the latest issued primary Proforma/Final invoice; cancellation credits for original quotation-derived items only link to a primary Proforma/Final invoice, never an unrelated adjustment invoice.
- The responsive extras history shows vendor, confirmation number, amount, status, and voucher preview. New reconciliation/cancellation validation messages are translated in all three supported UI dictionaries.
- Reused existing database tables; no migration or new table was added. Added English, Traditional Chinese, and Simplified Chinese UI phrases.
- Source-level review only. PHP lint, MariaDB feature tests, and browser QA were not run in the remote repository session.

Latest implementation note (2026-12-14 — Invoice Service Schedule Detail & Currency):
- Invoice Detail > Service Schedule now presents service name/description, day, service date, vendor, quantity, unit price, and total.
- Booking Item unit price and total are rendered with the shared transaction-money component using the linked quotation currency snapshot; canonical IDR persistence and the IDR-only display rule are preserved.
- Invoice show eager-loads serviceable and vendor relations to avoid N+1 reads. Existing invoice totals, Additional Services & Charges, payment history, invoice lifecycle, and permissions are unchanged.
- Responsive presentation uses cards on mobile/tablet and a table on desktop. Cancelled and not-used items remain excluded.
- Source-level review only; automated tests and browser QA were not run in the remote repository session.

### 2026-12-11 — Additional Services & Charges as Display-Only Billable Items
- Edit Booking and Booking Detail show Additional Services & Charges as a read-only list with Description, Qty, Amount, and Total plus an aggregate total.
- Removed Include/Exclude/Pending status controls, update route/controller action, and Manage Charges link.
- Proforma and Final Invoice calculations now include every recorded additional charge, regardless of legacy status value.
- Invoice detail lists all additional charges without status metadata.
- Legacy status column/data remain in the database for compatibility; no additional-charge row becomes an operational Booking Item, voucher, or dispatch task.
- Currency display and invoice amounts continue to use the linked quotation snapshot and canonical IDR storage.

### 2026-12-11
Latest implementation note (2026-12-11 — Single Voucher Preview Action on Edit Booking):
- Removed the duplicate View Voucher action, its HTML modal, and its page-specific Alpine state/data payload from Edit Booking.
- Preview Voucher PDF remains the only voucher-viewing action, using the established PDF voucher template as the single presentation source.
- No database or voucher-generation behavior changed. Source-level review only; PHPUnit and browser QA were not run.

# CRM BALI KAMI -- SYSTEM ROADMAP

Latest implementation note (2026-12-11 — Hotel Booking Grouping by Exact Room):
- Edit Booking > Booking Services & Operations now groups hotel nights only when both `hotels_id` and `HotelRoom` `serviceable_id` match.
- Different rooms at the same hotel receive separate booking actions/modals and separate Hotel Confirmation Number submissions.
- `BookingController::bookHotelStay()` applies the same hotel + room filter server-side and records `hotel_room_id` in the operation activity metadata.
- Updated the booking manual and mandatory project rules/knowledge base. Existing booking item/log/voucher history is not rewritten retroactively.
- Source review completed; PHPUnit and browser QA were not run for this remote source update.


Version: 1.5  
Last Updated: 2026-12-11

Latest implementation note (2026-12-11 — Transaction Currency Display Contract):
- Added `docs/technical/TRANSACTION_CURRENCY_DISPLAY_STANDARD.md` as the mandatory specification for quotation snapshot display, canonical IDR conversion, shared transaction-money component usage, precision, symbol spacing, percentage handling, and regression QA.
- Dual-currency display contract: quotation currency on line one and equivalent IDR on line two; symbol and amount separated by exactly one space (examples: `$ 100` / `Rp 1.880.000`, `¥ 100` / `Rp 280.000`, `NT$ 100` / `Rp 60.000`).
- Quotation detail coverage explicitly includes Contract Rate, fixed Markup, Unit Price, Total, Sub Total, fixed Discount, and Final Amount. Percentage markup/discount remain percentages.
- Synchronized this contract into `PROJECT_GUIDELINES.md`, `PROJECT_KNOWLEDGE_BASE.md`, and `docs/blueprint/VOYEX_I18N_CURRENCY_UI_STANDARD.md`.
- Documentation-only update; browser rendering and runtime behavior are not certified by this documentation commit.

Latest implementation note (2026-12-11 — Quotation Index & Detail Currency Alignment):
- Quotation index mobile cards and desktop tables now render Final Amount through the shared `x-ui.transaction-money` component, covering every tab including Passed and Final.
- Removed duplicate quotation-currency conversion/formatting and preformatted amount labels from `QuotationController::buildQuotationIndexRows()`; the shared component is now the single display formatter.
- Quotation detail continues to use the same shared component for item and summary amounts; the redundant exchange-rate context is hidden for IDR quotations.
- IDR quotation amounts therefore render only `Rp` on list and detail pages; non-IDR quotations retain quotation currency first and canonical IDR second.
- Browser QA and PHP runtime verification were not performed in this remote source update.

Latest implementation note (2026-12-11 — IDR Quotation Display):
- Updated shared `x-ui.transaction-money`: when quotation `currency_code` is IDR, it renders exactly one IDR amount with the `Rp` symbol, regardless of `dual=true`; non-IDR quotations retain quotation-currency + IDR dual display.
- Updated mandatory transaction currency documentation, Project Guidelines, and Project Knowledge Base to enforce this rule.
- Runtime/browser verification remains pending.

Latest implementation note (2026-12-10):
- Quotation Validation now recalculates and persists quotation subtotal/final amount after validator rate/quantity changes and after automatic master-rate synchronization; detail, dashboard, export, and PDF therefore read consistent totals.
- Quotation Final Amount currency badge is now included in dynamic badge synchronization, so the symbol follows currency/rate changes rather than remaining on the previous selection.
- Existing quotation rows continue to hydrate from canonical IDR into display currency through the existing client-side flow exactly once; the Final Amount initial value is rendered from the quotation snapshot.
- Fixed global discount values submitted through the quotation endpoint are converted from quotation display currency to canonical IDR before persistence; percentage discounts are not converted.
- Booking Edit hidden item-price payloads now remain canonical IDR end-to-end. BookingController no longer applies the quotation rate a second time, including when the booking's quotation selection changes.
- Payment invoice-balance recalculation now uses amount_idr when present and converts legacy payment amounts using their saved currency/rate, with the linked quotation rate only as a fallback. Invoice payment history uses the same legacy normalization; Payment Detail invoice totals always use the quotation snapshot.
- Currency formatting precision is centralized through App\Support\Currency::decimalPlaces() and currencies.decimal_places across shared money components, quotation/PDF/dashboard labels, invoice, payment, adjustment, and reconciliation views.
- Booking detail, reconciliation, settlement, adjustment detail, and payment detail now expose the inherited quotation currency and exchange-rate snapshot alongside amounts.
- Aggregate revenue cards/charts across Admin, Sales, Marketing, Finance, Director, and Reservation dashboards explicitly render canonical IDR; Finance Dashboard recent invoice rows render each invoice using its linked quotation currency snapshot.
- Currency audit covers quotation create/edit/detail/validation/PDF/index/export, booking create/edit/detail/reconciliation/workspace, adjustment, invoice, payment, settlement, and quotation-linked dashboard/itinerary displays. Browser QA and full MariaDB suite remain required before closing the audit.
- Verification on 2026-12-10: QuotationCurrencySummaryTest PASS and Date Format Guard PASS. Laravel suite reports 121 passed / 74 failed because `voyex_crm_testing` is missing base tables such as `users` and `activity_logs`; PaymentService integration coverage is blocked by that environment. Browser QA remains outstanding.
- Quotation totals now use persisted `quotation_items.unit_price` as the transaction source of truth (canonical IDR per unit), rather than recalculating from `contract_rate + markup`; this keeps the quotation summary, index amount, detail, and PDF consistent with the saved item prices.
- Existing rate-based quotation rows now hydrate fixed item discounts from canonical IDR into quotation display currency and preserve them on submit; percentage discounts remain unchanged.
- Changing quotation currency or exchange rate now converts fixed item discounts with the other monetary inputs while leaving percentage discounts unchanged; the server-rendered Final Amount field also converts its initial canonical IDR value using the selected quotation rate.
- Added a regression test for quotation summary calculations when saved unit price differs from master contract-rate/markup metadata.
- Booking service item `Rate` now uses the shared `x-money-input` component and displays the selected quotation's currency badge in both existing and dynamically generated rows; the `Total` badge stays synchronized with the same quotation snapshot.
- Invoice detail payment rows now render canonical `amount_idr` (with a legacy exchange-rate fallback) using the linked quotation's currency code, symbol, and saved exchange rate.

Latest implementation note (2026-06-29):
- Quotation PDF preview/download now follows the active user language, translates system and enum/display labels via `ui_phrase()`, and uses registered bundled CJK fonts so Chinese PDF labels render correctly instead of square placeholder glyphs.
- Quotation detail Workflow Visibility now follows downstream module gates: booking/operation status follows `bookings`, and invoice/payment status plus related workflow messaging follows `invoices`.
- Itinerary detail PDF preview/download now follows the active user language, translates system and enum/display labels via `ui_phrase()`, and uses bundled CJK fonts so Chinese PDF labels render correctly instead of square placeholder glyphs.

Latest implementation note (2026-06-25):
- Item Validation Queue is now a controllable module (`item_validation_queue`) in Module Control Center.
- The queue now lists all unvalidated manual service items from itinerary create/edit quick-add flows and also enqueues newly auto-created Vendors/Providers.
- Updating a queued Activity, F&B, Tourist Attraction, or Vendor/Provider now auto-resolves its pending queue log so the item disappears from Item Validation Queue.
- Manual queue browser notifications are deduped and suppressed while users are already on the Item Validation Queue page.
- Queue routes remain guarded by `itineraries.manual_item_queue.view` / `itineraries.manual_item_queue.validate` action permissions while module availability is controlled independently from Itineraries.

Legend:  
- DONE = Implemented  
- PARTIAL = Basic/limited, needs improvement  
- TODO = Not implemented  
- FUTURE = Planned for later phase  

----------------------------------------------------------------------------------------------------

# PHASE 1 -- CORE CRM FOUNDATION

## Authentication & Access Control

Feature | Status | Notes
--- | --- | ---
Login / Logout | DONE | Laravel auth + Breeze
Role Management | DONE | CRUD role, clone, template role, cache refresh
Permission Matrix | DONE | Per-module Access + CRUD, role template, counters, auto-sync
Access Matrix | DONE | Super Admin access matrix screen
Module Toggle (Service Manager) | DONE | Module enable/disable control
CRUD Permission Enforcement | DONE | `module.permission:{moduleKey}` middleware
Friendly 403 Page | DONE | User-friendly 403 with actions
User Activity Log | PARTIAL | Activity log UI exists, full audit trail not yet
Current User Alias | DONE | Created/Assigned/Updated user fields render current viewer as `You`

## Customer & Inquiry

Feature | Status | Notes
--- | --- | ---
Customer CRUD | DONE | Includes import; Customers/Agents index is the official module index UI baseline
Agent (B2B) | PARTIAL | Supported in data model, UX still basic
Inquiry Creation | DONE | Includes inquiry number auto-format
Inquiry Assignment | DONE | Assign to Manager/Marketing
Inquiry Status Tracking | DONE | Unified statuses + Final lock
Inquiry Deactivate/Activate | DONE | Soft delete on inquiries, toggle status in index
Inquiry Form Refactor | DONE | Create/edit now share centralized validation + assignment sync and lighter selector payloads
Follow-up Reminder | PARTIAL | Top navigation deadline reminder follows inquiry priority window before quotation exists
Inquiry History Log | PARTIAL | Communications & follow-ups exist

----------------------------------------------------------------------------------------------------

# PHASE 2 -- ITINERARY & SERVICE ENGINE

## Master Data Services

Feature | Status | Notes
--- | --- | ---
Destinations CRUD | DONE | Destination master + province seeder
Vendors CRUD | DONE | Google Maps autofill, multi-type vendor capabilities, type-aware KPI/filter support
Activities CRUD | DONE | Standardized activity types
Food & Beverage CRUD | DONE | Standard forms with canonical Breakfast/Lunch/Tea Time/Dinner meal periods
Accommodations CRUD | DONE | Standard forms
Hotels CRUD | PARTIAL | Admin CRUD + base UI, pricing/promos input added
Airports CRUD | DONE | Simplified fields
Transports CRUD | DONE | Standard forms
Tourist Attractions CRUD | DONE | Standard forms
Soft Delete / Deactivate Toggle | DONE | Master data modules use soft delete + activate toggle
Location Autofill | DONE | Shared resolver for modules
Seasonal Pricing | TODO | Not implemented
Contract Rate Logic | DONE | Quotation validation + source master sync implemented

## Itinerary Builder

Feature | Status | Notes
--- | --- | ---
Multi-day Structure | DONE | Day-based planner
Day Mapping | DONE | Start/End points
Accommodation Planning | DONE | Day/night planning
Destination Filtering | DONE | Filtered options by destination
PDF Generation | DONE | Itinerary PDF route
Drag & Drop Builder | TODO | Not implemented
Auto Price Calculation | TODO | Not implemented
Itinerary Template | TODO | Not implemented
Versioning | TODO | Not implemented
Itinerary Index Item List Popup | DONE | F&B meal badges, exact highlighted-item badge matching, and triangle row markers aligned across desktop/mobile
Itinerary Review Highlight Preview | DONE | Create/edit wizard review tab now shows the active main-experience row with a Highlighted badge
Itinerary Form Quotation-Neutral UI | DONE | Create/edit itinerary pages no longer show quotation revision notice copy that implies single-quotation ownership
Itinerary Transfer Region Filter | DONE | Day Planner inter-island transfer select now shows all active items for All Regions and filters reliably by row region fallback
Itinerary F&B Tea Time Slot | DONE | Create/edit itinerary F&B rows resolve Breakfast/Lunch/Tea Time/Dinner automatically from Start Time, pass the slot to F&B suggestions, and show the active slot badge on matching items
Index Activation Role Guard | DONE | Activate/deactivate index actions and toggle endpoints are now restricted to Super Admin and Administrator
Vendor Index Blade Stabilization | DONE | Vendor list desktop/mobile now share one precomputed row presentation layer for safer rendering and lighter template logic
Vendor Multi-Type Classification | DONE | Vendors can now be tagged with multiple capabilities (`Transportation`, `Island Transfer`, `F&B`, `Activities`) and index KPI/filter logic reads the multi-type list

----------------------------------------------------------------------------------------------------

# PHASE 3 -- QUOTATION SYSTEM

Feature | Status | Notes
--- | --- | ---
Create Quotation | DONE | Full CRUD
Itinerary Reuse Safe Reference Sync | DONE | Reused itinerary no longer breaks quotation save; primary itinerary inquiry reference is preserved when another quotation uses the same itinerary
Inquiry ↔ Quotation Relationship | DONE | One-to-one enforced by form availability, server validation, and unique `quotations.inquiry_id`
Auto Number Generator | DONE | Quotation number
Price Calculation | DONE | Final amount calc
Discount Workflow | DONE | Discount + approval guard
Approval Workflow | DONE | Approve/Reject/Pending
Quotation Template | REMOVED | Legacy template table removed from current architecture
PDF Generator | DONE | PDF export with customer-safe F&B menu highlights in service descriptions
CSV Export | DONE | CSV export
Versioning | TODO | Not implemented
Margin Calculation | TODO | Not implemented

----------------------------------------------------------------------------------------------------

# PHASE 4 -- BOOKING MANAGEMENT

Feature | Status | Notes
--- | --- | ---
Convert Quotation → Booking | DONE | Booking creation flow
Booking Status Workflow | DONE | Status + Final lock
CSV Export | DONE | Export from bookings
Participant Management | TODO | Not implemented
Document Upload | TODO | Not implemented
Operational Checklist | TODO | Not implemented
Vendor Confirmation Tracking | REPLACED | Vendor contact and confirmation details are recorded during service booking; no separate confirmation workflow.

----------------------------------------------------------------------------------------------------

# PHASE 5 -- INVOICE & FINANCIAL ENGINE

Feature | Status | Notes
--- | --- | ---
Generate Invoice | DONE | Invoice service + UI
Invoice Number | DONE | Auto numbering
Invoice Status Workflow | DONE | Status + Final lock
Payment Tracking | PARTIAL | Basic status + paid_at
Expense Input | TODO | Not implemented
Profit per Booking | TODO | Not implemented
Commission Calculation | TODO | Not implemented
Financial Reports | TODO | Not implemented

----------------------------------------------------------------------------------------------------

# PHASE 6 -- REPORTING & ANALYTICS

Feature | Status | Notes
--- | --- | ---
Role Dashboards | DONE | Separate dashboard per role (except Super Admin)
Reservation Dashboard | DONE | Focused KPI, funnel, deadline watch, quotation workbench, and upcoming trip views for assigned Reservation work
Revenue Dashboard | PARTIAL | KPI only, no advanced analytics
Conversion Rate | PARTIAL | Basic KPI on Manager/Director
Booking Trend | TODO | Not implemented
Sales per Agent | TODO | Not implemented
Customer Acquisition | TODO | Not implemented
Vendor Performance | TODO | Not implemented
Custom Report Builder | TODO | Not implemented

----------------------------------------------------------------------------------------------------

# PHASE 7 -- SAAS & SCALABILITY

Feature | Status | Notes
--- | --- | ---
Multi-Tenant Architecture | FUTURE | Planned
Subscription Management | FUTURE | Planned
Manual Activation Mode | FUTURE | Planned
Usage Limitation | FUTURE | Planned
Tenant Isolation | FUTURE | Planned
Central Super Admin Panel | FUTURE | Planned

----------------------------------------------------------------------------------------------------

# PHASE 8 -- AUTOMATION & INTEGRATION

Feature | Status | Notes
--- | --- | ---
Email Integration | TODO | Not implemented
WhatsApp Integration | TODO | Not implemented
Payment Gateway | FUTURE | Planned
Google Calendar Sync | FUTURE | Planned
SMS Notification | FUTURE | Planned
Auto Reminder Engine | TODO | Not implemented

----------------------------------------------------------------------------------------------------

# CRITICAL PRIORITY (NEXT)

1. Approval Workflow (Quotation) — DONE (basic), enhance matrix + audit
2. Margin & Profit Calculation — TODO
3. Structured Itinerary Engine — DONE (basic), needs pricing + templates
4. Expense → Profit Linking — TODO
5. Audit Trail System — PARTIAL (activity logs only)
6. Participant Management — TODO
7. Auto Reminder Engine — TODO

----------------------------------------------------------------------------------------------------

# MANDATORY CHANGE LOG & DOCUMENTATION POLICY (REQUIRED)

Kebijakan ini wajib untuk setiap update code (penambahan, perubahan, pengurangan) di project CRM BALI KAMI.

1. Setiap perubahan code WAJIB dicatat di bagian `# CHANGELOG (LATEST)` pada file ini.
2. Setiap perubahan code WAJIB memperbarui minimal 1 file dokumentasi `.md` yang paling relevan dengan scope perubahan.
3. Jika perubahan berdampak lintas modul, WAJIB update juga:
   - `PROJECT_KNOWLEDGE_BASE.md` (ringkasan source of truth),
   - dan dokumen modul/fitur terkait (contoh: itinerary map, flow create/edit, dsb).
4. Pull/merge dianggap belum selesai jika:
   - perubahan code ada tetapi changelog roadmap belum diupdate, atau
   - tidak ada update dokumentasi teknis yang relevan.
5. Catatan changelog minimal harus memuat:
   - tanggal,
   - area/module yang diubah,
   - ringkasan perubahan,
   - dampak perilaku sistem,
   - catatan QA singkat (jika ada).

----------------------------------------------------------------------------------------------------

# CHANGELOG (LATEST)

- 2026-12-23 — Quotation Status Summary Revision Count
  - Fixed the Quotation Detail right-sidebar `Revision` metric to show the current revision number, not the pending customer revision-response count.
  - The displayed value uses the persisted quotation revision number reconciled with the highest revision number in the already-built Revision History collection; Revision 3 therefore displays `3`.
  - Pending customer revision responses remain separately used by the workflow state/blocking logic. No workflow transition, database schema, or revision-history data was changed.


- 2026-12-23 — Revised Quotation Send Action
  - Added `Send Revised Quotation` on Quotation Detail for revised quotations that are fully validated and `ready_to_send` (`revision_number > 1` or `revision_of_id` is present).
  - Reuses the existing `quotations.mark-sent` endpoint and `QuotationWorkflowService`; no new route, status, schema, permission, email transport, or parallel workflow.
  - Existing handler permission, validation completeness, pending customer response guard, send logs/timestamps/count, and follow-up initialization remain authoritative.
  - Initial quotations retain `Mark as Sent`; under-revision, pending revalidation, closed, and already-sent states do not expose the revised-send action.
  - Added resolver regression coverage and `en`, `zh_Hant`, `zh_Hans` translations.
  - Verification pending local PHPUnit/MariaDB, PHP/Blade checks, GitHub Actions result, and browser QA. No production DB operation or deployment.


- 2026-12-18
  - Refactored Booking Edit charge management into Additional Services & Charges with in-page Add/Edit/View Detail/Cancel modals and AJAX table/total refresh.
  - Consolidated Booking Extras charges from BookingAdjustment metadata.source=booking_extras while preserving legacy BookingAdditionalCharge rows; no duplicate records.
  - Added transactional cancellation audit metadata and generated-draft-invoice voiding; blocks cancellation when invoice/payment state is locked.
  - Removed unused eligible quotation eager-loading and commented audit markup from Booking Edit.
  - Source review only; runtime PHP/Blade, PHPUnit/MariaDB and responsive browser QA remain pending.

- 2026-12-11
  - Removed the per-service Manage Operations feature from Edit Booking, including its modal, dispatch/issue workspace, and obsolete action controls/columns.
  - Removed dispatch update and operation issue routes/controller methods, issue controller/model/relation, related eager loading, and dispatch/driver/guide/issue permissions.
  - Kept booking lifecycle transitions, voucher readiness, automatic due-service completion, invoices, reconciliation, adjustments, and settlement intact.
  - Kept legacy issue table and dispatch-related columns in the database to preserve historical records; active application code no longer uses issue tracking. Internal dispatch status remains only for automatic service completion.
  - Updated the in-app manual, project knowledge base, and technical changelog.
  - QA: source-level reference audit completed; Date Format Guard passed; GitHub Laravel Tests failed during the PHPUnit/MariaDB step (job summary exposes no failure detail); browser QA not run.


- 2026-06-25
  - Filter halaman index Vendors / Providers distandarisasi ulang: filter aktif kini hanya `q`, `service_type`, `status`, dan `per_page`.
  - Input `Vendor Type` dihapus karena sudah diwakili oleh `Service Type` untuk kebutuhan filtering operasional.
  - Backend `VendorController@index` tidak lagi menerima/memproses query `type`; vendor type tetap ditampilkan sebagai metadata baris dari data multi-type vendor.
  - Wrapper AJAX filter Vendors sekarang mencakup KPI cards sehingga summary ikut refresh ketika filter berubah.

- 2026-06-25
  - Filter halaman index Activities distandarisasi memakai baseline index: KPI cards, satu compact filter card, AJAX filter/pagination `data-service-filter-*`, dan reset ke route index utama.
  - Backend Activities index sekarang menormalisasi filter `q`, `vendor_id`, `activity_type_id`, `status`, dan `per_page`; `q` tetap mengikuti minimum 3 karakter.
  - Presentation row Activities dipindahkan ke controller melalui `activityRows` agar desktop table dan mobile card memakai payload yang sama dan Blade tidak mengulang kalkulasi status/rate/data-attention.
  - Flow action Detail/Edit/Activate/Deactivate tetap dipertahankan, termasuk permission activation action.

- 2026-06-25
  - Filter halaman index Itineraries distandarisasi mengikuti baseline index: satu compact filter card, AJAX filter/pagination, dan reset ke route index utama.
  - Backend filter Itineraries sekarang menormalisasi `title`, `destination_id`, `duration`, dan `per_page` tanpa session-sticky filter state.
  - `title` tetap mengikuti aturan minimum 3 karakter, sedangkan `duration` diperlakukan sebagai numeric filter dan tidak membutuhkan minimum character.
  - Global service-filter engine diperbarui agar `data-filter-min-text="0"` pada input meng-override form-level min text.

- 2026-06-25
  - Dropdown Destination pada tab Basic Info create/edit itinerary sekarang mengambil data dari master `destinations` di database.
  - Endpoint `itineraries.destination-suggestions` kini mengembalikan canonical `destinations.name`; pencarian tetap bisa mencocokkan name/city/province.
  - Limit frontend `12` item dan backend cap `50` item dihapus untuk dropdown Destination sehingga fokus/klik input kosong dapat menampilkan semua destination.
  - Stale reference `$limit` pada endpoint suggestion diperbaiki agar request JSON tidak gagal dan dropdown tidak otomatis tersembunyi.
  - Autocomplete Destination dioptimalkan dengan local cache, invalidasi request lama, dan debounce sync backend yang lebih pendek sehingga dropdown langsung berubah mengikuti teks yang diketik.
  - Autocomplete Day Planner untuk Attraction, Activity, dan F&B mengikuti pola yang sama: tanpa cap hasil, cache per konteks destination/region/meal, invalidasi request lama, click-to-open, dan backend sync debounce singkat.
  - Feature test `ItineraryDestinationSuggestionsTest` ditambahkan untuk menjaga uncapped result pada Destination, Activity, Attraction, dan F&B serta filter destination by name/city/province.
  - Fallback campuran dari province service module/vendor/airport dihapus agar pilihan Destination konsisten dengan master Destinations.

- 2026-06-25
  - Pada create/edit itinerary, dropdown `Region` di setiap service item sekarang difilter berdasarkan destination pada tab Basic Info.
  - Opsi region service item kini membawa metadata destination/city/province/location dan otomatis clear jika destination berubah sehingga region lama tidak lagi valid.
  - Payload create/edit itinerary untuk Activity, Island Transfer, dan F&B dilengkapi relasi vendor destination agar filter region konsisten lintas service.

- 2026-06-25
  - Halaman detail itinerary sekarang memakai action `Preview / Download PDF` yang terbuka di tab baru, selaras dengan detail quotation.
  - Visibility tombol PDF itinerary sekarang mengikuti permission `module.itineraries.access`, bukan hardcoded role list, sehingga user yang berizin akses itinerary dapat melihat action tersebut.
  - PDF itinerary dirapikan agar lebih mudah dipahami: header branding, metadata perjalanan, summary strip, day-by-day timeline, transport unit, dan additional info.
  - Header PDF itinerary tidak lagi menampilkan fallback brand `LAR Laravel / Professional Itinerary`, dan image item/transport dipaksa landscape agar tidak terlihat gepeng.
  - Generator PDF itinerary dioptimasi dengan metadata siap-render, sanitasi rich text di controller, dan cache data URI gambar per-request agar storage file tidak dibaca berulang pada render yang sama.

- 2026-06-25
  - Menetapkan `resources/views/modules/customers/index.blade.php` sebagai baseline resmi struktur halaman index/list lintas modul.
  - Struktur wajib index sekarang: KPI/Summary Cards jika relevan, filter card compact satu baris di desktop, list/table data, lalu pagination/empty state.
  - Menegaskan bahwa halaman index modul tidak memakai dedicated sidebar; semua summary pendukung ditempatkan pada KPI atau main content.
  - Filter Customer/Agent diselaraskan dengan kontrak filter: search minimal 3 karakter, filter type valid, `per_page` terbatas, dan query search digroup agar tidak membocorkan filter lain.

- 2026-06-12
  - Popup `Item List` pada halaman index itinerary sekarang menampilkan badge `Breakfast` / `Lunch` / `Dinner` untuk setiap item F&B sesuai data meal yang tersimpan, dan style badge dibuat compact mengikuti pola label `Highlighted`.

- 2026-06-12
  - Kolom `Duration` pada halaman index itinerary sekarang tidak lagi menampilkan ringkasan `Break Time`, baik di table desktop maupun card mobile, supaya informasi durasi lebih ringkas.

- 2026-06-12
  - Saat module `Booking` di-disable oleh Super Admin, action dan tampilan booking pada detail quotation sekarang ikut disembunyikan, termasuk `Create Booking`, `View Booking`, status booking/operation, dan field ringkasan booking.
  - Reservation dashboard juga tidak lagi menampilkan wording atau alert booking saat module booking nonaktif, sehingga UI tetap konsisten dengan route middleware yang sudah memblokir akses booking.
  - Referensi booking di halaman invoice, payment, status quotation, dan helper copy inquiry juga ikut disamarkan/dihilangkan agar secara visual modul booking benar-benar terasa tidak tersedia untuk user.

- 2026-06-12
  - Flow `Create Booking` dari quotation approved sekarang dikunci hanya untuk user yang menjadi handler quotation/inquiry sesuai fallback `handled_by -> assigned_to -> created_by`.
  - Select quotation pada halaman create booking sekarang hanya menampilkan quotation approved, valid, memiliki item, belum terhubung ke booking aktif, dan memang di-handle user yang login.
  - Guard backend booking create/update dan visibility action `Create Booking` juga diselaraskan agar direct URL atau manual submit tidak bisa memakai quotation milik handler lain.

- 2026-06-12
  - Duplikasi `Valid Until` pada metadata `Service Date` di PDF quotation dihapus karena informasi tersebut sudah ditampilkan pada metadata `Version`.

- 2026-06-12
  - Susunan metadata compact pada PDF quotation diubah menjadi dua baris dengan urutan: `Version`, `Service Date`, `Pax`, lalu `Customer`, `Inquiry`, `Itinerary`.

- 2026-06-12
  - Header paling atas PDF quotation diringkas agar hanya menampilkan `Quotation` dan `Number`; baris duplikat `Order Number`, `Date`, dan `Valid Until` dihapus dari area header atas.
  - Bagian `Itinerary` sekarang menampilkan nama itinerary dengan ringkasan `Duration`, bukan lagi `#id`, dan bagian `Pax` disederhanakan menjadi format `Adult: N | Child: N`.

- 2026-06-12
  - Metadata compact pada header PDF quotation diperluas agar juga menampilkan `Service Date`, `Pax (Adult / Child)`, `Number Itinerary` memakai format `#id`, serta `Nama Itinerary`.
  - Layout tetap dijaga ringkas dengan tabel metadata 2 baris sehingga konteks quotation lebih lengkap tanpa mendorong konten service terlalu jauh ke bawah.

- 2026-06-12
  - Header PDF quotation sekarang menampilkan metadata `Customer`, `Inquiry`, dan `Version` dalam satu baris compact agar konteks utama tetap terlihat tanpa memakan tinggi halaman terlalu besar.
  - Informasi customer memakai nama/customer code dan konteks kontak singkat bila tersedia, sementara inquiry menampilkan nomor + source/deadline dan version menampilkan label revision aktif.

- 2026-06-12
  - Tombol `Preview / Download PDF` pada action bar quotation sekarang membuka PDF di tab baru agar user tetap mempertahankan halaman kerja saat preview/download.

- 2026-06-12
  - Preview / download PDF quotation sekarang selalu menampilkan quotation saja; bagian itinerary tidak lagi ikut dirender walaupun quotation terhubung ke itinerary.
  - Urutan dan grouping service item pada PDF sekarang mengikuti halaman detail quotation melalui helper sorting yang sama (`Day N` lalu `Additional Services` dengan prioritas `sort_order`).
  - Kolom internal `Status`, `Contract Rate`, dan `Markup` dihapus dari PDF karena tidak boleh ikut tampil ke customer; PDF hanya menampilkan `Description`, `Unit Price`, `Qty`, dan `Total`.

- 2026-06-12
  - Memperbaiki tampilan `Follow-up History` pada detail quotation agar membaca arti event follow-up dari `follow_up_type`, bukan hanya menampilkan raw `channel`.
  - Follow-up otomatis `quotation_sent` sekarang tetap tampil sebagai event system yang benar, sementara follow-up manual disimpan eksplisit sebagai `customer_follow_up`.
  - Card detail follow-up sekarang menampilkan urutan event berdasarkan waktu follow-up yang efektif serta membedakan konteks `By` dan `Handled By` saat datanya tersedia.

- 2026-06-12
  - Menyamakan implementasi `Adult/Child rate` untuk service `Activity` dengan pola `F&B` pada flow quotation create/generate/edit/detail/validate.
  - Picker `Add Service` quotation untuk `Activity` sekarang mendukung pilihan pax type dan membaca `adult_*` / `child_*` publish rate, contract rate, serta markup dari master service secara benar.
  - Normalisasi deskripsi item `Activity` sekarang ikut membawa label pax dan region vendor agar tampilan detail serta validate quotation konsisten dengan metadata rate yang dipakai.
  - Menambahkan test unit untuk memastikan itinerary quotation item `Activity` terpecah benar antara adult dan child beserta rate masing-masing.

- 2026-06-12
  - Menambahkan persistensi urutan service quotation melalui kolom `quotation_items.sort_order`.
  - Form create/edit quotation sekarang mengirim urutan item sesuai posisi akhir hasil generate, drag-drop, dan reindex.
  - Halaman detail quotation sekarang membaca urutan tersimpan tersebut agar susunan service tetap konsisten dengan yang diatur user saat penyusunan quotation.
  - Menambahkan migration backfill agar quotation lama tetap mempertahankan urutan visual existing setelah rollout.

- 2026-06-11
  - Menetapkan `resources/views/modules/inquiries/index.blade.php` sebagai baseline resmi standard UI index lintas modul.
  - Standard index diperluas menjadi: satu compact filter card yang selalu visible di mobile/tablet/desktop, pola desktop table + mobile card list, AJAX filter/pagination, dan empty state yang konsisten.
  - Refactor index pages utama (`vendors`, `airports`, `destinations`, `bookings`, `invoices`, `transports`, `food-beverages`, `users`, `currencies`, `island-transfers`, `quotations`, `itineraries`) agar mengikuti baseline `Inquiries`.
  - Merapikan dokumentasi standar UI agar seluruh referensi baseline filter berpindah dari `Customers / Agents` ke `Inquiries`.
  - Menetapkan aturan baru bahwa semua halaman index modul tidak menggunakan sidebar; sisa sidebar index dipindahkan/dihapus dan layout index distandardisasi menjadi full-width.

Date: 2026-06-08
Completed in this cycle:

- Inquiry edit lock when quotation exists:
  - added reusable `Inquiry::hasLinkedQuotation()` helper.
  - inquiry edit/update is now blocked once the inquiry has any linked quotation, regardless of quotation status.
  - Edit Inquiry actions are hidden on inquiry detail, desktop index action dropdown, and mobile index cards when a quotation exists.
  - documentation updated in `docs/standards/inquiry-standard.md` and `docs/technical/VOYEX_UI_REFACTOR_CHANGELOG.md`.

- Quotation create/edit item management refactor:
  - generated itinerary items and Add Service items now use one editable row behavior.
  - users can edit description, day, quantity, and rate before saving.
  - users can remove generated itinerary items and Add Service items before saving.
  - users can drag generated itinerary items and Add Service items into any available quotation Day group.
  - item `day_number` now follows drag/drop movement and remains bounded by `duration_days`.
  - Inquiry and Itinerary selectors are now independent: itinerary selection/generation does not clear or overwrite selected inquiry.
  - backend quotation validation now keeps the explicitly selected inquiry even when itinerary has a different reference inquiry.
  - generated and Add Service item descriptions now follow `Service Type: Service name`, with hotel rows using `Hotel: Hotel Name - Room Name`.
  - visible Day column/input removed from quotation item rows because Day is represented by grouped sections.
  - quotation item row controls, drag handles, and remove buttons now share a consistent top-aligned 42px height.
  - drag handles and remove actions now use square icon-only controls while preserving the standard one-item-per-row layout.
  - quotation item rows now share the same column spans and horizontal padding as their headers for cleaner alignment.
  - Adult/Child Publish Rate badges removed from quotation item rows; pax type metadata remains hidden for data processing.
  - Add Service controls now align in one desktop row with the action button on the far right at matching input height.
  - removed obsolete quotation form JavaScript helpers tied to no-longer-visible markup/discount display controls and pax badges.
  - optimized item total recalculation by scheduling typing-driven recalculation through `requestAnimationFrame`.
  - completed a quotation form i18n pass for remaining money-input labels and manual remove actions.
  - Add Service is available even after an itinerary is selected/generated.
  - removed obsolete manual-only Add Service template and drag/drop code path from the quotation form.
  - Generate now asks for confirmation before replacing existing generated/service item rows.
- Documentation updates completed for this cycle:
  - `docs/technical/VOYEX_UI_REFACTOR_CHANGELOG.md`
  - `docs/standards/quotation-standard.md`
  - `VOYEX_CRM_SYSTEM_ROADMAP.md`

Date: 2026-06-04
Completed in this cycle:

- Itineraries index Item List quotation action refinement:
  - renamed Item List popover action to `Generate Quotation`.
  - preserved navigation to `quotations.create` with selected `itinerary_id` so quotation create/generate flow receives itinerary context.
  - restricted action visibility to creator-owned itineraries only for users with quotation access and role Reservation, Manager, or Director.
  - applied consistently on desktop table and mobile card Item List popovers.
- Itinerary create/edit Review tab connector refinement:
  - fixed Break Time review sequencing so break rows are treated as rest time, not as travel connector targets.
  - connector text now skips Break Time rows and targets the next real schedule item, preserving the standard `Estimated time to <item>: <minutes> min` format.
  - synced the connector text pattern through itinerary form locale dictionaries.
- Itinerary detail map focus optimization:
  - Schedule by Day cards now focus/highlight their matching Itinerary map marker through the existing `map_focus_key` payload.
  - repeated card clicks reuse the current Leaflet marker registry instead of rebuilding markers, route lines, and travel badges.
  - day changes remain the only normal trigger for a full map layer refresh.
  - cached OSRM route geometry per coordinate pair and debounced resize handling to reduce duplicate network/render work.
- Documentation updates completed for this cycle:
  - `docs/technical/VOYEX_UI_REFACTOR_CHANGELOG.md`
  - `VOYEX_CRM_SYSTEM_ROADMAP.md`

Date: 2026-05-28
Completed in this cycle:

- Header action button standardization rollout (Itinerary detail + UI documentation):
  - standardized `page_actions` buttons on itinerary detail to include relevant icons for each action:
    - Duplicate (`fa-copy`)
    - Generate Quotation (`fa-file-invoice-dollar`)
    - Generate PDF (`fa-file-pdf`)
    - Edit (`fa-pen`)
    - Back (`fa-arrow-left`)
  - enforced global button class usage (`btn-primary`, `btn-secondary`, `btn-ghost`) for header actions (removed custom inline visual button styles in this scope).
  - documented mandatory header action icon rule in:
    - `docs/core/LAYOUT_GUIDE.md` (new section: Header Action Button Standard),
    - `docs/blueprint/VOYEX_UI_COMPONENT_GUIDE.md` (new section: Header Action Buttons + icon mapping).
  - objective: consistent visual hierarchy, faster action recognition, and stronger cross-module UI contract.
- Confirmation modal standardization kickoff:
  - introduced reusable confirmation modal component:
    - `resources/views/components/ui/confirm-action.blade.php`
  - migrated itinerary `Duplicate` and `Delete` confirmations (index desktop/mobile + detail header) from browser `confirm()` into standardized modal flow.
  - documented mandatory rule:
    - no browser-native `confirm()` for core module actions,
    - use `x-ui.confirm-action` for consistent confirmation UX across modules.

Date: 2026-05-22
Completed in this cycle:

- Customers/Agents index filter standardization kickoff (baseline for module-wide index filtering pattern):
  - merged filter controls into one unified modern card on `customers.index` (type tabs + search + type + status + country + sort + per-page + reset).
  - preserved AJAX filtering and AJAX pagination behavior using existing `data-service-filter-*` engine so list updates no longer reload full page.
  - enforced text filter minimum character rule (`>= 3`) on both UI contract (`data-filter-min-text`) and backend query guard (short non-empty input returns no-match).
  - added modern sort options for list usability:
    - latest updated,
    - oldest updated,
    - name A-Z,
    - name Z-A.
  - aligned row numbering to pagination offset (`firstItem + index`) for accurate numbering across pages.
  - synced new UI phrases to i18n dictionaries:
    - `lang/en/ui_core.php`
    - `lang/zh_Hant/ui_core.php`
    - `lang/zh_Hans/ui_core.php`
- Documentation updates completed for this cycle:
  - `docs/technical/VOYEX_UI_REFACTOR_CHANGELOG.md`
  - `docs/blueprint/VOYEX_UI_STANDARDIZATION_CHECKLIST.md`
  - `VOYEX_CRM_SYSTEM_ROADMAP.md`
- Customers/Agents filter simplification revision (same cycle):
  - removed non-required filters on customers index:
    - `status`,
    - `country`,
    - `latest updated/sort`.
  - removed nested-card layout in filter area by rendering type tabs inline within the same filter card.
  - aligned backend filter query processing with simplified UI inputs while preserving AJAX filter + pagination behavior.
- Customers/Agents filter UI cleanup (same cycle):
  - removed filter card title/description to keep filter area compact.
  - removed quick buttons `All`, `Type Individual`, and `Type Company` because type filtering is already handled via `Type` select.
  - no behavior regression on AJAX filter flow.
- Customers/Agents filter reset-action alignment update (same cycle):
  - aligned `Reset` button height with form controls (`42px`) so action row sits level with input fields.
  - changed `Reset` button to secondary style with border radius matched to `app-input` (`var(--app-radius-sm)`).
  - preserved AJAX filter reset behavior.
- Main index filter standard lock (same cycle):
  - set `Customers / Agents` filter implementation as baseline utama dan patokan wajib lintas modul.
  - menetapkan aturan wajib bahwa semua modul index harus mengikuti kontrak style/UX filter baseline:
    - single compact filter card,
    - tanpa nested card pada area filter,
    - AJAX filter + AJAX pagination,
    - minimum 3 karakter untuk text filter,
    - reset button secondary style sejajar tinggi input dan radius setara input.
  - menegaskan bahwa field filter boleh berbeda per modul sesuai kebutuhan bisnis, namun kontrak style/UX wajib konsisten.
- Inquiries filter standardization rollout (same cycle):
  - aligned `inquiries.index` filter to the locked main standard from `customers.index`.
  - active inquiry index filters now limited to:
    - text search,
    - priority,
    - per page (10/25/50/100).
  - removed non-required filter UI controls:
    - filter header description block,
    - quick priority tab buttons,
    - apply submit button.
  - reset action now follows standard style/UX contract:
    - secondary button style,
    - input-aligned height,
    - matching input radius.
  - preserved AJAX filter + pagination behavior and aligned backend query filters to active UI controls.
- Mandatory multi-language audit rule activation (same cycle):
  - added governance rule that every update must support multi-language by default.
  - added mandatory audit step for all user-facing text/paragraf/kalimat in change scope (Blade/JS/controller messages/modal/empty-state/helper text).
  - changes are not considered complete until i18n audit is passed and synchronized to required locale dictionaries.

Date: 2026-05-21
Completed in this cycle:

- Operational-commercial refactor alignment kickoff (Phase 13 blueprint + checklist):
  - added technical blueprint:
    - `docs/technical/PHASE_13_OPERATIONAL_COMMERCIAL_FLOW_REFACTOR.md`
  - added implementation checklist:
    - `docs/technical/PHASE_13_OPERATIONAL_COMMERCIAL_FLOW_REFACTOR_CHECKLIST.md`
  - aligned canonical docs map:
    - updated `docs/README.md` to include new Phase 13 docs.
  - refreshed knowledge base business flow snapshot:
    - updated `PROJECT_KNOWLEDGE_BASE.md` identity flow to include voucher/operation, payment, settlement, and closed lifecycle.
- Refactor scope statement (non-destructive):
  - preserve existing structure and old data,
  - use additive migration only when required,
  - execute in staged sub-phases (13A-13E) with mandatory documentation/checklist update in each step.

Date: 2026-05-18
Completed in this cycle:

- Inquiry detail and ownership refactor (remove assignee model from Inquiry):
  - removed `Assigned to` usage from Inquiry detail/list and replaced ownership display with `Created By`.
  - refactored Inquiry detail `Related Records` to show only `Related Quotations` (removed related itineraries block).
  - refactored Inquiry/Quotation/Itinerary/dashboard integrations from `assigned_to`/`assignedUser` to `created_by`/`creator`.
  - updated `InquiryPolicy::update` to creator-only mutation rule.
  - added database migration:
    - `2026_05_18_160000_drop_assigned_to_from_inquiries_table.php`
    - drops `inquiries.assigned_to` safely (with defensive FK drop).
  - i18n sync:
    - added/standardized phrase usage for `Related Records`, `Related Quotations`, and `No related quotations yet.` in `ui_core` dictionaries.

- Booking module notes/reason deprecation rollout:
  - removed `Notes / Reason` input from booking create/edit form.
  - removed per-item `notes` input from booking item table generation flow.
  - removed booking-service `Notes` fields from:
    - `Book Service Item` modal,
    - `Edit Booking Service` modal,
    - `Cancel Item` modal.
  - removed `Notes` column from booking services table views (edit workspace + detail/show).
  - removed voucher-form notes input and stopped passing voucher notes payload in booking detail modal trigger.
  - backend cleanup for booking flow:
    - removed `notes`/`cancellation_notes` validation and persistence in booking controller/request pipeline.
    - removed `notes`/`cancellation_notes` from booking-related model fillables and voucher draft payload.
  - database cleanup migration added:
    - `2026_05_18_235900_remove_notes_reason_fields_from_booking_module_tables.php`
    - drops:
      - `bookings.notes`,
      - `booking_items.notes`,
      - `booking_items.cancellation_notes`,
      - `booking_item_booking_logs.notes`,
      - `booking_item_vouchers.notes`.

- Booking module documentation consolidation completed:
  - added dedicated technical document `docs/technical/BOOKING_MODULE.md` as source of truth for Booking flow, cancellation behavior, multi-currency, i18n, and performance baseline.
  - updated documentation map in:
    - `docs/README.md`
    - `README.md`
    - `PROJECT_KNOWLEDGE_BASE.md`
    - `PROJECT_GUIDELINES.md`

- Booking architecture/docs alignment highlights:
  - clarified separation between `Cancellation Policy` text and structured `Cancellation Fee Rules`.
  - documented hotel-specific rule: cancellation fee policy is managed at hotel-level (not room-level).
  - documented booking naming rule: service item display must include provider context (`service | vendor/provider`, and `service | hotel` for hotel items).
  - documented canonical multi-currency behavior for booking inputs (UI display currency, DB persist in IDR).
  - documented booking performance baseline (controller precompute and no DB query inside Blade loops).

Date: 2026-05-15
Completed in this cycle:

- Added mandatory filter persistence/reset standard in project guideline:
  - index/list filters should persist between navigation/refresh (session-backed recommended),
  - reset must clear backend-stored filter state and return to default list state.

- CRUD status notification policy now enforced globally in UI layer:
  - added shared flash renderer `resources/views/components/flash-messages.blade.php`.
  - integrated renderer into `resources/views/layouts/master.blade.php` before page content.
  - flash uses `session()->pull('success'/'error')` so notification is shown once and prevents duplicate alerts from legacy per-page blocks.
  - impact: all modules using master layout now consistently show create/update/delete/status mutation feedback.

- Quotation + Itinerary coverage adjustments:
  - ensured quotation index/form and itinerary index/show conform to success/error flash rendering standard.

- Added mandatory project-wide CRUD notification policy:
  - every create/update/delete/activate/deactivate/status mutation must provide user feedback.
  - controller mutation flows must return flash message `success` or `error`.
  - module pages (list/detail/form) must render status notification feedback consistently.
  - AJAX/modal mutation flows must provide equivalent visual feedback (toast/inline alert).
- Documentation baseline updated:
  - `PROJECT_GUIDELINES.md` new section `4i. Standar Notifikasi CRUD (Wajib)`.
  - `VOYEX_CRM_AI_GUIDELINE.md` technical guard updated to enforce CRUD status notification behavior.

- Added mandatory text-filter trigger and minimum character policy:
  - all index/list text filters now follow minimum 3-character validation before filtering is considered valid.
  - filter execution for text inputs is standardized to trigger live when input reaches 3+ characters.
  - `Enter`, `Tab`, `blur`, and explicit submit remain supported as fallback triggers.
  - non-empty text input under 3 characters must be treated as no-match.
  - policy documented in:
    - `PROJECT_GUIDELINES.md` section `4k. Standar Trigger & Minimum Karakter Filter Text (Wajib)`.
    - `VOYEX_CRM_AI_GUIDELINE.md` technical guard update for future filter implementation consistency.

- Inquiry-to-Itinerary reference mapping (without restoring permanent itinerary.inquiry_id):
  - introduced `inquiry_itinerary_references` table to store inquiry references used during itinerary create/update.
  - itinerary remains independent (`itineraries.inquiry_id` stays null by policy), but inquiry index can now display referenced itineraries consistently.
  - inquiry model `itineraries()` relation is now pivot-based (`belongsToMany`) via reference table.
  - itinerary save flow now syncs reference mapping from form `inquiry_id` to keep inquiry index `Itinerary` column updated.

Date: 2026-05-11
Completed in this cycle:

- Hotels create/edit cover upload reliability fix:
  - fixed cover preview binding on hotel info step by using stable wrapper scope (`data-hotel-cover-field`) so `Choose File` always targets the correct preview container.
  - ensured selected image is rendered immediately in preview area when user picks a file (`cover_file`) on create/edit.
  - added helper note in Hotels info form to align UX with image pipeline behavior:
    - `Image will be cropped to 3:2 and a thumbnail is generated.`
  - aligned Hotels cover upload storage path to project standard naming:
    - upload now stores into `hotels/covers` (plural) on `public` disk.
    - existing/legacy paths (`hotels/cover` and `hotels/covers`) remain supported by normalization logic for backward compatibility.
  - maintained thumbnail-first delivery flow through `ImageThumbnailGenerator` for hotel cover rendering and fallback behavior.
  - improved existing-cover render reliability on hotel form:
    - when hotel already has stored cover, preview now renders immediately using thumbnail-first URL with original-image fallback resolution.
    - prevents empty preview state when thumbnail URL cannot be resolved on first pass.
  - image preview UX consistency hardening (Hotels module):
    - refactored hotel-cover and room-cover file preview to use one shared JS helper flow in `resources/js/app.js`,
      so behavior is consistent across create/edit and dynamic room rows.
    - room-cover existing image render now uses the same thumbnail-first + original fallback pattern as hotel cover.
    - standardized helper text under room cover input to match hotel cover image pipeline guidance.
  - upload/file management guard:
    - added max file-size validation (`5MB`) for:
      - `cover_file`
      - `rooms.*.cover`
  - detail gallery performance optimization:
    - hotel detail main gallery image now uses thumbnail source by default,
      while lightbox still uses full image.
    - thumbnail buttons now pass explicit preview/full sources and use lazy-loading attributes for lighter initial render.
  - legacy storage integrity diagnostics for Hotels media:
    - deep audit confirms many historical hotel/room cover DB values reference files that are no longer present in current `storage/app/public` tree.
    - added explicit warning messages on edit form when DB has cover path/value but file cannot be resolved in storage, to avoid silent blank preview states.
  - edit-preview replacement behavior hardening:
    - when user selects a new file for hotel/room cover, preview node is now replaced with a fresh image element and immediately points to latest selected file.
    - ensures preview consistently reflects the newest selected upload candidate during replace flow on edit page.
  - hotels editor ajax rehydration fix (preview persistence):
    - after `Hotel Info` save or step switch via AJAX, editor replacement now explicitly re-initializes:
      - hotels editor handlers,
      - hotel room/image handlers,
      - hotel cover handlers,
      - and image-preview state scanner.
    - prevents existing cover image from remaining hidden after successful save when returning to `Hotel Info` tab.
  - hotels cover-preview refactor (server-first deterministic render):
    - cover preview markup for hotel/room now sets `has-image` and `image-loaded` directly when resolvable image URL is available from server.
    - removed dependence on inline load/error handlers in Blade for hotel/room covers.
    - image fallback is centralized in JS via `data-fallback-src`:
      - thumbnail is attempted first,
      - original image is auto-used if thumbnail fails.
    - existing cover source selection on hotel info now avoids stale empty `old('existing_cover')` overriding actual persisted DB cover path.
  - hotels rooms row-index integrity fix (room #4+ reliability):
    - backend room normalization no longer reindexes row keys before resolving uploaded files.
      uploaded file lookup now uses original form row key (`rooms.{rowKey}.cover`) to prevent misalignment after dynamic add/remove cycles.
    - frontend `Add Room` now generates next row key from max existing `rooms[...]` key + 1 (not from visible card count),
      eliminating duplicate/gap index collisions that could break room rows in later positions.
  - hotels rooms persistence refactor (stability for replace/update on later rows):
    - refactored `updateRooms` from full delete-recreate into identity-aware update flow:
      - existing rows are updated by `rooms[*][id]`,
      - new rows are created,
      - removed rows are deleted after reconciliation.
    - this prevents late-row (`room 4+`) cover replacement from being lost due to row reindex/mapping drift.
    - room cover cleanup now compares previous covers vs final persisted covers after reconciliation.
  - room-cover preview fetch/render deadlock fix (row 4+):
    - changed preview image CSS behavior from `display:none` pre-load to visible-block with opacity transition,
      so browser can still fetch image resources before `image-loaded` state is confirmed.
    - changed hotel/room edit-form preview images to `loading=\"eager\"` to avoid lazy-load deferral on lower room cards.
    - addresses cases where cover URL/path is valid but preview stayed on placeholder for room 4 and beyond.
  - hotels index filter persistence fix (ajax search):
    - refactored hotels index DOM boundaries so ajax result replacement targets only data-result container,
      not the parent block that contains filter controls.
    - filter panel now remains visible after search/filter interaction while hotel data reloads automatically without full page refresh.
  - hotels detail gallery quality fix:
    - thumbnail click behavior now updates main preview with full/original image URL (not thumbnail source).
    - prevents main gallery image from appearing low-resolution/pixelated after thumbnail selection.
  - hotels detail gallery button behavior refactor:
    - thumbnail buttons now manage explicit active state (`ring`) and always sync selected index with:
      - main preview image,
      - lightbox image,
      - keyboard navigation (`ArrowLeft`/`ArrowRight`).
    - initial gallery state is now initialized through unified `setImage(0)` flow to avoid desync between UI and script state.
  - hotels detail gallery smooth-loading UX:
    - added local spinner overlay inside main preview area while selected image is loading.
    - added smooth opacity transition during image switch to reduce abrupt preview changes.
    - loading feedback is scoped to preview area only (no full-page spinner impact).
  - hotels detail information readability update:
    - refactored `Hotel Information` card from multi-block grid into structured 4-column key/value table layout.
    - improves scanability and comparison speed for operational users reading many hotel attributes.
  - hotels detail information layout update (2-table grid):
    - `Hotel Information` is now rendered as a 2-column grid where each column contains its own key/value table.
    - both tables are aligned side-by-side on desktop for better readability and visual balance.
  - itineraries index filter standardization:
    - refactored index DOM boundaries so `data-service-filter-results` wraps only result content (table/cards/pagination),
      while filter card remains outside the ajax-replaced region.
    - ensures filter panel stays visible and usable after ajax search/filter updates, matching module index standard.

Date: 2026-05-08
Completed in this cycle:

- Index layout standardization for pages with filters:
  - removed KPI cards (`<x-index-stats>`) from module index pages that use filter panels.
  - moved filter area into right sidebar (`3` columns) and set main data content to left (`9` columns).
  - standardized index split to `module-grid-9-3` with `module-grid-main` + `module-grid-side` pattern for consistent responsive behavior.
  - added CSS ordering guard in `resources/css/app.css` so legacy Blade order (sidebar declared first) still renders as `9:3` (main left, sidebar right) on desktop.
  - compacted filter layout in main content area:
    - filter controls now use tighter width constraints,
    - desktop layout prefers one-row horizontal filter bar with horizontal scroll fallback,
    - filter action buttons are aligned to the right side of the filter row.
  - standardized spacing tokens for index/layout consistency:
    - unified layout/card/grid spacing to shared CSS variables,
    - removed mixed hardcoded gap values (`1rem`, `18px`) in core module grid/header blocks,
    - normalized filter toolbar spacing (`gap`, control width, action alignment) for cleaner and more professional visual rhythm.
  - added global UI consistency layer for module pages:
    - standardized shared radius tokens for cards/forms/inputs,
    - standardized table cell rhythm (`th/td` padding) on `app-table`,
    - standardized action-row spacing (`page-actions`, `filter-actions`, module action rows),
    - normalized top-level module card density (`p-4/p-5/p-6` direct cards in main/side grid),
    - normalized alert block spacing/radius for success/error/info/warning states.
  - enforced no-margin policy for cards:
    - `app-card`, `module-card`, `sa-card`, `sa-kpi`, and generic `.card` now force `margin: 0`,
    - inter-card spacing is controlled exclusively by parent `gap` for consistent rhythm.
  - disabled `space-y-*` behavior on card containers:
    - when `space-y-*` class is attached directly to card elements, vertical sibling margins are neutralized,
    - prevents card-level stack utilities from introducing inconsistent spacing outside the parent `gap` system.
  - removed `space-y-*` utility usage from `module-grid-side` and `module-grid-main` wrappers across module views,
    so grid section spacing is fully standardized using shared `gap` tokens only.
  - standardized `Itineraries` index page structure to match latest layout rules:
    - removed residual `space-y-*` on `module-grid-side`/`module-grid-main`,
    - refactored filter card internal spacing to `grid gap-*` (no card-level `space-y-*` dependency).
  - standardized `Bookings` index page structure to match latest layout rules:
    - normalized sidebar/main wrappers to current layout style,
    - removed card-level `space-y-*` dependency from filter block,
    - refactored filter card internals to `grid gap-*` for consistent gap-based spacing.
  - completed index-page standardization sweep across modules:
    - removed residual `app-card ... space-y-*` usage on module index filter cards,
    - normalized sidebar include formatting for `module-index-sidebar-info`,
    - confirmed no remaining `space-y-*` usage on `module-grid-main` / `module-grid-side` wrappers in module index pages.
  - standardized detail pages to `8:4` layout baseline:
    - updated `Hotels` detail wrapper from `module-grid-9-3` to `module-grid-8-4`,
    - updated `Transports` detail wrapper from `module-grid-9-3` to `module-grid-8-4`,
    - refactored `Itineraries` detail container from custom `12-col` split to `module-grid-8-4` with `module-grid-main` + `module-grid-side`.
  - standardized `Inquiry` detail content ordering:
    - enforced main content (`module-grid-main`) as first order and supporting info (`module-grid-side`) as second order across viewport sizes,
    - removed breakpoint-dependent ordering pattern on inquiry detail layout.
  - restructured `Inquiry` detail composition to match UI standard:
    - moved `Inquiry Overview` into main content area as primary data block,
    - kept `Related Records` and `Activity Timeline` in right sidebar as supporting information,
    - removed page-level width cap (`max-w-6xl`) so layout follows shared module container standard.
  - retired unused Inquiry sub-features:
    - removed `Reminder Follow-up` and `Communication History` UI blocks from inquiry detail page,
    - removed inquiry follow-up/communication routes from `routes/web.php`,
    - removed follow-up/communication controller actions and related permission-helper methods from `Sales\\InquiryController`,
    - removed follow-up reminder scheduler registration from `app/Console/Kernel.php` to prevent deprecated reminders from being sent.
  - started UI data-display standardization on Inquiry detail:
    - `Inquiry Overview` now uses vertical display pattern `Title:` then value on next line for each DB-backed field.

- Itinerary module cleanup: removed `Order Number` property usage from itinerary domain/UI flow.
  - removed `order_number` input and validation flow from itinerary create/edit pipeline:
    - `resources/views/modules/itineraries/_form.blade.php`
    - `app/Http/Controllers/Admin/ItineraryController.php`
    - `app/Models/Itinerary.php` (`$fillable` cleanup)
  - removed itinerary review-card rendering for order number in itinerary wizard.
  - removed itinerary duplicate copy behavior for `order_number`.
  - removed itinerary-to-quotation order-number sync on itinerary update.
  - impact:
    - itinerary index/create/edit/show and related itinerary wizard review no longer expose order number.
    - itinerary updates no longer push `order_number` changes into linked quotations.

- Quotation integration adjustment (to avoid itinerary order-number dependency):
  - quotation create/edit now normalize order number only from quotation input (no fallback from itinerary).
  - removed itinerary-order-number autofill metadata/JS from quotation form itinerary selector.
  - updated files:
    - `app/Http/Controllers/Sales/QuotationController.php`
    - `resources/views/modules/quotations/_form.blade.php`

- Itinerary module enhancement: added `Term & Conditions` property to itinerary create/edit flow.
  - added new persistence column:
    - `database/migrations/2026_05_08_120000_add_term_conditions_to_itineraries_table.php`
  - create/update validation + model fillable support added in:
    - `app/Http/Controllers/Admin/ItineraryController.php`
    - `app/Models/Itinerary.php`
  - UI placement implemented on itinerary wizard tab `Include/Exclude` directly after Include/Exclude inputs:
    - `resources/views/modules/itineraries/_form.blade.php`
  - review-step preview now includes `Term & Conditions` block before final submit.

- Itinerary wizard label adjustment (step 3):
  - renamed tab title from `Include/Exclude` to `Additional Info`.
  - removed helper text:
    - `Include & Exclude`
    - `Fill itinerary coverage clearly to help users understand what is included and excluded.`
  - updated labels:
    - `Itinerary Include` -> `Inclutions`
    - `Itinerary Exclude` -> `Exclutions`
  - updated files:
    - `resources/views/modules/itineraries/_form.blade.php`
    - `lang/en/itinerary_form.php`
    - `lang/zh_Hans/itinerary_form.php`
    - `lang/zh_Hant/itinerary_form.php`

- Itinerary wizard day-completion fix (`Incomplete reasons`):
  - fixed point-completion evaluator for:
    - `Start point is not fully configured.`
    - `End point is not fully configured.`
  - behavior correction:
    - `self-booked` hotel mode no longer auto-passes when hotel item is empty.
    - hotel point is now valid only when hotel item is selected (room optional only for self-booked; required for arranged mode).
    - `previous_day_end` start point now validates against actual previous day end-point completeness using the same rules.
  - updated file:
    - `resources/views/modules/itineraries/_form.blade.php`

- Itinerary self-booked hotel area enhancement (detail rendering + create/edit input):
  - added start-point area support for self-booked hotel flow on day points:
    - new column `itinerary_day_points.start_hotel_area`
    - migration: `database/migrations/2026_05_08_130000_add_start_hotel_area_to_itinerary_day_points_table.php`
  - create/edit itinerary now allows selecting start hotel area (region) when:
    - start point type = `hotel`
    - booking mode = `self-booked`
  - validation + normalization behavior:
    - self-booked start point is considered valid when either hotel is selected OR start area is selected.
  - itinerary detail page (`show`) behavior:
    - if self-booked start hotel has no hotel selected, display area-based label instead of `Not set`.
  - updated files:
    - `resources/views/modules/itineraries/_form.blade.php`
    - `resources/views/modules/itineraries/show.blade.php`
    - `app/Http/Controllers/Admin/ItineraryController.php`
    - `app/Models/ItineraryDayPoint.php`

- Itinerary self-booked point selector behavior adjustment (create/edit):
  - when `Start Point` or `End Point` is `Hotel` and booking mode is `Self-booked hotel`:
    - hide hotel selector,
    - hide room selector,
    - show only `Select hotel area (region)`.
  - area selection is now first-class payload for both start and end point:
    - `daily_start_point_areas[...]`
    - `daily_end_point_areas[...]`
  - added end-point area persistence:
    - `itinerary_day_points.end_hotel_area`
    - migration: `database/migrations/2026_05_08_131000_add_end_hotel_area_to_itinerary_day_points_table.php`

- Itinerary hotel-area destination scoping improvement:
  - option list `Select hotel area (region)` is now filtered by selected destination in `Basic Info`.
  - only regions associated with the selected destination are shown for self-booked start/end hotel area selectors.
  - improved multi-destination keyword matching (comma-separated) in destination filter runtime.
  - updated file:
    - `resources/views/modules/itineraries/_form.blade.php`

Date: 2026-04-29
Completed in this cycle:

- i18n sidebar navigation standardization (no prefixed translation keys):
  - sidebar menu now resolves labels directly from phrase dictionary (`ui_phrase('...')`) using menu title text.
  - removed sidebar translation-key dependency in layout resolver (no `sidebar_*` lookup in sidebar rendering path).
  - cleaned sidebar menu definition to use plain phrase titles only (removed `title_key` properties) in:
    - `app/Http/View/SidebarComposer.php`
    - `resources/views/layouts/master.blade.php`
  - impact:
    - navigation labels follow the same translation pattern as the rest of the app (`'Dashboard' => '...'`) without technical prefix/alias keys.
    - simpler maintenance for language teams and lower risk of key drift.
  - left navbar coverage (completed):
    - verified all sidebar labels are phrase-based and available in all active locales (`en`, `zh_Hant`, `zh_Hans`), including:
      - section labels (`CRM & Sales`, `Product & Reservation`, `Administration`),
      - menu items (`Dashboard`, `Reservations`, `Service Items`, `System Admin`, etc.),
      - collapsed-sidebar helper labels (`Show icons + labels`, `Show icons only`).
    - ensured sidebar rendering path no longer depends on prefixed translation keys.
- i18n documentation alignment update:
  - updated canonical dictionary references from `ui.php` to `ui_core.php`.
  - documented mandatory rule for global nav/layout text:
    - use exact phrase mapping, avoid prefixed keys such as `sidebar_*`.
  - updated files:
    - `docs/I18N_GUIDE.md`
    - `docs/technical/I18N_TRANSLATION_STANDARD.md`

Date: 2026-04-27
Completed in this cycle:

- Chinese locale readiness + top navbar language switch:
  - confirmed locale infrastructure is active for:
    - `en`
    - `zh_Hant`
    - `zh_Hans`
    via `config/app.php` (`supported_locales`), `SetLocale` middleware, and `POST /locale` endpoint.
  - updated locale labels in `config/app.php` to native naming:
    - `zh_Hant` -> `繁體中文`
    - `zh_Hans` -> `简体中文`
  - added top navbar language switcher in `resources/views/layouts/master.blade.php`:
    - globe button with current locale short label (`EN` / `繁` / `简`),
    - dropdown with all supported locales,
    - per-locale submit to `locale.set`,
    - active locale indicator (check icon).
  - added language-related UI keys:
    - `ui.common.language`
    - `ui.common.switch_language`
    in:
    - `lang/en/ui.php`
    - `lang/zh_Hant/ui.php`
    - `lang/zh_Hans/ui.php`
  - impact:
    - authenticated users can change app language directly from the main top navbar without leaving current page.
    - Chinese locale options are clearer and easier to recognize in UI.
  - locale coverage expansion:
    - translated itinerary wizard dictionary for:
      - `lang/zh_Hans/itinerary_form.php`
      - `lang/zh_Hant/itinerary_form.php`
    - added core Laravel locale files for both Chinese variants:
      - `auth.php`
      - `passwords.php`
      - `pagination.php`
      - `validation.php`
    - translated high-frequency shared labels in:
      - `lang/zh_Hans/ui.php`
      - `lang/zh_Hant/ui.php`
    - improved JSON fallback translations for top-navbar/common literals in:
      - `lang/zh_Hans.json`
      - `lang/zh_Hant.json`
    - ran bulk Chinese localization pass on shared `ui.php` dictionaries to reduce untranslated values significantly (tracked via key-value comparison against `lang/en/ui.php`).
  - top navbar i18n completeness:
    - converted user dropdown literals (`Profile`, `My Quotations`, `Logout`) to translatable strings via `__()`.
    - converted topbar JS notification/fullscreen literals to translatable strings via Blade-injected localization (`@json(__('...'))`).
  - parser safety hardening:
    - fixed potential Blade parser conflict (`Unclosed '[' does not match ')'`) in `resources/views/layouts/master.blade.php` by removing nested array-literal usage inside `@json(__('...'))` and switching to placeholder-safe `str_replace(...)` pattern before JSON injection.
  - chinese coverage result (batch progression):
    - baseline unresolved (same as `lang/en/ui.php`): `699` keys.
    - after batch rollout: `177` keys.
    - current unresolved: `2` keys (`WhatsApp`, `Asia/Jakarta` as intentional proper-value literals).
  - QA sweep runtime i18n (target pages):
    - performed focused i18n runtime sweep on:
      - dashboards (administrator, superadmin, manager, director, marketing, reservation, editor, admin),
      - itinerary (`_form`),
      - quotation validation page,
      - bookings index.
    - converted remaining hardcoded literals on those pages to translation calls (`__()`), including:
      - action/button labels (`Export CSV`, `Users`, `Roles`, `Modules`, `Vendors`, `Open Item`),
      - status/metadata labels (`Updated:`, `Validity:`, `Assigned to:`, `Customer:`, `Customer not set`, `Overdue`),
      - dashboard cards/headers (`Need Validation`, `Validated Today`, `Recent Pending Items`, `Content Scope`, `Inquiry -> Invoice`, `Failed Jobs`, `Queue`),
      - quotation validation helper copy and itinerary form JS dynamic labels.
    - synced new literals into:
      - `lang/zh_Hans.json`
      - `lang/zh_Hant.json`

Date: 2026-04-23
Completed in this cycle:

- Itinerary PDF multi-transport alignment (preview/download):
  - updated itinerary PDF payload builder in `ItineraryController::generatePdf()` to group daily transport units per day (`groupBy(day_number)`) instead of single-row `keyBy(day_number)`.
  - updated daily payload contract from single `transport_unit` to array-based `transport_units` for each day.
  - updated `resources/views/pdf/itinerary.blade.php` to render all assigned transport units per day (with indexed card/table blocks) and keep empty-state fallback when no transport is assigned.
  - impact:
    - PDF preview/download now shows complete transport data for days that contain multiple transport units.
    - removes data-loss behavior where only one transport unit was previously visible in PDF per day.
  - layout refinement:
    - compacted transport section card/table spacing, image size, and typography for high-volume days (5-10 transport units).
    - added pagination guard (`page-break-inside: avoid`) so header `Transport Unit Day N` stays attached to the first transport block and does not orphan at page bottom.
  - impact tambahan:
    - transport section remains readable on dense day payloads.
    - PDF output is cleaner and more informative across automatic page breaks.

- Itinerary PDF layout simplification (table-only for overview/day transport):
  - removed card/border wrapper specifically on `Overview` and `Day N` blocks in itinerary PDF sections.
  - transport section now renders table-only blocks (no extra card container styling), while preserving compact spacing.
  - strengthened transport pagination behavior:
    - header block `Transport Unit Day N` + first transport row is wrapped in an unbreakable block (`display: table; page-break-inside: avoid`) so it moves together to next page when remaining space is insufficient.
  - same layout + pagination behavior applied to:
    - `resources/views/pdf/itinerary.blade.php`
    - `resources/views/pdf/quotation_with_itinerary.blade.php`

- Itinerary Include/Exclude transparency alignment:
  - removed card/border wrapper on `Itinerary Include & Exclude` section in itinerary PDF blocks.
  - set include/exclude table cells to transparent background and borderless style.
  - impact:
    - section now appears clean/plain without colored background cards and border boxes.
    - visual style stays consistent with requested no-card PDF layout.

- Itinerary Include/Exclude visual separation refinement:
  - reintroduced subtle border on both `ITINERARY INCLUDE` and `ITINERARY EXCLUDE` blocks while keeping transparent background.
  - impact:
    - include/exclude sections remain clean (no card background) but are visually separated more clearly.

- Transport unit block border refinement:
  - added explicit border on each transport unit block (`.transport-item`) in itinerary PDF sections.
  - applied consistently to:
    - `resources/views/pdf/itinerary.blade.php`
    - `resources/views/pdf/quotation_with_itinerary.blade.php`
  - impact:
    - each transport unit is now visually separated with a clear outline.

- Itinerary detail schedule card visual unification:
  - updated itinerary detail (`resources/views/modules/itineraries/show.blade.php`) so all schedule item cards use a unified visual model aligned with Island Transfer card style.
  - each item card now consistently shows:
    - image (when available),
    - item name + item type label (`Attraction/Activity/Transfer/F&B`),
    - `Region/City, Destination | Time` meta line.
  - expanded show-page eager loading in `ItineraryController@show` to provide required metadata for all item types:
    - attraction destination + gallery,
    - activity gallery + vendor destination,
    - island transfer vendor destination,
    - F&B vendor destination.
  - impact:
    - schedule-by-day list is visually consistent across all item types,
    - item cards are cleaner and easier to scan on itinerary detail page.

- Quotation-with-itinerary PDF consistency:
  - applied the same grouped transport payload strategy in `QuotationController::buildItineraryPdfPayload()`.
  - updated `resources/views/pdf/quotation_with_itinerary.blade.php` to render `transport_units` as a list per day.
  - impact:
    - itinerary section inside quotation PDF remains consistent with itinerary module PDF behavior for multi transport.

- Itinerary day-point PDF error hardening:
  - fixed undefined-variable risk in start-point airport resolver (`$transfer` reference) by removing invalid thumbnail source and using safe `null` thumbnail fallback.
  - impact:
    - prevents runtime warning/error risk on itinerary PDF generation when day start point is airport.

- Daily transport validation hardening:
  - corrected validation rule in itinerary create/update from:
    - `exists:transports,id`
    to:
    - `exists:transport_units,id`
  - impact:
    - aligns validation with actual persisted relation (`itinerary_transport_units.transport_unit_id -> transport_units.id`) and avoids false validation mismatch.

- QA note:
  - `php -l app/Http/Controllers/Admin/ItineraryController.php` passed.
  - `php -l app/Http/Controllers/Sales/QuotationController.php` passed.
  - `php artisan view:cache` passed.

Date: 2026-04-22
Completed in this cycle:

- Service Map Island Transfer route rollout:
  - extended `ServiceMapController` to include `IslandTransfer` dataset in map payload.
  - added Island Transfer map markers for departure and arrival points:
    - departure marker uses ship icon,
    - arrival marker uses anchor icon.
  - added route payload (`routes`) for map rendering:
    - prioritizes `route_geojson` from `island_transfers`,
    - falls back to departure->arrival line when `route_geojson` is not available.
  - updated Service Map legend and filter with new `Island Transfers` type.
  - updated frontend map engine (`resources/js/service-map.js`) to:
    - parse route payload,
    - render transfer polyline,
    - support filter toggle for both transfer markers and route lines,
    - include visible route segments in auto-fit bounds.
  - impact:
    - users can now see inter-island transfer routes directly on Service Map,
    - Service Map now represents both service points and sea transfer paths in one page.

- Service Map Destination -> Kabupaten overlay rollout (Indonesia):
  - added local kabupaten/kota GeoJSON dataset:
    - `public/data/IDN_adm_2_kabkota.json`.
  - extended Service Map frontend to render regency overlays for Destination points:
    - loads kabupaten GeoJSON from local static asset,
    - matches Destination coordinate to kabupaten polygon (point-in-polygon),
    - draws polygon overlay for matched kabupaten/kota area.
  - overlay visibility is synchronized with `Destinations` legend toggle.
  - map fit-bounds now includes visible destination overlays in addition to markers/routes.
  - impact:
    - destination points are now spatially linked to Indonesian regency boundaries on Service Map,
    - users can see not only point markers, but also the destination administrative area context.

- Service Map Destination -> Province overlay alignment (Indonesia):
  - updated Service Map to use province boundary dataset (`adm1`) for destination administrative overlay:
    - `public/data/IDN_adm_1_province.json`.
  - destination markers now carry explicit `province` payload from backend.
  - destination overlay matching is now province-name based (linked to `destinations.province`) instead of point-in-polygon kabupaten lookup.
  - added province name normalization/alias mapping to bridge naming variants, including:
    - `DKI Jakarta` <-> `Jakarta Raya`,
    - `DI Yogyakarta` <-> `Yogyakarta`,
    - `Kepulauan Bangka Belitung` <-> `Bangka-Belitung`,
    - Papua split names mapped to available ADM1 boundaries in dataset.
  - destination overlay remains synchronized with `Destinations` legend toggle and map fit-bounds.
  - impact:
    - destination to province linkage now follows canonical destination province data model,
    - province overlays on Service Map are consistent with destination master data selection.

- Destination detail Island Transfer + province map rollout:
  - added destination-to-island-transfer linkage on destination detail page via vendor destination relation
    (with province fallback for legacy vendor rows).
  - destination detail now shows linked Island Transfer list with quick route/context info and status badge.
  - added sidebar province map card on destination detail:
    - loads province boundary from `public/data/IDN_adm_1_province.json`,
    - highlights matched province polygon,
    - places destination marker on map (or province center fallback when coordinate is missing).
  - impact:
    - destination detail now gives direct operational visibility to related island transfer services,
    - province context is visible in-page without opening Service Map separately.
- QA note:
  - `php -l app/Http/Controllers/Admin/ServiceMapController.php` passed.
  - `php artisan view:cache` passed.
  - `npm.cmd run build` passed.

Date: 2026-04-21
Completed in this cycle:

- Artisan bootstrap memory exhaustion fix:
  - fixed console command registration recursion in `app/Console/Kernel.php`.
  - removed recursive `$this->commands([...])` call from inside `Kernel::commands()` that caused infinite command registration loop during Artisan bootstrap.
  - retained standard command loading via `$this->load(__DIR__.'/Commands')` and `routes/console.php`.
  - cleaned the stale manual registration path for missing `WarmInquiryCache` command.
  - impact:
    - `php artisan optimize:clear` and other Artisan commands can bootstrap normally again,
    - prevents memory exhaustion during command discovery.
- QA note:
  - bootstrap isolation confirmed the failure was inside `Kernel::commands()`.
  - `php artisan optimize:clear` passed after the fix.

- Shared performance optimization baseline:
  - added `App\Support\SchemaInspector` for per-request memoization of repeated schema checks.
  - added `App\Support\CompanySettingsCache` and migrated auth/sidebar branding reads to shared cached data.
  - optimized `App\Services\ModuleService` with cached enabled-map/list reads and explicit `flushCache()` invalidation after module toggle.
  - optimized `App\Support\Currency` with cached currency metadata/options and explicit invalidation after currency mutations.
  - optimized `SidebarComposer`:
    - uses module enabled map instead of per-item module DB checks,
    - uses cached company settings and currency options,
    - caches quotation approval bell count briefly per user/role.
  - optimized `IndexStatsComposer` with short-lived stats card cache for module index pages.
  - optimized Super Admin dashboard aggregate payload and trend endpoint with short-lived cache.
  - added canonical performance standard documentation:
    - `docs/technical/PERFORMANCE_OPTIMIZATION_STANDARD.md`.
  - impact:
    - lower repeated DB/query overhead on shared layout requests,
    - faster sidebar/layout render path,
    - faster heavy dashboard response while retaining near-real-time data windows,
    - clearer cache invalidation standard for future feature work.
- QA note:
  - `php -l` passed for updated support classes, composers, services, and controllers.
  - `php artisan optimize:clear` passed.
  - `php artisan view:cache` passed.
  - `php artisan route:list` passed.

- Master layout mobile top spacing adjustment:
  - added `pt-6` (`1.5rem`) to `main.app-content` so the page header has breathing room below the sticky top navigation on mobile.
  - removed the temporary Super Admin dashboard content-grid top padding to avoid double spacing below the header.
  - impact:
    - page headers no longer sit flush against the sticky top navigation on mobile devices,
    - dashboard content spacing remains governed by the global page header/content structure.
- QA note:
  - `php artisan view:cache` passed.

- Global card spacing standardization:
  - added global `--app-card-gap: 0.75rem` (`gap-3`) in `resources/css/app.css`.
  - standardized repeated card/grid/stack containers to use the same card rhythm:
    - module grids,
    - module side/main columns,
    - index stat grids,
    - dashboard KPI grids,
    - responsive card lists,
    - direct app/superadmin card grids.
  - hardened the global spacing guard for legacy wrappers that contain cards:
    - grid/flex parents with direct card children are normalized to `gap-3`,
    - `space-y-4/5/6/8` card stacks are normalized to the global card gap,
    - direct sibling cards now keep `0.75rem` vertical rhythm even when older pages use local margin utilities.
  - added reusable `.app-card-stack` and `.app-card-row` helpers for future pages.
  - updated `docs/core/LAYOUT_GUIDE.md` to define `gap-3` as the global card/container spacing baseline and document the new helper classes.
  - impact:
    - card spacing is more compact and consistent across project pages,
    - future pages have a clear spacing standard instead of local `gap-5/gap-6/space-y-6` drift.
- QA note:
  - `php artisan view:cache` passed.
  - `npm.cmd run build` passed after CSS standardization.

- Food & Beverage pricing currency canonicalization (IDR persistence):
  - fixed create/edit F&B pricing persistence so `contract_rate` and fixed `markup` are always stored in IDR regardless of active display currency.
  - backend normalization now converts submitted display-currency values to IDR using current currency rate before publish-rate computation and persistence.
  - updated F&B form initial values (create/edit/copy) to render pricing fields in active display currency, then safely round-trip to IDR on submit.
  - percent markup behavior is preserved as percentage (not currency-converted), while fixed markup is converted to IDR.
  - impact:
    - switching top-nav currency (e.g., USD) no longer causes raw foreign-currency values to be persisted as if they were IDR,
    - F&B price data remains consistent with project-wide IDR canonical storage rule.
- QA note:
  - `php -l app/Http/Controllers/Admin/FoodBeverageController.php` passed.
  - `php artisan view:cache` passed.

- Cross-module pricing canonicalization rollout (IDR persistence baseline):
  - added reusable controller concern `NormalizesDisplayCurrencyToIdr` to standardize server-side display-currency -> IDR normalization.
  - applied canonical IDR persistence on create/edit flows for pricing modules:
    - Activities (`adult_contract_rate`, `child_contract_rate`, fixed `adult_markup`, fixed `child_markup`),
    - Transports (`contract_rate`, fixed `markup`, `overtime_rate`),
    - Tourist Attractions (`contract_rate_per_pax`, fixed `markup`),
    - Island Transfers (`contract_rate`, fixed `markup`),
    - Hotels seasonal prices (`contract_rate`, fixed `markup`, `kick_back`),
    - Food & Beverage (existing fix retained and refactored to shared concern).
  - synchronized form prefill values on edit/create partials to render stored IDR amounts in active display currency before submit:
    - `activities/_form`, `transports/_form`, `tourist-attractions/_form`, `island-transfers/_form`, `hotels/partials/_prices`, `food-beverages/_form`.
  - percent markup fields remain percentage-only and are not currency-converted.
  - impact:
    - all core service-pricing modules now persist monetary values in IDR consistently,
    - avoids double-conversion risk when editing existing records under non-IDR display currency.
- QA note:
  - `php -l` passed on updated controllers and shared concern.
  - `php artisan view:cache` passed after Blade updates.

- F&B meal period input upgrade (checkbox multi-session):
  - changed F&B create/edit `Meal Period` from free-text input to checkbox multi-select:
    - `Breakfast`,
    - `Lunch`,
    - `Tea Time`,
    - `Dinner`.
  - users can now select one, two, or all session options per package.
  - backend now accepts `meal_periods[]` and normalizes selection into canonical ordered storage text in `meal_period` (`Breakfast, Lunch, Tea Time, Dinner` format as applicable).
  - backward compatibility retained:
    - legacy payload `meal_period` string is still accepted and normalized into selection set.
  - impact:
    - avoids inconsistent manual meal-period typing,
    - improves data consistency for itinerary/F&B session usage.
- QA note:
  - `php -l app/Http/Controllers/Admin/FoodBeverageController.php` passed.
  - `php -l resources/views/modules/food-beverages/_form.blade.php` passed.
  - `php artisan view:cache` passed.

Date: 2026-04-20
Completed in this cycle:

- Date/time format hardening + CI guard:
  - added canonical formatter `\App\Support\DateTimeDisplay` usage across UI/PDF touchpoints for consistent display format.
  - standardized frontend datetime renderers to deterministic output `YYYY-MM-DD (HH:ii)` (non-locale-dependent) for:
    - global local-time renderer in layout,
    - quotation validation dynamic row updates,
    - itinerary create/edit inquiry preview.
  - added GitHub Actions workflow `.github/workflows/date-format-guard.yml`.
  - added guard script `scripts/ci/check-date-format.sh` to block non-standard patterns in PRs:
    - `diffForHumans()` in UI output,
    - non-standard PHP date format usage like `d M Y`, `M Y`, `l, j F Y`,
    - locale-dependent JS datetime rendering (`toLocaleString`, `toLocaleDateString`, `Intl.DateTimeFormat(undefined, ...)`).
  - updated project docs (`README.md`, `PROJECT_GUIDELINES.md`, `PROJECT_KNOWLEDGE_BASE.md`) with date/time standard and CI enforcement.
  - impact:
    - prevents future regressions on date/time display format,
    - guarantees consistent date rendering in web UI and PDF outputs,
    - enforces format compliance automatically on pull requests.

- Island Transfer documentation sync for cross-module stability:
  - completed full markdown review and aligned canonical docs for Island Transfer integration across itinerary, quotation validation, and PDF behavior.
  - updated `docs/technical/ISLAND_TRANSFER_MODULE.md` with:
    - quotation integration flow,
    - canonical `serviceable_type` and `itinerary_item_type` values,
    - validation + master-rate sync scope,
    - PDF itinerary/quotation consistency notes.
  - updated `docs/technical/ITINERARY_CREATE_EDIT_FLOW.md`:
    - added explicit schedule payload key `itinerary_island_transfer_items`,
    - clarified map preview rule for transfer segment (`route_geojson` priority, OSRM fallback).
  - updated `docs/technical/QUOTATION_VALIDATION_UAT_MATRIX.md` and `PROJECT_KNOWLEDGE_BASE.md`:
    - validation-required item list now explicitly includes `Island Transfer`.
  - updated `docs/technical/TECHNICAL_FIX_NOTES.md`:
    - recorded root cause and fix notes for quotation save errors related to invalid `serviceable_type` / `itinerary_item_type` after Island Transfer rollout.
- impact:
  - documentation source-of-truth is now consistent with current code behavior for Island Transfer in create/edit itinerary, quotation validation, and PDF outputs.
  - lowers risk of future regression caused by enum mismatch across quotation pipelines.

- Quotation validation realtime UX + performance optimization:
  - fixed stale validation progress after per-item AJAX save by ensuring progress is always calculated from latest DB state.
  - `Validate Quotation` button now appears immediately once progress reaches 100% (no longer requires `Save Progress` click).
  - reduced redundant validation sync passes in `QuotationValidationService`:
    - `saveItem` now syncs requirement for current item only,
    - `saveProgress`, `validateSelected`, and `finalize` avoid duplicate progress refresh,
    - `syncValidationRequirementsAndMasterRates` refreshes progress once at end of pipeline.
  - replaced in-memory validation progress counters with direct DB aggregate queries (`count/exists`) to reduce memory and response time on large quotation items.
  - removed heavy master-rate sync from non-validation view paths:
    - `quotations.show`,
    - `quotations.edit`,
    - quotation `approve` pre-check.
    These paths now use requirement sync only.
  - impact:
    - faster response on validation-heavy quotations,
    - clearer realtime behavior for validator users on finalization step,
    - reduced latency after clicking `Validate Quotation` before detail page is shown.

- Quotation validation rate period behavior alignment:
  - adjusted validation rate sync so rate records follow validity period upsert rules:
    - if an active rate period exists (`start_date <= today <= end_date`), update existing rate record,
    - if no active period exists (or existing period expired), create a new rate record.
  - applied to:
    - `service_rate_histories` entries for Activity, Food & Beverage, Island Transfer, Transport Unit, Tourist Attraction, and Hotel Room,
    - `hotel_prices` entries for hotel room rate source update.
  - impact:
    - avoids unnecessary duplicate period records,
    - keeps rate history aligned with active validity windows.

- Quotation finalize flow simplification:
  - optimized `Validate Quotation` step to run in lightweight mode:
    - no full item re-sync loop during finalize,
    - finalize now validates completion from DB progress and commits `validation_status` directly.
  - impact:
    - faster finalize response after all items have been validated,
    - reduced redundant workload on quotation with large validation item counts.

- Quotation validation finalize UX feedback:
  - added full-page loading overlay on `Validate Quotation` submit (finalize form).
  - finalize flow remains non-AJAX; AJAX is kept only for per-item `Validate`.
  - impact:
    - clearer submit feedback during reload/redirect phase,
    - reduced perceived slowness and duplicate-click behavior.
  - adjustment:
    - removed button-level spinner on `Validate Quotation`,
    - finalize now behaves as regular form submit and uses the global page spinner only (no page-local overlay) to avoid double-overlay stacking.

- Quotation detail validation transparency enhancement:
  - `Validation Progress` card on quotation detail now shows validator users involved in validation (supports multi-validator scenario).
  - includes per-validator validated item count and latest validation timestamp.
  - impact:
    - clearer audit visibility for collaborative validation workflow,
    - easier reviewer tracking without opening validation page.

Date: 2026-04-17
Completed in this cycle:

- Documentation full-sync (all markdown):
  - refreshed root source-of-truth docs (`README.md`, `PROJECT_GUIDELINES.md`, `PROJECT_KNOWLEDGE_BASE.md`, `VOYEX_CRM_AI_GUIDELINE.md`).
  - refreshed technical docs index (`docs/README.md`) and added consistent `Last Updated` metadata across markdown files.
  - updated approval and validation UAT matrices to match current behavior:
    - approval is permission-first with minimum two non-creator approvals,
    - validation flow is AJAX per-row and final validation visibility at 100% progress.

- Access control documentation alignment:
  - documented permission-first strategy for CRUD and non-CRUD actions.
  - documented dashboard redirect priority including `dashboard.superadmin.view`.
  - documented service-manager routes enforcement with `module.permission`.

- Database safety documentation hardening:
  - added explicit rule that testing must use isolated `.env.testing` database.
  - added prohibition notes for destructive commands on primary database (`migrate:fresh`, `db:wipe`, `migrate:refresh`).

- Developer superadmin bypass hardening:
  - `superadmin@example.com` is now treated as superadmin identity even without role binding.
  - centralized bypass through `User::isSuperAdmin()` and wired to Gate + permission/module middlewares + sidebar/role guards.
  - impact: developer account keeps full system access across pages/features/functions without dependency on role/permission records.

- System Modules strict enforcement hardening:
  - module toggle is now enforced universally (including superadmin identity) for access paths guarded by module/permission middleware.
  - disabled module now returns `404` from route access checks (`module`, `module.permission`, and `permission:module.*` pathways).
  - sidebar menu now consistently hides disabled modules for all users.
  - quotation approval notification widget now auto-hides when quotations module is disabled.
  - `service_manager` module is protected from disable action to prevent lockout of System Modules control center.

- Company branding asset activation fix:
  - fixed missing `public/storage` symlink by running `php artisan storage:link`, enabling browser access to uploaded files from `storage/app/public`.
  - master layout now renders uploaded company logo in sidebar header when `company_settings.logo_path` is available.
  - global `application-logo` component now uses uploaded company logo as primary source with SVG fallback.
  - guest layout now uses company name + uploaded favicon for page title/head branding consistency.
  - setup quick-start updated to include `php artisan storage:link`.
  - image public URL resolver for local `public` disk now returns relative `/storage/...` path (instead of host-bound URL), preventing host/port mismatch issues (for example `localhost` vs `localhost:8000`) that caused broken favicon/logo previews.

- Role & Permission coverage expansion for admin tools:
  - added dedicated permissions:
    - `services.map.view` (Service Map page),
    - `superadmin.access_matrix.view` (Access Matrix page).
  - wired route guards:
    - `services.map` now requires `services.map.view`,
    - `superadmin.access-matrix` now requires `superadmin.access_matrix.view`.
  - updated sidebar access checks to use these dedicated permissions.
  - added migration `2026_04_17_120000_add_service_map_and_access_matrix_permissions.php` so existing databases receive both permissions without full reseed.
  - improved role-form UI labels for these permissions:
    - `services.map.view` => `View Service Map`,
    - `superadmin.access_matrix.view` => `View Access Matrix`.
  - fixed route guard mismatch causing false `403` after enabling view permissions:
    - `services.map` now requires only `services.map.view` (plus module enabled),
    - `superadmin.access-matrix` accepts `superadmin.access_matrix.view` with legacy fallback `dashboard.superadmin.view`.

- Reservation dashboard data consistency hardening:
  - removed legacy booking status dependency (`confirmed`) and aligned dashboard booking queries to active booking lifecycle statuses (`processed`, `approved`, `final`).
  - fixed KPI data wiring for `Quotations Ready to Book` and `Upcoming Trips` by populating `kpis.ready_to_book` and `kpis.upcoming_trips` from controller.
  - tightened `Upcoming Trips` scope to the next 30 days so query behavior matches panel label.

- Seeder baseline consolidation for safer deploy:
  - added single-entry baseline seeder `ProjectBaselineSeeder` and wired `DatabaseSeeder` to call it.
  - retained `PermissionBaselineSeeder` for permission-only sync use case.
  - added deploy shortcut commands in `composer.json`:
    - `composer run db:baseline`
    - `composer run db:deploy-safe`
  - updated `README.md` with deploy baseline workflow.
  - impact: seed execution is simpler and less error-prone across environments.

- Inquiry index itinerary visibility enhancement:
  - Inquiry index now loads itinerary `status` in list eager-load.
  - itinerary label in Inquiry index updated to `Nama Itinerary (Status)` for desktop and mobile cards.
  - impact: users can see itinerary lifecycle state directly from Inquiry list without opening detail page.

- Inquiry assignee access parity with creator:
  - updated Inquiry ownership rule for mutation to `creator OR assigned user` (still permission-gated by `module.inquiries.update`).
  - inquiry communication and follow-up mutation checks now follow the same policy path.
  - impact: assigned PIC can edit and maintain inquiry communication/follow-up flow without requiring creator identity.

- Itinerary PDF item column cleanup:
  - removed item-level `description` rendering from `resources/views/pdf/itinerary.blade.php` in the `Item` column.
  - impact: PDF itinerary item rows are more concise and no longer show long description blocks under item names.

- Quotation-with-itinerary PDF consistency cleanup:
  - removed item-level `description` rendering from `resources/views/pdf/quotation_with_itinerary.blade.php` in the itinerary schedule `Item` column.
  - impact: itinerary schedule table in quotation PDF now matches itinerary PDF behavior (no item description block).

- Quotation validation button loading-state fix:
  - improved per-item validation button state handling on `resources/views/modules/quotations/validate.blade.php`.
  - when `Validate` is clicked, button label is hidden and spinner is shown consistently (including duplicated mobile/desktop action buttons for the same item).
  - added loading spinner state for `Save Progress` and `Validate Quotation` action buttons during submit.
  - impact: clearer submission feedback and reduced double-click risk during async validation save.

- Itinerary day point optionality update:
  - create/edit itinerary now allows `Day N Start Point` and `Day N End Point` to be left empty.
  - removed client-side blocking rule that previously required end point per day.
  - backend day-point normalization and validation now accept empty point type values and persist them as `null`.
  - impact: users can save itinerary schedule flow without forcing start/end point selection on every day.

- Itinerary create/edit quality hardening (error + performance):
  - fixed malformed HTML attribute in day start point options (`data-longitude` typo) that could break DOM dataset parsing.
  - removed duplicate hotel-room mapping query in `normalizeDayPoints()` to reduce unnecessary DB work on itinerary create/update submit.
  - validated Blade compile with `php artisan view:cache`.
  - impact: safer front-end behavior and faster backend normalization path for itinerary save.
  - refined ready-to-book quotation source to approved quotations without booking linkage (`whereDoesntHave('booking')`).
  - aligned recent bookings panel data with active booking statuses and removed unused `statusSummary` payload from reservation dashboard controller.
  - QA note:
    - `php -l app/Http/Controllers/Reservation/DashboardController.php` passed.
    - `php -l resources/views/reservation/dashboard.blade.php` passed.

- Test database safety hardening (critical):
  - enforced isolated test DB at `phpunit.xml` level:
    - `DB_CONNECTION=sqlite`
    - `DB_DATABASE=:memory:`
  - added runtime guard in `tests/CreatesApplication.php` to block test execution when testing environment points to a non-test database.
  - added `.env.testing` local safe defaults and updated `.gitignore` to ignore `.env.testing` from VCS.
  - impact:
    - prevents accidental `RefreshDatabase` wipes on primary/local main database during `php artisan test`.
  - QA note:
    - `php -l tests/CreatesApplication.php` passed.

- Test-suite DB risk elimination by removal:
  - removed all feature/module/auth/dashboard tests that used DB-mutating traits (`RefreshDatabase`, `DatabaseTransactions`) or inherited DB transaction test base.
  - removed `tests/Feature/Modules/ModuleSmokeTestCase.php` and all extending smoke/workflow tests to eliminate accidental DB writes/resets from test execution path.
  - current remaining tests are only non-DB placeholder examples (`tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`).
  - impact:
    - `php artisan test` no longer has project test files that mutate/reset application database.

- Inquiry edit access hardening (creator-only):
  - updated `InquiryPolicy::update` so edit/update inquiry is allowed only when:
    - user has `module.inquiries.update`, and
    - user is the record creator (`created_by` ownership check).
  - effect:
    - assignee/non-creator can no longer edit inquiry data even if they have update permission.
    - Inquiry edit button visibility (already using `@can`) now follows creator-only policy consistently.
  - governance:
    - documented owner-based mutation standard in `PROJECT_GUIDELINES.md` and `PROJECT_KNOWLEDGE_BASE.md` for future modules.
  - QA note:
    - `php -l app/Policies/InquiryPolicy.php` passed.

- Itinerary edit access hardening (creator-only):
  - updated `ItineraryPolicy::update` so edit/update itinerary is allowed only when:
    - user has `module.itineraries.update`, and
    - user is the record creator (`created_by` ownership check).
  - effect:
    - non-creator cannot edit itinerary even when they have itinerary update permission.
    - existing itinerary edit button visibility (using `@can`) now consistently follows creator-only policy.
  - governance:
    - owner-based mutation standard now explicitly mentions both Inquiry and Itinerary in core docs.
  - QA note:
    - `php -l app/Policies/ItineraryPolicy.php` passed.

- Quotation mutation access hardening (creator-only for edit/delete):
  - updated `QuotationPolicy::update` and `QuotationPolicy::delete` so quotation mutation is allowed only when:
    - user has module permission (`module.quotations.update/delete`), and
    - user is the quotation creator (`created_by` ownership check).
  - effect:
    - non-creator cannot edit/deactivate quotation data even with module update/delete permission.
    - quotation action visibility using `@can('update', $quotation)` / mutation guards via policy now consistently follows creator-only rule.
  - scope note:
    - approval workflow actions (`approve/reject/set pending/set final`) remain permission-based by workflow design and are not changed by this policy hardening.
  - governance:
    - owner-based mutation standard now explicitly includes Inquiry, Itinerary, and Quotation in core docs.
  - QA note:
    - `php -l app/Policies/QuotationPolicy.php` passed.

- Booking mutation access hardening (creator-only for edit/delete):
  - updated `BookingPolicy::update` and `BookingPolicy::delete` so booking mutation is allowed only when:
    - user has module permission (`module.bookings.update/delete`), and
    - user is the booking creator (`created_by` ownership check).
  - effect:
    - non-creator cannot edit/delete booking even with booking update/delete permission.
    - booking action visibility using `@can('update', $booking)` / `@can('delete', $booking)` now follows creator-only policy consistently.
  - QA note:
    - `php -l app/Policies/BookingPolicy.php` passed.

- Invoice module access note (current architecture):
  - confirmed Finance Invoice module remains read-only (`index/show`) with no mutation endpoints (`create/store/edit/update/destroy`) in active routes/controller.
  - governance:
    - documented read-only module standard in core guidelines to prevent accidental mutation-surface expansion without policy design.

- Role & Permission form enhancement for admin tools:
  - added dedicated `System Tools Permissions` section on role create/edit form.
  - surfaced and grouped critical non-module permissions:
    - `services.map.view` (`View Service Map`)
    - `superadmin.access_matrix.view` (`View Access Matrix`)
  - behavior:
    - both permissions are now easy to find and toggle directly from Role & Permission edit flow (no longer buried in generic other-permissions list).
  - QA note:
    - `php -l app/Http/Controllers/Admin/RoleController.php` passed.
    - `php -l resources/views/modules/roles/_form.blade.php` passed.
  - UI placement adjustment:
    - `View Service Map` and `View Access Matrix` are now rendered under `Other Permissions` (bottom section) per operator preference.

Date: 2026-04-16
Completed in this cycle:

- Itinerary airport filter accuracy fix (destination-based):
  - updated start/end point item destination matching from broad substring matching to token-based exact-word matching.
  - impact example:
    - destination `Bali` now matches Bali-related airport entries,
    - no longer incorrectly matches `Balikpapan`.
  - applied to day-point option filtering logic used by `Select start point item` and `Select end point item`.

- Itinerary day action rollback:
  - reverted `+ Add Item` placement back to original top-right position in day header row.
  - removed custom action-row relocation script that caused add-item layout instability.

- Itinerary day action layout refinement:
  - moved `+ Add Item` button to align with `Estimated travel time to end point (minutes)` row.
  - enforced placement order per day section:
    - schedule items list,
    - then travel-time input + `+ Add Item` inline on the right,
    - then `Day N End Point`.
  - button now stays on the right side of the travel-time input (always inline beside input).
  - button style updated to primary and height aligned with travel-time input control.

- Itinerary schedule wording update:
  - updated travel connector placeholder texts:
    - `Travel to next item (minutes)` -> `Estimated travel time to the next item (minutes)`
    - `Travel to End Point (minutes)` -> `Estimated travel time to end point (minutes)`.

- Itinerary transport unit option label refinement:
  - updated `Day N Transport Unit` select option text to `Brand Name (Seat Capacity)`.
  - brand source uses transport brand name when available, with safe fallback to unit name.

- Itinerary schedule-point select label simplification:
  - `Day N Start Point` and `Day N End Point` item select now show hotel option text as hotel name only.
  - `Select room` options now show room name only (without hotel prefix/view suffix).
  - applied to both start-point and end-point selectors in shared itinerary create/edit form.

- Itinerary day-point self-booked hotel flexibility (create/edit):
  - updated schedule day-point validation so `Start Point` / `End Point` item and room are no longer mandatory when point type is `hotel` and booking mode is `self`.
  - retained strict validation for arranged-hotel flow:
    - hotel item remains required,
    - room remains required,
    - room-hotel consistency is still enforced.
  - frontend behavior aligned in itinerary form:
    - when booking mode is `self`, point item becomes optional,
    - room selector/count are auto-disabled and can stay empty,
    - switching booking mode immediately re-syncs field required/disabled state.
  - applied on both create and edit itinerary pages (shared `_form` script).

- Global currency-input standard enforcement (all modules/pages):
  - enforced money-field detection globally in master layout for monetary inputs (`contract_rate`, `publish_rate`, `unit_price`, `markup`, `discount`, `total`, etc).
  - any detected monetary input now auto-applies:
    - left currency badge affix,
    - right-aligned numeric value,
    - grouped display formatting,
    - numeric-only normalization before submit.
  - standardized markup badge behavior globally:
    - `%` when paired `markup_type` is `percent`,
    - active currency symbol/code when `fixed`.
  - impact:
    - standard now applies beyond quotation validation and covers all pages using nominal inputs (including legacy plain inputs that were not yet wrapped by `x-money-input`).

- Project-wide nominal input standard formalization:
  - established `x-money-input` as mandatory component for nominal fields (price/rate/amount/fee/cost/discount/total).
  - locked UI convention: currency badge must use left affix (not right affix).
  - standardized nominal behavior:
    - display with readable grouped format,
    - submit payload normalized as numeric-only value.
  - documented markup badge contract:
    - `%` for percent markup,
    - active currency badge for fixed markup.
- Documentation updates to prevent standard drift:
  - updated `PROJECT_GUIDELINES.md` with mandatory `Standar Input Nominal`.
  - updated `VOYEX_CRM_AI_GUIDELINE.md` with nominal-input guard.
  - updated `PROJECT_KNOWLEDGE_BASE.md` section 7 with project-level nominal-input baseline.
  - updated `docs/core/LAYOUT_GUIDE.md` anti-drift section to include nominal standard.
  - added technical source-of-truth doc `docs/technical/NOMINAL_INPUT_STANDARD.md`.
  - updated `docs/README.md` technical map to include nominal-input standard reference.

Date: 2026-04-16
Completed in this cycle:

- Global money-input affix alignment:
  - standardized `x-money-input` component to render currency badge on left affix by default.
  - updated shared money-input CSS compatibility so quotation item layouts remain aligned for both left/right affix classes during transition.
  - impact scope: all pages using `resources/views/components/money-input.blade.php` now inherit left-side currency badge behavior.

- Quotation validation money-input badge standardization:
  - aligned validation-page nominal inputs with create/edit quotation money-input pattern.
  - adjusted badge placement to left affix on validation nominal inputs to avoid overlay with long numeric values.
  - added currency/code badge for contract-rate inputs in mobile and desktop variants.
  - added dynamic markup badge behavior:
    - `%` when markup type is `percent`,
    - active currency badge (`Rp/$/code`) when markup type is `fixed`.
  - implemented sync helpers in validation JS:
    - `refreshAllMoneyBadges()`,
    - `refreshMarkupBadgesForItem(itemId)`.

- Quotation validation currency alignment:
  - validation modal and validation item price display now follow active app currency (`window.appCurrency`) including symbol and locale formatting.
  - added IDR-to-display and display-to-IDR conversion in validation page JS so:
    - user sees values in selected currency,
    - submitted payload remains normalized in IDR for backend integrity.
  - updated `resources/views/modules/quotations/validate.blade.php` currency formatter and submit normalization flow for both AJAX save-item and save-progress actions.

- Quotation revalidation access rule update:
  - validation page access is now kept available for validation actors even after validation status reaches `valid`.
  - access is locked only when quotation status becomes `approved` or `final`.
  - implemented by aligning `canValidateQuotation` flag logic in:
    - `app/Http/Controllers/Sales/QuotationController.php` (`show` and `edit`).

- Quotation sidebar visibility enhancement (edit/detail):
  - added dedicated `Validation Progress` card in quotation edit and detail sidebar.
  - card now shows validation status, required item count, validated item count, progress percentage, and progress bar.
  - includes direct CTA to `Validate Quotation` page when user has validation access.

- Quotation Validation responsive standardization:
  - validation page now uses standardized responsive pattern:
    - mobile/tablet card grouping for validation items,
    - desktop table view (`xl+`) for dense operational data.
  - added reusable global CSS utility classes in `resources/css/app.css`:
    - `responsive-data-shell`, `responsive-data-mobile`, `responsive-data-desktop`,
    - `responsive-group-card`, `responsive-group-header`, `responsive-item-card`,
    - `module-kpi-grid`, `module-action-row`.
  - applied shared utility classes to `resources/views/modules/quotations/validate.blade.php` for KPI grid, grouped list, and action row consistency.
  - updated standards documents so responsive behavior becomes mandatory baseline for existing and future pages:
    - `docs/core/LAYOUT_GUIDE.md`,
    - `PROJECT_GUIDELINES.md`,
    - `VOYEX_CRM_AI_GUIDELINE.md`.

- Quotation validation UX refinement (high-usage operational flow):
  - validation table grouped by `Day N` using section rows for better scanability on large quotations.
  - validation table column order standardized to:
    `Mark Validated -> Type -> Vendor/Provider/Item -> Description -> QTY -> Contract Rate -> Markup Type -> Markup -> Validated by -> Validation Status -> Actions`.
  - item labels readability improvements:
    - type labels mapped (`Food and Beverage`, `Tourist Attraction`, `Transport`, `Hotel`).
    - description simplified to item name only.
    - vendor/provider column behavior tuned by type:
      - Activity/Transport/F&B: vendor/provider name,
      - Hotel: hotel name,
      - room detail shown in description.
  - modal trigger moved from description to `Vendor/Provider/Item` column.
  - removed obsolete hint text for description click interaction.
  - modal detail title format updated to:
    `Day N - Item Type - Item Name`,
    including readable item type mapping (`Food and Beverage`, `Tourist Attraction`, `Transport`).
  - modal timestamp formatting updated to:
    `Updated at: yyyy-mm-dd (hh:ii)`.
  - validation row action copy streamlined (`Save Item` => `Validate`) and success inline text noise removed.

- Quotation create/edit hardening and consistency:
  - `Contract Rate`, `Markup Type`, and `Markup` on quotation item rows are now read-only in create/edit to enforce rate governance via validation flow.
  - inquiry detail notes rendering aligned:
    - create page now renders sanitized HTML notes (read-only), matching edit behavior.

- Quotation lifecycle visibility behavior:
  - quotation index now displays active (non-deactivated) data only.
  - `My Quotation` keeps showing both active and deactivated records.
  - deactivated quotations now present status badge as `inactive` in listing/detail views.
  - activate/deactivate action now redirects back to originating page context.

- Documentation updates:
  - updated UAT matrix:
    - `docs/technical/QUOTATION_VALIDATION_UAT_MATRIX.md`
    to reflect current UI flow (AJAX per-row validate, vendor/provider modal trigger, validate button visibility rule, modal title format).
  - removed unused legacy root markdown files to eliminate stale duplication:
    - `ACTIVITY_LOG_FIX.md`
    - `ANALYSIS_REPORT.md`
    - `CHEAT_SHEET.md`
    - `ITINERARY_CREATE_EDIT_FLOW.md`
    - `ITINERARY_DETAIL_MAP_ARCHITECTURE.md`
    - `LAYOUT_GUIDE.md`
    - `modul.md`
    - `PROJECT_AUDIT_ARCHIVE.md`
    - `QUICK_SUMMARY.md`
    - `QUOTATION_APPROVAL_UAT_MATRIX.md`
    - `QUOTATION_VALIDATION_UAT_MATRIX.md` (root copy)
    - `SIDEBAR_COLLAPSE_FIX.md`
    - `TECHNICAL_FIX_NOTES.md`
  - updated documentation map:
    - `README.md` (added validation UAT reference + cleanup rule)
    - `docs/README.md` (canonical maintenance rule and source-of-truth boundary)
    - `PROJECT_KNOWLEDGE_BASE.md` (removed obsolete pointer references)
    - `docs/archive/PROJECT_AUDIT_ARCHIVE.md` (archive note adjusted post-cleanup).

Date: 2026-04-15
Completed in this cycle:

- Quotation validation performance improvement (lazy modal detail API):
  - added JSON endpoint for on-demand item detail in validation page:
    - `GET /quotations/{quotation}/validate/items/{item}/detail-json`
    - controller: `app/Http/Controllers/Sales/QuotationValidationController.php::itemDetailJson(...)`.
  - refactored validation modal rendering on:
    - `resources/views/modules/quotations/validate.blade.php`
    so item detail, vendor/contact, and history are fetched only when description is clicked (no full pre-render for all items).
  - added backend detail payload builder:
    - `app/Services/QuotationValidationService.php::buildValidationItemDetail(...)`.

- Quotation validation UAT documentation rollout:
  - added dedicated UAT matrix:
    - `docs/technical/QUOTATION_VALIDATION_UAT_MATRIX.md`
    covering access control, save-progress, partial/valid transitions, approval guard, source-rate update checks, audit trail, and performance checkpoint.
  - updated documentation map:
    - `docs/README.md` now includes quotation validation UAT reference.

- QA note:
  - `php -l` passed for updated validation service/controller and Blade wiring.
  - `php artisan test tests/Feature/Modules/QuotationValidationWorkflowTest.php` passed.
  - `php artisan test tests/Feature/Modules/QuotationsGlobalDiscountRoleTest.php` passed.
  - `php artisan view:cache` passed.

Date: 2026-04-13
Completed in this cycle:

- Services map Vite manifest fix:
  - resolved runtime error:
    `Unable to locate file in Vite manifest: resources/js/service-map.js`
    on `modules/services/map`.
  - root cause: `resources/js/service-map.js` was referenced as a standalone Vite entry in Blade, but not registered in Vite input manifest.
  - fix implemented by bundling `service-map.js` through main app bundle:
    - added import in `resources/js/app.js`
    - removed standalone `@vite('resources/js/service-map.js')` from `resources/views/modules/services/map.blade.php`.
- QA note:
  - `php artisan view:cache` passed.
  - local `npm run build` could not be fully executed in current environment due host execution policy/sandbox restriction; deployment environment build is required after pull.

- Quotation lifecycle alignment (Final/Pending synchronization to Itinerary + Inquiry):
  - updated quotation-linked status sync so:
    - `quotation.status = final` forces related `itinerary.status = final` and `inquiry.status = final`,
    - non-final quotation states (including `pending` and `rejected`) force related `itinerary.status = processed` and `inquiry.status = processed`.
  - implemented centralized status propagation in:
    - `app/Http/Controllers/Sales/QuotationController.php` via `syncLinkedLifecycleStatusesForQuotation(...)`.
  - updated itinerary lifecycle logic in `app/Models/Itinerary.php`:
    - removed hard immutable-final behavior so itinerary can return from `final` to `processed` when quotation is no longer `final` (required after reject).
  - enabled reject flow for final quotation by Manager/Director:
    - `reject` no longer blocked by final status,
    - reject now unlocks linked inquiry/itinerary by pushing them to `processed`.
  - tightened lock checks in:
    - `app/Http/Controllers/Sales/InquiryController.php`
    - `app/Http/Controllers/Admin/ItineraryController.php`
    so quotation `approved` or `final` both treated as locked states.
- QA note:
  - `php -l app/Models/Itinerary.php` passed.
  - `php -l app/Http/Controllers/Sales/QuotationController.php` passed.
  - `php -l app/Http/Controllers/Sales/InquiryController.php` passed.
  - `php -l app/Http/Controllers/Admin/ItineraryController.php` passed.
  - `php artisan view:cache` passed.

- Image delivery performance standardization (thumbnail-first + auto-regenerate):
  - introduced centralized thumbnail resolver API in `app/Support/ImageThumbnailGenerator.php`:
    - `resolvePublicUrl(...)` for thumbnail-first rendering,
    - `resolveOriginalPublicUrl(...)` for original fallback,
    - `normalizeStoredPath(...)` for consistent storage path normalization.
  - implemented lazy thumbnail regeneration flow:
    - if thumbnail is missing while image is requested, system generates thumbnail from original and reuses it for subsequent requests.
  - applied this standard to active image-rendering views (auth/company branding + module forms/show pages touched in this cycle), replacing direct storage asset usage in those paths.
  - extended PDF image pipelines in:
    - `app/Http/Controllers/Admin/ItineraryController.php`
    - `app/Http/Controllers/Sales/QuotationController.php`
    so missing thumbnails are regenerated before falling back to original image data URI.
  - added operational backfill command:
    - `php artisan images:generate-thumbnails`
    implemented in `app/Console/Commands/GenerateImageThumbnails.php`.
  - added technical standard document:
    - `docs/technical/IMAGE_THUMBNAIL_STANDARD.md`
    and registered it in `docs/README.md`.
- QA note:
  - `php -l app/Support/ImageThumbnailGenerator.php` passed.
  - `php -l app/Console/Commands/GenerateImageThumbnails.php` passed.
  - `php -l app/Http/View/CompanyBrandComposer.php` passed.
  - `php artisan view:cache` passed.
  - command discovery confirmed for `images:generate-thumbnails`.
  - operational backfill executed successfully:
    - `php artisan images:generate-thumbnails --disk=public --width=360 --height=240`
    - result: processed `1333`, generated `392`, skipped `941`.

- English UI standardization phase-5 (create/edit/show completion + standardization policy):
  - completed translation-key migration for remaining `create/edit/show` pages in modules area, including `company-settings/edit`.
  - converted company settings form labels, helper texts, auth-theme labels, map section title, map hint messages, and action button text into `ui.*` translation keys.
  - updated map location partial (`modules/company-settings/partials/_location-map.blade.php`) so runtime map hints also use translation keys.
  - expanded `lang/en/ui.php` with new shared and module keys required by final cleanup (company settings, itinerary show labels, quotation show statuses, activity/hotel/airport detail labels, etc.).
  - added formal implementation standard document:
    - `docs/technical/I18N_TRANSLATION_STANDARD.md`
    - and registered it in `docs/README.md`.
  - enforcement baseline check executed:
    - all files under `resources/views/modules/**/{create,edit,show}.blade.php` now reference `ui.*` keys,
    - no missing `ui.*` key references detected in those pages.
- QA note:
  - `php -l lang/en/ui.php` passed.
  - `php artisan view:cache` passed after phase-5 translation and standards update.

Date: 2026-04-13
Completed in this cycle:

- English UI standardization phase-4 (non-index UI text cleanup):
  - converted remaining Indonesian UI copy to English across form/create/help/error/email/map-hint surfaces.
  - major areas updated:
    - quotation form status/validation messages and itinerary item sync hints,
    - customer/inquiry form validation/help copy,
    - map interaction hints in vendor/airport/hotel/company settings location widgets,
    - create/edit helper copy in modules (`airports`, `bookings`, `currencies`, `destinations`, `vendors`, `users`, `transports`, `activities`, `tourist-attractions`, `hotels`, `inquiries`, `roles`),
    - itinerary include/exclude placeholders and validation alert copy,
    - role form/create/edit helper text,
    - super admin/admin/finance/editor dashboard subtitle/help copy,
    - follow-up reminder email template,
    - 403 error page subtitle/body/action labels.
  - additional repository-wide scan pass executed to detect Indonesian literals in `resources/views/**/*.blade.php`, then applied targeted cleanup for detected entries.
- QA note:
  - `php -l` passed for all changed PHP/Blade files in this cycle.
  - `php artisan view:cache` passed after phase-4 copy cleanup.

Date: 2026-04-13
Completed in this cycle:

- English UI standardization phase-3 (additional module index rollout):
  - extended translation registry `lang/en/ui.php` for additional shared labels/entities/modules:
    - new common keys (location/country/destination/rates/permissions/clone/duplicate/active/inactive, etc.),
    - new entity keys (currencies, destinations, vendors, airports, transport services, tourist attractions, activities, itineraries, invoices, hotels, roles),
    - new module dictionaries for:
      - `currencies`, `destinations`, `vendors`, `airports`, `transports`,
      - `tourist_attractions`, `activities`, `itineraries`, `invoices`, `hotels`, `roles`.
  - refactored additional index/list pages from hardcoded literals to translation keys:
    - `resources/views/modules/currencies/index.blade.php`,
    - `resources/views/modules/destinations/index.blade.php`,
    - `resources/views/modules/vendors/index.blade.php`,
    - `resources/views/modules/airports/index.blade.php`,
    - `resources/views/modules/transports/index.blade.php`,
    - `resources/views/modules/tourist-attractions/index.blade.php`,
    - `resources/views/modules/tourist-attractions/partials/_index-results.blade.php`,
    - `resources/views/modules/activities/index.blade.php`,
    - `resources/views/modules/activities/partials/_index-results.blade.php`,
    - `resources/views/modules/itineraries/index.blade.php`,
    - `resources/views/modules/invoices/index.blade.php`,
    - `resources/views/modules/hotels/index.blade.php`,
    - `resources/views/modules/hotels/partials/_index-results.blade.php`,
    - `resources/views/modules/roles/index.blade.php`,
    - `resources/views/modules/roles/partials/_index-results.blade.php`.
- QA note:
  - `php -l` passed for all updated Blade files and `lang/en/ui.php`.
  - `php artisan view:cache` passed after phase-3 translation refactor.

Date: 2026-04-13
Completed in this cycle:

- English UI standardization phase-2 (module index rollout):
  - extended translation registry in `lang/en/ui.php` for reusable index/common/entities/module labels:
    - common actions/labels (`reset`, `filters`, `actions`, `status`, `priority`, `deadline`, `assigned`, etc.),
    - index helpers (`per_page_option`, `no_data_available`, `refine_list_quickly`),
    - entity labels (`customers`, `inquiries`, `quotations`, `bookings`, `employees`, `itinerary`),
    - module-specific labels for users, customers, inquiries, quotations, and bookings pages.
  - refactored module list pages to translation keys (replacing hardcoded UI literals):
    - `resources/views/modules/users/index.blade.php`,
    - `resources/views/modules/customers/index.blade.php`,
    - `resources/views/modules/inquiries/index.blade.php`,
    - `resources/views/modules/quotations/index.blade.php`,
    - `resources/views/modules/bookings/index.blade.php`.
  - completed quotations translation cleanup by replacing remaining hardcoded activate/deactivate confirm text with:
    - `ui.modules.quotations.confirm_activate`,
    - `ui.modules.quotations.confirm_deactivate`.
- QA note:
  - `php -l` passed for all updated Blade files and `lang/en/ui.php`.
  - `php artisan view:cache` passed after phase-2 translation refactor.

Date: 2026-04-13
Completed in this cycle:

- English UI standardization phase-1 (translation-key rollout):
  - added new translation registry `lang/en/ui.php` as centralized source for custom UI strings:
    - auth page titles/subtitles/forms/spinner states/messages,
    - common action labels,
    - quotation comments labels/placeholders/empty states.
  - refactored auth views to use translation keys instead of hardcoded literals:
    - `resources/views/auth/login.blade.php`,
    - `resources/views/auth/forgot-password.blade.php`,
    - `resources/views/auth/reset-password.blade.php`.
  - refactored quotation comments panel to use translation keys and pluralized count via `trans_choice()`:
    - `resources/views/partials/_quotation-comments.blade.php`.
  - aligned password-reset feedback messages in controller to translation keys:
    - `app/Http/Controllers/Auth/PasswordResetLinkController.php`.
- QA note:
  - `php -l` passed for updated PHP/Blade files and new language file.
  - `php artisan view:cache` passed after translation refactor.

Date: 2026-04-13
Completed in this cycle:

- Auth submit spinner UX for Login and Forgot Password:
  - added submit-state loading UX on `auth.login` and `auth.forgot-password` forms:
    - prevents double submit during request lifecycle,
    - disables submit button while processing,
    - updates button text (`Signing In...` / `Sending Link...`),
    - shows inline button spinner.
  - added full-page auth overlay spinner (`.auth-page-spinner`) shown on form submit until response/redirect.
  - implemented `pageshow` reset guard so spinner/button state is restored correctly when user navigates back.
- Styling additions in `public/assets/css/auth.css`:
  - `.btn-primary.is-loading`, `.auth-btn-spinner`,
  - `.auth-page-spinner` and its inner ring/text states,
  - `@keyframes auth-spin`.
- QA note:
  - `php -l` passed for updated auth Blade files and auth stylesheet.
  - `php artisan view:cache` passed.

Date: 2026-04-13
Completed in this cycle:

- Auth UI simplification (background image removal):
  - removed left-panel illustration images from `auth.login`, `auth.forgot-password`, and `auth.reset-password`.
  - left panel now relies on gradient/theme styling only (no background image element rendered).
- QA note:
  - `php -l` passed for updated auth Blade files.
  - `php artisan view:cache` passed.

Date: 2026-04-13
Completed in this cycle:

- Auth left-panel visual refresh for Login and Forgot Password:
  - redesigned left-side content to show context-relevant information per page:
    - Login: workflow/value highlights for daily CRM operations.
    - Forgot Password: clear 3-step recovery flow for better UX guidance.
  - modernized auth-left background with layered gradients, soft glass cards, and decorative shapes for a cleaner premium look.
  - improved auth illustration relevance:
    - login uses workflow-themed illustration treatment.
    - forgot-password uses dedicated recovery-support image (`public/assets/images/password-reset-support.jfif`).
  - added new reusable auth-left UI styles in `public/assets/css/auth.css`:
    - `.auth-context-list`, `.auth-context-list--steps`,
    - `.auth-left--login`, `.auth-left--security`,
    - `.auth-illustration--login`, `.auth-illustration--security`.
- QA note:
  - `php -l` passed for updated auth Blade files and auth stylesheet.
  - `php artisan view:cache` passed after UI refresh.

Date: 2026-04-13
Completed in this cycle:

- Auth branding & forgot-password UX modernization:
  - upgraded `auth.forgot-password` and `auth.reset-password` views to modern split-layout UI aligned with custom auth theme.
  - refreshed `auth.login` UI structure to use the same branding primitives and auth theme variables for consistency.
  - all auth branding data now comes from `company_settings` via `CompanyBrandComposer`: company name, tagline, footer note, logo, favicon, and auth theme colors.
- Database-driven auth theme support:
  - added migration `2026_04_13_110000_add_auth_theme_fields_to_company_settings_table.php` to store auth-specific colors:
    - `auth_primary_color`
    - `auth_primary_hover_color`
    - `auth_background_from_color`
    - `auth_background_to_color`
    - `auth_card_background_color`
    - `auth_card_border_color`
  - added validation + normalization in `CompanySettingController` and editable color-picker fields in Company Settings UI.
  - updated `CompanySetting` model fillable fields to include all new auth theme attributes.
- Composer wiring update:
  - `CompanyBrandComposer` is now registered for `auth.login`, `auth.forgot-password`, and `auth.reset-password`.
- QA note:
  - `php -l` passed for updated PHP and Blade files.
  - `php artisan route:list --path=forgot-password -v` confirms route + throttle middleware unchanged and active.
  - `php artisan view:cache` passed after auth view and styling updates.

Date: 2026-04-13
Completed in this cycle:

- Password reset UX and security hardening:
  - enabled visible `Forgot Password?` entry point on custom login page (`resources/views/auth/login.blade.php`) so users can start reset flow directly.
  - added throttling middleware (`throttle:6,1`) to `POST forgot-password` and `POST reset-password` endpoints in `routes/auth.php`.
  - hardened password reset link response in `PasswordResetLinkController` to prevent user-email enumeration by returning a generic success message for registered/unregistered emails.
  - retained explicit throttling feedback (`Please wait before retrying.`) when request rate limit is hit.
- QA note:
  - `php -l` passed for `app/Http/Controllers/Auth/PasswordResetLinkController.php`, `routes/auth.php`, `resources/views/auth/login.blade.php`.
  - `php artisan route:list --path=forgot-password -v` confirms `ThrottleRequests:6,1` middleware on `password.email`.
  - `php artisan route:list --path=reset-password -v` confirms `ThrottleRequests:6,1` middleware on `password.store`.

Date: 2026-04-10
Completed in this cycle:

- Quotation final status lifecycle enhancement:
  - added manual `Set Final` action (`quotations.set-final`) restricted to quotation creator.
  - `Set Final` only allowed when current quotation status is `approved`.
  - added auto-finalization for `approved` quotations when `validity_date` is before current date.
  - non-`approved` statuses are intentionally left unchanged when expired.
- Quotation UI behavior alignment:
  - quotation show/edit validation panel now shows creator `Set Final` action in approved state.
  - quotation PDF action now available for both `approved` and `final` statuses.
- Quotation ownership hardening:
  - quotation data mutation access (`edit`, `update`, `deactivate/activate`, `global discount`) is now restricted to quotation creator only.
  - manager/director can no longer edit quotation data created by other users.
- Approved quotation edit behavior adjustment:
  - quotation with `approved` status can still be edited by its creator (blocked only when status is `final`).
  - after creator updates an `approved` quotation, status is auto-reset to `pending` and approval metadata is cleared for re-approval flow.
- Quotation edit itinerary selector fix:
  - linked itinerary now remains visible in edit form selector even when itinerary status is `final` or `is_active = false`.
  - prevents false empty-state message ("Belum ada itinerary aktif yang siap dipakai untuk quotation.") on linked quotations.
- Quotation listing scope split:
  - `quotations.index` now focuses on published outcomes only (`approved` and `final`).
  - added dedicated `quotations.my` page so each user can manage all quotations they created across statuses.
  - quotation export now supports scope-aware behavior (`published` and `my`) to match visible list context.
- Sidebar navigation update:
  - added `My Quotations` entry under Reservations for direct access to creator-owned quotation management.
- Itinerary duration guard hardening:
  - create/edit itinerary now enforces duration limits: `duration_days` min 1 max 7, `duration_nights` min 0 max 6.
  - itinerary form inputs now include corresponding HTML min/max constraints.
  - client-side duration sync now clamps values to rule limits to prevent out-of-range day generation.
- Cross-module consistency guard:
  - itinerary lifecycle sync now treats quotation status `final` as final-equivalent to avoid status downgrade.
- QA note:
  - `php -l` passed for `app/Http/Controllers/Sales/QuotationController.php`, `app/Models/Itinerary.php`, `routes/web.php`.
  - `php artisan test tests/Feature/Modules/QuotationsGlobalDiscountRoleTest.php` passed (19 tests).
  - `php artisan view:cache` passed after Blade updates.

Date: 2026-04-10
Completed in this cycle:

- Profile page safety UI adjustment:
  - removed `Delete Account` panel include from `resources/views/profile/edit.blade.php`.
  - profile update and password update panels remain unchanged.
  - `profile.destroy` route/controller were intentionally left intact to avoid auth-flow regression.
- Tourist Attraction gallery image durability hardening:
  - improved `ImageThumbnailGenerator::processAndGenerate()` fail-safe so original upload is retained when processed-file write is not persisted.
  - hardened `TouristAttractionController::storeGalleryImages()` to persist only gallery paths that actually exist on `public` disk (prevent DB path drift to missing files).
  - update flow now auto-cleans stale tourist-attraction gallery references whose files are already missing on disk.
  - updated tourist-attraction edit gallery preview rendering to check storage existence before emitting image URL, reducing broken-image 404 loops in UI.
- Top navigation currency selector alignment update:
  - added dedicated class `nav-currency-select` to center selected currency text in the top-nav switch.
  - switched to custom caret icon overlay to keep visual centering stable across browsers.
- QA note:
  - verified profile page still renders Update Profile + Update Password forms.
  - `php -l` passed for `app/Support/ImageThumbnailGenerator.php` and `app/Http/Controllers/Admin/TouristAttractionController.php`.
  - `php artisan view:cache` passed after Blade update.

Date: 2026-04-09
Completed in this cycle:

- Performed full markdown documentation audit and deduplication across repository root.
- Consolidated overlapping docs into a clearer hierarchy:
  - `PROJECT_KNOWLEDGE_BASE.md` remains source of truth,
  - `PROJECT_GUIDELINES.md` focused to execution protocol and governance,
  - `README.md` simplified to quick start + doc map.
- Added consolidated technical fix reference:
  - new `docs/technical/TECHNICAL_FIX_NOTES.md` for merged fix notes.
- Added archive pointer for older duplicated snapshots:
  - new `docs/archive/PROJECT_AUDIT_ARCHIVE.md`,
  - `ANALYSIS_REPORT.md` and `QUICK_SUMMARY.md` converted to archived pointers.
- Converted `ACTIVITY_LOG_FIX.md`, `SIDEBAR_COLLAPSE_FIX.md`, and `modul.md` into lightweight pointer docs to prevent duplicate maintenance.
- Synced `PROJECT_KNOWLEDGE_BASE.md` version/date and document map section with new consolidated structure.
- Performed phase-2 consolidation on technical docs:
  - rewrote `ITINERARY_CREATE_EDIT_FLOW.md` to remove repeated/legacy notes and keep focused create/edit flow guidance,
  - streamlined `LAYOUT_GUIDE.md` into baseline layout patterns only,
  - reduced duplication in `PROJECT_KNOWLEDGE_BASE.md` section 8 by converting deep implementation notes into concise summaries + pointers.
- Performed phase-3 documentation structure migration:
  - created `docs/` hierarchy (`core`, `technical`, `archive`, `changelog`) with central map at `docs/README.md`,
  - moved canonical technical docs to `docs/technical/*` and layout guide to `docs/core/LAYOUT_GUIDE.md`,
  - moved archive references to `docs/archive/*` and historical roadmap entries to `docs/changelog/ROADMAP_CHANGELOG_ARCHIVE.md`,
  - retained legacy root filenames as compatibility pointers.
- Performed phase-4 changelog archive normalization:
  - standardized archive entries into heading-based sections with a clear entry index,
  - preserved original historical content while improving scan/read speed,
  - added archive note clarifying historical path wording may reflect pre-migration locations.
- Activity Timeline pagination enhancement (no full page reload):
  - implemented AJAX pagination handler in `resources/views/components/activity-timeline.blade.php`,
  - timeline pagination links are now rendered inside the component and intercepted via fetch + partial panel replacement,
  - optimized to fragment mode: Inquiry/Itinerary/Quotation show+edit now return timeline panel HTML only when header `X-Activity-Timeline-Ajax: 1` is present (`X-Activity-Timeline-Fragment: 1` response),
  - applied across Inquiry/Itinerary/Quotation show+edit pages by removing external timeline paginator rendering.
- QA note:
  - verified all root `.md` files are still present and readable,
  - verified canonical docs in `docs/` are readable and pointer docs resolve correctly,
  - `php -l` passed for updated controllers (`ItineraryController`, `InquiryController`, `QuotationController`),
  - `php artisan view:cache` passed after activity timeline pagination update.

Date: 2026-04-16
Completed in this cycle:

- Role & Permission hardening (permission-first access control):
  - super-admin privacy hardening:
    - `Super Admin` role/user is hidden from non-superadmin role-management surfaces.
    - non-superadmin cannot access/edit/delete `Super Admin` user/role even via direct URL.
    - role template cloning for non-superadmin excludes `Super Admin` template.
    - error responses for protected Super Admin targets are normalized to non-disclosing behavior (`404`).
    - UI identity masking applied on non-admin modules: when historical records reference a super-admin user, displayed name is masked as `System` for non-superadmin viewers.
    - non-superadmin dashboard/user counters and creator filters now exclude super-admin user/role data.
    - roles & permissions screen hardening:
      - non-superadmin role search/list now enforces hidden `Super Admin` role even under keyword search.
      - role index KPI cards for non-superadmin are based on superadmin-excluded dataset.
  - super-admin full-access baseline:
    - global Gate `before` allows `Super Admin` all abilities without requiring explicit permission mapping.
  - sidebar filtering now prioritizes permission/module access; static role constraints are enforced only for explicit role-only entries.
  - fixed hidden-menu issue where users (e.g., Director) with full module permissions still could not see some sidebar features due to hardcoded role lists.
  - `module.permission` middleware is now fully CRUD-permission driven; removed hardcoded delete restriction to Super Admin.
  - stage-2 non-CRUD hardening completed for dashboard/quotation flow:
    - dashboard redirect now uses dashboard permissions priority instead of role checks.
    - quotation approval/reject/set-pending/global-discount/validation routes now guarded by specific permissions (`quotations.approve`, `quotations.reject`, `quotations.set_pending`, `quotations.global_discount`, `quotations.validate`).
    - quotation show/edit action visibility now follows permission checks (no role hardcode).
    - quotation approval role resolution and approval bell context now derive from permissions (not role hardcode).
    - quotation validation actor/policy now use `quotations.validate` permission.
  - updated currency rate update authorization to use `module.currencies.update` permission instead of hardcoded role checks.
  - aligned UI action visibility to permission checks on key pages:
    - `currencies` (bulk update + delete actions)
    - `users` (delete action)
    - `roles` list partial (delete action)
  - added regression tests for:
    - sidebar permission-first behavior
    - module delete access by `module.*.delete` permission
- QA note:
  - `php artisan test tests/Feature/Modules/RolePermissionAccessControlTest.php` passed.
  - `php artisan view:cache` passed.

- Itinerary Day Card visual consistency standardization:
  - Day 1 card is now enforced as the visual baseline for all Day N cards in create/edit itinerary.
  - standardized key wrappers and controls (`day card`, point cards, primary add-item button, core input/select controls) for cloned and existing Day sections.
  - removed per-point theme color switching (`theme-airport` / `theme-hotel`) so each Day card stays visually consistent.
- QA note:
  - `php artisan view:cache` passed after Blade/JS updates.

Historical detailed entries moved to:
- docs/changelog/ROADMAP_CHANGELOG_ARCHIVE.md

- Reservation dashboard: added short-term caching for heavy booking queries and weekly trend data (Cache TTL 120s) to improve dashboard responsiveness; added feature test `tests/Feature/Dashboard/ReservationDashboardTest.php` to verify permission guard and rendering. (Controller: `app/Http/Controllers/Reservation/DashboardController.php`, View: `resources/views/reservation/dashboard.blade.php`).
Date: 2026-04-29

Completed in this cycle:

- Itinerary Day Planner F&B meal-availability alignment:
  - create/edit itinerary Day Planner now filters F&B choices by meal slot inferred from row `start_time`:
    - `< 11:00` => Breakfast,
    - `11:00 - 15:59` => Lunch,
    - `>= 16:00` => Dinner.
  - F&B suggestion payload and rendered select options now carry meal-period metadata for fast client-side filtering.
  - added backend guard in `ItineraryController::validateFoodBeverageItems()` to reject mismatched F&B vs meal slot at submit time.
  - backward compatibility retained: F&B master rows with empty `meal_period` are treated as all-day available.
- Documentation sync:
  - updated `docs/technical/ITINERARY_CREATE_EDIT_FLOW.md`.
  - added fix note `docs/technical/TECHNICAL_FIX_NOTES.md` section 44.

Date: 2026-06-15

Completed in this cycle:

- Controller-first index rendering refactor:
  - moved index-page presentation shaping from Blade into controllers for key heavy modules:
    - `InquiryController` / `inquiries.index`
    - `BookingController` / `bookings.index`
    - `PaymentController` / `payments.index`
    - `FoodBeverageController` / `food-beverages.index`
    - `QuotationController` / `quotations.index`
    - `IslandTransferController` / `island-transfers.index`
    - `ItineraryController` / `itineraries.index`
    - `ServiceController` / `services.index`
    - `CustomerController` / `customers.index`
    - `AirportController` / `airports.index`
    - `DestinationController` / `destinations.index`
    - `TransportController` / `transports.index`
  - controller now prepares final tab metadata, metric cards, row payloads, datalist suggestions, meal badges, and action-visibility flags before view rendering.
  - reduced duplicated desktop/mobile per-row branching inside Blade templates.
  - retained paginators in controller response for Laravel pagination links while moving row transformation work out of the templates.
- Remaining likely follow-up candidates for next cleanup batch:
  - any remaining index pages that still compute activation/toggle presentation inline in Blade
  - secondary cleanup for other older admin master-data index pages that still do compact row-state formatting directly in views
  - continue extracting repeated nested desktop/mobile fragments into partials on the heaviest index pages to reduce Blade syntax fragility
- Vendor index stabilization follow-through:
  - preserved earlier vendor row-presentation refactor in `VendorController` / `vendors.index` as the baseline pattern for other index pages.
- QA note:
  - `php -l` passed for updated controllers:
    - `app/Http/Controllers/Sales/InquiryController.php`
    - `app/Http/Controllers/BookingController.php`
    - `app/Http/Controllers/Finance/PaymentController.php`
    - `app/Http/Controllers/Admin/FoodBeverageController.php`
    - `app/Http/Controllers/Admin/ServiceController.php`
    - `app/Http/Controllers/Sales/CustomerController.php`
    - `app/Http/Controllers/Admin/AirportController.php`
    - `app/Http/Controllers/Admin/DestinationController.php`
    - `app/Http/Controllers/Admin/TransportController.php`
  - `php artisan view:cache` passed after the refactor.
  - itinerary index Blade stabilization follow-through:
    - extracted repeated popover and action dropdown fragments into dedicated partials,
    - cleared and rebuilt compiled views to remove stale compiled Blade state after the reported syntax error.
  - itinerary detail schedule refinement:
    - island transfer items in `Schedule by Day` now use the simplified final display format:
      - `ISLAND TRANSFER`
      - service name
      - `city/region | vendor/provider | start time - end time`
  - itinerary index `Item List` F&B badges now prioritize row `start_time` so `Breakfast` / `Lunch` / `Dinner` follows the scheduled slot before falling back to stored meal metadata
  - currency index now follows the controller-first index pattern with shared desktop/mobile action partials to lower the chance of future Blade syntax regressions on heavy pages
  - booking index now reuses shared partials for nested action menus and mobile cards so future booking UI edits have a smaller Blade error surface
  - itinerary create/edit Day Planner connector durations now auto-fill only while still unmodified, and any manual connector duration entered by the user is preserved on later recalculation
  - itinerary Day Planner connector changes no longer auto-clear selected F&B service items; recalculation now preserves the selection and only surfaces compatibility guidance when meal slots shift
  - hotel index now follows the controller-first row payload pattern and no longer carries unused stats/index duplication in its Blade results flow


## 2026-12-11 — Multi-Currency Standardization
- Shared currency formatting now reads symbols and decimal precision from currency master metadata; runtime no longer forces USD precision.
- Currency conversion no longer guesses a USD/IDR fallback rate when registered metadata is missing or invalid.
- Automatic FX synchronization is driven by active currency records and provider-supported quotes rather than a hardcoded USD/CNY/TWD list.
- Quotation-linked transaction display continues to use the immutable quotation currency/rate snapshot; canonical IDR storage and payment `amount_idr` semantics are preserved.
- Verification pending: local PHP syntax checks, focused currency tests, full MariaDB suite, browser QA across quotation/booking/invoice/payment and real FX provider sync.

Latest implementation note (2026-12-11 — Director Dashboard KPI Initialization):
- Fixed the malformed literal `\\n` after the Blade `@php` directive in `resources/views/director/dashboard.blade.php`; the KPI card array now initializes inside a valid Blade PHP block before the dashboard iterates it.
- No controller query, KPI calculation, permission, or dashboard behavior was changed. Runtime/browser verification remains pending.

## 2026-12-17 — Booking Extras Additional Charge Day Assignment

- Add Additional Charge now requires a Booking Day from the linked quotation's service duration. The server resolves the matching date from the Booking travel date and validates the selected day again within the locked Booking transaction.
- Persisted `BookingAdjustment.metadata` now includes `day_number` and `service_date`; edit-charge flow can revise the assignment while respecting existing invoice locks and quotation currency snapshots.
- The linked Proforma, Adjustment Invoice, and Final Invoice detail show the assigned day/date for the charges included in that invoice.
- Booking Extras history and Booking Adjustment Detail expose the assigned day/date. Legacy adjustments without the new metadata remain unchanged and display no inferred date.
- UI phrases are synchronized across English, Traditional Chinese, and Simplified Chinese. Source-level review only; runtime tests and browser QA are pending.

## 2026-12-17 — Currency Formatter Consistency

- Shared `Currency::formatValue()` now always separates the resolved currency symbol and amount with exactly one space, regardless of whether the symbol contains letters.
- Added feature tests for common currency symbols and metadata-driven three-decimal precision. CI verification is pending.


## 2026-12-17 — Booking Edit Blade Namespace Syntax Fix

- Fixed the PHP namespace reference added for `$activeCurrencyDecimals` in `resources/views/modules/bookings/partials/_services-workspace.blade.php`.
- The previous edit accidentally wrote doubled leading namespace separators (`\\App\\Support\\Currency`), which PHP parsed as an unexpected `\\` token. It is now the valid fully-qualified class reference `\App\Support\Currency::decimalPlaces(...)`.
- Scope remains limited to the local precision resolver; no currency conversion or booking business logic changed.
- Source inspection confirms the malformed doubled separators are no longer present in the target file. PHP lint, `php artisan view:cache`, targeted PHPUnit, and Edit Booking browser QA remain pending local runtime verification.
## 2026-12-17 — Invoice Detail `unexpected token endif` Fix

- Corrected `resources/views/modules/invoices/show.blade.php:468` by changing the Record Payment section's outer conditional from Blade `@if/@endif` to an explicit PHP `if: / endif;` block wrapped in `@php` directives.
- The `$canRecordInvoicePayment` condition and the Record Payment UI are unchanged; only the template conditional compilation boundary changed.
- Payment History, currency handling, permissions, and payment lifecycle remain unchanged. No database or API changes.
- Code commit: `94abd6806372d9010b1083512cc0585207019616` on `main`.
- Runtime verification remains pending: PHP lint, Blade view cache compilation, PHPUnit/MariaDB, and browser QA.
## 2026-12-17 — Invoice Detail Record Payment Partial Extraction

- Replaced the inline Record Payment conditional wrapper in `resources/views/modules/invoices/show.blade.php` with Laravel `@includeWhen($canRecordInvoicePayment, 'modules.invoices.partials.record-payment-form')`.
- Moved the existing Record Payment UI to `resources/views/modules/invoices/partials/record-payment-form.blade.php` unchanged, including quotation-currency snapshot handling and all input fields.
- This removes the parent view's `endif` compilation boundary associated with the recurring Invoice Detail error. Permission and payment behavior are unchanged.
- No schema/controller/API changes. Commits: `ab250e54aba622e713708ca106a89dc962a5b792` (partial), `89897e3ba2e9aecd4ac0d55931b0fea7e60ba257` (parent view).
- Source re-fetch review completed; local PHP/Blade compilation, PHPUnit/MariaDB, and browser QA remain pending.


## 2026-12-18 — Booking Extras Form Moved into Booking Edit Modal

- Changed the Booking Edit `+ Booking Extras` action from standalone-page navigation to an in-page modal.
- Extracted the existing Add Service and Add Additional Charge forms plus catalog-selection JavaScript into `resources/views/modules/bookings/partials/_booking-extras-form.blade.php`; form fields, store validation, currency snapshot, Booking Day selection, and catalog endpoint remain intact.
- BookingController::edit now prepares the modal's service categories, Booking Day/date options and quotation currency context. Validation errors reopen the modal and preserve old input.
- Removed the standalone `bookings.extras.create` GET route, `BookingExtraController::create()`, and `resources/views/modules/bookings/extras/create.blade.php`. Existing catalog/store/update/cancel endpoints remain in use.
- Updated non-adjustment success, charge update and cancellation redirects to return to Booking Edit. Operations that create a financial adjustment retain their existing adjustment-detail workflow.
- No schema, migration, pricing, adjustment, invoice, permission or service lifecycle changes. Source review completed; local PHP/Blade compilation, PHPUnit/MariaDB and browser QA remain pending.


### Follow-up — Preserve Booking Extras Additional Charge Editing

- To avoid losing an existing capability when retiring the standalone page, eligible Booking Extras additional-charge rows now expose an icon-only pencil action in the Booking Edit adjustment table.
- The edit modal retains Description, Booking Day, Quantity, Unit Price and Reason fields and submits to the existing PATCH endpoint. Existing quotation-rate conversion, transaction locking and invoice/payment eligibility checks remain unchanged.
- Validation failures restore old input and reopen the matching charge-edit modal. The standalone create page remains removed.


- Performance: Booking Edit eager-loads `adjustments.generatedInvoice.payments`, so the modal's invoice edit/payment eligibility checks use loaded relations and do not issue per-adjustment payment-existence queries.


### Booking Extras Modal Width Compatibility Fix (2026-12-18)

- Fixed Booking Edit error `Undefined array key "5xl"`: the shared `x-modal` component only maps `sm`, `md`, `lg`, `xl`, `2xl`, `3xl`, and `4xl` widths. The Booking Extras modal now uses supported `maxWidth="4xl"`.
- No modal behavior or form/business logic changed. Source verification confirms the unsupported `5xl` width was removed from the Booking Extras modal declaration.


## Booking Detail Billing & Service Presentation (2026-12-18)

- [x] Remove Actions from Booking Services & Operations and show Qty, Unit Price and Total.
- [x] Add the service operations total using the persisted quotation/booking item prices represented in the timeline.
- [x] Present legacy additional charges and Booking Extras extra_charge adjustments in one day-aware table with status.
- [x] Consolidate invoice, payment and adjustment information into one Booking Detail financial section while preserving Proforma and Final Invoice as separate accounting records.
- [x] Add a shared Booking Detail billing read model; persisted invoice totals remain the billing source of truth.
- [x] Add focused service and Blade compilation tests.
- [ ] Complete local PHP lint, Blade cache, PHPUnit/MariaDB and responsive browser QA.


- Booking Detail billing eligibility now follows the selected primary invoice basis: Final Invoice reconciliation rules or Proforma financial-adjustment eligibility, including generated-invoice and locked-invoice exclusions.


- [x] Remove duplicate invoice/payment counts from Operation Summary so financial records are shown in one place.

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

## 2026-12-23 — Inquiry Workflow Classification (Phase 2)

- [x] Derive New / Unprocessed, Overdue / Unprocessed, In Progress, Overdue / In Progress, and Finalized classifications from existing inquiry state, quotation presence, and deadline.
- [x] Keep Unattended as a cross-cutting indicator for active inquiries without an assigned handler.
- [x] Expose a contextual Next Action on Inquiry index rows using existing quotation lifecycle states.
- [x] Add isolated unit tests for the classifier and next-action resolver.
- [ ] Verify PHPUnit, PHP lint, Blade compilation, and responsive browser behavior in the Laravel runtime.
- No new database status, column, or automatic Lost/Cancelled transition was introduced.

## 2026-12-23 — Inquiry Supervisor Notifications & Action Integration (Phase 3)

- [x] Add five permission-aware, positive-count-only Manager Dashboard alerts: unattended inquiries, overdue inquiries, pending quotations, customer follow-ups due today, and overdue follow-ups.
- [x] Reuse existing team ownership scope, Inquiry/Quotation/Follow-up models, and current quotation status values.
- [x] Make Inquiry index Next Action navigation actionable on desktop and mobile without adding a parallel mutation flow.
- [x] Add isolated unit tests for notification catalog filtering and destination validation.
- [ ] Verify PHPUnit, PHP lint, Blade compilation, and responsive browser behavior in the Laravel runtime.
- No database schema, permission, or workflow status changes.

## 2026-12-23 — Inquiry SLA Verification & Boundary Correction (Phase 4)

- [x] Audit existing communication logging and confirm only the explicit outbound communication form records customer responses.
- [x] Centralize the 24-hour first-response SLA calculation from Inquiry `created_at`.
- [x] Correct no-response boundary: status becomes overdue at exactly 24 elapsed hours; a response at the exact due timestamp remains on time.
- [x] Reject future communication timestamps and timestamps before Inquiry creation.
- [x] Add isolated unit tests for all SLA boundary outcomes.
- [ ] Run focused PHPUnit, affected test suite, PHP lint, Blade compilation, and browser QA when the Laravel runtime is available.
- No database schema, permission, or Inquiry/Quotation lifecycle changes.

## 2026-12-23 — Inquiry Status & Claim Permission Verification

- [x] Expand unit coverage to all declared Inquiry statuses and canonical/legacy Quotation status mappings.
- [x] Align the list Next Action label with existing claim eligibility: only eligible handlers see Assign Inquiry; other users see Await Assignment.
- [ ] Review the automatically triggered GitHub Actions results before marking Phase 4 verified.

## 2026-12-23 — CI Regression Corrections

- Fixed four sources behind the five shared-suite PHPUnit failures: invalid Booking Item test fixture identity, missing `validated` status expectation, stale Inquiry KPI label expectation, and quotation PDF locale color regression (affecting both Chinese and non-Chinese assertions).
- No business calculation, invoice amount, KPI count, workflow status, or database schema was changed by these corrections. Booking billing production logic remains unchanged.
- Verification must be completed through the isolated GitHub Actions CI database only. Never point tests or migrations at `crm.balikamitour.com`; no production reset, data deletion, or deployment is authorized.


## 2026-12-23 — Inquiry KPI CI Assertion Correction

- Fixed the shared PHPUnit failure in `InquiryIndexTest::test_index_shows_kpi_cards`: the `assertViewHas` callback now explicitly returns `true` after checking the four KPI cards, their `Inquiries` label, and the expected total.
- Root cause was test-only: Laravel expects a boolean result from the callback; assertions succeeded but the callback implicitly returned `null`, causing `Failed asserting that null is true.`
- No application/controller/view/KPI behavior or database schema changed. The next CI run continues to use only the disposable MariaDB service container; production CRM data remains untouched and no deployment is performed.


## 2026-12-23 — Inquiry Completion Verification Gate

- Added PHP syntax validation across `app`, `bootstrap`, `config`, `database`, `lang`, `routes`, and `tests` to the Laravel Tests workflow.
- Added `php artisan view:cache` after migrations to compile all Blade views in the isolated CI application.
- These automated gates close the previously undocumented PHP lint and Blade compilation gap; PHPUnit and Date Format Guard remain mandatory.
- CI uses only the temporary `voyex_crm_testing` MariaDB service. No command targets the production CRM database, and no deployment is part of this work.
- [ ] Confirm the new workflow run passes PHP lint, Blade compilation, shared PHPUnit, and schema-isolated PHPUnit before marking automated verification complete.
- [ ] Perform responsive browser QA on mobile, tablet, and desktop when the project runtime/browser is available.


## 2026-12-23 — Inquiry Communication Required Marker Alignment

- Corrected the Inquiry Detail `Record Outbound Communication` form so the required asterisk for `Channel` and `Communication Summary` is rendered directly after each field label, rather than after the input control.
- `Contact At` remains optional and does not receive a required marker.
- Added a feature regression test for the rendered label/field order. No validation rules, communication data, SLA calculation, or database schema changed.


## 2026-12-23 — Quotation Customer Response Note Rendering

- Customer Response History and linked customer-response notes in Revision History render readable plain text from rich-text notes.
- Paragraphs and list items preserve line breaks; entities are decoded; full notes are shown without the previous 72-character truncation.
- Uses `SafeRichText::plainTextWithBreaks()` and escaped Blade output. No raw HTML rendering, data rewrite, schema, or workflow change.
- Added unit coverage for formatting, plain text, empty values, and script removal.


## 2026-12-28 — Finalization Audit & CI Regression Fixes

- Corrected the invalid Tailwind utility `font-  semibold` in Quotation Revision History to `font-semibold`.
- Corrected the Inquiry Communication required-marker feature test to tolerate valid Blade indentation/whitespace while still asserting that each required marker is immediately associated with its field label.
- Latest Laravel Tests run before this fix completed with 1 failure in that whitespace-sensitive assertion (230 tests, 2,979 assertions); the actual rendered HTML showed the asterisks in the correct positions. A new CI run is required to verify the correction.
- Clarified Service Date, vendor-contract Validity Date, and internal Reservation Quotation Deadline definitions in quotation workflow documentation. The Reservation deadline must not change transaction states.
- Release blockers still require source-level follow-up: verify server-side blocking of unbooked quotations after Service Date, and verify vendor-contract validity for each quotation service/date. Do not mark release ready until these controls and their regression tests are verified.
- No database schema or production data was changed. Database-connected tests remain subject to explicit user approval under AGENTS.md; no production deployment was performed.


## 2026-12-28 — Quotation Service Date Enforcement

- Added a workflow-service guard that rejects non-terminal status transitions for an unbooked quotation after its Service Date. Lost, Cancelled and Rejected remain available as terminal outcomes.
- Added an independent server-side guard in Booking creation so an approved quotation cannot be converted after its Service Date. Existing Booking records are returned/continued before this guard and remain unaffected.
- Quotation action resolver now exposes only View Summary for an expired unbooked quotation; direct Quotation Edit/Update endpoints also reject processing after Service Date.
- Added schema-isolated regression coverage for expired unbooked quotation transitions.
- Vendor contract-per-service-date pricing remains an open design/implementation item: current `ServiceRateHistory` is quotation/item history and has not yet been proven to be a vendor contract source of truth. A schema/model expansion requires explicit design and approval.
- Runtime verification is pending the next CI result. No production database operation or deployment was performed.


## 2026-12-28 — Expired Quotation Mutation Coverage Extension

- Extended Service Date protection to Quotation Validation page and its mutation endpoints, including contact/validation updates.
- Added the same Service Date rule to legacy StoreBookingRequest validation so both booking entry points reject an expired unbooked quotation.
- Blocked global discount and quotation item cancellation mutations after Service Date for unbooked quotations.
- Existing Booking workflows remain exempt from this pre-booking expiry rule.
- Latest CI run is queued/running; do not mark verification complete until Laravel Tests and Date Format Guard finish.


## 2026-12-28 — Manager-Controlled Quotation Deadline

- Reused the existing `inquiries.deadline` field as the internal Reservation quotation-response deadline; no database schema change was required.
- Added global permission `inquiries.set-deadline`, granted to Manager and Director defaults; Administrator and Super Admin inherit it through full permissions.
- Added a policy-guarded deadline update endpoint and Inquiry Detail modal. Deadline changes are captured in the existing Inquiry activity audit snapshot.
- Restricted the deadline field in Inquiry create/edit forms to authorized users; unauthorized updates preserve the existing value.
- Locked deadline changes once a Quotation is linked, preserving the original performance target.
- Clarified UI labels and email digest copy. The deadline remains performance-only and does not affect any transaction status or eligibility.
- Added feature tests for Manager update, Reservation denial, status invariance, and role-based UI visibility. Permission seeding is updated but has not been run against any database.


## 2026-12-28 — Frontend Production Build CI Gate

- Added `npm ci` and `npm run build` to the Laravel Tests workflow so production Vite compilation is verified on pushes and pull requests to `main` alongside PHP syntax, Blade compilation, MariaDB PHPUnit and Date Format Guard.
- The build runs without connecting to or mutating the database.
- Verification of the newly added CI step is pending its first completed run.


## 2026-12-28 — Inquiry Deadline Permission Access Correction

- The first feature test exposed that Manager/Director default roles had Inquiry module access but lacked `module.inquiries.read`, which prevented opening Inquiry Detail. Added read-only permission to both role defaults; no Inquiry edit/delete permission was granted.
- Updated the feature-test role fixture to mirror the default grants. Manager/Director can now access the detail page for deadline management while Reservation remains unable to set the deadline.


## 2026-12-28 — Quotation Deadline Completion Measurement

- Updated `InquiryDeadlineReminder` to consider a deadline satisfied only when the linked Quotation has actually been sent, using sent timestamps/status with legacy fallback. Draft quotations remain on the Reservation deadline watch.
- Overdue active inquiries remain visible after their deadline; dashboard overdue counts use the same unsent-quotation query. The label uses H+N for overdue days.
- The Reservation deadline email command now uses the shared pending-quotation query and stops reminders after the Quotation is sent.
- No status transition is triggered by deadline or overdue detection. Added feature regression coverage for overdue inquiries, unsent drafts, and sent quotations.


## 2026-12-28 — Manager Deadline KPI and Reminder Query Alignment

- Manager Dashboard overdue inquiry count now reuses the shared pending-quotation query, scoped to Manager/Marketing team ownership. Draft quotations remain overdue until actually sent.
- Reservation Dashboard overdue count and deadline watch use the same sent-state definition. The email reminder toggle controls email delivery only; it does not hide performance items from dashboards.
- Corrected the reminder command namespace import and aligned the feature test's multi-row insert fixture columns after CI exposed both issues. A fresh CI run is required.


## 2026-12-28 — Final Quotation Expiry Mutation Coverage

- Extended the Service Date guard to prevent restoring a soft-deleted unbooked quotation and prevent recording new quotation follow-ups after Service Date.
- Existing Booking records remain exempt. Customer response history can still be recorded for audit, but non-terminal approval/revision transitions remain blocked by the workflow service.
- Date Format Guard passed for the latest code commit; Laravel Tests are running.


## 2026-12-28 — Sent Quotation Price Snapshot Protection

- Added `Quotation::hasBeenSent()` as the canonical sent-history check using `last_sent_at`, `send_status`, and sent/approved/booking states.
- Master-rate synchronization now skips quotations with sent history. Revalidation of a sent quotation is locked and must occur in a new revision, preserving the original customer-facing price snapshot.
- When a master rate changes on an unsent draft/revision, validation metadata is reset so the changed rate must be revalidated.
- Added unit regression coverage for sent-history detection, rate-sync suppression, and revision-required validation lock.
- Vendor contract period matching per service/date remains an open release blocker; this change prevents silent mutation but does not supply the missing contract source of truth.


## 2026-12-28 — Service Date / Vendor Price Validity Gate

- Added `Quotation::requiresVendorPriceRevalidation()`: a missing `validity_date` with a known `service_date`, or `service_date > validity_date`, requires revalidation.
- `QuotationFollowUpAutomationService` flags the condition even when the validity date has not yet passed relative to today.
- `QuotationWorkflowService`, `BookingController` and `StoreBookingRequest` block send/approval/Booking conversion while the Service Date is outside the validity period.
- `QuotationActionResolver` routes invalid unsent quotes to revalidation/edit and sent quotes to revision; `QuotationController` displays a risk warning.
- Previously sent quotes are immutable for master-rate sync and direct validation; edits create a new revision. Existing Booking records remain exempt.
- This is a quotation-level guard only. Per-service vendor contract coverage and service-date-specific price selection remain an open release blocker.


## 2026-12-28 — Sent Quotation Revalidation Revision Workflow

- Added `quotations.revisions.store` and `QuotationController::createRevision()` using `QuotationRevisionService`.
- Previously sent quotations that require revalidation now expose Create Revision instead of direct edit/validation. Existing Booking and passed Service Date are blocked.
- Vendor-price revalidation revisions reset validation state on all required items, including items validated on the source quotation. The source quote and its sent price snapshot remain unchanged.
- The new revision is opened for editing; the user must update contract validity/pricing and complete validation before sending.


- Revision creation is allowed only from the current quotation revision. Historical/non-current revisions remain read-only with PDF preview and summary access.

- The revalidation predicate also treats an already-passed Validity Date as ineligible, including legacy quotations without a Service Date.

- Validity Date is inclusive through its calendar day; it becomes expired only on the following day (date comparison, not midnight timestamp comparison).

- Unsent quotations now reset validation metadata on all required service items when the vendor price period expires or its Validity Date changes; previously sent quotations preserve the source snapshot and use a new revision.
