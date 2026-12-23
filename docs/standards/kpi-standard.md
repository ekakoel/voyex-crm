# KPI Standard

Last Updated: 2026-12-23

Standar tunggal untuk KPI/Summary Card pada seluruh dashboard, halaman index modul, halaman detail yang memuat ringkasan, dan partial administrator.

## Tujuan
- Satu komponen dan satu pola grid reusable untuk semua halaman KPI.
- Tampilan mudah dipahami: label, nilai, ikon, dan caption memiliki hierarki jelas.
- Responsif: mobile dua kolom, tablet/desktop empat kolom.
- Tidak mengubah data, kalkulasi, permission, route, atau workflow yang sudah ada.

## Komponen Wajib
- Grid: `<x-ui.kpi-grid>` (`resources/views/components/ui/kpi-grid.blade.php`) dengan class `.app-kpi-grid`.
- Card: `<x-ui.metric-card>` (`resources/views/components/ui/metric-card.blade.php`) dengan class `.app-kpi-card`.
- Wrapper kompatibilitas: `<x-index-stats>` hanya boleh mendelegasikan ke `<x-ui.kpi-grid>`; jangan menambah markup KPI baru di wrapper ini.
- Jangan membuat CSS KPI per halaman atau class grid lama seperti `.dashboard-kpi-grid`, `.module-kpi-grid`, `.director-kpi-card`, `.reservation-dashboard-kpi-grid`, atau `.sa-kpi`.

## Responsive Contract
- Mobile (`< 768px`): tepat dua kolom.
- Tablet dan desktop (`>= 768px`): empat kolom. Jika kartu berjumlah lima, kartu kelima masuk baris berikutnya.
- Tidak ada breakpoint satu kolom khusus KPI; kartu wajib tetap dapat menyusut dan membungkus teks.
- Class inilah sumber layout; jangan menimpanya dengan utility grid per halaman (`grid-cols-*`) atau CSS inline.

## Anatomi Card
Urutan informasi:
1. Label metrik (`app-kpi-label`) di kiri atas.
2. Ikon (`app-kpi-icon`) di kanan atas.
3. Nilai utama (`app-kpi-value`) dengan angka tabular dan ukuran paling menonjol.
4. Caption/description opsional (`app-kpi-caption`) yang menjelaskan konteks, periode, atau arti angka.

Aturan konten:
- Label singkat dan spesifik.
- Caption menjelaskan cakupan atau konteks jika tidak terbaca dari label; gunakan `ui_phrase()` untuk semua teks.
- Nilai panjang, label panjang, dan caption harus membungkus di dalam kartu tanpa overflow.
- Nominal uang memakai `<x-money>`/`<x-ui.money>` melalui `format="money"` atau slot `value`.
- Persentase memakai `format="number"`, `decimals`, dan `suffix="%"`.

## API Ringkas
### `<x-ui.kpi-grid>`
- `:cards` array/collection berisi key: `label`, `value`, `caption`/`description`, `icon`, `color`/`tone`, `format`, `suffix`, `decimals`, `href`, `key`.
- `:limit` membatasi jumlah kartu yang dirender.
- Slot default dapat dipakai jika kartu ditulis manual dengan `<x-ui.metric-card>`.

### `<x-ui.metric-card>`
- `title`, `value`, `description`, `icon`, `tone`, `metric-key`, `format` (`money` atau `number`), `suffix`, `decimals`, `href`.
- Slot `value` untuk format khusus seperti currency component atau transaction money.
- Ikon menerima nama Font Awesome (`wallet`, `fa-wallet`, atau `fa-solid fa-wallet`).
- Tone menerima nama standar (`slate`, `teal`, `sky`, `indigo`, `violet`, `emerald`, `amber`, `rose`, `cyan`, `lime`) atau string class Tailwind lama; tone lama seperti `tael`, `gray`, `blue`, dan `green` dinormalkan otomatis.
- Data attribute progresif (`data-progressive-item`) dipasang otomatis; grid dapat menerima `data-progressive-group` dari halaman.

## Cakupan Halaman
Halaman yang wajib memakai komponen ini:
- Dashboard: Admin, Director, Finance, Marketing, Sales, Reservation, Manager, Editor, dan partial Administrator (Operational Overview, System Management, Master Data Catalog).
- Modul index: Activities, Customers, Guests, Inquiries, Itineraries, Invoices, Payments, Quotations, Bookings, Vendors, Roles.
- Detail/ringkasan lain: Booking Reconciliation, Destination Show, dan halaman baru yang menampilkan KPI.

## Aturan Implementasi
- Jangan menduplikasi markup card KPI manual baru; tambahkan dukungan prop di komponen bila ada variasi.
- Jangan mengubah query, angka, label bisnis, gate permission, atau action menjadi bagian dari perubahan presentasi KPI.
- Pertahankan progressive reveal dan perilaku AJAX/filter yang sudah ada.
- Semua teks baru wajib memakai `ui_phrase()` dan tersedia di locale `en`, `zh_Hans`, `zh_Hant` bila menambah key baru.
- Jika menemukan markup KPI lama, migrasikan ke `<x-ui.kpi-grid>`/`<x-ui.metric-card>` dan hapus CSS khususnya.

## Verifikasi
- Unit test: `tests/Unit/KpiDesignSystemTest.php` mengunci struktur komponen, breakpoint 2/4 kolom, dan migrasi view.
- QA visual minimal: 360px, 390px, 480px, 768px, 1024px, 1280px, 1440px.
- Cek tidak ada horizontal overflow, teks terpotong, ikon bertabrakan, atau kartu keluar dari grid.
- Untuk perubahan Blade/CSS, jalankan lint/syntax check dan test terfokus; test yang terhubung database memerlukan izin eksplisit user.
