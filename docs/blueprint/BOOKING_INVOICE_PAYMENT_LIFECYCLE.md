# Booking, invoice, and payment lifecycle

## Workflow

1. Creating a booking from an approved quotation creates its service items. It does not create an invoice.
2. The booking team books each active service; the system automatically generates its voucher immediately. When a booked service's voucher source data changes in Booking Edit, the system automatically archives the previous voucher revision and reissues the latest revision. Used vouchers cannot be replaced, and cancelled vouchers follow the replacement-generation flow. An invoice can be generated only when every active service is in `booked` or `used` state and has a usable voucher (`generated`, `sent_to_vendor`, `confirmed_by_vendor`, `reissued`, or `used`). Cancelled and not-used items do not block billing. The same readiness rule applies to the initial and final invoice.
3. Once all services are voucher-ready, the initial proforma invoice is generated and issued. Users can record a down payment, partial payment, or full payment against it. Payments in pending or waiting-confirmation state are not credited until Finance, Manager, or Super Admin confirms them.
4. Before final billing, booking services and additional charges can still change. Those changes are recorded through booking adjustments and remain auditable. Services added to the booking must also have vouchers before either invoice can be generated.
5. After the booking changes are complete, generate the final invoice. It consolidates the currently booked/used services and applicable financial adjustments, then applies confirmed payments from the initial and adjustment invoices as credit. Pending payments on those earlier invoices must be confirmed or rejected before the final invoice can be issued.
6. Issue the final invoice with one or more monthly installments (up to 24). The installment schedule is based on the balance after prior-payment credits. A confirmed payment applies to the oldest installment first. Overpayment remains visible as overpaid credit.
7. Booking changes lock after the final invoice is issued. If a change is needed after issue, use the invoice adjustment or credit-note process so the issued invoice and payment history remain auditable.
8. After services are complete, review reconciliation and settlement. Closing a settled booking marks the booking, its quotation, and its inquiry complete. A completed case is terminal.

## Payment reminders

The `billing:send-installment-reminders` command sends an email reminder for installments due on or before the selected date. It marks the reminder date to avoid duplicate emails for the same installment and date. Laravel schedules it daily at 09:00. For an operational check, use:

```sh
php artisan billing:send-installment-reminders --dry-run
```

To inspect a specific date without sending mail:

```sh
php artisan billing:send-installment-reminders --date=YYYY-MM-DD --dry-run
```

## Data and audit notes

- Invoice and payment money is stored in IDR snapshots; displays convert using the quotation/payment currency and saved exchange rate.
- `credit_applied_amount` records confirmed payments carried from prior invoice types onto the final invoice. The original payment rows remain linked to their original invoices for audit.
- `invoice_installments` stores the final invoice schedule and the amount applied to each installment.
- The invoice service enforces voucher readiness in its generation methods as well as in the booking detail action visibility. Hiding the action is only a user-interface aid; it is not the billing rule.


## Quotation Service Date Boundary

- An unbooked quotation cannot be processed or converted into a new Booking after its Service Date has passed.
- The Booking creation service must enforce this server-side; hiding the Generate Booking action is not sufficient.
- This boundary applies only before Booking creation. Once a Booking exists, the Booking, Invoice, Payment, operation, reconciliation and settlement lifecycle remains valid after the Service Date and must not be blocked by quotation expiry logic.
- Vendor Validity Date is a separate commercial control: it represents the applicable vendor contract price end date and requires price revalidation when the Service Date is outside the contract period.
- Quotation Deadline is an internal Reservation performance target only and never controls transaction state.
