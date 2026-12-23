# Layout Guide

Last Updated: 2026-12-23

## 2026-12-23 — Unified KPI Standard

- Semua dashboard, index modul, detail summary, dan partial administrator memakai `<x-ui.kpi-grid>` dan `<x-ui.metric-card>`.
- Mobile (`< 768px`): dua kolom. Tablet dan desktop (`>= 768px`): empat kolom. Tidak ada breakpoint satu kolom khusus KPI.
- Kontrak lengkap ada di [docs/standards/kpi-standard.md](../standards/kpi-standard.md).
- Class/grid KPI lama (`.dashboard-kpi-grid`, `.module-kpi-grid`, `.director-kpi-card`, `.reservation-dashboard-kpi-grid`, `.sa-kpi`) tidak boleh dipakai untuk implementasi baru atau dipertahankan sebagai override halaman.
- Data KPI, kalkulasi, permission, route, progressive reveal, dan workflow tidak berubah.

## KPI Mobile Correction (Superseded)

- Catatan KPI 2026-12-22 sebelumnya (mobile-only, satu kolom di bawah 360px, dan aturan khusus Reservation/Director) resmi digantikan oleh Unified KPI Standard di atas.

Panduan ini khusus untuk standar layout halaman agar konsisten lintas modul.
Detail domain/business rule ada di `PROJECT_KNOWLEDGE_BASE.md`.

## 1. Header dan Breadcrumb

Master layout otomatis menampilkan:
- `page_title`
- `page_subtitle`
- breadcrumbs
- `page_actions`

Contoh:

```blade
@extends('layouts.master')

@section('page_title', 'Customers')
@section('page_subtitle', 'Manage customer data')
@section('page_actions')
    <a href="{{ route('customers.create') }}" class="btn-primary-sm">Add Customer</a>
@endsection
```

Jika header tidak diperlukan:

```blade
@section('page_header_hidden', '1')
```

### 1a. Header Action Button Standard (Required)

Semua tombol action pada `@section('page_actions')` wajib mengikuti aturan ini:

1. Gunakan class tombol standar global (`btn-primary`, `btn-secondary`, `btn-ghost`, `btn-outline`) dan hindari style inline/custom visual per halaman.
2. Wajib menampilkan icon yang relevan di setiap tombol action header.
3. Struktur tombol disarankan konsisten:

```blade
<a href="..." class="btn-primary">
    <i class="fa-solid fa-plus" aria-hidden="true"></i>
    <span>{{ ui_phrase('Add') }}</span>
</a>
```

4. Icon hanya dekoratif:
   - `aria-hidden="true"` pada elemen icon.
   - label teks action tetap wajib ada (jangan icon-only).
5. Visibility action wajib mengikuti permission + status workflow (jangan tampilkan action yang pasti gagal).
6. Urutan prioritas visual:
   - primary action paling penting (`btn-primary`),
   - action pendukung (`btn-secondary`),
   - navigasi balik (`btn-ghost`).

### 1b. Confirmation Interaction Standard (Required)

Untuk seluruh halaman module:

1. Aksi yang memerlukan konfirmasi tidak boleh memakai browser-native `confirm()`.
2. Wajib menggunakan modal konfirmasi dengan style konsisten lintas modul.
3. Gunakan komponen standar `x-ui.confirm-action` agar:
   - perilaku konfirmasi seragam,
   - copywriting konfirmasi konsisten,
   - aksesibilitas dan visual dark/light mode terjaga.
4. Setiap modal konfirmasi wajib menampilkan informasi relevan:
   - ringkasan dampak (`impactItems`),
   - notifikasi proses/hasil (`noticeMessage`).
5. Semua teks konfirmasi wajib multi-language:
   - simpan di `lang/{locale}/confirm.php`,
   - panggil dengan `__('confirm.*')`.

## 2. Grid Baseline

Gunakan baseline berikut untuk halaman non-dashboard:

- Index: `4 / 8` (filter kiri, list kanan)
- Create/Edit/Detail: `8 / 4` (main kiri, sidebar kanan)
- Gap antar-card/container card: `gap-3` (`0.75rem`) sebagai rhythm global.

Class acuan di `resources/css/app.css`:
- `.module-grid-3-9`
- `.module-grid-4-8`
- `.module-grid-8-4`
- `.module-grid-main`
- `.module-grid-side`
- `.app-card-stack`
- `.app-card-row`

## 2a. Global Card Rhythm Standard

Semua halaman mengikuti rhythm card global:

- token utama: `--app-card-gap: 0.75rem`;
- class Tailwind equivalent: `gap-3`;
- berlaku untuk grid, flex row, stack, dashboard KPI, responsive card list, dan sidebar card group;
- wrapper lama yang masih memakai `gap-4`, `gap-5`, `gap-6`, atau `space-y-6` akan dinormalisasi oleh CSS global selama wrapper tersebut berisi card (`app-card`, `sa-card`, atau `module-card`).

Untuk halaman baru, gunakan salah satu pola berikut:

```blade
<div class="app-card-stack">
    <section class="app-card p-4">...</section>
    <section class="app-card p-4">...</section>
</div>
```

```blade
<div class="app-card-row">
    <section class="app-card p-4">...</section>
    <section class="app-card p-4">...</section>
</div>
```

Jika butuh grid kolom responsive, tetap gunakan `gap-3` secara eksplisit:

```blade
<div class="grid gap-3 lg:grid-cols-3">
    <section class="app-card p-4">...</section>
    <section class="app-card p-4">...</section>
</div>
```

### 2b. Structured Card Regions & Action Visibility (Required)

Use the shared application theme (`app-card`) and semantic regions for workflow/action cards:

```blade
<section class="app-card overflow-hidden">
    <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Section title</h3>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Short context.</p>
    </header>

    <div class="space-y-3 p-4">
        {{-- Read-only information and workflow content --}}
    </div>

    <footer class="flex flex-wrap gap-2 border-t border-gray-200 p-4 dark:border-gray-700">
        {{-- Only actions currently available to this user --}}
    </footer>
</section>
```

Rules:
- Use `header` for title/context, body for information/forms, and `footer` for primary/secondary actions. Do not duplicate the same information in multiple cards or workspaces.
- Keep light/dark theme classes on borders, surfaces, and text; use global button classes instead of page-specific button styling.
- Render an action only when both authorization and workflow prerequisites pass. Hide unavailable actions; do not show disabled buttons or empty action panels.
- Keep server-side authorization and workflow validation even when the UI hides an action. UI visibility is not a security boundary.
- Read-only actions (detail, PDF preview, invoice view) may remain available after a record reaches a terminal state when the viewer has the corresponding access permission.

## 3. Template Index (Filter + Results)

```blade
@section('content')
    <div class="space-y-6 module-page">
        <div class="module-grid-3-9">
            <aside class="module-grid-side app-card p-4">
                {{-- filter --}}
            </aside>

            <section class="module-grid-main space-y-4">
                {{-- stats --}}
                {{-- table / cards / pagination --}}
            </section>
        </div>
    </div>
@endsection
```

## 4. Template Create/Edit/Detail

```blade
@section('content')
    <div class="space-y-6 module-page">
        <div class="module-grid-8-4">
            <section class="module-grid-main">
                {{-- main form/detail --}}
            </section>

            <aside class="module-grid-side space-y-6">
                {{-- context / audit / map --}}
            </aside>
        </div>
    </div>
@endsection
```

## 5. Breakpoint Behavior

- `module-grid-8-4`: stack di mobile/tablet, split di `xl`.
- `module-grid-3-9` / `module-grid-4-8`: dipakai untuk pola index/list.
- Dashboard boleh punya layout sendiri.
- Semua halaman dirender di wrapper global `.app-page-shell` (master layout) agar tetap nyaman di desktop lebar tanpa membuat baris konten terlalu panjang.

## 5a. Responsive Content Standard (Required)

Untuk semua halaman module (existing maupun baru):

1. Mobile-first:
   - konten utama harus terbaca jelas di layar kecil tanpa zoom.
2. Tablet-friendly:
   - layout tidak boleh hanya mengandalkan table horizontal panjang.
3. Data-list adaptation:
   - desktop: table (`app-table`) diperbolehkan sebagai primary view.
   - mobile/tablet: sediakan mode card/list responsive jika table menjadi tidak usable.
4. Action parity:
   - semua action penting harus tersedia pada semua breakpoint (mobile/tablet/desktop).
5. State sync:
   - jika menggunakan AJAX per-row/per-item, status/progress harus sinkron pada semua variant layout.

## 5b. Reusable Responsive Classes (Global)

Gunakan class global ini agar implementasi responsive konsisten:

- Wrapper:
  - `.responsive-data-shell`
- Mobile/Tablet variant:
  - `.responsive-data-mobile`
  - `.responsive-group-card`
  - `.responsive-group-header`
  - `.responsive-item-card`
- Desktop variant:
  - `.responsive-data-desktop`
- Shared page blocks:
  - `.app-kpi-grid`
  - `.module-action-row`

Contoh pola wajib (table desktop + card mobile/tablet):

```blade
<div class="responsive-data-shell">
    <div class="responsive-data-mobile">
        {{-- grouped cards for mobile/tablet --}}
    </div>

    <div class="responsive-data-desktop overflow-x-auto">
        <table class="app-table w-full">
            {{-- desktop table --}}
        </table>
    </div>
</div>
```

Aturan breakpoint:
- mobile/tablet memakai card/list (`responsive-data-mobile`),
- desktop `xl` ke atas memakai table (`responsive-data-desktop`).

## 5c. Device Target Matrix (Required)

Gunakan baseline ini untuk semua modul:

- Small phone (`<= 480px`):
  - tidak boleh ada horizontal scroll pada body,
  - semua aksi utama tetap terlihat dan bisa ditekan.
- Mobile (`481px - 767px`):
  - gunakan satu kolom untuk form utama,
  - data list wajib pakai card/list variant.
- Tablet (`768px - 1279px`):
  - grid boleh mulai split, tapi tetap prioritaskan keterbacaan,
  - tabel besar tetap punya fallback card/list.
- Desktop (`1280px - 1919px`):
  - layout split penuh (index/detail) aktif,
  - tabel desktop menjadi primary view.
- Wide Desktop (`>= 1920px`):
  - konten tetap dibatasi wrapper (`.app-page-shell`) agar line-length dan scanning tetap nyaman.

## 5d. Responsive QA Minimum (Per Page)

Checklist cepat sebelum merge:

1. Tidak ada horizontal scroll di viewport.
2. Tombol action utama tersedia di mobile, tablet, desktop.
3. Filter/form tetap bisa dioperasikan satu tangan di mobile.
4. Tabel besar punya fallback card/list pada mobile/tablet.
5. Spacing, ukuran font, dan hierarchy tetap konsisten dengan class global (`app-*`, `module-*`, `responsive-*`).
6. Page header harus memiliki jarak aman dari sticky top navigation pada mobile. Baseline global: `main.app-content` memakai `pt-6` (`1.5rem`) sebelum page header dirender.

## 5e. Responsive Viewport Safety Baseline (2026-12-22)

Global responsive safety rules are implemented in `resources/css/app.css`. These are presentation-only guardrails and must not alter business workflows, route contracts, permissions, validation, or AJAX payloads.

- Every grid/flex child and page/card wrapper must be allowed to shrink with `min-width: 0`.
- Long labels, references, URLs, and user-provided values must wrap instead of forcing the viewport wider.
- Images, media, and form controls must remain within their parent width.
- Tables may scroll inside their own responsive container; they must not create page-level horizontal overflow.
- Desktop/tablet card grids must reduce column count as viewport width decreases; KPI grids are the deliberate exception: two columns on mobile and four columns on tablet/desktop. General service-card grids use a single column on phone layouts.
- Header actions must wrap and remain reachable. Do not hide primary actions to solve width constraints.
- Dialog content must fit within the viewport while retaining its existing modal behavior.
- Keep the established data presentation rule: card/list on mobile and tablet, table on desktop (`xl` and above).

Device QA remains required at 360px, 390px, 480px, 768px, 1024px, 1280px, and 1440px. Verify horizontal overflow, clipped text, action reachability, modal boundaries, form usability, and responsive table/card parity. CSS hardening alone does not certify every module; page-specific exceptions must be fixed in their existing Blade/component structure and documented.

## 6. Map Standard Section

Modul dengan field Google Maps URL wajib pakai partial:
- `resources/views/components/map-standard-section.blade.php`

Urutan field standar:
1. Location on Map
2. Map URL
3. Latitude/Longitude
4. Address
5. City/Province
6. Country
7. Destination

Field non-standar (misal timezone/hidden khusus) diletakkan di luar partial.

## 7. Anti-Drift Rule

Agar layout tidak drift antar modul:
1. jangan buat class grid custom per halaman jika sudah ada utility global,
2. pakai komponen style global (`app-card`, `app-table`, `app-input`, `btn-*`),
3. untuk field nominal gunakan standar `x-money-input` dengan badge currency kiri (left affix),
4. untuk jarak antar-card gunakan baseline global `--app-card-gap: 0.75rem` (`gap-3`), bukan variasi lokal seperti `gap-5`, `gap-6`, atau `space-y-6` untuk wrapper card baru,
5. update dokumen ini jika baseline layout global berubah.

## 8. Async Dashboard Pattern (Recommended)

Untuk dashboard dengan banyak KPI/query:

1. Render shell halaman terlebih dulu (header, layout grid, card container, skeleton).
2. Load setiap section via endpoint widget terpisah (AJAX paralel), contoh:
   - `/administrator-dashboard/widgets/system-management`
   - `/administrator-dashboard/widgets/operational-overview`
   - `/administrator-dashboard/widgets/master-data-catalog`
3. Setiap widget mengembalikan JSON:
   - `ok` (boolean)
   - `section` (string)
   - `html` (rendered partial)
4. Frontend mengganti skeleton section secara independen begitu respons siap
   (jangan menunggu seluruh widget selesai).
5. Tambahkan cache singkat per-user/per-section (TTL 30-120 detik) untuk menurunkan latency query berat.

Standar penamaan partial dashboard:
- `resources/views/<module>/dashboard/partials/<section>.blade.php`
- skeleton shared partial: `_skeleton.blade.php`

## 9. Spinner Standard (Form-Only Overlay)

Mulai rollout performa 2026-04-21, overlay `page-spinner` memakai kebijakan global berikut:

1. Navigasi halaman/link tidak boleh memunculkan overlay spinner.
2. Spinner overlay hanya dipakai saat submit form.
3. Untuk form async/non-blocking, wajib set:
   - `data-page-spinner="off"`
4. Halaman async/background-load tetap wajib:
   - `data-background-load-page="1"`
   - skeleton lokal per-section sebagai indikator loading utama.
5. Jangan mengandalkan overlay spinner global untuk halaman list/index/dashboard modern.

## 10. Progressive Blur Transition Standard

Untuk meningkatkan persepsi performa saat klik link/navigation:

1. Klik link internal harus langsung mengganti konten ke shell tujuan (instant shell), lalu lanjut navigasi normal ke URL target.
2. Shell instant wajib menampilkan placeholder data per baris (contoh: `Name: Loading...`) dengan state blur.
3. Konten utama wajib dibungkus marker:
   - `data-page-progressive-content`
4. Saat pending, konten ditampilkan blur + slightly dim (`filter + opacity`), tanpa blocking interaksi global.
5. Saat halaman target siap (`window.load` atau fallback timeout), state dihapus dan konten kembali tajam.
6. Implementasi ini berlaku global di layout, bukan per-modul, agar konsisten lintas proyek.

## 11. Progressive Data Reveal Standard

Untuk halaman async (dashboard/index berat), gunakan aturan ini:

1. Data tidak dimunculkan serentak penuh, tetapi bertahap (queue/batch kecil).
2. Blok data yang sudah siap harus langsung tampil.
3. Blok data yang belum siap tetap blur per-item (bukan blur seluruh UI).
4. Gunakan marker `data-progressive-item` pada item data yang di-reveal.
5. Reveal dilakukan berurutan (stagger) agar user melihat progres loading nyata.
