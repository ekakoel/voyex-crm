# Inquiry Module Standard

Last Updated: 2026-12-23

## Ownership & Assignment
- Any employee with `module.inquiries.access` may view inquiry details. Editing inquiry details requires both `module.inquiries.update` and creator ownership (`created_by`); deactivating/reactivating requires both `module.inquiries.delete` and creator ownership. This ownership rule applies to every user, including Super Admin and Administrator. Final inquiries and inquiries with a linked quotation remain locked for update. Edit actions on index and detail screens must be hidden for non-creators, including users who only have reassign permission.
- Manager/Director reassignment remains a separate authorization check (`reassign` permission plus Manager/Director role, or Super Admin/Administrator full access) before downstream documents are linked; a reassignment-only update must preserve all other inquiry fields and cannot bypass the creator ownership rule for detail changes.
- Primary operational ownership uses `handled_by`.
- `assigned_to` remains user-facing and is synchronized to `handled_by` when claimed/assigned.
- `Assigned To` may be changed while no itinerary reference or quotation is linked to the inquiry. Since bookings, invoices, and payments are downstream of a quotation, they are covered by the same lock.
- After a downstream link exists, preserve the current assignee in both the form and server-side update handling. Before that point, a user with reassignment permission may change or clear the assignee; a reassignment-only update must preserve all other inquiry fields.
- An inquiry with no `handled_by` and no `assigned_to` is available to Reservation, Manager, and Director users with inquiry update permission. They must claim it from the inquiry detail page before creating its itinerary or quotation.
- Claiming is atomic. The first eligible employee becomes both `handled_by` and `assigned_to`; a concurrent later claim is rejected. An unassigned inquiry may be claimed even if it already has downstream records, but once claimed its assignee follows the downstream lock above.
- Create Itinerary and Generate Quotation actions appear only for an active inquiry assigned/handled by the current employee. An unassigned inquiry must be claimed from its detail page first; direct itinerary or quotation submission cannot auto-claim it. Create forms only list inquiries owned by the current employee.

## Eligibility for Quotation Flow
- Inquiry must not be final (`converted_to_booking`).
- Inquiry must be either:
  - handled by current user, or
  - unhandled (`handled_by`/`assigned_to` empty).
- Inquiry must not already have a linked quotation.

## Quotation Form Inquiry Dropdown
- Must include owned + unhandled inquiries only.
- Must exclude inquiries that already have a quotation.
- Must display the single quotation availability count in option label for context.

## Validation Rules
- Inquiry selected in quotation flow must pass server-side ownership/eligibility checks.
- Inquiry with any other linked quotation is rejected in create/edit quotation flow.
- Inquiry with any linked quotation is locked for edit.
- Edit inquiry actions must be hidden on index and detail screens when a linked quotation exists.
- Generate Quotation actions must be hidden when a linked quotation exists.
- Direct access to edit/update routes must redirect back to inquiry detail when a linked quotation exists.

## Related Statuses
- Inquiry final state: `converted_to_booking`.
- Inquiry and quotation relationship: exactly one quotation per inquiry, enforced by app validation and database unique index.
- Soft-deleted quotations still count as linked quotations for one-to-one enforcement.

## Inquiry Navbar Notifications
- Top navigation uses one Inquiry Notifications dropdown for unread assignments, inquiries needing processing, and approaching deadlines; do not add a second inquiry bell or duplicate list.
- Merge assignment notifications with attention/deadline items by inquiry ID. Prefer the newest unread assignment entry for a matching inquiry, and mark its database notification read when the employee opens it.
- The initial navbar count and combined polling endpoint must count unique inquiry IDs from both sources.
- Top navigation shows inquiry attention items only for inquiries assigned/handled by the current user.
- Inquiry creator must not receive the reminder unless they are also the assigned/handled user.
- Reminder only applies when inquiry has no linked quotation.
- Reminder windows by priority:
  - `low`: H-1 and H-0.
  - `normal`/`medium`: H-2, H-1, and H-0.
  - `high`: H-7 through H-0.
- Polling endpoint and initial navbar count must use the same reminder query helper.

## Recommended Email Notifications

These rules define the email behavior for inquiry assignment and deadline reminders. Assignment email uses `InquiryAssignedNotification` and `emails.inquiries.assigned`. Deadline reminders use `inquiries:notify-reservation-draft-deadline-tomorrow`, scheduled daily at 09:00 in the application schedule timezone.

### Assignment Email
- Send an email when an inquiry is created with an assignee or its assignee is changed before downstream documents are linked.
- Send only to the newly assigned employee. Do not send on ordinary edits where the assignee remains unchanged, and do not send on unassignment.
- Use `handled_by` as the operational owner, with `assigned_to` as the compatibility fallback, matching the ownership standard above.
- Reuse `InquiryAssignedNotification` and the existing `emails.inquiries.assigned` template. Keep the database notification behavior intact.
- Include the inquiry number, customer name, deadline, status, priority, and a clear action linking to `route('inquiries.show', $inquiry)`. The destination must be the authenticated inquiry detail page so normal route authorization still applies.
- Keep customer-sensitive details out of the email body where a summary and secure in-app link are sufficient. Use the public HTTPS `APP_URL` in deployed environments so the absolute link does not point to localhost.

### Deadline Today or Tomorrow Email
- Send a reminder once per local calendar day for each active inquiry whose deadline is today or tomorrow.
- Resolve the recipient from `handled_by`, then `assigned_to` as fallback. Never broadcast an assigned inquiry reminder to every Reservation user.
- For an unassigned inquiry, email all Reservation employees a daily digest listing each unassigned active inquiry due today or tomorrow, with its deadline and secure detail link. The detail page provides the claim action.
- Exclude soft-deleted and terminal inquiries (`converted_to_booking`, `completed`, `lost`, `cancelled`, `expired`, and `unqualified`). Recheck the current assignee and deadline when the command runs so stale assignments do not receive reminders.
- Use the application schedule timezone (`app.schedule_timezone`, falling back to `app.timezone`) for the “tomorrow” date and scheduled send time. The recommended send time is 09:00 local time.
- Reuse the existing daily scheduler entry and `inquiry_notification_logs` idempotency pattern. Use separate notification types for assigned reminders and unassigned digests, and keep the uniqueness key `(inquiry_id, user_id, type, notify_date)` so retries cannot send duplicates on the same date.
- The email should state the inquiry number, customer, deadline, current status and priority, and link to the inquiry detail page. Do not send if there is no valid employee email address.
- Log transport failures without exposing SMTP details to the employee. Do not mark an email as sent before delivery succeeds; preserve a retry path for failed sends.

### Implementation Checks
- Cover assignment on create, assignment change, unchanged assignment, and unassignment with notification fakes.
- Cover deadline date boundaries, assignment recipient selection, terminal/deleted exclusions, duplicate prevention, and notification failure handling for the scheduled command.
- Email notification fakes verify routing and content, not delivery to a real inbox. Verify production delivery only after SMTP and public `APP_URL` are configured.

## First Response SLA & Customer Communication
- First-response target is 24 elapsed calendar hours from the Inquiry `created_at` timestamp; weekends and holidays are included.
- Only an outbound message or call actually sent to the customer counts. The Inquiry Detail communication form is explicitly an outbound log; assignment, page views, and internal notes do not count.
- Each communication record must include channel, summary, staff member, and contact timestamp. An omitted timestamp defaults to the current application time.
- The first-response timestamp is the earliest non-null `contact_at` in the Inquiry communication history.
- A response at or before the 24-hour deadline is `on_time`; a response after it is `late`.
- Without a response, SLA remains `pending` before the deadline and becomes `overdue` at the exact deadline (24 hours elapsed).
- Contact timestamps cannot be in the future or before the Inquiry creation timestamp.
- Finalized inquiries remain read-only. Customer silence does not automatically transition an Inquiry to Lost or Cancelled.
- Calculation is centralized in `App\Support\InquiryFirstResponseSla`; its boundary behavior is covered by `tests/Unit/InquiryFirstResponseSlaTest.php`.


## 2026-12-23 — Inquiry Communication Required Marker Alignment

- Corrected the Inquiry Detail `Record Outbound Communication` form so the required asterisk for `Channel` and `Communication Summary` is rendered directly after each field label, rather than after the input control.
- `Contact At` remains optional and does not receive a required marker.
- Added a feature regression test for the rendered label/field order. No validation rules, communication data, SLA calculation, or database schema changed.


## Quotation Deadline — Reservation Performance Control (2026-12-28)

- The existing `inquiries.deadline` field is the internal Quotation Deadline for Reservation to respond to the Inquiry and prepare/send the Quotation.
- It is set or revised by Manager/Director (and Administrator/Super Admin through their full permission set) using `inquiries.set-deadline`.
- Reservation users cannot set or change this deadline. Existing deadline values are preserved when non-authorized users edit other Inquiry fields.
- Deadline changes are recorded through the Inquiry activity audit snapshot.
- The deadline is performance/SLA information only. It must not change Inquiry, Itinerary, Quotation, Booking, Invoice or Payment status, eligibility or workflow.
- Once a Quotation is linked, the deadline is locked to preserve the original performance target.
- This deadline is distinct from the First Response SLA, which remains 24 elapsed calendar hours from Inquiry creation and is satisfied only by recorded outbound customer communication.
- No new database column or table was introduced; the existing deadline field, reminders and overdue attention indicators are reused.


- Manager and Director default roles have Inquiry read access and the separate `inquiries.set-deadline` permission. They can review Inquiry Detail and set the deadline without receiving creator-owned Inquiry update permission.


### Quotation Deadline Completion and Overdue Measurement

- The deadline is satisfied only when the linked Quotation has actually been sent (`last_sent_at`/`sent_at`, `send_status=sent`, or legacy `status=sent`). Merely creating a draft Quotation does not satisfy the Reservation deadline.
- Deadline Watch includes active inquiries with no sent Quotation, including inquiries with an unsent draft quotation.
- Overdue deadlines remain visible after the deadline date; the Reservation dashboard uses H+N to indicate days overdue and H-N for days remaining.
- Reservation deadline email reminders stop after a Quotation is sent. These reminders and counts are performance indicators only and never update transaction statuses.
