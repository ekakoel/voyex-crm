# VOYEX I18N & Currency UI Standard

Last Updated: 2026-12-10
Scope: Global UI foundation for multilingual, multi-currency, and theme-safe rendering

## 1. Standar Multi Language
- Gunakan sistem existing project, jangan membuat engine i18n baru.
- Locale aktif mengikuti session (`locale`) dan middleware `SetLocale`.
- Semua teks user-facing wajib melalui helper translation existing.
- Prioritas helper untuk UI module:
  - `ui_phrase()` untuk label/teks UI umum.
  - `ui_choice()` untuk plural text.
  - `ui_token()`, `ui_entity()`, `ui_action()` untuk token/entitas/action.
  - `__()` / `trans()` tetap boleh dipakai pada area yang sudah existing (misal auth/profile), namun untuk module UI baru/disentuh diutamakan `ui_phrase()`.

## 2. Standar Multi Currency
- Gunakan sistem existing project, jangan membuat sistem currency baru.
- Untuk transaksi yang terhubung ke quotation, currency display wajib mengikuti snapshot quotation (`currency_code`, `currency_symbol`, `exchange_rate_to_idr)); currency session tidak boleh override.
- Booking, booking adjustment, invoice, payment, settlement, quotation detail/validation/PDF, dan halaman turunan lainnya wajib memakai snapshot quotation yang sama.
- Semua nominal transaksi quotation-linked disimpan canonical IDR. Input display dikonversi memakai exchange-rate snapshot quotation; output IDR dikonversi kembali memakai snapshot yang sama.
- Pengecualian struktur Payment: `payments.amount` menyimpan nominal dalam currency quotation/payment, sedangkan `payments.amount_idr` menyimpan nilai canonical IDR untuk rekonsiliasi, invoice balance, dan settlement.
- Booking edit mengirim hidden item price dalam canonical IDR; controller tidak boleh mengalikan nominal tersebut dengan exchange rate lagi. Input yang memang terlihat dan dapat diedit tetap dikonversi dari currency quotation.
- Fixed global discount yang dikirim melalui endpoint quotation dalam display currency wajib dikonversi ke IDR sebelum disimpan. Percentage discount tidak dikonversi.
- Payment legacy tanpa `amount_idr` harus direkonsiliasi memakai payment `currency_code` dan `exchange_rate_to_idr`; jika rate legacy tidak tersedia, gunakan quotation snapshot sebagai fallback. Currency IDR selalu memakai rate 1.
- Dashboard/report agregat lintas quotation wajib menghitung/menampilkan canonical IDR; jangan menjumlahkan mata uang berbeda secara langsung. Ringkasan invoice per transaksi tetap memakai currency snapshot quotation invoice tersebut.
- Currency session/master rate hanya berlaku pada halaman non-transaksi yang tidak memiliki quotation sebagai sumber currency.
- Presisi tampilan uang harus mengikuti `currencies.decimal_places` melalui `App\Support\Currency::decimalPlaces()`; jangan membuat daftar currency hardcoded di setiap halaman.
- Formatting amount wajib melalui formatter existing:
  - `<x-money ... />` atau wrapper standar `<x-ui.money ... />`.
  - `\App\Support\Currency::format(...)` untuk kasus non-Blade bila diperlukan.
- Konversi nominal input display ke IDR untuk penyimpanan tetap melalui pattern existing (`NormalizesDisplayCurrencyToIdr` di controller concern).

## 3. Standar Light/Dark Mode (Wajib)
- Setiap halaman yang diubah wajib tetap terbaca dan usable pada mode light dan dark.
- Gunakan utility class berpasangan (`text-*` + `dark:text-*`, `bg-*` + `dark:bg-*`, `border-*` + `dark:border-*`) untuk elemen user-facing.
- Hindari hardcoded warna inline yang tidak punya pasangan mode dark.
- Hover/focus/active state wajib aman di kedua mode (kontras cukup, teks tetap terbaca).
- Komponen baru harus mengikuti pola theme existing project, jangan membuat theme switch logic baru.

## 4. Helper Translation yang Harus Digunakan
- `ui_phrase('...')`
- `ui_choice('...', $count, [...])`
- `ui_token('...')`
- `ui_entity('...')`
- `ui_action('...')`

## 5. Helper/Formatter Currency yang Harus Digunakan
- Blade:
  - `<x-money :amount="$value" :currency="$fromCurrency" />`
  - `<x-ui.money :amount="$value" :currency="$fromCurrency" />`
- PHP:
  - `\App\Support\Currency::format($amount, $fromCurrency, $toCurrency)`
  - `\App\Support\Currency::convert($amount, $fromCurrency, $toCurrency)`

## 6. Contoh Benar dan Salah
### Translation
- Benar:
  - `{{ ui_phrase('Add Booking') }}`
  - `{{ ui_phrase('No :entity available.', ['entity' => ui_phrase('Bookings')]) }}`
- Salah:
  - `{{ 'Add Booking' }}`
  - `{{ ucfirst($status) }}`

### Currency
- Benar:
  - `<x-ui.money :amount="$invoice->total_amount" :currency="'IDR'" />`
  - `<x-money :amount="$payment->amount" :currency="$payment->currency_code" />`
- Salah:
  - `{{ number_format($invoice->total_amount, 0, ',', '.') }}`
  - `Rp {{ $amount }}`

## 7. Daftar Module Wajib Dicek
- Dashboard
- Customers / Agents
- Inquiries
- Itineraries
- Quotations
- Quotation Validation
- Bookings
- Booking Reconciliation
- Vouchers
- Invoices
- Payments
- Vendors / Providers
- Activities
- Food & Beverage
- Tourist Attractions
- Transports
- Hotels / Accommodations
- Island Transfers
- Reports
- Users / Roles / Permissions
- Service Manager

## 8. Checklist QA Multi Language
- Semua `page_title`, `page_subtitle`, breadcrumb translated.
- Semua button/action translated.
- Semua table header translated.
- Semua form label, placeholder, helper text translated.
- Semua alert/flash/modal text translated.
- Semua empty state text translated.
- Semua status label translated.
- Tidak ada hardcoded English/Indonesia pada halaman yang disentuh.

## 9. Checklist QA Multi Currency
- Semua amount/price/rate/total/balance/paid/discount/markup/cancellation fee memakai komponen/formatter currency existing.
- Tidak ada `number_format` manual untuk nominal uang di Blade halaman yang disentuh.
- Currency symbol/format konsisten antar table, card, summary, dan detail.
- Seluruh badge input quotation/booking/invoice/payment/adjustment mengikuti quotation snapshot, termasuk badge Final Amount dan field yang dibuat secara dinamis.
- Semua konversi UI ke IDR hanya dilakukan sekali; hidden payload canonical IDR tidak boleh dikonversi ulang.
- Presisi formatter mengikuti `Currency::decimalPlaces()`, bukan daftar kode currency hardcoded.
- Nilai null/empty nominal fallback aman (`-` atau 0 via formatter).
- Tidak ada query database baru di komponen UI money wrapper.

## 10. Checklist QA Light/Dark Mode
- Semua card, table, form, dropdown, modal, badge, dan empty state tetap terbaca di light/dark mode.
- Tidak ada foreground/background dengan kontras rendah pada mode dark.
- Tidak ada elemen interaktif (button/link/input) yang hilang state hover/focus pada mode dark.
- Tidak ada hardcoded inline color tanpa fallback dark mode.
- Halaman yang diubah dites minimal sekali pada mode light dan dark sebelum dianggap selesai.

## 11. Aturan Eksekusi Step UI Berikutnya
- Setiap file Blade yang diedit wajib lolos audit i18n + currency + light/dark mode sebelum commit.
- Setiap step wajib update:
  - `docs/blueprint/VOYEX_UI_STANDARDIZATION_CHECKLIST.md`
  - `docs/technical/VOYEX_UI_REFACTOR_CHANGELOG.md`


## Quotation Snapshot Formatter Exception
Use shared money components where possible. A custom formatter using `number_format` is permitted only after converting with the exact saved quotation exchange-rate snapshot; never use a session/master rate for quotation-linked transactions.


## 12. Dynamic Multi-Currency Contract (2026-12-11)
- Currency master is dynamic; the application must support every registered active currency without adding currency-code branches.
- IDR is the canonical storage/base currency. Foreign-currency transaction displays use the saved quotation snapshot (`currency_code`, `currency_symbol`, `exchange_rate_to_idr`).
- All symbols and decimal precision come from `currencies.symbol` and `currencies.decimal_places`; USD is not privileged in runtime formatting.
- Use `App\\Support\\Currency::formatValue()` / `Currency::format()` or the shared Blade money components. Do not duplicate symbol spacing or decimal rules in views/JavaScript.
- Rates are stored as IDR per one unit of currency. Missing/invalid rates must not silently become USD 16,000 or a conversion rate of 1.
- FX synchronization is driven by active currency records and provider support; unsupported currencies are skipped and their existing rates remain unchanged.
- Do not change canonical IDR persistence, quotation snapshots, or payment `amount_idr` semantics when changing display formatting.
- Historical migration `2026_04_10_130000_enforce_usd_zero_decimal_places.php` is retained as historical data normalization; current runtime precision is controlled by `currencies.decimal_places`.

## 13. Quotation Transaction Amount Display Contract (Mandatory)
- For quotation-linked dual-currency values, line 1 is the amount in the saved quotation currency; line 2 is the equivalent canonical IDR amount prefixed by `Rp`.
- Always use exactly one space between symbol and number. Required visual examples: `$ 100` / `Rp 1.880.000`; `¥ 100` / `Rp 280.000`; `NT$ 100` / `Rp 60.000`. These examples do not define a hardcoded currency allowlist.
- On quotation detail, apply the same layout to Contract Rate, fixed Markup, Unit Price, Total, Sub Total, fixed Discount, and Final Amount, on every responsive breakpoint.
- Percent markup/discount stay percentages; never treat them as money or calculate an IDR equivalent.
- The shared `<x-ui.transaction-money>` receives canonical IDR plus the linked quotation snapshot. It owns the conversion and rendering; do not repeat calculations in Blade or JavaScript.
- Keep cells clean: no currency code, exchange-rate label, or additional metadata unless explicitly requested.
- Full implementation and regression requirements: `docs/technical/TRANSACTION_CURRENCY_DISPLAY_STANDARD.md`.


## 14. Quotation Index & Detail Currency Consistency (Mandatory)
- All quotation index tabs, including Passed and Final, must render Final Amount with the shared `<x-ui.transaction-money>` component in both desktop tables and mobile cards.
- Do not pre-format quotation amount labels or duplicate snapshot conversion in `QuotationController` or Blade views.
- Quotation detail item and summary amounts must use the same shared component. For IDR quotations, hide the redundant currency/exchange-rate context and render only `Rp` amounts; non-IDR quotations retain quotation-currency + canonical-IDR dual display.
- Keep the responsive display hierarchy identical across mobile, tablet, and desktop.


## 6. Currency Input Runtime Update (2026-12-17)

- The shared global money-input formatter reads the precision map derived from registered currency metadata. It must preserve explicit per-field currency metadata and must not overwrite quotation currency with session currency.
- Use x-money-input for all monetary input controls. The component accepts optional precision and locale overrides for exceptional fields such as currency master rates.
- Fixed amounts follow the currency decimal_places setting. Percentage values remain percentages and use the percent badge/precision, independent of currency.
- IDR input uses whole-unit precision and Indonesian thousands grouping. The submit normalizer removes grouping separators while preserving the numeric value.
- Quotation, booking, adjustment, invoice, payment and reconciliation input badges must use the linked quotation snapshot. Non-transaction master-data prices remain IDR/Rp.
- IDR transaction context omits the exchange-rate summary. Foreign currency context shows only the quotation's saved exchange rate.
