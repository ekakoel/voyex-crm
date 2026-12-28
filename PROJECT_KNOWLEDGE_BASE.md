## 2026-12-28 — Quotation Vendor Price Revalidation Uses In-Place Revision

- Fixed the sent-quotation vendor price revalidation path: the quotation revisions endpoint now increments the revision on the existing quotation row instead of inserting a second row with the same inquiry_id.
- The quotation primary key and one-to-one Inquiry relationship remain stable. This preserves the database invariant that every Inquiry has exactly one non-null linked Quotation.
- Before changing the active revision, the service stores the prior quotation attributes and all quotation item attributes in quotation_revisions.metadata as an immutable mode=in_place snapshot.
- Required item validation is reset for vendor revalidation while the historical commercial snapshot remains available. The active revision clears send_status and last_sent_at only after those prior values have been captured, allowing hasBeenSent() to return false and fresh validation to proceed; quotation_send_logs remain intact. Revision History hydrates historical quotation/item attributes from the stored snapshot.
- Regression coverage creates a unique inquiry_id, executes the active revision service, and asserts stable quotation identity, one quotation row, preserved Inquiry linkage, send-state reset, validation reset, immutable prior-price snapshot, and sequential revision numbering. Feature tests also verify both direct and legacy booking entry points reject expired Service Dates and vendor-price validity mismatches.
- No schema/migration changes. Test execution must use the authorized voyex_crm_testing MariaDB database only. Production database is not queried or modified.

## 2026-12-23 — Automatic Booking Voucher Synchronization

- Booking service booking continues to generate a voucher automatically as soon as the service is booked. The shared `BookingController::syncBookingItemVoucherAndProforma()` path now uses `BookingVoucherService::synchronize()` for single services, grouped services, hotel stays, and service-item edits.
- When an active voucher's source hash no longer matches the current booking/service data, synchronization automatically reissues it as the next revision (e.g. `R1` → `R2`) instead of showing “Source updated. Please reissue voucher.” as a manual action.
- Before reissue, the previous voucher snapshot is archived in `booking_item_voucher_histories`; the new voucher contains the latest booking log and provider data. Used and cancelled vouchers are not reissued through this path; cancelled vouchers retain the replacement-generation lifecycle.
- Provider contact details are synchronized before voucher generation/reissue so the newly generated source hash reflects the final vendor/hotel data and does not immediately become stale.
- Automatic generation, replacement, and reissue are recorded in booking activity history with the triggering workflow.
- Added regression coverage for the synchronization entry point, automatic revision/archive path, and provider-before-voucher ordering. No schema, migration, route, permission, or invoice eligibility changes.
- Verification: source-level review and GitHub commits completed. PHPUnit/MariaDB and browser workflow verification have not been run; `AGENTS.md` requires explicit user permission before any database-connected test or operation.

## 2026-12-23 — Vite CSS Minifier Warning from Tailwind Content Scan

- Fixed the invalid CSS utility candidate emitted by Tailwind when it scanned the literal hotel-name separator regex `[-:|]` in Booking Detail and Booking Edit Blade templates.
- Replaced the character class with the equivalent non-capturing alternation `(?:-|:|\\|)` in all three occurrences. Runtime matching still strips a hyphen, colon, or pipe separator from hotel-prefixed room names.
- Added regression coverage to `BookingEditBladeCompilationTest` for all three separators and to ensure the scanner-triggering token is absent from both templates.
- No layout, service data, route, or booking workflow behavior changed. The separate Browserslist/caniuse-lite age notice is not the CSS syntax warning and is not changed by this fix.

## 2026-12-23 — Booking Edit Voucher Reissue Return

- Reissuing a Booking Item voucher from Booking Edit now redirects back to `bookings.edit` instead of Booking Detail.
- The existing success flash and voucher reissue service, authorization, revision increment, voucher number suffix, and activity log remain unchanged.
- This keeps repeated voucher operations in the Booking Edit workspace and matches the existing voucher generation return behavior. No route, schema, or workflow change.

## 2026-12-23 — Quotation Customer Response Note Rendering

- Quotation Detail right-sidebar Customer Response History converts rich-text `response_note` values to readable plain text through `SafeRichText::plainTextWithBreaks()`.
- Paragraphs, line breaks and list items retain readable spacing/bullets; HTML entities are decoded. Notes are displayed in full rather than truncated to 72 characters.
- The linked customer response note inside Revision History uses the same conversion.
- Blade output remains escaped (`{{ }}`); raw HTML is never rendered. Existing response-note database values are not rewritten.
- Added `SafeRichTextTest` coverage for formatting preservation, plain text, empty values and script removal.
- No schema, migration, route, workflow, permission, or database changes.

## 2026-12-23 — Quotation Status Summary Revision Metric

- Quotation Detail right-sidebar `Quotation Status Summary → Revision` represents the current quotation revision number, not the number of pending customer revision responses.
- The controller calculates `currentRevisionNumber` as the maximum of the persisted `quotations.revision_number` (minimum 1) and the highest revision number already present in `revisionHistory`. This keeps the metric aligned with in-place revision history (e.g. Revision 3 displays `3`).
- `pendingRevisionResponseCount` remains in the Blade view only for workflow-flow selection; it is not reused as the revision metric.
- No database changes, revision workflow changes, or history mutations were made.

## 2026-12-23 — Revised Quotation Send Action

- Quotation Detail distinguishes the first send (`Mark as Sent`) from a subsequent revision send (`Send Revised Quotation`). The revised action is shown only when the quotation is in `ready_to_send` and has `revision_number > 1` or a `revision_of_id` reference.
- Both actions submit to the existing `quotations.mark-sent` endpoint. `QuotationController::markAsSent()` and `QuotationWorkflowService` remain the single source of truth for authorization, validation completeness, pending customer revision response checks, status transition, send timestamps/count, send log, and follow-up initialization.
- No new status, route, table, migration, permission, email delivery implementation, or duplicate follow-up workflow was added. Initial-send behavior and all other quotation states remain unchanged.
- Regression test: `tests/Unit/Support/QuotationActionResolverTest.php` covers initial vs revised action visibility, route/method, pending customer response, and under-revision suppression.
- Verification is pending local PHPUnit/MariaDB, PHP/Blade checks, CI result, and mobile/tablet/desktop browser QA. Production database and deployment were not touched.

## 2026-12-22 — Reservation Dashboard KPI Mobile Correction

- Fixed the Reservation Dashboard's specific mobile overlap cause: its `.icon-kpi` is nested inside a flex row, so the generic KPI mobile selector did not reset the legacy absolute 80px icon.
- Added `.reservation-dashboard-kpi-grid` and scoped mobile CSS. Mobile uses 2 columns, 28px normal-flow icons, and separate grid areas for value, label, and caption. Text wraps inside each tile.
- Tablet uses 2 columns; desktop ≥1024px uses 4 columns and retains the original horizontal card/icon presentation.
- Other dashboard and module KPI layouts are not modified by this page-specific correction.
- Added regression coverage to `tests/Unit/KpiDesignSystemTest.php`.
- No KPI values, queries, calculations, colors, permissions, or workflows changed. Runtime tests/build/browser QA remain pending.

## 2026-12-22 — Mobile-Only Compact KPI Design

- Compact two-column KPI tiles apply only on mobile (≤767px); viewports below 360px use one column.
- Tablet and desktop (≥768px) retain the pre-redesign KPI card appearance and established grid rules.
- The compact KPI CSS is scoped inside the mobile media query; it must not change desktop card height, icon size/position, padding, or grid columns.
- KPI data sources, calculations, permissions, routes, and workflows remain unchanged.

## 2026-12-22 — Global Dashboard KPI Layout Fix

- Fixed the shared cause of KPI overlap: legacy `.app-card .icon-kpi` used an absolute 80px icon that covered text on narrow cards.
- Historical dashboard-only layout rule superseded by the Global Compact KPI Design System below: compact icon/value top row, label/caption below, and two columns at all normal viewport widths (one column below 360px).
- Standardized the Reservation Dashboard KPI wrapper to `.dashboard-kpi-grid`. The shared CSS also covers Director, Admin, Sales, Finance, Marketing, Manager, and Administrator KPI panels.
- No KPI calculations, data sources, permissions, routes, controllers, models, migrations, or workflow logic changed.
- Verification remains source-level only; local asset build, Blade compilation, automated tests, and visual browser QA are pending.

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

## Booking Index — Action Required Row Highlight (2026-12-18)

- [x] Mark non-terminal workflow rows with a subtle amber background on desktop.
- [x] Apply the same distinction to mobile booking cards.
- [x] Keep Closed and Cancelled bookings neutral as terminal/no-follow-up records.
- [x] Add translated legend labels for Action Required and No Action Required.
- [x] Derive the flag from the already-normalized booking status; no per-row lifecycle query or additional database call.
- [ ] Run PHP lint, Blade compilation, focused PHPUnit/MariaDB tests, and browser QA at mobile/tablet/desktop viewports.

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
- Overdue Inquiries means assigned active inquiries whose deadline has passed and which do not yet have a quotation; the card explains the follow-up needed and links to the Inquiry list.
- Bookings Pending Closure means assigned bookings whose travel date has passed and whose status is neither closed nor cancelled; the card directs the user to review booking status, outstanding settlement, and closure requirements.
- Each card is shown only when its own count is greater than zero. Booking notification visibility continues to require booking access; inquiry notification visibility continues to require inquiry access.
- Added English, Traditional Chinese, and Simplified Chinese phrases. No count query, workflow rule, permission, route, or database behavior was changed.
- Responsive one/two-column layout and dark-mode styling are retained.

## 2026-12-17 — Invoice Detail Payment Detail Modal

- Invoice Detail > Payment History Detail actions now open a modal instead of navigating away, on both mobile and desktop layouts.
- Shared payment information markup is extracted to `resources/views/modules/payments/partials/information-card.blade.php` and reused by Invoice Detail and standalone Payment Detail.
- The shared view keeps the quotation currency snapshot and displays payment status/type/date, amount/exchange rate, method/reference, invoice/booking/customer context, confirmation/rejection timestamps, notes/rejection reason, and proof availability/preview.
- Standalone Payment Detail no longer duplicates payment information and proof markup. Invoice Impact, Booking Services, refund handling, and confirm/reject/cancel actions remain on the standalone page.
- Keep `payments.show`: Payments index, create/refund redirects, and the controller still use it. It is active, not dead code.
- No route or schema changes. Source-level checks only; runtime Blade compilation, focused MariaDB tests, and browser QA remain pending.

## 2026-12-17 — Invoice Detail Record Payment Modal

- Invoice Detail no longer renders the Record Payment form inline. The header action opens an invoice-specific modal.
- The modal form is extracted in `resources/views/modules/invoices/partials/record-payment-form.blade.php` and retains the invoice-scoped payment endpoint, invoice ownership authorization, payment eligibility check, quotation currency snapshot, payment proof upload, and pending-first lifecycle.
- Validation failures preserve submitted values and reopen the modal for the same invoice. Business-rule eligibility errors also flash the input back.
- The standalone Payments > Record Payment route/view/controller action remains active: the Payments index links to it, and Quotation workflow actions resolve to it. Do not remove it as dead code.
- No schema or route change was introduced. Source-level review only; runtime Blade compilation, focused PHPUnit/MariaDB tests, and browser QA remain pending.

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

## Booking Edit Lock — Closed Status Only (2026-12-17)

- A Booking becomes fully immutable when its status is `closed`; `cancelled` remains terminal and immutable.
- Final Invoice issuance/payment status alone does not lock the Booking for editing. A Booking in `invoiced` or `completed_settled` remains governed by its normal operational/financial action rules until it is explicitly closed.
- The lock is enforced by `Booking::isLockedForChanges()` and `BookingPolicy` for update/delete authorization, so controller actions that rely on the policy cannot bypass the final-state guard.
- Closing remains controlled by settlement validation in `SettlementService`; this change does not alter close eligibility or invoice/payment records.

## Booking Workflow, Mutation Guards & UI Structure (2026-12-17)

- `closed` is the full Booking final lock; `cancelled` remains a terminal, immutable state. A Final Invoice's issue/payment status alone does not lock the entire Booking.
- All Booking mutation entry points must honor `BookingPolicy::update` / `Booking::isLockedForChanges()`. This includes operational edits, voucher generate/reissue/update/send, reconciliation changes, and settlement review/mark-settled/close operations. Voucher PDF preview remains read-only and available when a voucher exists.
- Main Booking updates/deletes, proforma/final invoice generation, voucher generate/reissue/update/send, settlement review/mark-settled, and Booking closure serialize on the Booking row and re-check terminal state. The operational-lock decision and quotation-change check are recalculated inside the Booking update transaction. This prevents a concurrent mutation from slipping through while closure is in progress.
- Proforma generation is limited to pre-reconciliation stages and is hidden/blocked once the Booking reaches `reconciliation`, `invoiced`, or `completed_settled`. Final Invoice generation is allowed only after reconciliation has been finalized (Booking status `reconciliation` or `invoiced`). Both document-generation services lock and re-check the Booking row; the UI hides actions outside their valid stages.
- Booking detail is read-only: service actions are limited to Preview Voucher PDF; the duplicate View Voucher modal, next-action card/unused partial, and send/generate/manage actions are removed from detail. Invoice listing is centralized on Booking detail with navigation to invoice detail; payment recording remains in the invoice finance workflow. Edit action panels contain workflow actions, not a second invoice list. The Booking detail page does not expose mutation actions.
- Action visibility follows both permissions and current workflow eligibility. Hide unavailable actions rather than rendering disabled controls. The Ready to Operate action requires the payment gate. Close Booking is presented only on Settlement Review and requires a settled status plus a fresh empty blocker list; do not duplicate it in Booking edit actions.
- Booking management and settlement cards use the shared application theme with explicit header/body/footer regions and dark-mode classes. Header actions use standard buttons with accessible icons. Used/Not Used service rows are read-only (voucher PDF preview only when available); unavailable voucher-send actions are hidden, not disabled. Booking Extra edit and cancellation controls follow their separate service/adjustment eligibility.
- Added `tests/Unit/BookingFinalLockTest.php` for closed, cancelled, and non-terminal status behavior. CI verification: Date Format Guard passed; all 3 BookingFinalLockTest cases passed. The full Laravel suite reported 127 passed / 96 failed. Failures include missing test-schema objects (`quotations`, `activity_logs`, `quotation_items.is_validated`), foreign-key teardown errors, and unit-test container errors (`Target class [config] does not exist`). These failures block a clean suite result and require test-environment/schema repair; browser QA remains pending.

## Booking Item Voucher PDF — Service Identification (2026-12-17)

- Every individual Booking Item Voucher PDF must identify the actual service clearly beneath “Please provide bearer of this voucher with services as below:”.
- The service name is rendered as a distinct, bold, prominent Service Name line. It is resolved from the Booking Item polymorphic service record (serviceable.name); hotel vouchers use the related Hotel name. Booking Item description is the fallback for records without a serviceable name, including post-booking extras.
- Provider booking/package information is kept separately as Service Details when it differs from the service name. Hotel room and guest information remains visible as additional detail.
- Service name and details are prepared in BookingItemVoucherController; the PDF Blade template only renders the prepared values. No database schema, voucher lifecycle, or booking data is changed.
- New labels are translated in English, Traditional Chinese, and Simplified Chinese.
- QA for this remote source update: source-level review only; PHP lint, PDF rendering, and browser QA were not run.

## Booking Extras & Post-Booking Changes (2026-12-14)

- `Booking Extras` is the entry point for recording services and charges added after the original Booking; it is separate from quotation-derived `Additional Services & Charges`.
- Operational extras reuse `booking_items` with `quotation_item_id = null`, `serviceable_meta.origin = booking_extra`, a required provider/confirmation log, and the existing voucher lifecycle. They do not mutate the source quotation.
- If an operational extra has a past service date, the user must explicitly confirm that the service was already provided. The item is recorded as `used`, its voucher as `used`, and dispatch as completed. A past service date is never auto-marked completed solely from the date.
- During Booking `reconciliation`, Booking Extras remain available only for recording services that have a past service date and are explicitly confirmed as already provided; this prevents future/unprovided services from being added after operations have ended. Closed and cancelled bookings remain immutable.
- A post-booking operational service can be cancelled only while it has not been used. Cancellation preserves the Booking Item and voucher history, records the reason/time, and cancels the active voucher. If the service date has passed, the user must confirm it was not provided.
- Non-operational extras are stored as `BookingAdjustment` drafts (`extra_charge`) rather than being mixed into quotation-derived Additional Services & Charges. They require the existing submit/approve/apply lifecycle.
- Before any invoice is issued, approved financial adjustments are included in the booking Proforma even when the Proforma has not yet been generated; after invoice issuance, applying a charge creates an `adjustment` invoice and applying a credit/refund creates a `credit_note`. Cancellation fees retain the `cancellation_fee` invoice type.
- When more than one invoice is issued for a booking, new post-booking extras link to the latest issued `final` or `proforma` invoice first, with an existing adjustment invoice used only as a fallback when no primary invoice exists. Cancellation credits for original quotation-derived Booking Items are linked only to an issued `final` or `proforma` invoice, never to an unrelated adjustment invoice.
- When a post-invoice operational extra is cancelled, any unbilled adjustment is cancelled; an already-issued extra invoice is offset through a credit adjustment. If the service was billed on an issued invoice, the credit is reduced by the cancellation fee so the fee remains in the original billed amount; this avoids creating a duplicate fee charge. Issued invoices and original quotations are never rewritten.
- All extra prices are entered in the linked quotation currency, converted once using the immutable quotation exchange-rate snapshot, and stored canonically in IDR. Existing quotation-derived Additional Services & Charges remain read-only and unchanged.
- The feature reuses existing `booking_items`, `booking_item_booking_logs`, `booking_item_vouchers`, and `booking_adjustments` structures; no new database table or destructive migration is introduced.
- Access to create/cancel extras follows the Booking update policy and `module.bookings.update` permission. Adjustment approval/apply continues to use the existing `booking_adjustments.*` permissions.
- The extras form and history use the shared responsive card/table pattern, quotation currency snapshot, and translated UI phrases in English, Traditional Chinese, and Simplified Chinese. Provider, latest confirmation, status, and voucher preview are available in the history.
- QA status for the remote repository update: source-level review only. PHP lint, MariaDB feature tests, and browser QA were not run in this session.

## Additional Services & Charges — Booking and Invoice Rule (2026-12-11)

- Additional Services & Charges are informational billable quotation items; they are not operational booking items.
- The booking UI is display-only: no Add, Edit, Delete, Include/Exclude/Pending status, or other per-charge actions.
- Display columns are #, Description, Qty, Amount (unit price), and Total, followed by the aggregate total.
- Every recorded additional charge is included automatically in Proforma and Final Invoice calculations.
- Legacy database status values are retained for compatibility but ignored by application billing logic.
- These rows never create Booking Items, vendor booking requests, vouchers, or dispatch tasks.
- All displayed amounts use the linked quotation currency and exchange-rate snapshot; stored values remain canonical IDR.

## Invoice Detail — Service Schedule Presentation (2026-12-14)

- Invoice Detail > Service Schedule displays the booked service name (from the Booking Item polymorphic service relation, with description fallback), service description, day, service date, vendor, quantity, unit price, and total.
- Unit Price and Total use the shared `x-ui.transaction-money` component with the linked quotation snapshot. Values remain canonical IDR in storage; non-IDR quotations display quotation currency plus IDR equivalent, while IDR displays only IDR.
- The invoice show query eager-loads Booking Item service and vendor relations to avoid per-row N+1 queries. Existing invoice totals, additional charges, payment history, lifecycle, and permissions are unchanged.
- Cancelled and not-used booking items remain excluded from the schedule.

# CRM BALI KAMI - Project Knowledge Base

Last Updated: 2026-06-29


Version: 2.9  
Date: 2026-06-29  
Status: Source of truth aktif

---

## 1. System Identity

CRM BALI KAMI adalah sistem CRM travel agent end-to-end:

`Customer -> Inquiry -> Itinerary -> Quotation -> Booking -> Voucher/Operation -> Invoice -> Payment -> Settlement -> Closed`

Prinsip utama:
- process integrity,
- modular scalability,
- permission-first access control,
- auditability.

---

## 2. Core Stack

- Backend: Laravel 10.x
- PHP: 8.2.x
- Database: MySQL
- Auth/RBAC: Laravel Breeze + Spatie Permission
- UI: Blade + Tailwind utility + shared class system (`app-card`, `app-table`, `btn-*`, `app-input`)
- Build: Vite
- Export: DomPDF + CSV

---

## 3. Status & Lifecycle Rules

Status standar lintas modul transaksi:
- `draft`
- `processed`
- `pending`
- `approved`
- `rejected`
- `final`

Rule:
- status `final` = view-only (tidak ada mutasi).

Quotation rule tambahan:
- edit saat `approved` oleh creator akan reset status ke `pending` (re-approval).
- `set final` dibatasi oleh permission workflow.
- approval diblokir jika validasi quotation belum selesai (`validation_status != valid` saat validation required).

---

## 4. Module Landscape

### 4.1 Master Data
- Destinations
- Vendor Management
- Activities
- Food & Beverages
- Hotels
- Airports
- Transports
- Tourist Attractions
- Currencies
- Users
- Roles
- Service Manager (module toggle)

Vendor Management baseline:
- Vendors/Providers can represent one or more service capabilities.
- Supported vendor capabilities are:
  - `Transportation`
  - `Island Transfer`
  - `F&B`
  - `Activities`
- The canonical multi-type field is `vendors.types` (JSON array).
- The legacy `vendors.type` field remains as a first-selected fallback for compatibility.
- Vendor index KPI cards summarize filtered vendor distribution by capability.
- Because one vendor can have multiple capabilities, type KPI counts may intentionally overlap.

### 4.2 Transaction Modules
- Customers
- Inquiries
- Itineraries
- Itinerary detail PDF follows the active user language for preview/download. System labels and enum/display labels in the PDF use `ui_phrase()`, Chinese output uses bundled CJK fonts to avoid square glyphs, and itinerary content remains the user-entered source text unless translated content fields are added.
- Quotations
- Quotation PDF follows the active user language for preview/download. System labels and enum/display labels use `ui_phrase()`, Chinese output uses bundled CJK fonts to avoid square glyphs, and quotation item/customer content remains the stored source text unless translated content fields are added.
- Quotation detail Workflow Visibility is module-aware: booking/operation status follows `bookings`, while invoice/payment status and related stage/action/risk messaging follow `invoices`.
- Bookings
- Invoices

---

## 5. Access Control Architecture (Current)

### 5.1 Permission-first Enforcement

Semua CRUD dan aksi khusus diarahkan ke permission matrix.

Pattern utama:
- route access: `permission:module.{module}.access`
- per-action CRUD: `module.permission:{module}` (`create/read/update/delete`)
- policy model: permission-based checks

Owner-based mutation standard:
- untuk modul transaksi owner-centric (contoh Inquiry, Itinerary, Quotation, dan Booking), `update/delete` mengikuti rule creator-only:
  - `user` harus punya permission aksi terkait, dan
  - record wajib dimiliki user (`created_by` sama dengan user login).
- modul Invoice pada baseline saat ini bersifat read-only di Finance flow (`index/show`), tanpa endpoint mutasi data.

### 5.2 Super Admin Strategy

- Super Admin bypass via `Gate::before`.
- Informasi identitas Super Admin dimasking di UI user non-superadmin (`System`).
- Role/identitas Super Admin disembunyikan dari flow admin biasa.

### 5.3 Dashboard Routing

Dashboard redirect berbasis permission priority:
- `dashboard.superadmin.view`
- `dashboard.administrator.view`
- `dashboard.director.view`
- `dashboard.finance.view`
- `dashboard.reservation.view`
- `dashboard.manager.view`
- `dashboard.marketing.view`
- `dashboard.editor.view`

---

## 6. Quotation Validation (Current Behavior)

- Validator role by permission: `quotations.validate`.
- Scope item wajib validasi:
  - Hotel (`Hotel arranged by us`),
  - Activity,
  - Food & Beverage,
  - Island Transfer,
  - Transport,
  - Tourist Attraction.
- Save item via AJAX per-row.
- KPI progress update realtime.
- `Validate Quotation` hanya muncul saat progress 100%.
- Final approval guard aktif jika validation belum complete.
- Master rate sync dua arah:
  - update dari validation page -> update quotation item + source module,
  - update source module -> tampil sinkron di halaman validation.

---

## 7. UI Standards

### 7.1 Responsive
- Mobile/tablet wajib usable untuk aksi utama.
- Data besar: card/list pada mobile-tablet, table pada desktop (`xl+`).

### 7.1a Index Page Baseline
- Baseline resmi seluruh halaman index/list modul adalah `resources/views/modules/customers/index.blade.php` (`Customers / Agents`).
- Urutan wajib index: KPI/Summary Cards jika relevan, compact filter card, data table/mobile card list, lalu pagination/empty state.
- Halaman index modul tidak memakai dedicated sidebar kanan/kiri; summary pendukung ditempatkan pada KPI atau main content.
- Pada desktop, input filter utama harus diusahakan satu baris horizontal selama jumlah field masih wajar.
- Filter/list index yang mendukung AJAX wajib mempertahankan atribut `data-service-filter-*`.

### 7.1b PDF Action & Itinerary PDF Baseline
- Detail-page PDF actions should use the label `Preview / Download PDF` and open in a new browser tab when used as a preview action.
- Itinerary PDF must be customer-readable: compact branding, metadata, trip summary, day-by-day timeline, transport unit summary, and additional information.
- PDF controllers should prepare sanitized rich-text payloads before rendering Blade templates.
- PDF image data should use thumbnail-first resolution and per-request data URI caching to avoid repeated storage reads during one PDF render.

### 7.1c Itinerary Day Planner Region Filtering
- Create/edit itinerary service-row `Region` options are destination-aware and filtered by the Basic Info destination.
- Region options should include `destination`, `city`, `province`, and `location` metadata so the client can filter without extra requests.
- If the Basic Info destination changes, an incompatible selected service-row region should be cleared before service item filtering runs.

### 7.1d Itinerary Basic Destination Source
- Create/edit itinerary Basic Info `Destination` autocomplete uses `destinations` master data from the database.
- Search may match `destinations.name`, `city`, or `province`, but selected dropdown values should return canonical `destinations.name`.
- Do not mix vendor, airport, attraction, or other service-module region values into the Basic Info destination dropdown.
- The empty focused/clicked destination input should list all destination names; typing filters the same master dataset without an arbitrary frontend/backend result cap.
- The destination suggestions endpoint must not reference removed result-limit variables; focused tests cover uncapped results and keyword filtering.
- The destination dropdown must update immediately while typing by using cached suggestions plus request-token invalidation so older focus/click responses cannot replace newer typed results.
- Day Planner `Attraction`, `Activity`, and `F&B` autocomplete dropdowns follow the same no-cap and instant-response rule: fetch all matching records for current destination/region/meal context, cache per context, filter cached data immediately while typing, and invalidate stale requests.

### 7.1e Itinerary Index Filters
- Itineraries index uses the standard compact filter card with AJAX filter/pagination attributes.
- Supported filters are `title`, `destination_id`, `duration`, and `per_page`.
- `title` follows the min-3 text-filter rule; `duration` is numeric and must not require a minimum character count.
- Input-level `data-filter-min-text="0"` explicitly disables form-level text minimums for numeric filters.

### 7.1f Activities Index Filters
- Activities index uses KPI cards, one compact filter card, then desktop table/mobile card results.
- Supported filters are `q`, `vendor_id`, `activity_type_id`, `status`, and `per_page`.
- `q` follows the min-3 text-filter rule; select filters submit immediately through `data-service-filter-*`.
- Controller must prepare `activityRows` for desktop/mobile reuse, including row number, status, type label, duration label, data-attention flag, and rate lines.

### 7.1g Vendors / Providers Index Filters
- Vendors / Providers index uses KPI cards, one compact filter card, then desktop table/mobile card results.
- Supported filters are `q`, `service_type`, `status`, and `per_page`.
- Do not show a separate `Vendor Type` filter on the index because `Service Type` is the operational filter and vendor types remain row display metadata.
- KPI cards should refresh with AJAX filter changes by keeping them inside `data-service-filter-results`.

### 7.1h Item Validation Queue
- Item Validation Queue uses module key `item_validation_queue` so it can be enabled/disabled independently from the Itineraries module.
- It displays all pending manual draft records created from itinerary create/edit quick-add flows, not only records created by other users.
- Activity and F&B quick-create flows must also enqueue any newly auto-created Vendor/Provider draft for validation.
- Queue rows should expose item type, item name, provider/vendor name, source service type, creator, created time, and draft existence status.
- Updating a queued Activity, F&B, Tourist Attraction, or Vendor/Provider from its edit page must auto-resolve the related pending queue log by setting `validated_at`, `validated_by`, `requires_validation=false`, and `resolved_by_update=true`.
- Browser popup notifications for manual queue items must not fire while the user is already on the Item Validation Queue page; the header bell count is enough on that screen.
- Action permissions remain `itineraries.manual_item_queue.view` and `itineraries.manual_item_queue.validate` for backward compatibility.

### 7.2 Nominal Input
- Gunakan `x-money-input`.
- Currency badge left-affix.
- Tampilan grouped format, payload tetap numeric murni.
- Markup badge mengikuti `markup_type` (`%` atau currency symbol/code).

### 7.3 Date & Time Display
- Format tanggal wajib `YYYY-MM-DD`.
- Format tanggal+waktu wajib `YYYY-MM-DD (HH:ii)`.
- Berlaku untuk seluruh UI dan PDF.
- Formatter backend canonical: `\App\Support\DateTimeDisplay`.
- Render datetime di JavaScript wajib deterministic (tidak bergantung locale browser).
- CI guard: `.github/workflows/date-format-guard.yml` menjalankan `scripts/ci/check-date-format.sh`.

---

## 8. Database Safety Baseline

- `.env.testing` wajib dipisah dari `.env`.
- Test yang memakai `RefreshDatabase` tidak boleh mengarah ke DB utama.
- Command destruktif (`migrate:fresh`, `db:wipe`, `migrate:refresh`) hanya di environment aman + backup.

---

## 9. Performance Baseline

Shared request layer sekarang memakai cache/memoization untuk mengurangi query berulang:

- Schema check hot path: `\App\Support\SchemaInspector`.
- Module enabled map/list: `\App\Services\ModuleService`.
- Currency metadata/display options: `\App\Support\Currency`.
- Company branding/settings: `\App\Support\CompanySettingsCache`.
- Index stats cards: cache singkat pada `IndexStatsComposer`.
- Dashboard berat: cache aggregate singkat atau async widget pattern.

Invalidation wajib:

- module toggle -> `ModuleService::flushCache()`.
- currency mutation -> `\App\Support\Currency::flushCache()`.
- company settings update -> `CompanySettingsCache::flush()`.

Detail standar:
- `docs/technical/PERFORMANCE_OPTIMIZATION_STANDARD.md`

---

## 10. Canonical Documentation Map

Root source-of-truth:
- `README.md`
- `PROJECT_GUIDELINES.md`
- `PROJECT_KNOWLEDGE_BASE.md`
- `VOYEX_CRM_SYSTEM_ROADMAP.md`
- `VOYEX_CRM_AI_GUIDELINE.md`

Technical docs:
- `docs/technical/ITINERARY_CREATE_EDIT_FLOW.md`
- `docs/technical/ITINERARY_DETAIL_MAP_ARCHITECTURE.md`
- `docs/technical/ISLAND_TRANSFER_MODULE.md`
- `docs/technical/BOOKING_MODULE.md`
- `docs/technical/QUOTATION_APPROVAL_UAT_MATRIX.md`
- `docs/technical/QUOTATION_VALIDATION_UAT_MATRIX.md`
- `docs/technical/NOMINAL_INPUT_STANDARD.md`
- `docs/technical/I18N_TRANSLATION_STANDARD.md`
- `docs/technical/IMAGE_THUMBNAIL_STANDARD.md`
- `docs/technical/TECHNICAL_FIX_NOTES.md`
- `docs/technical/PERFORMANCE_OPTIMIZATION_STANDARD.md`

---

## 11. Maintenance Rule

Jika terjadi konflik dokumen, urutan prioritas:
1. `PROJECT_GUIDELINES.md`
2. `PROJECT_KNOWLEDGE_BASE.md`
3. `VOYEX_CRM_SYSTEM_ROADMAP.md`
4. `docs/core/LAYOUT_GUIDE.md`
5. Dokumen teknis lainnya

---

## Reservation Dashboard Notes

- Access: gated by permission `dashboard.reservation.view` and surfaced via dashboard redirect priority.
- Performance: heavy booking queries (status counts, monthly counts, weekly trends, top customers) are cached with a short TTL (120 seconds) using cache keys namespaced under `reservation:*` to reduce load during high traffic. Consider invalidating these keys in booking/quotation update hooks.
- Testing: feature test `tests/Feature/Dashboard/ReservationDashboardTest.php` added to assert permission enforcement and page rendering.

---

## 12. Booking Module (Current Behavior)

### 12.1 Booking Create/Edit Baseline

- Sumber booking hanya dari quotation yang eligible (approved + validation complete + belum memiliki booking, kecuali booking saat ini pada mode edit).
- Satu quotation hanya boleh terhubung ke satu booking (one-to-one operational baseline).
- Saat create/edit, harga item, Rate, Unit Price, total, dan badge mengikuti `currency_code`, `currency_symbol`, serta `exchange_rate_to_idr` snapshot dari quotation yang dipilih; currency session tidak boleh menimpa konteks quotation.
- Semua nilai transaksi booking tetap disimpan canonical IDR dan dikonversi saat tampil menggunakan exchange rate snapshot quotation.
- Pada halaman edit booking, hidden service-item price payload dikirim dalam canonical IDR; `BookingController::syncBookingItems()` tidak boleh mengalikan nilai tersebut dengan quotation rate lagi. Ini juga menjaga nominal tetap sama ketika quotation pada booking diganti sebelum ada operational lock.
- Field yang benar-benar dapat diedit dan terlihat oleh user tetap memakai display currency dari quotation snapshot dan hanya dikonversi satu kali sebelum persistensi.

### 12.2 Booking Service Item Workspace

- Operasional booking item dipusatkan di halaman `bookings.edit` melalui workspace service item.
- Per-item tersedia aksi:
  - Book service item,
  - Edit booking service,
  - Cancel item,
  - Voucher preview/PDF (setelah booked).
- Detail booking tetap menjadi halaman review/preview, bukan pusat mutasi item.

### 12.2.1 Hotel Booking Grouping Rule

- Aksi `Book Hotel Stay` pada `Booking Services & Operations` hanya menggabungkan quotation items yang memiliki hotel (`hotels_id`) dan room (`serviceable_id`/HotelRoom ID) yang sama.
- Room berbeda pada hotel yang sama wajib menampilkan grup/aksi booking terpisah dan menggunakan Hotel Confirmation Number masing-masing.
- Controller harus menerapkan filter hotel + room yang sama sebagai otoritas server-side; pembatasan UI saja tidak cukup.
- Setiap `BookingItem` dan booking log tetap terpisah per quotation item/tanggal; grouping hanya menyatukan proses konfirmasi vendor untuk nights pada room yang sama.

### 12.2.2 Manage Operations Removal

- Edit Booking no longer provides the per-service `Manage Operations` modal or dispatch/issue follow-up workspace.
- Removed the related dispatch update endpoint, issue-report endpoints, controller/model/view, eager-loaded issue relations, and obsolete permissions for dispatch, driver/guide assignment, and operation issue reporting.
- The Booking Services table no longer displays dispatch/issue management controls or columns. Booking detail no longer displays issue counts or dispatch-status columns.
- Booking lifecycle actions, voucher generation/preview, automatic service-date completion, invoice, reconciliation, adjustment, and settlement workflows remain independent and must continue to work.
- `dispatch_status` is retained only as an internal state used by voucher readiness and automatic due-service completion; it is not a user-managed dispatch feature.
- Legacy `booking_item_issues` table and old dispatch-related columns are intentionally retained to avoid destructive loss of historical records. No active application code reads or writes issue records; do not restore the removed UI/routes without a new product decision.

### 12.3 Booking Log & Voucher

- Edit Booking > Services & Operations must expose only `Preview Voucher PDF` for viewing a generated voucher. Do not add a separate View Voucher action or duplicate HTML voucher modal.
- The PDF preview is the single voucher presentation source and uses the persisted booking-item voucher snapshot and official Bali Kami voucher template.


- `booking_items` menyimpan linkage item quotation ke booking.
- `booking_item_booking_logs` menyimpan jejak operasional booking item (audit trail).
- `booking_item_vouchers` menyimpan snapshot voucher.
- Setelah proses booking service item sukses, voucher digenerate/refresh otomatis.

### 12.4 Service Item Naming Rule

Semua nama service item pada UI Booking wajib membawa konteks provider:
- service vendor/provider: `service name | vendor/provider name`,
- service hotel: `service name | hotel name`.

Tujuan: mengurangi ambiguity saat service name serupa.

### 12.5 Cancellation Policy vs Cancellation Fee

Separation of concern:
- `Cancellation Policy` = text/rich text referensi manusia,
- `Cancellation Fee` = rules terstruktur untuk prefill/kalkulasi operasional.

Rule fee terstruktur:
- `min_days_before`,
- `max_days_before`,
- `fee_type` (`fixed`/`percent`),
- `fee_value`,
- `description`.

### 12.6 Cancel Service Item Flow

Saat cancel item:
1. Modal menampilkan policy text bila tersedia.
2. Fee type + fee diprefill dari snapshot/rules fallback bila ada.
3. User bisa override manual.
4. Jika type `nominal`, input mengikuti currency dan exchange rate snapshot quotation yang terhubung lalu disimpan canonical ke IDR.
5. Jika type `percent`, fee dihitung dari total item booking.
6. Jika service item belum punya default fee rules, input cancel user disimpan menjadi default rules service item terkait.
7. Jika policy text kosong, user dapat mengisi policy text langsung dari modal cancel dan nilainya disimpan ke service item terkait.

Khusus hotel:
- policy fee target berada di level `Hotel` (bukan per-room),
- policy text referensi dapat berasal dari `cancellation_policy`, `cancellation_policy_traditional`, `cancellation_policy_simplified`.

### 12.7 Booking Performance Baseline

Optimasi aktif:
- eager-load morph serviceable + relation provider/hotel untuk create/edit booking,
- fallback policy query diprecompute di controller (bukan query di Blade loop),
- fallback policy hanya dihitung untuk item tanpa snapshot rules,
- detail booking memakai `latestBookingLog` tanpa load full `bookingLogs` collection bila tidak diperlukan.

Lanjutan wajib:
- hindari query DB dalam loop Blade,
- gunakan map/precompute di controller untuk data turunan berat.


## Currency Architecture — Mandatory Project Memory (2026-12-11)
- Currency master is dynamic in `currencies`; the available SQL master snapshot lists IDR, USD, CNY, and TWD, but application code must not hardcode that list. Verify live database records before stating the active count.
- IDR is the canonical transaction-storage currency and master-rate base. `rate_to_idr` means IDR per one unit of currency.
- Quotation currency snapshot (`currency_code`, `currency_symbol`, `exchange_rate_to_idr`) is authoritative for all quotation-linked downstream displays and calculations. Never override it with session currency or a newer master rate.
- Runtime precision comes from `currencies.decimal_places`; symbols come from currency metadata or the quotation snapshot. No USD-only precision/formatting branches.
- Use `App\\Support\\Currency::formatValue()` / shared `<x-money>`, `<x-ui.money>`, and `<x-ui.transaction-money>` components. Do not build page-specific currency formatters or hardcoded currency-code allowlists.
- Missing/invalid rates must not silently fall back to guessed rates or 1. FX sync iterates active registered currencies and skips provider-unsupported currencies without replacing their saved rates.
- Preserve canonical IDR storage and payment `amount_idr` reconciliation semantics.
- Persistent implementation record: `09 - Projects/Bali Kami CRM/CRM BALI KAMI — Multi-Currency Engineering Standard.md` in the BKT Obsidian/Engram vault.
- `App\\Support\\Currency::symbol()` is the shared symbol resolver; explicit quotation snapshot symbol wins, then currency master metadata, then code fallback (`Rp` for IDR).
- `App\\Support\\Currency::snapshotRate()` is mandatory for persisted quotation exchange rates. IDR resolves to 1; invalid foreign snapshot rates throw and must not be replaced with 1 or guessed rates.


## Transaction Currency Display Contract (2026-12-11)
- The dedicated mandatory specification is `docs/technical/TRANSACTION_CURRENCY_DISPLAY_STANDARD.md`.
- In dual display, line 1 is quotation currency; line 2 is equivalent canonical IDR. Use one space between symbol and number (for example `$ 100`, `¥ 100`, `NT$ 100`; IDR example `Rp 1.880.000`).
- Quotation detail dual display covers Contract Rate, fixed Markup, Unit Price, Total, Sub Total, fixed Discount, and Final Amount. Percentage markup/discount remain percentages.
- Shared `<x-ui.transaction-money>` accepts canonical IDR amount plus the quotation snapshot and performs display conversion exactly once. Do not duplicate currency logic in individual views.
- This is a generic dynamic-currency contract. Symbols and precision come from saved quotation/currency metadata; never hardcode USD/CNY/TWD behavior.

## IDR Quotation Display Rule (2026-12-11)
- If linked quotation `currency_code` is `IDR`, show only one amount prefixed by `Rp`; never show a second currency/dual line. This takes precedence even when `dual=true` is passed to `x-ui.transaction-money`.
- For non-IDR quotations, retain dual display: quotation currency first, canonical IDR second.
- See `docs/technical/TRANSACTION_CURRENCY_DISPLAY_STANDARD.md`.
- Quotation index (including Passed and Final tabs) uses the shared `<x-ui.transaction-money>` component for its final amount on desktop and mobile; controller-level duplicate currency labels/formatting are not used.
- Quotation detail uses the same shared component for all item and summary amounts. For IDR quotations, the nonessential exchange-rate context is hidden so the detail displays only `Rp` amounts.

## Booking Extras — Additional Charge Service Day (2026-12-17)

- The Booking Extras > Add Additional Charge form requires a Booking Day selected from the linked quotation duration. Options are derived from `booking.travel_date`, quotation `duration_days` (or itinerary duration fallback), and the shared `BookingServiceDateResolver`; no dates outside the booking itinerary are offered.
- The selected `day_number` and resolved `service_date` are validated again inside `BookingExtraService` after locking and reloading the Booking row. The date is never trusted from the browser.
- The resolved day/date are stored in `BookingAdjustment.metadata` alongside the existing Booking Extras source, quantity, currency snapshot, and canonical IDR amount. Editing an eligible charge can update its day/date while retaining the existing adjustment/invoice safeguards.
- Booking Extras history (mobile and desktop), Booking Adjustment Detail, and the linked Proforma/Adjustment/Final Invoice detail display the selected day and service date. Invoice rows are scoped to adjustments included in that invoice; final invoices show the applied Booking Extras charges used by reconciliation. Existing historical charges without day/date metadata remain readable and show `-`; no dates are guessed or backfilled.
- Added `tests/Unit/BookingExtraServiceDayAssignmentTest.php` covering day-to-date resolution, out-of-duration rejection, and missing Booking travel-date rejection. PHP lint, targeted PHPUnit/MariaDB tests, invoice rendering, and browser QA remain pending because the repository was updated through GitHub source APIs without a local checkout/runtime.

## 2026-12-17 — Shared Currency Formatter Spacing

- Standardized `Currency::formatValue()` to always render exactly one space between currency symbol and amount for every registered currency symbol, including `$`, `¥`, `NT$`, and `Rp`.
- Preserved metadata-driven precision from `currencies.decimal_places` and added feature coverage for a three-decimal registered currency.
- Added `tests/Feature/CurrencyFormattingTest.php`; CI verification is pending.


## Booking Item Voucher PDF — Footer Copy (2026-12-17)

- The Booking Item Voucher PDF must not display the obsolete footer sentence about invalidity without signature/stamp or attaching the original voucher for billing.
- Keep the existing Official Stamp and Authorized Signature sections; removing the obsolete footer copy does not remove either signature/stamp area.
- This rule applies to \`resources/views/pdf/booking-item-voucher.blade.php\`. The separate quotation voucher template is not changed by this adjustment.


## Booking Edit — Currency Precision Variable Scope Fix (2026-12-17)

- `resources/views/modules/bookings/edit.blade.php` includes `partials._services-workspace` directly; it does not render `modules.bookings._form` first.
- Therefore, variables initialized inside `_form.blade.php` are not available to the services workspace. The workspace must own the currency context it consumes.
- `$activeCurrencyDecimals` is now initialized inside `_services-workspace.blade.php` with `App\\Support\\Currency::decimalPlaces($activeCurrencyCode)`, where `$activeCurrencyCode` comes from the linked Booking quotation.
- Keep partials self-contained: do not rely on incidental variables defined by another page/form unless they are explicitly passed as include data. Preserve quotation currency metadata precision; do not hardcode decimal counts.
- No conversion, canonical IDR storage, or business calculation behavior was changed. Runtime validation is still required.


## Booking Edit — Blade Namespace Syntax Correction (2026-12-17)

- The initial fix for `$activeCurrencyDecimals` contained a double-escaped PHP namespace (`\\App\\Support\\Currency`) in `_services-workspace.blade.php`, causing `syntax error, unexpected token "\\"`.
- Corrected it to the valid fully-qualified reference `\App\Support\Currency::decimalPlaces($activeCurrencyCode)`.
- When updating PHP/Blade source through serialized tool payloads, verify the actual stored source has single namespace separators. A JSON-escaped representation of a single PHP backslash appears doubled; inspect the actual returned file content rather than guessing.
- Runtime PHP lint, Blade cache compilation, PHPUnit, and browser QA remain pending.

## 2026-12-17 — Invoice Detail Payment Record Visibility

- Invoice Detail Payment History now exposes all linked payment records with payment date, type, method, reference number, notes, optional rejection reason, amount, and current status.
- The desktop layout follows the shared data-table pattern; mobile/tablet use responsive payment cards.
- Amounts continue to use canonical IDR resolution and the linked quotation currency snapshot. Existing Payment Detail links remain available.
- The Invoice Detail controller eager-loads the payment collection only; unused creator/confirmer/rejector relations were removed to avoid extra queries.
- No payment lifecycle, invoice balance, authorization, storage, or database schema behavior changed.
- Verification is source-level only; local PHP lint, PHPUnit/MariaDB and browser QA are pending.
## 2026-12-17 — Invoice Detail Blade Conditional Compilation Fix

- Fixed the reported `syntax error, unexpected token "endif"` at `resources/views/modules/invoices/show.blade.php:468`.
- Replaced the outer Blade `@if ($canRecordInvoicePayment)` / `@endif` wrapper around the Record Payment section with an explicit PHP alternative-syntax conditional inside `@php` directives. This avoids the problematic Blade directive compilation boundary while preserving the exact permission/state condition and rendered form.
- Payment History, payment fields, currency precision, authorization condition, routes, and payment lifecycle remain unchanged.
- No schema, controller, model, or endpoint changes.
- Remote source update committed to `main` as `94abd6806372d9010b1083512cc0585207019616`.
- Verification: source re-fetch and conditional-boundary review only. PHP lint, `php artisan view:cache`, PHPUnit/MariaDB, and browser QA still require the local Laravel runtime.
## 2026-12-17 — Invoice Detail Record Payment Partial Extraction

- Follow-up correction for the recurring `syntax error, unexpected token "endif"` reported at `resources/views/modules/invoices/show.blade.php:468`.
- Removed the inline conditional PHP/Blade wrapper entirely. Invoice Detail now renders the Record Payment form through `@includeWhen($canRecordInvoicePayment, 'modules.invoices.partials.record-payment-form')`.
- Extracted the existing form without changing its fields, currency snapshot logic, validation display, route, or permission condition into `resources/views/modules/invoices/partials/record-payment-form.blade.php`.
- The parent Invoice Detail view no longer contains an `@endif` or PHP `endif` for Record Payment, eliminating the previously problematic compilation boundary.
- No controller, model, database, endpoint, payment lifecycle, or permission changes.
- Commits on `main`: partial `ab250e54aba622e713708ca106a89dc962a5b792`; parent view `89897e3ba2e9aecd4ac0d55931b0fea7e60ba257`.
- Source re-fetch review confirms the parent uses `@includeWhen` and the extracted partial retains the original form. Runtime PHP lint, `php artisan view:cache`, focused tests, and browser QA still require local runtime execution.


## Payment Detail — Invoice Currency Variable Fix (2026-12-17)

- Corrected the Payments Applied to Invoice amount resolver in `resources/views/modules/payments/show.blade.php`: replaced the undefined `$invoiceCurrencyCode` reference with the linked quotation currency snapshot (`$quotation?->currency_code ?? 'IDR'`).
- The view already loads the linked quotation at the top, so this avoids extra queries and keeps conversion aligned with the quotation currency. IDR is used only when no quotation is linked.
- No changes to payment amount resolution rules, invoice balances, routes, schema, or payment lifecycle.
- Local Blade compilation, PHP lint, PHPUnit/MariaDB, and browser QA remain pending.


## Invoice Detail — Payment Details Order Number (2026-12-17)

- Invoice Detail > Payment Details modal displays the linked quotation `order_number` as the case/service reference above the shared payment information card.
- Source is the already-loaded `$sourceQuotation?->order_number`; missing legacy values render as `-` without guessing or generating a number.
- No extra database query, schema, route, controller, or payment lifecycle changes.
- Runtime Blade compilation, PHP lint, PHPUnit/MariaDB, and browser QA remain pending.


## Invoice Payment Details Modal — Hide Missing Information (2026-12-17)

- The Order Number case reference is rendered only when the linked quotation has a non-empty order_number.
- In the shared Payment Information card, every optional field is conditionally rendered only when its value exists: payment type/date, amount/rate, method/reference, invoice/booking/customer, confirmation/rejection timestamps, notes, rejection reason, and proof.
- Empty values no longer produce placeholder dashes or empty labels. Missing or deleted proof files are hidden instead of showing a missing-file message.
- The shared partial is also used by standalone Payment Detail, so the same clean-data rule applies consistently in both contexts.
- Required status/identity data remains visible when present. No fallback values are fabricated, and no database query, route, schema, or payment lifecycle behavior changes.
- Source-level review only; PHP lint, Blade compilation, PHPUnit/MariaDB, and browser QA remain pending.


## Booking Detail — Consistent Booking Services & Operations Rows (2026-12-17)

- Booking Services & Operations renders quotation services and Extra Booking items with the same table row structure: service date, description, status, confirmation number, quantity, and actions.
- Extra Booking is identified by a compact "(Extra Booking)" label beside the description; its description is not moved into a separate layout.
- Extra items use the same operational status presentation as standard services (Cancelled, Booked, Unbooked), based on cancellation state and booking-log availability.
- Confirmation number uses the latest booking log first, then the voucher confirmation code when the log value is empty.
- Voucher status and Preview Voucher PDF use the same compact status badge and PDF icon action for both item types. Cancelled items without a voucher retain the unavailable indicator.
- Extra-only catalog/provider/location/unit-price sub-lines and the text-style PDF action were removed from this table to keep every row consistent.
- Existing service date/day, quantity, voucher route, and booking behavior are preserved. No schema, controller, or query changes were introduced.
- Source-level review only; PHP lint, Blade compilation, PHPUnit/MariaDB, and browser QA remain pending.


## Booking Detail — Service Day Grouping (2026-12-17)

- In Booking Detail > Booking Services & Operations, the Service Date column displays only the date. Do not repeat `Day n` inside individual service rows.
- Group services visually by `day_number` using a dedicated separator row labeled `Day 1`, `Day 2`, …; the separator must span the full seven-column table with `colspan="7"`.
- Both quotation services and Extra Booking items share the same timeline and day grouping, preserving the existing sort order and all service-row fields/actions.
- Rows without a positive `day_number` remain ungrouped rather than inventing a day assignment. No dates or day numbers are inferred from display text.
- This is a Blade presentation-only change; no query, controller, model, route, schema, currency, or booking lifecycle behavior changes.
- Source-level review only; local PHP lint, Blade compilation, PHPUnit/MariaDB, and browser QA remain pending.

## Booking Detail — Additional Services & Charges Day Grouping (2026-12-17)

- Additional Services & Charges in Booking Detail are grouped by the persisted `BookingAdjustment.metadata.day_number` and sorted by day.
- Each assigned day is introduced by a full-width `colspan="5"` separator row labeled `Day n`; the persisted `metadata.service_date` is displayed beside the label when available.
- Legacy charges with no valid day assignment remain visible without an invented Day/date. Existing amount, quantity, description, currency conversion, and total calculations are unchanged.
- This is a Blade presentation-only update; no data migration, backfill, controller, model, route, query, or invoice behavior changes.
- Source-level verification only; local PHP lint, Blade compilation, PHPUnit/MariaDB, and browser QA remain pending.

## Booking Detail — Adjustment Summary Modal Action (2026-12-17)

- Removed the View All Adjustment shortcut from Booking Detail > Adjustment Summary.
- Added an icon-only eye action in each adjustment row to open its existing detail modal; adjustment number is display-only and no longer duplicates the modal trigger.
- Removed the Full Detail text link from the modal so the detail action stays within the modal workflow.
- The summary now renders all adjustments newest-first instead of limiting the list to five, preserving access to every adjustment after removal of View All.
- No changes to adjustment permissions, routes, lifecycle, calculations, or persistence.
- Source-level verification only; local PHP lint, Blade compilation, PHPUnit/MariaDB, and browser QA remain pending.


## Booking Edit — Booking Extras Modal (2026-12-18)

- The `+ Booking Extras` action on Booking Edit opens the Add Booking Extras modal; the user stays in the existing Booking Edit workspace.
- The existing Add Service and Add Additional Charge forms were moved into `resources/views/modules/bookings/partials/_booking-extras-form.blade.php`. Existing field names, validation rules, quotation currency snapshot behavior, Booking Day options, catalog lookup, and POST store endpoint are preserved.
- Booking Edit now supplies service categories, service-day options, and quotation currency metadata. Booking Day dates continue to resolve through `BookingServiceDateResolver` and quotation/itinerary duration.
- Validation errors return to Booking Edit and reopen the modal with the previous form tab/input state. Existing adjustment-detail redirects remain for operations that create a financial adjustment; non-adjustment success and extra-charge update/cancellation returns lead back to Booking Edit.
- Removed the standalone Booking Extras create page, its GET route, and `BookingExtraController::create()`. Catalog, store, charge update, service update, and service cancellation endpoints remain because the modal and existing workspace actions still use them.
- Booking Extras history/actions remain in the existing Booking Edit Services & Operations and Additional Charges workspaces; the deleted page's duplicated history UI is not retained.
- No database schema, migration, model, pricing calculation, invoice, adjustment, permission, or service lifecycle behavior changed. UI phrases were reused; no new translation keys were required.
- Source-level verification completed. Local PHP lint, Blade compilation, PHPUnit/MariaDB and browser QA remain pending.


### Booking Extras Charge Edit Preservation

- Existing Booking Extras additional-charge editing remains available in Booking Edit > Finance & Reconciliation Actions. Eligible Booking Extras charges expose an icon-only edit action beside the adjustment-detail action; it opens an edit modal with Description, Booking Day, Quantity, Unit Price and Reason.
- The existing `BookingExtraService::updateAdditionalCharge()` workflow, PATCH route, quotation currency snapshot conversion, invoice/payment locks and day/date validation are preserved. Validation/domain errors retain old input and reopen the matching edit modal.
- Charges already invoiced with active payments, non-editable invoices, or non-active adjustment statuses do not expose the edit action; server-side validation remains authoritative.


- Performance: Booking Edit eager-loads `adjustments.generatedInvoice.payments`, so the modal's invoice edit/payment eligibility checks use loaded relations and do not issue per-adjustment payment-existence queries.


### Booking Extras Modal Width Compatibility Fix (2026-12-18)

- Fixed Booking Edit error `Undefined array key "5xl"`: the shared `x-modal` component only maps `sm`, `md`, `lg`, `xl`, `2xl`, `3xl`, and `4xl` widths. The Booking Extras modal now uses supported `maxWidth="4xl"`.
- No modal behavior or form/business logic changed. Source verification confirms the unsupported `5xl` width was removed from the Booking Extras modal declaration.


## 2026-12-18 — Booking Detail Unified Service & Billing Overview

- Booking Detail > Booking Services & Operations no longer exposes the service Actions column. It displays Qty, Unit Price and Total for quotation-derived services and Booking Extras, preserving the existing Day grouping, service status and confirmation number.
- Added Booking Services & Operations Total from the same persisted quotation/booking item price sources represented by the service timeline.
- Unified legacy BookingAdditionalCharge rows and Booking Extras additional-charge adjustments (type=extra_charge, metadata.source=booking_extras) in one Additional Services & Charges table. Rows retain their Booking Day/date and status; the footer total includes legacy charges and only approved/applied Booking Extras charges.
- Added BookingBillingBreakdownService as the Booking Detail read model. It normalizes charge rows, payment ledger rows, service total and primary invoice selection. It does not recalculate or mutate invoices: persisted Invoice totals/status/paid/balance remain authoritative.
- Invoice & Payment Summary now presents the primary invoice (Final Invoice when available, otherwise Proforma), all invoice records, deduplicated payment history with payment details/status, and the existing adjustment detail table inside the same financial section. Proforma and Final Invoice remain distinct accounting records; confirmed Proforma payments carried as Final Invoice credit are not added together as a second payment.
- BookingController::show eager-loads the required relations once and supplies the billing read model to the view. No schema or migration changes.
- Added BookingBillingBreakdownServiceTest for legacy/Booking Extras charge inclusion, billable charge totals, service totals and primary invoice selection, plus BookingDetailBladeCompilationTest for the changed detail view.
- Verification status: source-level review and GitHub Actions verification pending. Local PHP lint, Blade cache, PHPUnit/MariaDB and browser QA require the project runtime and have not been run in this environment.


## Booking Detail Billing Read Model — Eligibility Alignment (2026-12-18)

- The service total follows the same row-price selection as the Booking Services & Operations table: use BookingItem price only when its latest booking log exists; otherwise use the linked QuotationItem price. Booking Extra operational rows use their persisted BookingItem totals.
- Additional-charge footer eligibility follows the primary invoice basis. Final Invoice includes approved/applied Booking Extras extra charges according to final reconciliation. Proforma includes only approved/applied financial adjustments that have no generated invoice and are not linked to a locked invoice. Legacy BookingAdditionalCharge rows remain included.
- All charge records remain visible with their status even when excluded from the billable total. This preserves operational history without inflating the invoice-aligned total.


- Financial overview refinement: removed the duplicate invoice count and confirmed-payment count from Operation Summary; invoice/payment information is now presented only in Invoice & Payment Summary. The existing Payment Eligibility indicator remains in Operation Summary.
- Focused test coverage also verifies that a Proforma does not include a Booking Extras charge already assigned to a separately generated invoice.


## Booking Item Voucher PDF - Hotel Room Count and Service Quantity (2026-12-22)

- Booking Item Voucher PDF hotel service details now show `Room Name | {room_count} Room | {pax_adult} Adult - {pax_child} Child`; the room name and optional room view are removed from the `Hotel: ...` Service Details line.
- Hotel room count is resolved from the quotation itinerary `hotel_itinerary` pivot (`room_count`) for the matching hotel and booking day, with fallback `1`.
- Non-hotel Booking Item Voucher PDFs now show `Qty: {booking_qty}` from `BookingItem->qty`; the existing Total Pax header behavior is unchanged.
- `BookingItemVoucherController::pdf()` eager-loads `booking.quotation.itinerary.hotels` and passes `CompanySetting` to the view so the template remains renderable without a database query.
- Scope is limited to `resources/views/pdf/booking-item-voucher.blade.php`; the separate quotation voucher template is unchanged.
- Added `tests/Feature/Bookings/BookingItemVoucherPdfTest.php`; focused PHPUnit passes (2 tests, 13 assertions).

## 2026-12-23 — Inquiry First Response & Communication Log (Phase 1)

- Activated the existing `inquiry_communications` table and `InquiryCommunication` model through a permission-guarded outbound communication form on Inquiry Detail; no new schema or duplicate communication store was introduced.
- Reservation handlers, inquiry creators with update access, and authorized managers/directors can record an actual customer-facing message or call with channel, contact timestamp, and summary. Final inquiries remain read-only.
- Inquiry Detail shows communication history and calculates first-response SLA from `inquiries.created_at` with a 24-calendar-hour target. Only explicitly recorded outbound communication satisfies the SLA; assignment, internal notes, and opening the record do not.
- Inquiry Detail now loads the complete quotation history collection instead of limiting the panel to the latest quotation.
- Added synchronized English, Simplified Chinese, and Traditional Chinese phrases plus `InquiryCommunicationTest` coverage for handler authorization and first-response SLA.
- No automatic Lost/Cancelled transition, quotation status change, or new database column was added.
- Verification: source-level review only. PHPUnit/MariaDB, PHP/Blade runtime checks, and browser QA remain pending; database tests were not run because explicit database-target permission has not been granted.

## 2026-12-23 — Inquiry Workflow Classification (Phase 2)

- Added a derived workflow classifier without introducing database statuses or columns. It separates New / Unprocessed, Overdue / Unprocessed, In Progress, Overdue / In Progress, and Finalized.
- Unattended is an independent indicator for active inquiries with no assigned/handled staff; it does not become a terminal state.
- Inquiry index rows now expose a derived Next Action based on assignment, inquiry state, quotation presence, and quotation lifecycle status.
- Existing inquiry and quotation status values remain unchanged. Customer silence does not trigger Lost or Cancelled.
- Added pure unit coverage for classification boundaries, finalized handling, and quotation next-action mapping.
- Runtime execution and browser QA remain pending; no database command was run.

## 2026-12-23 — Inquiry Supervisor Notifications & Action Integration (Phase 3)

- Manager Dashboard now derives five team-scoped actionable alerts: Unattended Inquiries, Overdue Inquiries, Quotations Pending, Customer Follow-ups Due, and Overdue Follow-ups.
- Counts are permission-aware (`module.inquiries.access` / `module.quotations.access`) and each alert is rendered only when its count is positive and a destination exists.
- Inquiry alerts use the existing manager team scope (`created_by` in Manager/Marketing team IDs plus current manager). Overdue inquiries require an active inquiry, a deadline before today, and no quotation sent directly or through an itinerary; an unsent draft quotation remains pending.
- Unattended means an active inquiry with no `handled_by` and no `assigned_to` handler (NULL/0 treated as unassigned); it is an attention indicator, not a new inquiry status.
- Follow-up due today and overdue follow-up counts reuse the existing `inquiry_followups` records. Pending quotation alerts reuse existing quotation validation statuses.
- Inquiry list Next Action labels are now links to the authorized quotation detail when accessible, otherwise Inquiry Detail. No mutation endpoint or duplicate workflow was introduced.
- Added unit coverage for notification filtering. Runtime tests, PHP/Blade lint, and browser QA remain pending; no database command was run.

## 2026-12-23 — Inquiry SLA Verification & Boundary Correction (Phase 4)

- Centralized the first-response SLA calculation in `App\Support\InquiryFirstResponseSla` with a 24-hour elapsed-time target from Inquiry `created_at`.
- A first outbound communication at or before the due timestamp is on time; after the due timestamp is late. If no response exists, the SLA becomes overdue at the exact 24-hour boundary (not one second later).
- The existing Inquiry Detail communication form is explicitly outbound. Assignment, page views, and internal notes are not included in first-response measurement.
- Communication timestamps are rejected when they are in the future or before Inquiry creation. An omitted contact timestamp continues to default to the current application time.
- Added pure unit coverage for on-time, exact-boundary, late, pending, and overdue outcomes. No schema change or database access was introduced.
- Runtime PHPUnit, PHP lint, Blade compilation, and browser QA remain pending.

## 2026-12-23 — Inquiry Status & Claim Permission Verification (Phase 4 follow-up)

- Expanded classifier unit coverage across every declared `Inquiry::STATUS_OPTIONS` state and canonical/legacy Quotation statuses.
- Corrected Next Action permission behavior: an unassigned Inquiry shows `Assign Inquiry` only to an eligible Reservation/Manager/Director user with inquiry update permission; otherwise it shows `Await Assignment`. An inquiry assigned to another handler does not offer the current user a claim/process action.
- The claim eligibility calculation mirrors the existing `InquiryPolicy::claim` role/permission constraints and the existing claim service; no new permission or endpoint was added.

## 2026-12-23 — CI Regression Failure Corrections

- Corrected the Booking billing unit-test fixture to assign the quotation item's primary key explicitly. The previous mass-assignment fixture silently discarded `id`, so the service-total assertion exercised the quotation fallback instead of the persisted Booking Item total. Production billing logic and invoice totals are unchanged.
- Added the canonical `validated` quotation status to the Next Action test expectation; it normalizes to `ready_to_send` and therefore maps to `send_quotation`.
- Aligned the Inquiry KPI feature-test label with the existing UI label `Inquiries`; no KPI calculation or presentation behavior changed.
- Restored the default quotation PDF service-type color to the existing teal (`#0f766e`) and applied pure black (`#000000`) only for Simplified/Traditional Chinese PDFs. Added/retained locale-specific assertions.
- These changes address five failures reported by the CI shared PHPUnit suite. CI rerun is pending. No production database operation or deployment was performed.


## 2026-12-23 — Inquiry KPI CI Assertion Correction

- Fixed the shared PHPUnit failure in `InquiryIndexTest::test_index_shows_kpi_cards`: the `assertViewHas` callback now explicitly returns `true` after checking the four KPI cards, their `Inquiries` label, and the expected total.
- Root cause was test-only: Laravel expects a boolean result from the callback; assertions succeeded but the callback implicitly returned `null`, causing `Failed asserting that null is true.`
- No application/controller/view/KPI behavior or database schema changed. The next CI run continues to use only the disposable MariaDB service container; production CRM data remains untouched and no deployment is performed.


## 2026-12-23 — Inquiry Completion Verification Gate

- Extended `.github/workflows/laravel-tests.yml` with repository PHP syntax validation (`php -l`) and full Blade view compilation (`php artisan view:cache`) before the PHPUnit suites.
- These checks complement the successful MariaDB-backed PHPUnit and Date Format Guard workflows, covering the remaining repeatable server-side verification gates for Inquiry changes.
- The workflow is restricted to the disposable `voyex_crm_testing` MariaDB service container. `migrate:fresh` remains confined to that ephemeral CI container; production `crm.balikamitour.com` is never targeted. No production reset, data deletion, or deployment is included.
- The new CI run must pass before automated verification is marked complete. Responsive browser QA remains a separate visual check and must not be claimed from CI alone.


## 2026-12-28 — Quotation Date Semantics & Finalization Audit

- Service Date is the date the guest uses the service and selects the applicable vendor contract price period.
- Validity Date is the end of the applicable vendor contracted price period; it is not a customer approval deadline.
- If a vendor contract period has ended or a service date changes outside the applicable contract period, affected service prices must be revalidated against the vendor contract applicable to that service date. Preserve previous commercial snapshots and revision history.
- Quotation Deadline is an internal Manager/Owner deadline for Reservation response and quotation preparation, exclusively for performance/SLA reporting. It must not change or block Inquiry, Itinerary, Quotation, Booking, Invoice, or Payment workflow states.
- An unbooked quotation past Service Date must not be sent, approved, revised, or converted into a new Booking. Existing Booking/Invoice/Payment lifecycle continues after Service Date.
- Source review confirms existing follow-up automation marks expired quotation validity for revalidation and raises a Service Date passed review notification; a later automation path may mark eligible unresponded quotations Lost. The direct server-side action guards and per-service vendor contract/date matching still require dedicated verification and regression coverage.
- Fixed invalid Tailwind utility in Quotation Revision History and made Inquiry Communication required-marker test assertions whitespace-tolerant after CI reported a false-negative caused by rendered indentation.
- CI before the correction: shared PHPUnit had 1 failure in `InquiryCommunicationTest::test_customer_communication_required_markers_render_immediately_after_field_labels` (230 tests, 2,979 assertions); PHP lint, Blade cache, and the schema-isolated test segment completed before job failure. A post-fix CI run is required.
- No database schema/data change or production deployment was made.


## 2026-12-28 — Quotation Service Date Guard Implementation

- Unbooked quotations with a past Service Date are blocked from non-terminal workflow transitions. Lost, Cancelled and Rejected remain permitted so the case can be closed.
- Booking creation independently rejects an approved quotation after its Service Date. An already existing Booking is resolved before the expiry guard and is not blocked by the quotation rule.
- Quotation actions reduce to View Summary for an expired unbooked quotation; direct Quotation Edit and Update endpoints also reject processing.
- Added a schema-isolated regression test for the workflow transition guard.
- Vendor contract price applicability by each service's Service Date remains unverified. `ServiceRateHistory` is tied to quotation/item snapshots and must not be assumed to be a vendor contract register. Do not add vendor contract schema without a separately approved data model.


## 2026-12-28 — Expired Quotation Mutation Coverage Extension

- Service Date guards now cover workflow transitions, Quotation Edit/Update, validation page and validation mutations, global discount, quotation item cancellation, and both Booking creation entry points (`BookingController` and `StoreBookingRequest`).
- Terminal Lost/Cancelled/Rejected outcomes remain permitted; existing Booking records continue through Booking/Invoice/Payment lifecycle.
- CI verification is pending for the expanded guard scope.


## 2026-12-28 — Quotation Deadline Ownership

- The existing `inquiries.deadline` field is used as the internal Quotation Deadline for Reservation response and quotation preparation.
- Manager and Director roles receive `inquiries.set-deadline`; Administrator and Super Admin receive it through full permissions.
- A dedicated policy-guarded endpoint and Inquiry Detail modal allow setting/changing the deadline only before a Quotation is linked. Changes are activity-audited.
- Reservation users cannot set or change the deadline. Their ordinary Inquiry updates preserve the current value.
- The deadline is performance-only and never changes transaction status/eligibility. It remains distinct from the 24-hour First Response SLA.
- No new schema was introduced. PermissionSeeder/RolePermissionSeeder were updated; no database seeding was run.


## 2026-12-28 — Frontend Production Build CI Gate

- Added `npm ci` and `npm run build` to the Laravel Tests workflow so production Vite compilation is verified on pushes and pull requests to `main` alongside PHP syntax, Blade compilation, MariaDB PHPUnit and Date Format Guard.
- The build runs without connecting to or mutating the database.
- Verification of the newly added CI step is pending its first completed run.


## 2026-12-28 — Inquiry Deadline Access Correction

- Manager and Director default roles now include `module.inquiries.read` in addition to module access and `inquiries.set-deadline`, allowing them to open Inquiry Detail for deadline management without granting creator-owned Inquiry update/delete access.
- Updated test role fixtures to match the seeded defaults. Latest CI verification is pending.


## 2026-12-28 — Quotation Deadline Measurement Logic

- A Quotation Deadline is completed only by an actually sent Quotation, not merely a created draft. The shared query checks sent timestamps and sent status with legacy fallback.
- Active inquiries with unsent drafts remain in Deadline Watch. Overdue deadlines remain visible, and the Reservation dashboard uses H+N for days overdue.
- Reservation deadline email reminders stop after Quotation send. No deadline automation changes Inquiry or downstream transaction status.
- Added feature coverage for overdue, unsent draft, and sent quotation behavior.


## 2026-12-28 — Manager Deadline KPI and Reminder Query Alignment

- Manager Dashboard overdue inquiry count now reuses the shared pending-quotation query, scoped to Manager/Marketing team ownership. Draft quotations remain overdue until actually sent.
- Reservation Dashboard overdue count and deadline watch use the same sent-state definition. The email reminder toggle controls email delivery only; it does not hide performance items from dashboards.
- Corrected the reminder command namespace import and aligned the feature test's multi-row insert fixture columns after CI exposed both issues. A fresh CI run is required.


## 2026-12-28 — Final Quotation Expiry Mutation Coverage

- Extended the Service Date guard to prevent restoring a soft-deleted unbooked quotation and prevent recording new quotation follow-ups after Service Date.
- Existing Booking records remain exempt. Customer response history can still be recorded for audit, but non-terminal approval/revision transitions remain blocked by the workflow service.
- Date Format Guard passed for the latest code commit; Laravel Tests are running.


## 2026-12-28 — Sent Quotation Price Snapshot Protection

- Sent quotations are immutable for automatic master-rate synchronization. `Quotation::hasBeenSent()` uses `last_sent_at`, `send_status=sent`, and sent/approved/booking states.
- A sent quotation in `need_revalidation` must be revised before price validation; the original sent prices remain unchanged.
- Master-rate changes on unsent drafts/revisions reset validation metadata.
- Unit tests cover sent detection, sync suppression and revision-required validation lock. Service Date-specific vendor contract price source remains unimplemented and must be addressed before release readiness.


## 2026-12-28 — Service Date / Vendor Validity Enforcement

- A known Service Date with no Validity Date, or a Service Date later than the Validity Date, now requires vendor price revalidation.
- Send, approval and Booking conversion are blocked until the quotation's price-validity period covers the Service Date.
- Sent quotations preserve their customer-facing price snapshot and must be revised before revalidation; existing Bookings are exempt.
- The guard is quotation-level only. Per-vendor/per-service contract periods and date-specific vendor rate selection are still not fully implemented and remain a release blocker.


## 2026-12-28 — Sent Quotation Revalidation Revision Action

- Sent quotations requiring revalidation use `quotations.revisions.store` to create a new revision rather than mutating the original.
- The revision service preserves the original sent price snapshot and resets validation for all required service items.
- Existing Booking records and quotations past Service Date cannot be revised through this action.
- The revision must be edited to cover the new Service Date with valid vendor pricing and then revalidated before sending.


- Revision creation is allowed only from the current quotation revision. Historical/non-current revisions remain read-only with PDF preview and summary access.

- An already-passed Validity Date is also treated as requiring revalidation, including legacy quotations without a Service Date.

- Validity Date is inclusive through its calendar day; it becomes expired only on the following day (date comparison, not midnight timestamp comparison).

- Unsent quotation service items are invalidated when vendor price validity expires or the quotation's Validity Date changes. Sent quotations preserve their original snapshot and require a new revision with required item validation reset.


## 2026-12-28 — Mandatory User Manual Synchronization Rule

- The bilingual CRM User Manual at `resources/views/manual/index.blade.php` is the user-facing operational reference and must match the actual application behavior on `main`.
- Every change affecting a module, feature, business flow, form/field, validation, status/lifecycle, action, permission, notification/SLA, integration, document output, or user-visible behavior must update the manual in the same change.
- Both Indonesian and English versions must be kept semantically equivalent.
- Manual instructions must be verified against actual routes, policies, requests, controllers/services, models, views/JavaScript, translations, and tests. Do not claim unimplemented or unverified behavior as available.
- Each affected module section must document access/prerequisites, navigation, end-to-end steps, important field definitions, business rules/validation, outcomes/next actions, and limitations/error cases.
- Cross-module changes require synchronizing every affected manual section plus impacted canonical standards, Knowledge Base, Roadmap/changelog, and documentation index. Record the work in Obsidian.
- Documentation consistency review is part of Definition of Done. A flow/feature change is incomplete while its User Manual remains stale.
