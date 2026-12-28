# CRM BALI KAMI Project Guidelines

Last Updated: 2026-12-28

Dokumen ini berisi aturan kerja wajib. Untuk detail domain/fitur, rujuk `PROJECT_KNOWLEDGE_BASE.md`.


## 4h. KPI Responsive Standard (Wajib)

1. Ikuti `docs/standards/kpi-standard.md` sebagai standar tunggal KPI.
2. Gunakan `<x-ui.kpi-grid>` dan `<x-ui.metric-card>` untuk semua dashboard, index modul, detail summary, dan partial administrator.
3. Mobile (`< 768px`): tepat dua kolom. Tablet dan desktop (`>= 768px`): empat kolom. Tidak ada breakpoint satu kolom khusus KPI.
4. Setiap kartu wajib memiliki label, nilai, ikon, dan caption opsional yang wrap tanpa horizontal overflow; angka tabular dan nominal memakai komponen currency.
5. Jangan membuat CSS KPI per halaman atau memakai class lama (`dashboard-kpi-grid`, `module-kpi-grid`, `director-kpi-card`, `reservation-dashboard-kpi-grid`, `sa-kpi`).
6. Light/dark mode tetap didukung.
7. Perubahan hanya pada presentation layer; jangan mengubah data source, rumus, permission, route, atau workflow KPI.


## 1. Mandatory Execution Protocol (Wajib)

1. Pahami penuh flow/code area yang akan diubah sebelum implementasi.
2. Solusi wajib aman dari regression, menjaga performa, dan user-friendly.
3. Perubahan wajib lulus validasi end-to-end pada flow terkait.
4. Jika perubahan lintas modul, sinkronkan dokumentasi lintas dokumen utama.

## 1a. User Manual & Documentation Synchronization (Wajib)

1. `resources/views/manual/index.blade.php` adalah User Manual operasional yang ditampilkan di dalam CRM dan wajib mencerminkan perilaku aplikasi yang benar-benar tersedia pada branch `main`.
2. Setiap perubahan yang memengaruhi flow bisnis, modul, fitur, form, field wajib/opsional, validasi, status/lifecycle, tombol/aksi, permission/role, notifikasi/SLA, integrasi, output dokumen, atau perilaku UI wajib disertai pembaruan User Manual dalam commit/perubahan yang sama. Berlaku untuk penambahan, perubahan, penghapusan, refactor yang mengubah perilaku, dan bug fix yang mengubah cara pengguna bekerja.
3. Sebelum implementasi, baca User Manual dan dokumentasi standar modul terkait. Setelah implementasi, bandingkan manual dengan route, policy, request validation, controller/service, model, Blade/JavaScript, translation, dan automated test yang berubah. Manual tidak boleh mendokumentasikan fitur berdasarkan asumsi atau rancangan yang belum tersedia.
4. Perbarui kedua bahasa (Bahasa Indonesia dan English) secara konsisten. Nama menu, langkah, prasyarat, field, aksi, status, hasil, batasan permission, dan peringatan harus memiliki makna yang setara.
5. Untuk setiap fitur baru/perubahan flow, dokumentasikan sekurang-kurangnya: tujuan, siapa yang dapat mengakses, prasyarat, lokasi menu, langkah penggunaan dari awal sampai selesai, field penting dan definisinya, validasi/aturan bisnis, hasil setelah disimpan, status/next action, serta skenario gagal atau batasan yang relevan.
6. Jika satu flow melibatkan beberapa modul, perbarui bagian User Manual semua modul yang terdampak agar alur end-to-end tetap konsisten. Perbarui juga standar teknis modul, Knowledge Base, Roadmap/changelog, dan peta dokumentasi bila memang terdampak; hindari membuat dokumen duplikat.
7. User Manual harus membedakan fitur yang sudah aktif, fitur yang hanya tersedia untuk role/permission tertentu, fitur opsional, dan fitur yang belum tersedia/masih pending. Jangan menyatakan browser QA, penyimpanan, pengiriman email, atau tindakan produksi berhasil tanpa bukti.
8. Sebelum menyelesaikan pekerjaan, lakukan documentation consistency review: cocokkan instruksi manual dengan implementasi terkini, cek kedua bahasa, cek tautan/menu, dan catat file dokumentasi yang diperbarui pada laporan serta Obsidian project vault.
9. Pembaruan dokumentasi merupakan bagian dari Definition of Done; perubahan flow/fitur tidak dianggap selesai bila User Manual yang terdampak belum disinkronkan.

## 2. Prioritas Dokumen (Jika Terjadi Konflik)

1. `PROJECT_GUIDELINES.md`
2. `PROJECT_KNOWLEDGE_BASE.md`
3. `VOYEX_CRM_SYSTEM_ROADMAP.md`
4. `docs/core/LAYOUT_GUIDE.md`
5. `Dokumen teknis spesifik modul`

## 3. Scope Sistem

Flow bisnis inti:
`Customer -> Inquiry -> Itinerary -> Quotation -> Booking -> Invoice`

Status standar lintas modul transaksi:
- `draft`
- `processed`
- `pending`
- `approved`
- `rejected`
- `final`

Aturan: jika `final`, data view-only (tanpa mutasi).

## 4. Aturan Implementasi Umum

- Gunakan validasi request/controller yang ketat dan eksplisit.
- Gunakan eager loading + pagination untuk list besar.
- Jaga konsistensi policy/permission saat menambah aksi baru.
- Hindari duplikasi data yang tidak perlu (single source of truth per konteks).
- Ikuti standar UI global (`app-card`, `app-table`, `app-input`, `btn-*`).

## 4a. Standar Akses (Wajib)

1. Semua CRUD dan aksi khusus harus dikontrol oleh permission matrix.
2. Hindari hardcode role pada flow bisnis. Role dipakai untuk identity/seed awal, bukan guard utama aksi.
3. Untuk modul CRUD, gunakan kombinasi:
   - `permission:module.{module}.access`
   - `module.permission:{module}`
4. Policy model harus permission-first (`module.{module}.create/read/update/delete`).
5. Untuk modul transaksi berbasis owner, aksi mutasi `update/delete` wajib ownership-based dengan permission check:
   - wajib lolos permission terkait, dan
   - wajib lolos ownership check sesuai policy modul.
   - untuk `Inquiry`: mutasi `update/delete/restore` wajib lolos permission modul (`module.inquiries.update/delete`) dan `creator-only` (`created_by`), berlaku untuk semua user termasuk Super Admin/Administrator, serta tetap tunduk pada lock status final dan linked quotation; reassign tetap operasi terpisah.
   - untuk `Itinerary`, `Quotation`, dan `Booking`: tetap `creator-only`.
6. Ownership check harus diletakkan di Policy (bukan di Blade saja), dan UI hanya mengikuti hasil Policy via `@can`.
7. Untuk modul read-only (contoh Invoice saat ini), jangan menambahkan endpoint mutasi (`create/store/edit/update/destroy`) tanpa keputusan arsitektur dan update policy/standar akses.

## 4b. Standar Responsive UI (Wajib)

1. Semua halaman baru wajib mobile-friendly dan tablet-friendly, bukan desktop-only.
2. Halaman existing yang diubah wajib sekalian disesuaikan ke pola responsive project.
3. Untuk list data besar:
   - gunakan table untuk desktop,
   - gunakan card/list responsive untuk mobile/tablet bila table tidak nyaman dipakai.
4. Semua aksi utama (save/update/validate/approve) harus tetap dapat dilakukan di mobile tanpa horizontal-scroll kritis.
5. Jika ada interaksi AJAX per-item, state UI wajib sinkron lintas breakpoint (mobile/tablet/desktop) tanpa reload.
6. Gunakan utility global responsive dari `resources/css/app.css`:
   - `.responsive-data-shell`, `.responsive-data-mobile`, `.responsive-data-desktop`,
   - `.responsive-group-card`, `.responsive-group-header`, `.responsive-item-card`,
   - `.app-kpi-grid`, `.module-action-row`.
7. Implementasi layout data besar wajib memakai pola:
   - card/list untuk mobile-tablet,
   - table untuk desktop (`xl` ke atas), kecuali ada alasan UX yang terdokumentasi.

## 4c. Standar Input Nominal (Wajib)

1. Semua input nominal harga/rate/amount wajib menggunakan komponen `x-money-input`.
2. Badge currency wajib tampil di sisi kiri input (left affix), bukan di kanan.
3. Input nominal tidak boleh ditulis sebagai `<input type="number">` plain pada Blade jika merupakan nilai uang/rate.
4. Normalisasi sebelum submit wajib tetap mengirim angka murni (tanpa separator ribuan) ke backend.
5. Untuk halaman interaktif AJAX, format tampil wajib mengikuti currency konteks transaksi; payload backend tetap canonical IDR bila modul transaksi mensyaratkannya.
6. Untuk field markup:
   - jika `markup_type = percent`, badge wajib `%`,
   - jika `markup_type = fixed`, badge wajib symbol/code currency konteks transaksi; untuk quotation/booking/invoice/payment/adjustment gunakan currency snapshot quotation, bukan currency session.

## 4d. Standar Currency Transaksi (Wajib)

1. Setiap quotation menyimpan snapshot `currency_code`, `currency_symbol`, dan `exchange_rate_to_idr`.
2. Semua halaman dan proses yang terkait quotation (detail, validation, PDF, booking, reconciliation, adjustment, invoice, payment, settlement, dan dashboard quotation) wajib mengikuti snapshot quotation tersebut.
3. Currency session/global tidak boleh menimpa currency quotation pada transaksi yang sudah terhubung ke quotation.
4. Nilai uang transaksi disimpan canonical dalam IDR; nilai input display dikonversi memakai exchange rate snapshot quotation, bukan master rate terbaru atau session rate.
5. Saat ditampilkan, nilai canonical IDR dikonversi kembali memakai exchange rate snapshot quotation. Payment menggunakan `amount_idr` untuk agregasi/settlement lintas currency.
6. Dashboard/report agregat lintas quotation yang berbeda currency wajib memakai nilai canonical IDR; jangan menjumlahkan nominal mata uang berbeda secara langsung.
7. Master-data service rates yang tidak terikat quotation tetap mengikuti standar currency master data yang berlaku.
8. Markup/discount bertipe percent tidak boleh dikonversi sebagai nominal currency.
9. Payment menyimpan `amount` dalam currency quotation dan `amount_idr` sebagai nilai canonical IDR. Rekonsiliasi invoice/payment/settlement wajib menggunakan `amount_idr`; untuk data legacy tanpa nilai tersebut, gunakan payment currency dan exchange-rate snapshot, dengan fallback quotation rate hanya bila rate payment tidak tersedia.
10. Hidden payload booking edit yang membawa harga item tersimpan harus tetap canonical IDR dan tidak boleh dikonversi ulang oleh controller. Hanya input yang benar-benar tampil dalam currency quotation yang dikonversi ke IDR.
11. Endpoint global discount quotation menerima fixed amount dalam currency display quotation dan wajib menormalisasikannya ke IDR sebelum penyimpanan; percentage tidak dikonversi.
12. Badge Final Amount dan semua badge nominal dinamis harus mengikuti quotation currency snapshot ketika currency/rate berubah. Konversi existing quotation rows dari IDR ke display hanya boleh dilakukan satu kali.
13. Presisi formatter mengikuti `currencies.decimal_places` melalui `App\Support\Currency::decimalPlaces()`; hindari daftar currency hardcoded pada tiap halaman.
14. Daftar currency bersifat dinamis dari tabel `currencies`; kode mata uang tidak boleh di-hardcode pada formatter, input badge, validasi, atau sinkronisasi kurs. IDR hanya diperlakukan khusus sebagai base currency.
15. Symbol, nama, exchange rate master, status aktif, dan `decimal_places` harus berasal dari metadata currency. Tidak boleh ada aturan khusus USD/CNY/TWD di application code.
16. Semua formatter nominal memakai `App\Support\Currency::formatValue()` atau komponen `<x-money>` / `<x-ui.money>`; posisi spasi symbol dan presisi ditentukan secara generik dari metadata.
17. Transaksi quotation-linked wajib memakai snapshot `currency_code`, `currency_symbol`, dan `exchange_rate_to_idr` dari quotation. Jangan fallback ke session/master rate jika snapshot tidak valid.
18. Kurs disimpan sebagai IDR per satu unit foreign currency. Konversi lintas mata uang menggunakan rasio rate master; kurs hilang/tidak valid harus menghasilkan error yang terlihat, bukan kurs tebakan atau fallback 1.
19. Auto FX sync harus mengambil seluruh currency aktif yang didukung provider berdasarkan tabel `currencies`, lalu mencatat currency yang tidak didukung sebagai skipped tanpa mengubah rate lama.
20. Presisi nominal pada PHP dan JavaScript harus mengikuti `currencies.decimal_places`; jangan memaksa seluruh foreign currency menjadi integer.
21. Currency snapshot dan canonical IDR storage tidak boleh diubah oleh refactor formatter. Payment tetap menggunakan `amount_idr` untuk rekonsiliasi agregat.
22. Untuk tampilan dual currency pada transaksi quotation-linked, baris pertama wajib menampilkan nominal currency quotation dan baris kedua ekuivalen canonical IDR dengan prefix `Rp`.
23. Format simbol wajib memiliki tepat satu spasi antara simbol dan angka: contoh `$ 100`, `¥ 100`, `NT$ 100`; baris IDR contoh `Rp 1.880.000`. Aturan berlaku generik untuk semua currency, bukan cabang kode currency.
24. Quotation detail wajib konsisten untuk Contract Rate, fixed Markup, Unit Price, Total, Sub Total, fixed Discount, dan Final Amount pada desktop/tablet/mobile. Markup/discount percent tetap persentase dan tidak dikonversi.
25. Gunakan `<x-ui.transaction-money :amount="$canonicalIdrAmount" :quotation="$quotation" dual` untuk nominal canonical IDR yang perlu ditampilkan dalam quotation currency + IDR. Komponen wajib menggunakan snapshot quotation; jangan mengulang konversi atau membuat formatter per halaman.
26. Jangan menampilkan currency code, exchange-rate text, atau metadata tambahan di dalam cell amount jika tidak diminta; hierarki default hanya dua baris nominal.
27. Detail implementasi dan contoh wajib mengikuti `docs/technical/TRANSACTION_CURRENCY_DISPLAY_STANDARD.md`.
28. Jika `quotation.currency_code = IDR`, tampilkan hanya satu nominal dengan prefix `Rp`; jangan tampilkan baris currency kedua atau currency lain, termasuk ketika komponen dipanggil dengan `dual=true`.
29. Halaman Quotations index (seluruh tab termasuk Passed dan Final) wajib menggunakan `<x-ui.transaction-money>` untuk Final Amount; dilarang membuat formatter atau label dual-currency terpisah di controller/Blade.
30. Halaman Quotation detail wajib menggunakan komponen transaksi yang sama pada seluruh amount desktop/mobile. Jika currency quotation IDR, sembunyikan currency/exchange-rate context yang tidak relevan; tampilkan nominal `Rp` saja.

## 4d. Database Safety (Wajib)

1. Dilarang menjalankan command destruktif (`migrate:fresh`, `db:wipe`, `migrate:refresh`) pada database utama.
2. Testing harus menggunakan database terpisah (`.env.testing`).
3. Sebelum migrasi besar, lakukan backup database.
4. Jika perlu verifikasi destructive command, wajib explicit approval dan di environment non-production.

## 4e. Standar Format Tanggal/Waktu (Wajib)

1. Format tampilan tanggal wajib `YYYY-MM-DD`.
2. Format tampilan tanggal+waktu wajib `YYYY-MM-DD (HH:ii)`.
3. Aturan ini berlaku untuk seluruh UI, termasuk halaman dashboard, detail/list modul, dan PDF.
4. Dilarang menggunakan format relatif seperti `diffForHumans()` untuk tanggal utama yang ditampilkan user.
5. Gunakan formatter terpusat `\App\Support\DateTimeDisplay` untuk output tanggal/waktu di Blade/PDF.
6. Untuk render tanggal via JavaScript, gunakan format deterministic (`en-CA` + `formatToParts`) agar tidak tergantung locale browser.

## 4f. CI Guard Tanggal/Waktu (Wajib)

1. Setiap PR wajib lolos workflow `Date Format Guard`.
2. Guard script berada di `scripts/ci/check-date-format.sh`.
3. Script ini memblokir pattern non-standar pada layer UI/PDF (contoh: `diffForHumans()`, format `d M Y`, render locale-dependent datetime).
4. Jalankan lokal sebelum push:
   - `bash scripts/ci/check-date-format.sh`

## 4g. Standar Performa Shared Layer (Wajib)

1. Area yang berjalan di hampir semua request (`View::composer`, middleware module/permission, helper global, layout master) tidak boleh melakukan query berulang tanpa cache atau memoization.
2. Gunakan `App\Support\SchemaInspector` untuk pengecekan schema berulang pada hot path.
3. Gunakan cache shared yang sudah tersedia:
   - `ModuleService` untuk module enabled map/list,
   - `App\Support\Currency` untuk metadata currency,
   - `CompanySettingsCache` untuk company branding/settings.
4. Setiap cache shared wajib punya invalidation jelas pada mutation flow:
   - module toggle -> `ModuleService::flushCache()`,
   - currency mutation -> `App\Support\Currency::flushCache()`,
   - company settings update -> `CompanySettingsCache::flush()`.
5. Dashboard atau halaman agregat berat wajib memakai cache aggregate singkat, async widgets, atau progressive reveal sesuai `docs/technical/PERFORMANCE_OPTIMIZATION_STANDARD.md`.
6. Hindari side-effect DB write pada service yang dipanggil dari layout/sidebar/middleware tanpa guard cache yang eksplisit.

## 4h. Standar Multi-language / I18N (Wajib)

1. Semua perubahan UI dianggap wajib support multi-language secara default, tanpa perlu instruksi ulang.
2. Dilarang menambah text user-facing hardcoded di Blade/JS inline/controller response message.
3. Semua label, button, title, subtitle, modal text, helper text, option text, empty/error state wajib menggunakan `ui_phrase(...)` atau key i18n yang setara.
4. Setiap penambahan phrase baru wajib di-sync minimal ke:
   - `lang/en/ui_core.php`
   - `lang/zh_Hant/ui_core.php`
   - `lang/zh_Hans/ui_core.php`
5. Pull request/perubahan tidak boleh dianggap selesai jika masih ada text user-facing yang belum bisa diterjemahkan.
6. Untuk review perubahan UI, i18n compliance menjadi checklist wajib bersama responsive, permission, dan performa.
7. Setiap update WAJIB melakukan audit menyeluruh terhadap semua text/paragraf/kalimat user-facing pada scope perubahan:
   - Blade template,
   - string di JavaScript inline/module,
   - message controller/validation/flash,
   - label tabel/form/modal/empty-state/helper text.
8. Audit i18n wajib memastikan tidak ada hardcoded text baru yang lolos; semua kalimat harus terhubung ke translation key/`ui_phrase(...)`.
9. Perubahan dianggap belum selesai jika audit i18n belum dilakukan dan belum dinyatakan lulus pada laporan update.

## 4i. Standar Notifikasi CRUD (Wajib)

1. Setiap aksi `create`, `update`, `delete`, `activate/deactivate`, dan mutasi status wajib menampilkan notifikasi hasil ke user.
2. Controller wajib mengirim flash message standar:
   - sukses: `->with('success', ...)`
   - gagal/ditolak: `->with('error', ...)`
3. Pesan notifikasi wajib jelas, action-oriented, dan konsisten dengan outcome (contoh: `Booking updated successfully.`).
4. Semua halaman list/detail/form modul wajib merender flash message `success/error` (atau menggunakan shared partial global yang setara).
5. Untuk alur AJAX/modal, wajib tampilkan feedback visual setara (toast/alert inline) dengan level `success/error`.
6. Untuk UI multi-language, pesan notifikasi user-facing wajib menggunakan phrase i18n (`ui_phrase(...)` atau key translation setara), bukan hardcoded.

## 4j. Standar Persistensi Filter Index (Wajib)

1. Untuk halaman index/list modul, pilihan filter user (contoh: `q`, `status`, `destination`, `per_page`) wajib dipertahankan saat user kembali dari halaman lain (show/edit/create) atau saat refresh.
2. Persistensi filter harus menggunakan state server-side yang konsisten (disarankan `session`) per modul/per halaman.
3. Tombol `Reset/Clear Filter` wajib:
   - menghapus seluruh state filter tersimpan modul terkait,
   - mengembalikan daftar ke kondisi default awal (tanpa filter tersimpan),
   - mengembalikan `per_page` ke default sistem modul.
4. Implementasi reset tidak boleh bergantung pada manipulasi UI saja; reset harus memicu clear state di backend.
5. Setelah reset berhasil, state berikutnya harus dianggap fresh/default sampai user memilih filter lagi.

## 4k. Standar Trigger & Minimum Karakter Filter Text (Wajib)

1. Semua input filter bertipe text/search wajib memiliki minimum 3 karakter sebelum filter dianggap valid.
2. Untuk input filter text, begitu panjang input mencapai minimal 3 karakter, filter harus langsung terpicu otomatis (live trigger).
3. Trigger tambahan seperti `Enter`, `Tab`, `blur`, atau submit eksplisit tetap harus didukung sebagai fallback UX, tetapi tidak boleh menurunkan aturan live trigger pada minimum 3 karakter.
4. Jika karakter input text < 3 (dan tidak kosong), backend wajib menganggap pencarian tidak valid dan tidak menampilkan hasil match.
5. Aturan ini berlaku lintas modul untuk semua halaman index/list yang memakai filter text.
6. Saat user menginstruksikan "sesuaikan aturan filter", implementasi default harus mengikuti standar 4j + 4k tanpa perlu redefinisi ulang.

## 4m. Standar Utama Filter Index (Wajib)

1. Baseline utama struktur halaman index project adalah implementasi `Customers / Agents` (`resources/views/modules/customers/index.blade.php`).
2. Semua halaman index/list modul WAJIB mengikuti urutan visual baseline tersebut:
   - KPI/Summary Cards di bagian atas jika relevan,
   - satu filter card utama (compact) tepat di bawah KPI,
   - hasil data/list di bawah filter card,
   - tidak boleh memiliki sidebar kanan/kiri khusus halaman index modul,
   - seluruh konten index harus menggunakan layout full-width pada area utama,
   - filter card wajib selalu tampil pada mobile, tablet, dan desktop,
   - pada desktop, filter input utama harus diusahakan satu baris horizontal selama jumlah field masih wajar,
   - hasil data wajib memakai pola desktop table + mobile card list,
   - tanpa card bersarang di area filter,
   - action `Reset` sejajar tinggi dengan input form,
   - style tombol `Reset` menggunakan `secondary` dan radius setara input (`app-input`).
3. Untuk interaksi data, WAJIB menggunakan pola AJAX filter existing (`data-service-filter-*`) agar filtering dan pagination tidak melakukan full-page reload.
4. Input filter bersifat fleksibel per modul:
   - field filter boleh berbeda sesuai kebutuhan bisnis modul,
   - namun layout, ritme visual, dan perilaku interaksi wajib konsisten mengikuti baseline.
5. Dilarang menambahkan elemen dekoratif yang tidak esensial pada filter card (judul/deskripsi/tab tambahan) jika fungsi yang sama sudah tercover oleh input filter utama.
6. Semua implementasi/penyesuaian filter index baru harus mengacu ke standar ini sebagai patokan default, kecuali ada keputusan UX khusus yang terdokumentasi.

## 4l. Standar Booking Module (Wajib)

1. `Cancellation Policy` dan `Cancellation Fee Rules` wajib dipisahkan:
   - policy text untuk referensi manusia,
   - rules terstruktur untuk prefill/perhitungan operasional.
2. Untuk service item hotel (`HotelRoom`), cancellation fee policy wajib mengikuti level `Hotel` (bukan per room).
3. Nama service item pada UI Booking wajib menyertakan konteks provider:
   - `service name | vendor/provider`,
   - khusus hotel: `service name | hotel name`.
4. Input nominal booking/cancellation fee di UI mengikuti currency snapshot quotation yang terhubung; persistensi DB wajib canonical IDR menggunakan exchange rate snapshot quotation.
5. Query fallback policy dan kalkulasi data turunan berat wajib diprecompute di controller/service; dilarang query database di loop Blade booking.
6. Booking item historical snapshot (booking log/voucher/booking item) tidak boleh berubah retroaktif hanya karena master provider contact berubah.
7. Group hotel booking pada halaman edit booking wajib menggunakan kombinasi `hotel_id + hotel_room_id` yang sama. Hotel sama dengan room berbeda harus selalu menjadi aksi/modal booking terpisah; jangan mengelompokkan hanya berdasarkan `hotels_id`.

## 5. Aturan Dokumentasi Wajib

1. Setiap perubahan code wajib dicatat di `VOYEX_CRM_SYSTEM_ROADMAP.md` bagian `CHANGELOG (LATEST)`.
2. Setiap perubahan code wajib mengupdate minimal satu dokumen `.md` yang relevan.
3. Perubahan lintas modul/arsitektur wajib mengupdate `PROJECT_KNOWLEDGE_BASE.md`.

## 6. QA Minimum Setelah Perubahan

1. Cek visual/layout pada halaman yang disentuh.
2. Cek aksi utama (create/edit/list/show) pada flow terkait.
3. Cek empty/error state yang relevan.
4. Pastikan tidak ada error JS console untuk halaman interaktif.
5. Catat ringkas hasil QA pada laporan pekerjaan.
6. Wajib uji minimal 3 viewport setelah perubahan UI:
   - mobile (<= 640px),
   - tablet (641px - 1279px),
   - desktop (>= 1280px).

## 7. Referensi Ringkas

- Sistem menyeluruh: `PROJECT_KNOWLEDGE_BASE.md`
- Roadmap + changelog: `VOYEX_CRM_SYSTEM_ROADMAP.md`
- Peta dokumentasi: `docs/README.md`
- Layout: `docs/core/LAYOUT_GUIDE.md`
- Performa: `docs/technical/PERFORMANCE_OPTIMIZATION_STANDARD.md`
- Itinerary detail teknis: `docs/technical/ITINERARY_CREATE_EDIT_FLOW.md`, `docs/technical/ITINERARY_DETAIL_MAP_ARCHITECTURE.md`
- UAT quotation approval: `docs/technical/QUOTATION_APPROVAL_UAT_MATRIX.md`
- UAT quotation validation: `docs/technical/QUOTATION_VALIDATION_UAT_MATRIX.md`
- Ringkasan fix teknis: `docs/technical/TECHNICAL_FIX_NOTES.md`


## 4e. Currency Input & Display Runtime (2026-12-17)

1. Global money-input formatting must resolve precision from the cached \`currencies\` metadata map keyed by currency code.
2. Inputs with explicit \`data-money-currency\` must preserve that currency and must not inherit the session currency.
3. \`x-money-input\` supports explicit \`currency\`, \`badge\`, \`precision\`, and \`locale\`; quotation-linked inputs must use quotation snapshot values.
4. Fixed monetary values follow currency precision. Percentage values use \`%\` and percentage precision and must never be converted as currency.
5. IDR uses Indonesian grouping separators and whole-unit precision; normalization must preserve grouped thousands (for example, \`1.234\` means \`1234\`, not \`1\`).
6. IDR transaction context hides exchange-rate rows; foreign-currency transactions display the quotation's saved rate only.
7. Every currency formatting change must be covered by tests and documented in this file, the relevant technical standards, and Obsidian project knowledge.
