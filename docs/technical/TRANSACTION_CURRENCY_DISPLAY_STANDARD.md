# CRM BALI KAMI — Transaction Currency Display & Snapshot Standard

Last Updated: 2026-12-11
Status: Mandatory engineering standard
Scope: Quotation and every downstream transaction linked to a quotation.

## 1. Source of truth

1. IDR is the canonical storage currency for quotation-linked transaction amounts.
2. A quotation owns an immutable-in-context currency snapshot: `currency_code`, `currency_symbol`, and `exchange_rate_to_idr`.
3. Every quotation-linked page, calculation, export, PDF, and downstream record must use that quotation snapshot. Session currency and the current currency-master rate must not replace it.
4. The saved rate means IDR per one unit of quotation currency. For an IDR amount, display foreign currency by dividing by the saved rate; convert foreign display input to IDR by multiplying by the saved rate.
5. Never guess a rate. A missing, zero, negative, non-finite, or otherwise invalid foreign snapshot must raise a visible validation/error path. Do not silently use 1 or a hardcoded USD rate.
6. Currency definitions, symbols, and precision are dynamic and come from the `currencies` master and/or the saved quotation symbol snapshot. Do not hardcode currency codes or special-case USD, CNY, or TWD.

## 2. Required amount display

For quotation-linked detail and transaction views, display both values when the UI calls for dual-currency presentation:

- If `quotation.currency_code` is `IDR`, display exactly one amount only: `Rp` + IDR amount. Do not render a second line or another currency.
- For non-IDR quotations, first line: amount in the quotation currency, formatted with the quotation's saved currency symbol and configured decimal precision.
- For non-IDR quotations, second line: the equivalent canonical IDR amount, prefixed by `Rp`, formatted with Indonesian thousands separators and no unnecessary decimal places.
- Put exactly one space between the currency symbol and the number, including symbols such as `$`, `¥`, and `NT$`.
- Do not append currency code, exchange-rate text, or explanatory metadata inside the amount cell unless the user explicitly requests it.

Examples (illustrative saved quotation snapshots):

| Quotation currency | Saved rate (IDR per 1 unit) | First line | Second line |
|---|---:|---:|---:|
| USD | 18,800 | `$ 100` | `Rp 1.880.000` |
| CNY | 2,800 | `¥ 100` | `Rp 280.000` |
| TWD | 600 | `NT$ 100` | `Rp 60.000` |

The examples define the visual contract, not a hardcoded supported-currency list. Actual decimal precision must follow `currencies.decimal_places`. For an IDR quotation, the only display is `Rp [amount]`.

## 3. Quotation detail requirements

When dual-currency display is requested/applied, it must be consistent across desktop, tablet, and mobile renderings for:

### Item table
- Contract Rate
- Fixed Markup amount
- Unit Price
- Total

### Summary
- Sub Total
- Fixed Discount amount
- Final Amount

Percent-based markup and discount are percentages, not money. Keep them as percentages and never convert them using an exchange rate. Do not display a false IDR equivalent for a percentage.

The same display contract applies to quotation index tabs (including Passed and Final), quotation validation, quotation PDF/export, booking, booking adjustment/reconciliation, invoice, payment, settlement, and quotation-linked dashboard detail wherever dual-currency values are shown.

Quotation index implementation requirement: every tab (including Passed and Final), desktop table, and mobile card must use `<x-ui.transaction-money>` for Final Amount. Do not generate preformatted dual-currency labels in the controller. On quotation detail, use the shared component for all item and summary amounts; hide the redundant exchange-rate context when the quotation currency is IDR.

## 4. Storage and conversion contract

1. Quotation item monetary values and quotation-linked business amounts remain canonical IDR in storage unless a field's documented schema explicitly defines another currency.
2. Convert user-entered display-currency amounts to IDR exactly once, using the quotation snapshot.
3. Convert stored canonical IDR to display currency exactly once, using the same snapshot.
4. Hidden form payloads containing canonical IDR must never be converted a second time by JavaScript or the controller.
5. Percentage values are never currency-converted.
6. Dashboard/report aggregates spanning multiple quotations must aggregate canonical IDR, never add foreign amounts from different currencies.
7. Payment field semantics remain explicit: `payments.amount` is in payment/quotation currency and `payments.amount_idr` is canonical IDR for reconciliation, invoice balance, and settlement.

## 5. Required implementation

- Use `App\\Support\\Currency::symbol()` for symbol resolution.
- Use `App\\Support\\Currency::decimalPlaces()` for metadata-driven precision.
- Use `App\\Support\\Currency::formatValue()` for formatting an amount already expressed in the named currency.
- Use `App\\Support\\Currency::snapshotRate()` to validate and resolve a persisted quotation exchange-rate snapshot.
- Use shared Blade components: `<x-money>`, `<x-ui.money>`, and `<x-ui.transaction-money>` as appropriate.
- `<x-ui.transaction-money>` receives a canonical IDR amount and the linked quotation model/snapshot. If quotation currency is IDR, it always renders only `Rp [amount]`, even when `dual=true`. For non-IDR quotations, it renders quotation currency first and IDR second when `dual=true`.
- Do not create page-specific money formatters, duplicate conversion logic in Blade, or use manual `number_format()` for transaction currency.
- Shared formatting must own symbol spacing and separators. Do not implement per-currency spacing branches in views or JavaScript.
- UI money components must not introduce database queries; use cached/shared currency metadata.

## 6. Regression checklist

Before closing a currency-related change, verify:

- [ ] Quotation snapshot wins over session currency and current master rate.
- [ ] IDR quotation displays only `Rp [amount]`; no foreign-currency line, duplicate IDR line, or alternate symbol is shown.
- [ ] Foreign quotation displays symbol + space + amount on line one and `Rp` IDR equivalent on line two.
- [ ] USD, CNY, TWD, and at least one additional registered currency are tested; the additional currency should have non-zero decimal precision when supported.
- [ ] Precision comes from `currencies.decimal_places`.
- [ ] Contract Rate, fixed Markup, Unit Price, Total, Sub Total, fixed Discount, and Final Amount use the same display contract.
- [ ] Percentage markup/discount remain percentages.
- [ ] Desktop, tablet, and mobile render the same values and hierarchy.
- [ ] Input conversion and output conversion each happen once.
- [ ] Booking, invoice, payment, reconciliation, and settlement retain quotation snapshot semantics.
- [ ] Invalid foreign snapshot rates fail visibly; no guessed/default rate is used.
- [ ] No currency-code allowlist or per-currency formatting branch was introduced.

## 7. Change-control rule

Any change to currency storage, conversion, formatting, symbol spacing, precision, snapshot propagation, or payment reconciliation must update this document and the relevant project standards. Do not refactor currency behavior based only on a single page; audit the shared component and every affected transaction surface first.

## 2026-12-17 — Shared Currency Symbol Spacing

- `App\\Support\\Currency::formatValue()` now always inserts exactly one space between the resolved currency symbol and formatted amount, including punctuation-only symbols such as `$` and `¥`.
- Decimal precision remains sourced from `currencies.decimal_places`; no currency-code formatting branches were introduced.
- Added `tests/Feature/CurrencyFormattingTest.php` to cover `$`, `¥`, `NT$`, `Rp`, and a registered three-decimal currency.
- Runtime CI verification is pending.


## 8. Shared money-input and currency metadata contract (2026-12-17)

- The global money-input enhancer must use the registered \`currencies.decimal_places\` map. It must not assume all money fields are integer IDR or inherit the session currency when a field declares its own \`data-money-currency\`.
- \`x-money-input\` supports explicit \`currency\`, \`badge\`, \`precision\`, and \`locale\` metadata. Use explicit currency metadata for master-data inputs and quotation snapshot metadata for quotation-linked inputs.
- The currency master exchange-rate editor may retain its configured rate precision; bulk rate updates use whole IDR units as defined by the currency management workflow.
- Fixed money fields follow their currency precision. Percentage fields remain percentage values with percentage precision and a \`%\` badge; they are never converted as currency.
- IDR input normalization must remove Indonesian thousands separators without truncating values such as \`1.234\` to \`1\`.
- IDR-only transaction context must not display a redundant \`1 IDR = IDR 1\` exchange-rate row.
- The shared currency precision map is derived from the cached currency metadata collection and keyed by currency code.
