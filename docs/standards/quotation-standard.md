# Quotation Module Standard

Last Updated: 2026-12-28

## Cross-Module UI Note
- Itinerary index `Duration` column should show only the main duration summary and must not append `Break Time` text in either desktop or mobile card layouts.
- Itinerary index `Item List` popup should show `Breakfast` / `Lunch` / `Dinner` badges for each F&B row based on the row `start_time` first, with fallback to stored `meal_type` or `meal_period` only when time is unavailable, and the badge visual should follow the compact style used by the `Highlighted` label.
- Itinerary index `Item List` popup should render a left-side triangle marker for each service row, preserve per-row item identity in desktop/mobile layouts, and show the `Highlighted` badge only for the exact itinerary item matched to the configured main experience day point.
- Itinerary detail PDF preview/download must follow the active language selected by the user session, not a separate language selector inside the PDF button. The PDF view/controller must use `ui_phrase()` for all visible system text and enum/display labels, including item type, transport type, duration units, empty states, alt text, driver/AC values, and default tagline. User-entered itinerary content is preserved as stored unless a dedicated content-translation field exists. Simplified/Traditional Chinese output must use bundled CJK fonts registered through DomPDF `FontMetrics`, with `storage/fonts` available for DomPDF cache files, so translated labels render as real glyphs instead of square placeholders.
- Itinerary create/edit wizard `Review` tab should show the `Highlighted` badge on the exact schedule row whose `main experience` checkbox is active for that day, including F&B rows that also show meal-slot badges.
- Itinerary create/edit pages must not show quotation-specific revision context notices, because one itinerary can be linked or reused across multiple quotations and the form should stay quotation-neutral.
- Itinerary create/edit Basic Info `Destination` autocomplete must read from records in the `destinations` table and return canonical `destinations.name` values, not province/vendor/service fallback values. The focused/clicked empty input must show all destination names from the database, and typing must filter against destination `name`, `city`, or `province` without an arbitrary result cap. Typing must update the dropdown immediately using cached suggestions and stale request invalidation before the backend sync response returns.
- Itinerary create/edit Day Planner autocomplete dropdowns for `Attraction`, `Activity`, and `F&B` must not apply arbitrary frontend/backend result limits. Empty focus/click should fetch all matching records for the current destination/region/meal context, and typing should immediately filter cached results while a short backend sync refreshes the full matching dataset.
- Itinerary index filters must follow the module index baseline: one compact filter card, AJAX filter/pagination via `data-service-filter-*`, `title` as the only min-3 text filter, `destination_id`, numeric `duration`, and `per_page`. Duration must not inherit text minimum-character rules; use input-level `data-filter-min-text="0"` where a form-level min text is present.
- Activities index filters must follow the module index baseline with `data-service-filter-*`, KPI cards, one compact filter card, and controller-prepared row payloads (`activityRows`) for desktop/mobile reuse. The active filter set is `q`, `vendor_id`, `activity_type_id`, `status`, and `per_page`; `q` follows the min-3 text rule.
- Vendors / Providers index filters must follow the module index baseline with KPI cards, one compact filter card, AJAX filter/pagination via `data-service-filter-*`, and active filters limited to `q`, `service_type`, `status`, and `per_page`. Do not add a separate `Vendor Type` filter because saved vendor types remain display metadata while operational filtering is handled by `Service Type`.
- Item Validation Queue is an independent controllable module with key `item_validation_queue`. It must show every unvalidated service item or provider created directly from itinerary create/edit quick-add flows, including Activity, F&B, Tourist Attraction, and auto-created Vendor/Provider drafts. Queue routes keep `itineraries.manual_item_queue.*` action permissions for compatibility, but module availability must be controlled by `module:item_validation_queue`. When any queued Activity, F&B, Tourist Attraction, or Vendor/Provider is updated from its edit page, the matching pending queue log must be marked validated/resolved so it disappears from the queue.
- Quotation detail `Workflow Visibility` must respect downstream module gates. `Booking Status` and operation status appear only when the `bookings` module is enabled, while `Invoice Status`, `Payment Status`, invoice/payment current-stage messaging, next-action messaging, and invoice/payment risk indicators appear only when the `invoices` module is enabled. Payment screens currently run under the invoice module gate, so payment visibility follows `invoices`.
- In itinerary create/edit `Day Planner`, `Inter Island Transfer` select must load all active island-transfer master items client-side, ignore the destination keyword when `All Regions` is selected, and filter only by the row region choice (`city -> province -> location` fallback) when a specific region is chosen.
- In itinerary create/edit `Day Planner`, each service row `Region` dropdown must be filtered by the Basic Info destination. Region options should carry destination/city/province/location metadata and must clear themselves if the selected destination no longer supports the chosen region.
- Index-page `Activate` / `Deactivate` actions across modules must only be visible to users with role `Super Admin` or `Administrator`, and the related `toggleStatus` endpoints must reject other roles with `403`.
- Inquiry create/edit form must load only the selector fields it needs (`customers.id`, `customers.name`, `customers.code`, handler `id`, `name`) and centralize validation plus assignment normalization to keep the screen responsive and the ownership flow consistent.
- Complex index Blade views with separate desktop/mobile layouts should precompute per-row presentation data once and reuse it in both layouts, instead of rebuilding badge/action arrays inside multiple nested loops.

## Quotation Currency & Exchange Rate

- Quotation is the source of truth for transaction currency. Save a snapshot of `currency_code`, `currency_symbol`, and `exchange_rate_to_idr` on the quotation.
- All quotation-linked screens and processes (create/edit, Additional Service Rate/Unit Price, detail, validation, PDF, booking, reconciliation, adjustments, invoice, payment, settlement, and quotation pipeline cards) must use that same snapshot.
- Currency badges on money inputs must show the quotation currency symbol; they must never fall back to the user's session/global currency when a quotation context exists.
- Persist transaction monetary values in canonical IDR. Convert quotation display inputs to IDR using the quotation's saved exchange rate, and convert IDR values back to display currency using that same saved rate.
- `quotation_items.unit_price` is the authoritative saved transaction unit price in IDR. Quotation totals must calculate from `qty × unit_price`, then apply the saved item discount; `contract_rate` and `markup` are supporting pricing metadata and must not override the saved transaction unit price during summary, index, detail, or PDF calculations.
- `quotations.sub_total`, fixed `discount_value`, `quotations.final_amount`, and quotation-item monetary values are canonical IDR in storage. Every quotation-facing display (form Final Amount, detail, index, export, and PDF) converts those values using that quotation's saved `exchange_rate_to_idr`; never divide twice or mix display-currency values with IDR values.
- When the user changes quotation currency or exchange rate before saving, every fixed monetary input—including item-level fixed discounts—must be converted from the previous display currency to the new display currency. Percentage markup and percentage discounts remain unchanged.
- Fixed markup, fixed discount, and fixed cancellation fees are monetary values and follow the quotation exchange-rate snapshot. Percentage markup/discount/fees remain percentages and must not be FX-converted.
- Payment records keep both the amount in payment currency and `amount_idr` calculated from the quotation exchange-rate snapshot. Settlement and cross-currency aggregation must use `amount_idr`.
- Quotation Validation and automatic master-rate synchronization must recalculate and persist `quotations.sub_total` and `quotations.final_amount` whenever item rate or quantity changes; summary, dashboard, export, and PDF must use the same item-price calculation.- The quotation Create/Edit form must synchronize the Final Amount badge with the selected quotation currency, including after currency/rate changes. Existing quotation rows are hydrated from canonical IDR into display currency exactly once; do not add a second server-side conversion on top of the existing hydration flow.
- The quotations.global-discount endpoint receives fixed discount amounts in quotation display currency and must normalize them to canonical IDR before persistence. Percentage discounts remain unchanged.
- Booking Edit hidden service-item price payloads are canonical IDR. BookingController::syncBookingItems() must persist those values without applying the quotation rate again; only visible display-currency inputs should be converted.
- Payment reconciliation must use amount_idr when present. For legacy payments without it, convert amount using the payment's saved currency_code and exchange_rate_to_idr; treat IDR as rate 1 and use the quotation snapshot only as a missing-rate fallback.
- Currency formatting precision must come from App\Support\Currency::decimalPlaces() / currencies.decimal_places, not hardcoded currency-code lists.
- Aggregate dashboards/reports that combine multiple quotations must display canonical IDR, not a single quotation currency or arbitrary session currency.
- Master service rates without a linked quotation remain in canonical IDR and follow the master-data currency input standard.

## Data Relationship
- One `Inquiry` can have exactly one `Quotation` (`1:1`).
- Every `Quotation` must link to exactly one `Inquiry` (`quotations.inquiry_id` NOT NULL).
- `quotations.inquiry_id` must be unique so a quotation cannot share its inquiry with another quotation.
- Soft-deleted quotation rows still reserve their `inquiry_id` to keep the one-to-one history unambiguous.

## Mandatory Inputs (Create/Edit)
- `inquiry_id` required.
- `customer_id` required.
- `itinerary_id` optional.

## Inquiry Consistency Rule
- `inquiry_id` and `itinerary_id` are independent form selections.
- Opening quotation create from an itinerary preselects that itinerary's primary inquiry and its customer when no explicit `inquiry_id` was supplied.
- Opening quotation create with an explicit `inquiry_id` keeps that inquiry and its customer, even if an itinerary is also supplied.
- When a user selects an itinerary while Inquiry is empty, prefill its primary inquiry and customer. Preserve an inquiry the user already selected.
- Selected inquiry does not filter, clear, or overwrite selected itinerary.
- A quotation may use selected itinerary items while remaining linked to the inquiry explicitly chosen by the user.
- Existing quotation edit/revision must keep the original `inquiry_id`; the Inquiry field is readonly in edit forms and cannot be changed.
- Final/closed inquiry status must not block editing or revising a quotation that is already linked to that inquiry.
- Customer responses can be recorded repeatedly on active pre-approved quotation states so every customer decision/request is auditable.
- `inquiry_itinerary_references` acts as the itinerary's primary inquiry reference only; quotation save must create the reference only when missing or refresh the same inquiry link, and must never overwrite a different existing itinerary reference just because the itinerary is reused by another quotation.

## Duration Rule
- `duration_days` editable, minimum `1`.
- `duration_nights` readonly, always `max(duration_days - 1, 0)`.
- If quotation is generated from itinerary, duration auto-syncs from itinerary.

## Service Item Rule
- Service items shown only from active master data.
- Service item list filtered by selected destination and sorted A-Z.
- Service item picker uses single input + dropdown reference.
- Add Service is launched from the bottom-right of each generated Day card and opens one shared modal. The selected card's day number is the modal context; do not make the user select the day again inside the modal.
- The shared Add Service modal keeps service type, searchable service item, quantity, and conditional passenger type. Validation errors keep it open; a successful add writes the item to the selected day and then closes it.
- Keep Additional Service as its own flow because those rows are date-based and not tied to a Day card.
- Service items can be added whether quotation is generated from an itinerary or created manually.
- Generated itinerary items and Add Service items share the same item-row contract:
  - description editable,
  - day editable,
  - quantity editable,
  - rate readonly when service master publish rate is available,
  - rate editable only when service master publish rate is missing,
  - unit price calculated automatically from quantity x rate,
  - row can be removed before save.
- Manual rate input for a service item with missing publish rate must update the related master service rate on save:
  - `publish_rate` uses the submitted quotation rate,
  - `markup_type` becomes `percent`,
  - `markup` becomes `10`,
  - `contract_rate` is derived as the base rate before 10% markup,
  - hotel service rate is stored in `hotel_prices` with `start_date` as today and `end_date` as the end of the current year.
  - newly created or updated `hotel_prices` rows must record the authenticated user in the required `author` column.
- Generating quotation from itinerary must import every scheduled itinerary service item (`transport_day`, `attraction`, `activity`, `transfer`, `fnb`) even when the service has no rate yet, so manually created itinerary items still appear in quotation items and can enter validation/master-data cleanup.
- Self-booked hotel rows are not force-imported when rate is zero because they are not chargeable quotation service lines.
- Generated itinerary items and Add Service items can be dragged between available Day groups in create/edit forms.
- Dropping an item into a Day group must update the row `day_number`; changing `duration_days` must refresh available Day drop zones.
- Each Additional Service row must show a service date selector limited to `service_date` through `service_date + duration_days - 1`; changing either quotation field refreshes its available dates and keeps a valid selection.
- Persist the Additional Service's selected date on `quotation_items.service_date` and derive its `day_number` from that date. Server validation must reject dates outside the quotation service window on both create and edit.
- The final row order from create/edit/generate/drag-drop must be persisted to `quotation_items.sort_order` so quotation detail, subsequent edits, and downstream reviews keep the same service sequence.
- Day is represented by each item group header; item rows must keep `day_number` as a hidden field and must not show a separate Day column/input.
- Quotation item row controls must share a consistent 42px control height and align from the top of the row.
- Drag handle and remove action must be square icon-only controls (`42px x 42px`) so item inputs receive priority width.
- Quotation item headers and rows must use the same desktop column contract: action, description, qty, rate, unit price, action (`1/4/1/2/3/1` on the 12-column grid).
- Item rows must not show Adult/Child Publish Rate badges; pax type metadata stays hidden in `serviceable_meta` when needed.
- Service item description must use `Service Type: Service name`.
- Activity and F&B quotation item descriptions must use `Service Type: Service Name - Vendor Name` when vendor is available.
- Quotation PDF must show F&B `menu_highlights` under the item description as a compact `Menu:` sub-line so customers can see the included menu without exposing internal-only pricing metadata.
- F&B meal period options must use the canonical set from `FoodBeverage`: `Breakfast`, `Lunch`, `Tea Time`, and `Dinner`; quotation/itinerary badges and itinerary create/edit F&B filtering must resolve meal slots from service item `Start Time` instead of hardcoded three-slot lists or manual meal-slot inputs.
- Itinerary create/edit F&B autocomplete should pass the resolved meal slot to the server suggestion endpoint and still keep a client-side guard filter; selected F&B input badges should show the active meal slot resolved from the row `Start Time`, while dropdown option badges should show the normalized meal periods stored on each F&B item.
- Activity and F&B service items with passenger-specific rates must keep `serviceable_meta.pax_type` (`adult` / `child`) across generate, Add Service, edit, detail, and validate quotation flows.
- Activity and F&B Add Service pickers must load adult/child publish rate, contract rate, and markup from the corresponding master-service pax fields; child fallback may use adult master values only when child values are empty.
- Activity and F&B quotation descriptions should include pax label and vendor region when that metadata exists, following `Service Type: Service Name (ADULT|CHILD) - Vendor Name - Region`.
- Hotel service item description must use `Hotel: Hotel Name - Room Name`.
- Quotation detail page must render service items using persisted `sort_order` within each day group; do not rebuild the visual order from `visit_order`, `start_time`, or recreated record IDs when an explicit sort order already exists.
- Item recalculation during typing should be scheduled through `requestAnimationFrame` to avoid repeated total recalculation in the same frame.
- Create/edit quotation form UI labels, button text, placeholders, and JavaScript status messages must use `ui_phrase()`.
- Remove unused UI helper code when its corresponding visible control is removed from the form.
- Regenerating from itinerary may replace existing generated/service item rows and must ask for confirmation first.
- Label format:
  - with vendor: `item - vendor/provider - city`
  - without vendor: `item - city`

## Revision and Validation Carry-over
- The quotation creator can edit or create a revision for their own quotation when they have quotation update permission.
- Draft and pending quotation updates may edit the current quotation directly.
- Sent/ready quotation revisions must use in-place versioning on the same quotation row because `quotations.inquiry_id` is unique for the one-to-one inquiry quotation rule.
- Locked quotation stages must not clone a new quotation row with the same inquiry; users must Start Revision first, then edit while the same quotation is `under_revision`.
- The create/edit form must submit the existing `quotation_items.id` for persisted item rows.
- Existing item rows that were already validated must keep `is_validated`, validator metadata, validation notes, and validated item status when saved again.
- New service rows without an existing `quotation_items.id` must be created as new active items and must go through validation when their service type requires validation.
- Revisions must stay inside the quotation workflow unless the user explicitly starts an itinerary revision.

## Inquiry Filter in Quotation Form
- Show inquiries owned by current user and unhandled inquiries.
- Exclude inquiries that already have any linked quotation.
- Edit quotation may keep its own current inquiry selected, but cannot switch to an inquiry owned by another quotation.
- Show the single quotation availability count for each inquiry option.

## Status Lifecycle
- `draft`
- `need_validation`
- `ready_to_send`
- `sent`
- `revision_requested`
- `under_revision`
- `need_revalidation`
- `approved`
- `booking_in_progress`
- `converted_to_booking`
- `rejected`
- `lost`
- `cancelled`
- Backward-compatible legacy statuses still readable: `pending_validation`, `pending_revalidation`, `customer_approved`, `booking_created`, and historical aliases such as `accepted` / `converted`.

## Recommended Quotation Flow
1. Create quotation manually or generate quotation items from itinerary.
2. Save quotation as `need_validation` when at least one service item needs validation.
3. Validate required service items and revise quotation content while it is still editable.
4. Quotation may become `ready_to_send` only when validation progress is 100%, or when no service item requires validation.
5. `ready_to_send` quotation can be marked as `sent`; marking sent creates the initial `quotation_sent` follow-up record and schedules the next follow-up for H+3.
6. Customer/agent response is recorded after the quotation is sent.
7. Customer/agent approval moves the quotation to `approved`.
8. If customer/agent requests revision, the active sent quotation moves to `revision_requested`.
9. `revision_requested` and `ready_to_send` can use Start Revision while the quotation is not approved or closed; `sent` must wait for a customer response before revision starts.
10. Start Revision increments the quotation `revision_number` in place, marks the same quotation as `under_revision`, writes a revision log when available, and redirects directly to the quotation revision form.
11. Saving revision keeps already validated unchanged items valid and only new/changed validation-required items need validation.
12. If revision adds validation-required items, quotation moves to `need_revalidation`; if no new validation is required, quotation returns to `ready_to_send`.
13. After revalidation reaches 100%, quotation returns to `ready_to_send`, then can be sent again.
14. Each revision can be sent again and receives its own non-duplicate `quotation_sent` follow-up record.
15. Generate Booking is available only from logical `approved` quotations with 100% validation (`valid` or `validated`) and at least one item.
16. Generate Booking creates the booking directly, including booking-item snapshots and the initial invoice, without opening the Booking Create form.
17. After booking generation, quotation moves to `converted_to_booking`; the quotation action displays the linked booking number and opens its Booking Edit page.

## Quotation PDF
- Clicking `Preview / Download PDF` from quotation action buttons should open the generated PDF in a new browser tab.
- Preview / download quotation PDF must render quotation content only; itinerary schedule/detail sections must not be included even when the quotation is linked to an itinerary.
- Quotation PDF must follow the active language selected by the user session. The PDF view/controller must use `ui_phrase()` for all visible system text and enum/display labels, including title, source, duration units, service type, totals, version, service date, pax label, and menu label. User-entered quotation item descriptions and customer/itinerary names remain as stored unless translated content fields are added.
- Simplified/Traditional Chinese quotation PDF output must use bundled CJK fonts registered through DomPDF `FontMetrics`, with `storage/fonts` available for DomPDF cache files, so translated labels render as real glyphs instead of square placeholders.
- Quotation PDF header must include compact metadata for `Customer`, `Inquiry`, current `Version/Revision`, `Itinerary`, `Service Date`, and `Pax (Adult / Child)` so key context is visible without consuming excessive vertical space.
- Quotation PDF compact metadata order must be:
  - first row: `Version`, `Service Date`, `Pax (Adult / Child)`,
  - second row: `Customer`, `Inquiry`, `Itinerary`.
- `Valid Until` should appear once in the compact metadata area under `Version`; it must not be duplicated again under `Service Date`.
- Quotation PDF top header should only show the document title and quotation number; duplicate `Order Number`, `Date`, and `Valid Until` lines must not be repeated in the top-most header block when that context already exists in the compact metadata area below.
- Quotation PDF itinerary metadata should show itinerary name as the primary value and use duration summary instead of raw itinerary id.
- Quotation PDF pax metadata should render in compact inline form: `Adult: N | Child: N`.
- Service item order in quotation PDF must use the same grouped-by-day ordering as quotation detail:
  - day-based items first in ascending day order,
  - `without_day` items under `Additional Services`,
  - within each group prioritize persisted `sort_order`, then itinerary metadata fallback (`visit_order`, `start_time`), then item id.
- Quotation PDF service table must only show customer-safe pricing columns: `Description`, `Unit Price`, `Qty`, `Total`.
- Sensitive internal columns such as `Status`, `Contract Rate`, and `Markup` must not appear in quotation PDF output.

## Service Vouchers
- Service vouchers can be generated only from a quotation whose status normalizes to logical `approved`; draft, ready-to-send, sent, and converted quotations must be rejected.
- Voucher generation must be authorized with the quotation `update` policy and the active quotation module permission.
- Voucher grouping follows the service provider:
  - vendor-backed Activity/F&B/transport services group by vendor,
  - hotel rooms group by hotel,
  - tourist attractions group by attraction,
  - provider metadata fallback groups by provider name,
  - unresolved providers must be blocked with a clear warning.
- One voucher covers all eligible services for the same provider group; different providers must never share a voucher.
- Ineligible services remain visible in the UI but must not be included in a newly generated voucher. Ineligible statuses include `cancelled_free`, `cancelled_with_charge`, `not_available`, `replaced`, `voucher_generated`, `used`, and items with `replaced_by_item_id`.
- Voucher data must be snapshotted at generation time (`customer_snapshot`, `provider_snapshot`, `services_snapshot`, and per-item `snapshot`) so later quotation edits cannot alter an issued voucher.
- Voucher content must not expose selling price, contract rate, markup, or internal pricing metadata.
- Voucher numbers use `VCH-YYYYMMDD-####` sequences stored in `quotation_voucher_sequences`; numbers must never be derived from the quotation id.
- Voucher duplicates are prevented by a unique `(quotation_id, provider_key)` constraint plus a transactional recheck; generating again for the same provider returns the existing voucher.
- Generated PDFs are stored on the private `local` disk under `vouchers/quotations/{quotation_id}/` and must be rendered in A4 landscape, one voucher per page, with customer, tour, provider, service, and confirmation details.
- Quotation detail must show provider-group voucher cards with per-service eligibility status, provider warnings, and view/download actions only for users who can manage voucher actions.
- Voucher generation must not change quotation item workflow status; eligibility is determined by voucher-item linkage so existing item validation/revision behavior stays intact.

## Hotel Confirmation Number
- Hotel service items store the hotel confirmation number in `quotation_items.serviceable_meta.hotel_confirmation_number`; it must stay distinct from generic voucher/booking confirmation fields.
- The `Confirm Validation` modal shows `Hotel Confirmation Number` only for hotel services. Validating a hotel service requires a non-empty trimmed value, enforced server-side for single-item, bulk, and direct route submissions.
- Revalidation preserves the existing hotel confirmation when the payload omits it. Changing the confirmation on an already validated hotel service must be logged.
- Quotation detail shows the hotel confirmation only for validated hotel services.
- Hotel service vouchers require a hotel confirmation number before generation, display it prominently, and snapshot it so later quotation edits do not alter issued vouchers.
- Non-hotel services and vouchers must not require or display hotel confirmation numbers.

## Itinerary PDF
- Clicking `Preview / Download PDF` from itinerary detail should open the generated PDF in a new browser tab, matching quotation detail behavior.
- Itinerary detail PDF action visibility should follow `module.itineraries.access`, not a hardcoded role list, because the PDF route uses the same module access permission.
- Itinerary PDF must focus on customer-readable trip understanding: compact branding, destination/duration/order metadata, generated timestamp, trip summary counts, overview/highlights, day-by-day timeline, transport units, inclusions/exclusions, and terms.
- Itinerary PDF must not render the fallback app logo/brand block; if no approved company logo is intentionally shown, keep the header text-only.
- Itinerary PDF schedule and transport images should use fixed landscape boxes with `object-fit: cover` so image proportions remain visually natural.
- Itinerary PDF Blade should receive controller-prepared sanitized rich-text payloads instead of sanitizing the same long text repeatedly inside the template.
- Itinerary PDF image rendering should prefer generated thumbnails and cache image data URI lookups during a single PDF render to avoid repeated storage reads.

## Validation Status Gate
- `ready_to_send` must never be assigned when validation progress is below 100%.
- `sent` must never be assigned when validation progress is below 100%.
- If a save/revision makes a previously ready quotation incomplete, the quotation must move back to `need_validation` or `need_revalidation`.
- `validated` is retained as a backward-compatible status, but the operational ready-to-send state should use `ready_to_send`.
- Compatibility map:
  - `pending_validation` is treated logically as `need_validation`.
  - `pending_revalidation` is treated logically as `need_revalidation`.
  - `customer_approved` is treated logically as `approved`.
  - `booking_created` is treated logically as `converted_to_booking`.
- `QuotationStatusService` is the central sync point for validation progress, quotation validation status, and validation-gated quotation status.
- Mark as Sent must start from logical `ready_to_send`; controller actions must not silently skip the ready-to-send gate.
- Quotation pages must not silently mutate legacy status data; production data cleanup must use the explicit Artisan command below.

## Normalize Status Command
- Dry run:
  - `php artisan quotations:normalize-status --dry-run`
- Apply:
  - `php artisan quotations:normalize-status --apply`
- The command updates only the approved mapping:
  - `pending_validation -> need_validation`
  - `pending_revalidation -> need_revalidation`
  - `customer_approved -> approved`
  - `booking_created -> converted_to_booking`
- The command checks that target statuses are supported by `QuotationStatus` before applying updates.
- Run dry-run first in production and review the displayed row counts before `--apply`.

## Action Visibility Rule
- `draft`: edit quotation and submit/validate when needed.
- `need_validation`: validate quotation and allow edit.
- `ready_to_send`: preview/download PDF, Mark as Sent, and Start Revision before sending when permitted.
- `sent`: add follow-up, add customer response, preview/download PDF, and set pending. Direct revision/cancel actions are hidden; cancellation or revision request should be recorded through customer response.
- `revision_requested`: Start Revision, add follow-up, and review the customer response trail.
- `under_revision`: edit quotation, validate changed/new items when pending, or Finish Revision when validation is complete.
- `need_revalidation`: validate changed/new items, allow edit, and show Finish Revision when validation is complete.
- `approved`: generate booking directly and preview/download PDF; when a booking already exists, show its booking number as the direct link to Booking Edit. No edit, revision, or validation without a future official reopen flow.
- `converted_to_booking` / `booking_in_progress`: show linked booking actions.
- Cancelled/lost/completed quotations must not show primary mutation actions.

## Booking Generation From Quotation
- Generate Booking is available only for quotation statuses that normalize to logical `approved`, with quotation validation status `valid` or `validated`, and with at least one quotation item.
- Generate Booking must create the booking directly from the approved quotation; users must not be redirected through the booking create form.
- Booking generation must persist the quotation-linked booking, booking-item snapshot, quotation lifecycle transition, inquiry/itinerary lifecycle updates, and initial invoice in one database transaction.
- Booking generation must not issue quotation-level vouchers. Voucher issuance remains an explicit operation on eligible booking service items.
- Booking generation must be idempotent: serialize generation by locking the quotation row, return the existing booking when one already exists, and never create a second booking for the same quotation.
- When a quotation already has a booking, its primary booking action must display the linked `booking_number` and open that booking's edit page.
- The quotation action must display `Generate Booking` only while no booking exists and the quotation remains eligible.
- Booking creation must only be available to the user who currently handles the linked inquiry/quotation ownership chain.
- Ownership resolution must follow this strict fallback order:
  - `inquiries.handled_by`,
  - if empty, `inquiries.assigned_to`,
  - if still empty, `inquiries.created_by`.
- If `handled_by` is filled with another user, `assigned_to` or `created_by` must not reopen booking access for the current user.
- Booking create form quotation select must show only quotations that:
  - belong to the current resolved handler,
  - are approved,
  - are validation-complete,
  - have at least one item,
  - and are not already linked to an active booking.
- Direct access to `bookings.create?quotation_id=...`, the Generate Booking endpoint, or manual POST payloads must be rejected when the quotation is handled by another user or already linked to another active booking.
- When module `bookings` is disabled by Super Admin:
  - all booking routes must stay blocked by module middleware,
  - quotation detail must hide booking-specific action buttons and booking summary fields,
  - quotation workflow UI must not show booking and operation status cards/steps,
  - quotation status labels and notices should avoid exposing downstream booking wording; use generic approved/downstream wording where needed,
  - reservation dashboard must not render booking wording, booking buttons, or booking alerts,
  - invoice and payment screens must hide booking labels/numbers and avoid booking-specific helper copy,
  - shared helper copy in inquiry/quotation context must avoid mentioning booking flow while the module is unavailable.

## Revision Card and History
- Detail quotation must show the current version/revision card with revision label, current status, last revision date, last revised by, total revisions, and validation progress.
- Quotation Status Summary `Revision` must show the current quotation revision number (for example `3` when Revision History reaches Revision 3), sourced from the persisted `quotations.revision_number` and reconciled with the highest revision number in the displayed revision history. It must not display the count of pending customer revision responses; that count is used only for workflow blocking/flow-state decisions.
- Revision history sidebar should show compact revision cards only; users can click a card to open a detail modal.
- Revision detail modal uses existing data only: in-place `quotation_revisions` logs, quotation status logs, customer responses, and item validation progress.
- History must not invent unavailable data. Safe fallbacks are `Original quotation`, `Not revised yet`, and `No revision history`.
- Customer response `revision_requested` stores requested changes from the response note and is linked to the next started revision through `quotation_revision_id` when the column exists.
- Start Revision must not ask for a revision reason or customer response selection. Users select one or more pending customer revision responses from the revision form sidebar and mark the selected responses as handled for the active revision.
- Any unhandled customer response with revision requested status blocks `ready_to_send` and `sent`; the quotation must remain or return to `revision_requested` until those responses are handled from the revision form sidebar.
- Adding a revision response while quotation is already `under_revision` or `need_revalidation` records the response as additional context and must not reset the quotation back to `revision_requested`.
- Revision History, Follow-up History, and Customer Response History cards should show a compact scrollable list so roughly three records are visible before internal scrolling.
- Follow-up History must render human-readable event labels from `quotation_follow_ups.follow_up_type` and keep both automatic system entries (`quotation_sent`) and manual customer follow-up entries in descending actual event time.
- Manual quotation follow-up records must store `follow_up_type = customer_follow_up`; detail page should not rely on raw `channel` alone to determine the meaning of a follow-up row.

- Customer Response History and linked customer-response notes in Revision History must display the actual note content as readable plain text, not HTML tags. Convert rich text through `SafeRichText::plainTextWithBreaks()`; preserve paragraph/list line breaks, decode HTML entities, and render with escaped Blade `{{ }}` output. Do not use raw HTML output or mutate stored response notes.

## Index Rendering Standard
- For heavy module index pages, controllers must prepare final display payloads for tabs, metric cards, row summaries, and action visibility flags before rendering the Blade view.
- Blade index files should avoid building business/display state with inline collection pipelines, permission branching, or repeated desktop/mobile row computations.
- Recommended pattern:
  - controller returns paginator for pagination links,
  - controller also returns `*Rows`, `*Tabs`, `*Metrics`, `*Suggestions`, or similar finalized arrays,
  - Blade loops over finalized arrays and focuses only on rendering.
- Applied reference modules:
  - `inquiries.index`
  - `bookings.index`
  - `payments.index`
  - `food-beverages.index`
  - `quotations.index`
  - `island-transfers.index`
  - `itineraries.index`
  - `vendors.index`
  - `services.index`
  - `customers.index`
  - `airports.index`
  - `destinations.index`
  - `transports.index`
- Index page baseline rule:
  - `customers.index` is the official UI baseline for all module index/list pages.
  - Required order: KPI/Summary Cards when relevant, then one compact filter card, then desktop table/mobile card list, then pagination/empty state.
  - Index pages must not use a dedicated left/right sidebar; supporting summary information belongs in KPI cards or main content.
  - On desktop, filter inputs should stay in one horizontal row when the number of fields is reasonable.
  - Customer index summaries should reflect the current filtered dataset, including active/inactive counts, type distribution, and country coverage when shown.
- Activation toggle visibility rule:
  - activation/deactivation actions on index pages must be hidden for users outside `Super Admin` and `Administrator`.
  - controllers must still enforce the same rule server-side with `canManageActivationActions()` so hidden buttons are not the only protection.
- Row payload standard for master-data indexes:
  - for modules such as airports, destinations, transports, currencies, and hotels, controller-prepared row arrays should include:
    - normalized row number based on paginator `firstItem()`,
    - compact location/provider/linked-data summary strings,
    - finalized action URLs,
    - finalized toggle title/message/button metadata,
    - finalized status booleans for badge rendering.
  - Blade should not rebuild those summaries separately for desktop and mobile layouts.
  - if a module also has a compact bulk-edit area, controller-prepared helper rows should provide the final input names, default values, and labels so the Blade form only renders the prepared payload.
- Blade stability rule for heavy index pages:
  - if an index page contains repeated desktop/mobile UI blocks with nested `@foreach` and `@if` sections, extract the repeated block into a partial instead of duplicating the nesting inline.
  - preferred candidates for extraction are popover panels, dropdown action menus, compact mobile cards, and repeated badge/list renderers.
  - this is especially important for itinerary-style pages where nested grouped lists can otherwise become fragile and produce hard-to-debug Blade directive mismatches.
  - the same rule applies to booking/currency-style indexes: repeated action dropdowns and mobile cards should be partialized even when the controller payload is already stable.
- Itinerary detail schedule display rule:
  - `Schedule by Day` item metadata should expose service context compactly and consistently.
  - for island transfer items, the display format should be:
    - type label: `ISLAND TRANSFER`
    - title row: service name only
    - metadata row: `city/region | vendor/provider | start time - end time`
  - island transfer display should stay compact; vendor/provider belongs in the metadata row, while extra destination fragments should stay hidden unless a later UX rule explicitly changes that format.
- Itinerary create/edit `Day Planner` connector duration rule:
  - connector travel duration fields should auto-fill from the route estimate when the connector has no manual value yet.
  - if a user edits a connector duration manually, the user-entered value must be preserved and should not be overwritten by later automatic recalculation.
  - this rule applies to both `Day Start Point -> first item` and every connector between schedule items.
  - connector changes may update schedule times, but they must not silently clear an already selected service item.
  - for F&B rows specifically, a connector-driven meal-slot change may show a compatibility notice, but the selected F&B item must remain selected until the user decides to replace it.
- Goal:
  - reduce Blade fragility,
  - make index pages easier to debug,
  - keep performance predictable by avoiding duplicate per-row transformation work in templates.


## Service Date, Vendor Validity and Reservation Deadline (2026-12-28)

- `service_date` is the date the guest uses the service. An unbooked quotation whose Service Date is before the current application date is no longer processable: it cannot be edited, sent, approved, revised, revalidated into a new transaction, or converted into a new Booking.
- Existing Booking records are not expired by the Quotation Service Date rule. Their service operations, invoice, payment, reconciliation and closure continue under the Booking lifecycle blueprint.
- The workflow service blocks non-terminal status transitions for an unbooked quotation after Service Date. The Booking conversion service independently rejects a past Service Date, and the Quotation action resolver hides processing actions. Terminal Lost/Cancelled/Rejected outcomes remain available for closure.
- `validity_date` represents the end of the applicable vendor contracted price period, not customer approval. If the contract period has ended or the service date falls outside the contract period, affected service prices must be revalidated against the vendor contract applicable to each service date. Preserve the previous price snapshot and revision history.
- **Quotation Deadline** is an internal Manager/Owner deadline for Reservation response and quotation preparation, exclusively for performance/SLA reporting. It must not affect any Inquiry, Itinerary, Quotation, Booking, Invoice or Payment status, eligibility or workflow.
- `ServiceRateHistory` currently stores quotation/item rate history with `start_date` and `end_date`; do not treat it as a complete vendor contract register unless vendor contract ownership, contract identity, scope, and historical source-of-truth are explicitly represented and verified. A dedicated vendor contract model/data source remains an architecture decision and must not be introduced through an unapproved schema change.


### Expired Unbooked Quotation — Mutation Coverage Update (2026-12-28)

- The Quotation Validation controller locks validation page and mutation endpoints when an unbooked quotation has a past Service Date.
- The legacy Booking Store request independently rejects past Service Date, in addition to the controller's locked booking-generation path.
- Global discount and quotation item cancellation mutations reject an expired unbooked quotation. Terminal closure transitions remain permitted.


### Sent Quotation Price Snapshot Protection

- A quotation that has ever been sent must not have its master service rate silently synchronized into the sent quotation item.
- `Quotation::hasBeenSent()` identifies sent history using `last_sent_at`, `send_status=sent`, and sent/approved/booking lifecycle states.
- Validation is locked for a previously sent quotation, including one moved to `need_revalidation`. Create a new Quotation Revision to revalidate vendor prices and preserve the original sent price snapshot.
- For unsent draft/revision quotations, a detected master-rate change resets `is_validated`, `validated_at`, and `validated_by`; stale validation cannot remain valid after a price change.
- This protection does not replace the still-required per-service vendor contract validity check against Service Date.


### Service Date vs Vendor Price Validity Guard

- If `service_date` exists and `validity_date` is missing, the quotation requires vendor price revalidation.
- If `service_date` is later than `validity_date`, the quotation requires vendor price revalidation immediately; do not wait until the validity date passes relative to today.
- Until the validity period covers the Service Date and pricing is revalidated, block quotation send, customer approval, internal approval and Booking conversion.
- A previously sent quotation must be revised before price revalidation; preserve its sent price snapshot. Existing Booking records are exempt and continue their operational/financial lifecycle.
- The quotation-level date guard is conservative. Per-service/per-vendor contract validity remains necessary where a quotation contains multiple vendors or different service contract periods.


### Creating a Vendor Price Revalidation Revision

- A previously sent quotation requiring vendor price revalidation must start a new in-place revision; do not create another row in `quotations` because `inquiry_id` is unique and required.
- Use `POST quotations/{quotation}/revisions` (`quotations.revisions.store`). The existing quotation row and `inquiry_id` remain stable; `revision_number` increments and the status moves to the validation workflow.
- Before mutation, persist an immutable snapshot of the previous quotation attributes and item attributes in `quotation_revisions.metadata` (`mode=in_place`, `snapshot.quotation`, and `snapshot.items`). Revision History must render each historical snapshot from this metadata rather than reading the current mutable quotation/items.
- Reset validation state for all items that require validation, including previously validated items. Clear the active revision's `send_status` and `last_sent_at` after their prior values have been captured in the snapshot; this makes `Quotation::hasBeenSent()` false for the new revision so validation can run again. Existing `quotation_send_logs` remain the durable send history. Keep the previous commercial values in the snapshot, then revalidate each required service before sending the revision.
- A quotation with an existing Booking must be managed through the Booking module, not revised from the quotation. A quotation whose Service Date has passed cannot create a new revision.


- Revision creation is allowed only from the current quotation revision. Historical/non-current revisions remain read-only with PDF preview and summary access.

- A Validity Date earlier than today also requires revalidation before any new send/approval/Booking, even when the Service Date is not populated.

- Validity Date is inclusive through its calendar day; it becomes expired only on the following day (date comparison, not midnight timestamp comparison).

- For an unsent quotation, an expired Validity Date, a changed Validity Date, or a Service Date moved outside the applicable validity period resets validation on every required service item. Previously sent quotations are not mutated; create a new revision and reset validation there.

- Inquiry Quotation Deadline controls are restricted to Manager, Director (Owner), and Administrator roles with the dedicated `inquiries.set-deadline` permission. Reservation users cannot access the control even if the permission is accidentally assigned.
