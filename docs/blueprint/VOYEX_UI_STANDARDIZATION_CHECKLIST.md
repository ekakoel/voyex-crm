## 2026-12-18 — Booking Edit Finance Adjustment Detail Table

- Booking Edit > Finance & Reconciliation Actions now displays existing booking adjustments in a compact table when the viewer has `booking_adjustments.view` and at least one adjustment exists.
- Each row provides an icon-only eye action that opens the adjustment detail modal. The modal shows adjustment type/impact, quotation-currency amount, booking item, related/generated invoices, creator, description and reason.
- Removed the redundant View Adjustments navigation button from this workspace.
- The adjustment table is omitted when no adjustment records exist. The Finance & Reconciliation Actions card remains visible only when an adjustment is available to view or an existing invoice-generation action is currently eligible; this preserves Proforma/Final Invoice workflow actions without rendering an empty adjustment panel.
- Edit now eager-loads adjustment booking item, related invoice, payment, generated invoice and creator relations so modal content does not issue per-row queries.
- Adjustment detail table/modal uses the same presentation and fields as Booking Detail. Existing adjustment permissions, routes, financial calculations, currency snapshot and workflow behavior are unchanged.
- English, Traditional Chinese and Simplified Chinese translations added for the additional detail labels.
- Runtime PHP lint, Blade compilation, focused PHPUnit/MariaDB tests and browser QA remain pending local project runtime.

## Booking Edit — Finance Adjustment Detail Table (2026-12-18)

- [x] Show the adjustment table only when the user has adjustment-view permission and at least one adjustment exists.
- [x] Use an icon-only eye action to open the existing adjustment detail pattern in a modal.
- [x] Remove the redundant View Adjustments button from Booking Edit.
- [x] Keep eligible Proforma/Final Invoice generation actions available even when there are no adjustment records.
- [x] Eager-load adjustment detail relations to avoid N+1 queries.
- [x] Add English, Traditional Chinese and Simplified Chinese translations.
- [ ] Run PHP lint, Blade compilation, focused PHPUnit/MariaDB tests and browser QA at mobile/tablet/desktop viewports.

## Booking Index — Action Required Row Highlight (2026-12-18)

- [x] Mark non-terminal workflow rows with a subtle amber background on desktop.
- [x] Apply the same distinction to mobile booking cards.
- [x] Keep Closed and Cancelled bookings neutral as terminal/no-follow-up records.
- [x] Add translated legend labels for Action Required and No Action Required.
- [x] Derive the flag from the already-normalized booking status; no per-row lifecycle query or additional database call.
- [ ] Run PHP lint, Blade compilation, focused PHPUnit/MariaDB tests, and browser QA at mobile/tablet/desktop viewports.

## Booking Index — Action Required Row Highlight (2026-12-18)

- [x] Mark all non-terminal workflow rows as Action Required with a subtle amber background on desktop.
- [x] Apply the same distinction to mobile booking cards.
- [x] Keep Closed and Cancelled bookings neutral as terminal/no-follow-up records.
- [x] Add a translated legend for Action Required and No Action Required.
- [x] Derive the flag from the already-normalized booking status; add no per-row lifecycle query or database call.
- [ ] Run PHP lint, Blade compilation, focused PHPUnit/MariaDB tests, and browser QA at mobile/tablet/desktop viewports.

# VOYEX UI Standardization Checklist

Last Updated: 2026-12-17
Scope: UI documentation and implementation tracking

## Invoice Detail — Payment Detail Modal (2026-12-17)

- [x] Invoice Detail > Payment History opens each payment's detail in a modal on mobile and desktop.
- [x] Shared payment information card is used by both Invoice Detail modal and standalone Payment Detail page.
- [x] Payment information includes currency-aware amount/rate, status, payment type/date, method, reference, invoice/booking/customer context, confirmation/rejection timestamps, notes, rejection reason, and proof availability/preview.
- [x] Removed duplicate payment-information and payment-proof markup from the standalone Payment Detail page.
- [x] Preserved the standalone Payment Detail route because Payments index and post-create/refund workflows still use it; Invoice Impact, Booking Services, refund, and lifecycle actions remain active.
- [ ] Run Blade compilation, focused payment feature tests on MariaDB, and browser QA for modal open/close, proof links, and standalone Payment Detail actions.

## Invoice Payment Details Modal — Missing Data Visibility (2026-12-17)
- [x] Hide Order Number block when linked quotation has no order_number.
- [x] Hide optional payment detail fields when their values are null/empty; do not render placeholder dashes.
- [x] Hide payment proof section when no proof exists or the referenced file is missing.
- [x] Apply the same rule through the shared partial on standalone Payment Detail.
- [ ] Run Blade compilation, focused payment feature tests on MariaDB, and browser QA.

## Booking Detail — Consistent Booking Services & Operations Rows (2026-12-17)

- Booking Services & Operations renders quotation services and Extra Booking items with the same table row structure: service date, description, status, confirmation number, quantity, and actions.
- Extra Booking is identified by a compact "(Extra Booking)" label beside the description; its description is not moved into a separate layout.
- Extra items use the same operational status presentation as standard services (Cancelled, Booked, Unbooked), based on cancellation state and booking-log availability.
- Confirmation number uses the latest booking log first, then the voucher confirmation code when the log value is empty.
- Voucher status and Preview Voucher PDF use the same compact status badge and PDF icon action for both item types. Cancelled items without a voucher retain the unavailable indicator.
- Extra-only catalog/provider/location/unit-price sub-lines and the text-style PDF action were removed from this table to keep every row consistent.
- Existing service date/day, quantity, voucher route, and booking behavior are preserved. No schema, controller, or query changes were introduced.
- Source-level review only; PHP lint, Blade compilation, PHPUnit/MariaDB, and browser QA remain pending.

## Global Quality Gate (Wajib di Setiap Step UI)
- [ ] Semua text user-facing memakai helper translation existing.
- [ ] Semua page title, subtitle, breadcrumb, button, action, table header, form label, placeholder, alert, modal, empty state, dan status label translated.
- [ ] Semua amount/price/rate/total/balance/paid/discount/markup/cancellation fee memakai money formatter/component existing.
- [ ] Tidak ada `number_format` manual untuk nominal uang di Blade.
- [ ] Semua elemen UI yang disentuh aman pada mode light dan dark (kontras, hover/focus, readable).
- [ ] Setiap file yang diedit sudah diaudit i18n + currency + light/dark.
- [ ] Checklist dan changelog diupdate pada step yang sama.
- [ ] Untuk index/list: struktur WAJIB mengikuti baseline `Customers / Agents` (KPI jika relevan -> single compact filter card satu baris di desktop -> list/table, no sidebar, visible on mobile, no nested card, desktop table + mobile cards, AJAX filter+pagination, reset secondary sejajar input).

## Invoice Detail — Record Payment Modal (2026-12-17)

- [x] Invoice Detail opens Record Payment in a modal instead of rendering the form in the page flow.
- [x] Modal keeps the invoice-bound endpoint, payment type/date/amount, quotation currency snapshot, method, reference, proof upload, and notes.
- [x] Validation errors retain old input and reopen the invoice-specific modal.
- [x] Modal layout uses translated labels and paired light/dark theme classes.
- [x] Standalone Payments > Record Payment page is retained because Payments index and Quotation workflow actions still link to it; it is not dead code.
- [ ] Run Blade compilation, focused payment feature tests on MariaDB, and browser QA for modal open/close, validation recovery, and payment submission.

## Currency / Exchange Rate Audit — 2026-12-10

- [x] Quotation Create/Edit: Rate, Unit Price, Additional Service, totals, and left currency badges follow the selected quotation currency and saved exchange rate.
- [x] Quotation Final Amount, detail summary, index amount, and PDF summary calculate from saved `unit_price` values in canonical IDR, then display using the quotation's saved exchange-rate snapshot.
- [x] Quotation Create/Edit renders the initial Final Amount in the selected quotation currency, including after validation re-render; currency changes convert fixed discounts and preserve percentage values.
- [x] Quotation Validation and automatic master-rate synchronization persist recalculated subtotal/final amount after item rate or quantity changes.
- [x] Final Amount left badge is included in quotation currency synchronization and updates when the selected currency changes.
- [x] Fixed global discount submitted through the quotation endpoint is normalized from quotation display currency to canonical IDR; percentage discount remains unchanged.
- [x] Booking Edit hidden item prices remain canonical IDR end-to-end and are not multiplied by quotation exchange rate a second time.
- [x] Payment recalculation and invoice payment history handle legacy rows without amount_idr using payment currency/rate, then quotation-rate fallback when needed.
- [x] Shared money formatter, quotation/PDF/dashboard labels, invoice, payment, adjustment, and reconciliation precision use configured currencies.decimal_places.
- [x] Existing rate-based quotation rows hydrate fixed discounts from IDR to quotation display currency and preserve them on submit.- [x] Fixed item discounts convert when quotation currency/rate changes; percentage discounts remain percentages.
- [x] Quotation detail, validation, PDF, index, itinerary-linked quotation cards, and approval queues use quotation currency snapshots.
- [x] Booking Create/Edit dynamically updates currency labels and badges when the selected quotation changes.
- [x] Booking service item Rate and Total both display left-side badges from the selected quotation snapshot, including dynamically generated rows.
- [x] Invoice detail payment history displays canonical payment amounts using the linked quotation currency snapshot.
- [x] Booking cancellation and reconciliation fees use the booking quotation exchange-rate snapshot; policy defaults remain canonical IDR.
- [x] Booking adjustments display and accept the linked quotation currency while persisting canonical IDR.
- [x] Invoice index/show/edit, payment create/show, and settlement displays inherit quotation currency; invoice edit inputs convert back to canonical IDR.
- [x] Payment invoice switching refreshes currency badges and invoice summary; payment and settlement aggregation use `amount_idr`, with payment-rate then quotation-rate fallback for legacy records.
- [x] Aggregate revenue cards/charts across Admin, Sales, Marketing, Finance, Director, and Reservation dashboards explicitly display canonical IDR rather than session currency.
- [x] Booking detail, reconciliation, settlement, adjustment detail, invoice detail, and payment detail expose the linked quotation currency/rate snapshot for clear auditability.- [x] Finance Dashboard recent invoice rows display each invoice in its linked quotation currency snapshot, not session currency.
- [ ] Execute end-to-end QA on the configured MySQL testing database and verify browser rendering for at least IDR and one foreign quotation currency.

## Reusable UI Components
- [ ] Not Started
- [ ] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [x] Done

Components created/standardized:
- [x] `resources/views/components/ui/page-header.blade.php`
- [x] `resources/views/components/ui/status-badge.blade.php`
- [x] `resources/views/components/ui/workflow-stepper.blade.php`
- [x] `resources/views/components/ui/action-panel.blade.php`
- [x] `resources/views/components/ui/empty-state.blade.php`
- [x] `resources/views/components/ui/filter-bar.blade.php`
- [x] `resources/views/components/ui/data-table.blade.php`
- [x] `resources/views/components/ui/metric-card.blade.php`
- [x] `resources/views/components/ui/info-card.blade.php`
- [x] `resources/views/components/ui/timeline.blade.php`
- [x] `resources/views/components/ui/section-card.blade.php`
- [x] `resources/views/components/ui/lock-alert.blade.php`
- [x] `resources/views/components/ui/money.blade.php`
- [x] `resources/views/components/ui/date-display.blade.php`
- [x] `resources/views/components/ui/module-tabs.blade.php`
- [x] `resources/views/components/ui/table-action-dropdown.blade.php`
- [x] Table action standard: use dropdown `...` for all index table actions (including `View/Detail`).

## Dashboard
- [ ] Not Started
- [ ] In Progress
- [ ] UI Completed
- [ ] Responsive Checked
- [ ] Reviewed
- [ ] Done

## Customers / Agents
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Baseline modern filter standard implemented on `customers.index`:
  - page order fixed as KPI/Summary Cards -> compact one-row filter card -> data table/mobile cards,
  - all filters merged into one card,
  - only required filters are shown per module need,
  - AJAX filtering/pagination preserved (no full-page reload),
  - minimum 3-character text filter guard enforced,
  - no nested card in filter area,
  - no index sidebar; supporting summaries belong in KPI/main content,
  - reset button uses secondary style and is vertically aligned with input controls.

## Inquiries
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Aligned to official Customers / Agents index baseline:
  - single compact filter card,
  - filter visible across mobile, tablet, and desktop,
  - desktop table + mobile card list,
  - AJAX filter/pagination preserved,
  - reset button secondary style with aligned height/radius.

## Itineraries
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Filter standardized to main baseline:
  - single compact filter card,
  - no nested card,
  - active filters limited to text, destination, duration, and per-page,
  - AJAX filter/pagination preserved,
  - reset button uses secondary style and aligned height/radius.

## Quotations
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Index cleanup pass: compact header/filter/table layout restored.
- [x] Filter standardized to main baseline:
  - single compact filter card,
  - no nested card and no duplicate quick filter controls,
  - active filters limited to text, status, and per-page,
  - AJAX filter/pagination preserved,
  - reset button uses secondary style with aligned height/radius.

## Quotation Validation
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Bookings
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Index cleanup pass: status quick filters merged into filter card.

## Booking Reconciliation
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Vouchers
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Invoices
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Index cleanup pass: removed duplicate content header and merged status quick filter into filter card.

## Payments
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Index cleanup pass: removed duplicate content header and merged status quick filter into filter card.

## Vendors / Providers
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done
- [x] Cleanup pass: duplicate header removed, main breadcrumb header retained.
- [x] Index cleanup pass: quick status filters merged into single filter card and table readability improved.

## Activities
- [ ] Not Started
- [ ] In Progress
- [ ] UI Completed
- [ ] Responsive Checked
- [ ] Reviewed
- [ ] Done

## Food & Beverage
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Tourist Attractions
- [ ] Not Started
- [ ] In Progress
- [ ] UI Completed
- [ ] Responsive Checked
- [ ] Reviewed
- [ ] Done

## Transports
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Hotels / Accommodations
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Island Transfers
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Reports
- [ ] Not Started
- [ ] In Progress
- [ ] UI Completed
- [ ] Responsive Checked
- [ ] Reviewed
- [ ] Done

## Users / Roles / Permissions
- [ ] Not Started
- [x] In Progress
- [x] UI Completed
- [x] Responsive Checked
- [x] Reviewed
- [ ] Done

## Service Manager
- [ ] Not Started
- [ ] In Progress
- [ ] UI Completed
- [ ] Responsive Checked
- [ ] Reviewed
- [ ] Done


## Multi-Currency Standardization Audit — 2026-12-11
- [x] Currency precision in the shared support layer reads `currencies.decimal_places` without a USD runtime override.
- [x] Shared money formatting resolves symbols and precision from currency metadata.
- [x] Quotation-linked money rendering uses the saved quotation snapshot and shared formatter.
- [x] Currency management no longer forces USD decimal precision in create/update/bulk update.
- [x] Automatic FX sync no longer maintains a hardcoded USD/CNY/TWD allowlist; it evaluates active registered currencies against provider results.
- [x] Booking/payment/quotation-validation display branches no longer use USD/CNY/TWD-specific symbol-spacing or locale lists where changed.
- [ ] Run PHP syntax checks and focused currency tests on the local MariaDB test database.
- [ ] Browser-verify IDR, USD, CNY, TWD and one additional registered currency with non-zero decimal precision on quotation, booking, invoice and payment screens.
- [ ] Verify provider-supported and unsupported currency behavior in scheduled FX sync.
- [x] Quotation PDF and payment invoice-option balance labels use the shared currency metadata formatter.
- [x] Booking form input parsing, unit prices and totals preserve the selected quotation currency's configured decimal precision.
- [x] Quotation Validation receives the quotation currency's configured decimal precision rather than relying on USD/CNY/TWD allowlists.

- [x] Quotation create/edit and booking forms use metadata-driven decimal precision and update numeric input step when the selected quotation currency changes.
- [x] Quotation exchange-rate input accepts fractional rates rather than stripping all decimal separators.

- [x] Saved quotation exchange rates are resolved through `Currency::snapshotRate()`; missing/invalid foreign rates no longer silently become 1 in the audited transaction flows.
- [x] Added and executed `CurrencySnapshotRateTest`; CI reports this focused unit test passed. Full Laravel suite remains blocked by missing `activity_logs` and migration foreign-key cleanup failures.


## Booking Detail — Services & Operations Day Grouping (2026-12-17)

- [x] Service Date cells display only the service date; the day label is not repeated inside each service row.
- [x] Insert a full-width `Day 1`, `Day 2`, … separator row before each day group, spanning all seven table columns with `colspan="7"`.
- [x] Keep regular quotation services and Extra Booking items in the same day group, ordered by the existing service timeline.
- [x] Preserve the existing service row fields, statuses, confirmation numbers, quantities, and voucher PDF actions.

- [x] Booking Detail > Additional Services & Charges groups charges by the persisted `metadata.day_number` and renders a full-width `colspan="5"` Day separator. The selected `metadata.service_date` is shown beside the Day label when present; legacy charges without a valid day remain visible without an invented day assignment.

- [x] Booking Detail > Adjustment Summary provides an icon-only eye action per adjustment to open its detail modal; the View All action is removed. The summary now lists all booking adjustments so removing the index shortcut does not hide older adjustment records.
