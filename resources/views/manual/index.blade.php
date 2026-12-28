@extends('layouts.master')

@section('content')
@php
    $manualLocale = request('lang', app()->getLocale()) === 'id' ? 'id' : 'en';
@endphp

<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">CRM BALI KAMI</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                {{ $manualLocale === 'id' ? 'Panduan Pengguna' : 'User Manual' }}
            </h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                {{ $manualLocale === 'id' ? 'Panduan operasional untuk mengelola reservasi, booking, layanan, dan keuangan.' : 'An operational guide to managing reservations, bookings, services, and finance.' }}
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <a href="{{ route('user-manual', ['lang' => 'en']) }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold {{ $manualLocale === 'en' ? 'bg-indigo-600 text-white' : 'border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700' }}">
                English
            </a>
            <a href="{{ route('user-manual', ['lang' => 'id']) }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold {{ $manualLocale === 'id' ? 'bg-indigo-600 text-white' : 'border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700' }}">
                Bahasa Indonesia
            </a>
        </div>
    </div>

    @if ($manualLocale === 'id')
        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. Mengenal CRM BALI KAMI</h2>
                <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">CRM BALI KAMI digunakan untuk mengelola proses penjualan dan operasional reservasi Bali Kami Tour dari inquiry hingga booking, layanan vendor, voucher, invoice, pembayaran, dan penyelesaian booking. Menu yang terlihat bergantung pada role, permission, serta module yang diaktifkan untuk akun Anda.</p>
                <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-300"><strong>Dashboard:</strong> halaman awal untuk melihat ringkasan sesuai akses pengguna. Gunakan sidebar di sebelah kiri untuk berpindah modul. Jika sidebar diciutkan, klik ikon untuk menampilkan kembali label menu.</p>
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. Alur Kerja Utama</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Catat kebutuhan pelanggan pada <strong>Inquiries</strong>.</li>
                    <li>Jika diperlukan, siapkan itinerary yang sesuai. Itinerary bersifat opsional; quotation dapat dibuat langsung dari inquiry.</li>
                    <li>Buat <strong>Quotation</strong>, periksa harga dan detail layanan, lalu jalankan proses validasi/persetujuan yang tersedia.</li>
                    <li>Setelah disetujui dan siap diproses, ubah quotation menjadi <strong>Booking</strong>.</li>
                    <li>Kelola pemesanan layanan, voucher, dan operasional melalui Booking.</li>
                    <li>Kelola invoice dan pembayaran melalui modul Finance sesuai permission.</li>
                    <li>Selesaikan reconciliation dan settlement sebelum booking ditutup.</li>
                </ol>
            </section>
        </div>

        <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. Panduan per Modul</h2>
            <div class="mt-4 space-y-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Customers — Agents & Guests</h3>
                    <p>Gunakan Agents untuk mengelola data pelanggan/agen. Data Guests digunakan untuk mencatat peserta perjalanan yang terkait dengan quotation. Lengkapi nama, data identitas, dan informasi kontak yang tersedia. Unggah dokumen identitas hanya jika diperlukan dan sesuai prosedur perusahaan.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Inquiries</h3>
                    <p>Buat inquiry berdasarkan permintaan agen atau pelanggan. Isi kontak, tanggal kedatangan/tanggal layanan, jumlah peserta, durasi, destinasi, serta kebutuhan khusus. Perbarui status dan tindak lanjut. Periksa tanggal perjalanan sebelum membuat quotation; tanggal layanan yang sudah lewat tidak dapat diproses sebagai quotation aktif.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Itineraries</h3>
                    <p>Itinerary digunakan bila pelanggan membutuhkan susunan perjalanan per hari. Tambahkan service items seperti hotel, transport, aktivitas, island transfer, makanan/minuman, atau atraksi. Itinerary tidak wajib untuk membuat quotation. Jika tersedia itinerary yang sudah sesuai dengan permintaan dan durasi inquiry, itinerary tersebut dapat digunakan; jangan gunakan itinerary yang tidak sesuai. Pastikan hari layanan, kuantitas, detail, dan harga benar.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Quotations</h3>
                    <p>Buat quotation dari inquiry. Pilih itinerary hanya jika ada itinerary yang sesuai; pemilihan itinerary bersifat opsional. Isi Order Number sesuai referensi order yang ditetapkan. Service Date adalah tanggal kedatangan customer. Isi Validity Date sesuai tanggal quotation mulai berlaku yang ditetapkan saat quotation dibuat. Periksa Pax, durasi, layanan, kuantitas, harga katalog/kontrak, mata uang, exchange rate, dan total. Untuk menambahkan layanan tanpa itinerary, gunakan <strong>Add Service</strong> untuk memilih layanan katalog; gunakan bagian <strong>Additional Service → Add Item</strong> hanya untuk item tambahan manual yang memang diperlukan. Form tidak dapat disimpan tanpa item quotation. Simpan sebagai draft untuk pemeriksaan; jangan mengirim quotation sebelum data dan harga diverifikasi serta proses validasi/approval diselesaikan. Quotation yang disetujui dapat dikonversi menjadi booking. Voucher diterbitkan dari Booking untuk layanan yang benar-benar dipesan, bukan dari quotation.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Bookings — Booking Services & Operations</h3>
                    <p>Booking adalah ruang kerja utama setelah quotation dikonversi. Pada halaman Edit Booking, periksa setiap service item, tanggal layanan, kuantitas, status booking dan progress operasional. Gunakan aksi pada baris layanan untuk booking, memperbarui, membatalkan, atau mengelola operasional sesuai akses.</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li><strong>Hotel:</strong> beberapa malam pada hotel yang sama dapat dipesan sebagai satu kelompok sesuai layanan yang ditampilkan. Hotel Confirmation Number wajib diisi saat booking layanan hotel. Nomor konfirmasi hotel disimpan saat proses booking dan digunakan pada voucher.</li>
                        <li><strong>Cancelled service:</strong> layanan yang dibatalkan dapat dibooking kembali jika memenuhi aturan sistem. Periksa kembali vendor, tanggal, dan detail layanan setelah rebooking.</li>
                        <li><strong>Voucher:</strong> generate voucher hanya untuk service item yang sudah benar-benar dibooking. Jika voucher sebelumnya Cancelled, gunakan Generate Replacement Voucher. Voucher lama tetap menjadi riwayat; jangan mengirim voucher yang sudah dibatalkan.</li>
                        <li><strong>Perubahan layanan:</strong> pembatalan, penambahan, atau penggantian layanan langsung diterapkan pada booking dan dicatat sebagai Booking Adjustment. Jangan menghapus riwayat transaksi.</li>
                        <li><strong>Dampak invoice dan pembayaran:</strong> sebelum invoice final diterbitkan, perubahan langsung memperbarui Proforma. Setelah invoice diterbitkan, invoice asal dan pembayaran tetap tersimpan; dampak finansial dicatat pada draft invoice adjustment atau credit note yang diproses melalui alur invoice. Refund dicatat sebagai payment bertipe refund, lalu dikonfirmasi oleh Finance. Selesaikan invoice adjustment dan payment/refund pending sebelum settlement final.</li>
                    </ul>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Invoices & Payments</h3>
                    <p>Gunakan modul Invoices untuk melihat dan mengelola invoice berdasarkan akses Anda. Ikuti proses penerbitan, pembatalan/void, dan pencatatan pembayaran sesuai status yang tersedia. Pembayaran perlu dikonfirmasi atau ditolak oleh pengguna yang memiliki permission terkait. Pastikan referensi dan bukti pembayaran benar sebelum memprosesnya.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Reconciliation, Adjustments & Settlement</h3>
                    <p>Gunakan reconciliation untuk mencocokkan item booking dengan realisasi layanan dan biaya. Booking Adjustment mencatat perubahan booking yang diterapkan langsung serta dampak finansialnya. Settlement digunakan untuk meninjau kewajiban penyelesaian vendor/booking. Periksa nilai dan bukti pendukung sebelum menandai settled atau menutup booking.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Product & Reservation / Administration</h3>
                    <p>Menu Airports, Destinations, Vendors/Providers, Hotels, Transports, Activities, F&B, Island Transfers, dan Tourist Attractions digunakan untuk mengelola master data layanan. Company Settings, Currencies, Modules, Roles & Permissions, Access Matrix, dan User Manager hanya tersedia bagi pengguna dengan akses administrasi yang sesuai. Ubah master data dan konfigurasi secara hati-hati karena dapat memengaruhi transaksi berikutnya.</p>
                </div>
            </div>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. Bahasa, Mata Uang & Profil</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Gunakan pemilih bahasa pada header untuk mengganti bahasa aplikasi jika tersedia.</li>
                    <li>Pemilih mata uang digunakan untuk mengatur tampilan mata uang sesuai opsi yang aktif.</li>
                    <li>Buka menu profil untuk memperbarui informasi akun dan preferensi yang diizinkan.</li>
                    <li>Gunakan Logout setelah selesai menggunakan aplikasi, terutama pada perangkat bersama.</li>
                </ul>
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">5. Praktik Kerja yang Disarankan</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Periksa kembali tanggal, nama guest, jumlah peserta, dan detail layanan sebelum menyimpan.</li>
                    <li>Jangan mengubah status transaksi hanya untuk melewati proses kerja yang diwajibkan.</li>
                    <li>Pastikan layanan berhasil dibooking dan detail konfirmasinya tersimpan sebelum digunakan untuk operasional.</li>
                    <li>Gunakan voucher dengan status aktif/terbaru saja. Simpan voucher lama sebagai referensi histori.</li>
                    <li>Catat issue, perubahan, dan alasan pembatalan secara singkat tetapi jelas.</li>
                    <li>Jika menu atau aksi tidak terlihat, kemungkinan role, permission, atau module akun Anda tidak mengizinkannya. Hubungi administrator.</li>
                </ul>
            </section>
        </div>

        <section class="rounded-xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900/60 dark:bg-amber-950/20">
            <h2 class="font-bold text-amber-900 dark:text-amber-200">6. Bantuan & Penanganan Kendala</h2>
            <p class="mt-2 text-sm leading-6 text-amber-900/90 dark:text-amber-100/90">Jika menemukan kendala, catat halaman/modul, nomor transaksi, langkah yang dilakukan, pesan error lengkap, serta waktu kejadian. Jangan membagikan password, token, atau dokumen pribadi melalui laporan. Sampaikan informasi tersebut kepada administrator atau tim support internal.</p>
        </section>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">1. About CRM BALI KAMI</h2>
                <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">CRM BALI KAMI supports Bali Kami Tour's sales and reservation operations, from inquiry and quotation through booking, vendor services, vouchers, invoices, payments, and booking close-out. The menus available to you depend on your role, permissions, and enabled modules.</p>
                <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-300"><strong>Dashboard:</strong> your landing page provides a role-appropriate overview. Use the left sidebar to navigate modules. If the sidebar is collapsed, select the expand control to show menu labels.</p>
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">2. Main Workflow</h2>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Record the customer or agent request in <strong>Inquiries</strong>.</li>
                    <li>Prepare a suitable itinerary when needed. An itinerary is optional; a quotation can be created directly from an inquiry.</li>
                    <li>Create a <strong>Quotation</strong>, review pricing and service details, then complete the available validation and approval steps.</li>
                    <li>Once approved and ready to proceed, convert the quotation into a <strong>Booking</strong>.</li>
                    <li>Manage service bookings, vouchers, and operations from the Booking workspace.</li>
                    <li>Manage invoices and payments through the Finance modules according to your permissions.</li>
                    <li>Complete reconciliation and settlement before closing the booking.</li>
                </ol>
            </section>
        </div>

        <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">3. Module Guide</h2>
            <div class="mt-4 space-y-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Customers — Agents & Guests</h3>
                    <p>Use Agents to maintain customer/agent records. Guests stores traveler information associated with quotations. Complete the available name, identity, and contact fields. Upload identity documents only when required and in accordance with company procedures.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Inquiries</h3>
                    <p>Create an inquiry from an agent or customer request. Enter contact details, travel dates, group size, duration, destinations, and special requirements. Keep the status and follow-up information current so the team can track progress.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Itineraries</h3>
                    <p>Arrange travel days and add the required service items, such as hotels, transport, activities, island transfers, food and beverage, or attractions. Check service day, quantity, description, and pricing before using the itinerary in a quotation.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Quotations</h3>
                    <p>Create a quotation from an inquiry. Select an itinerary only when a suitable one exists; itinerary selection is optional. Enter the Order Number using the assigned order reference. Service Date is the customer's arrival date. Set Validity Date to the date from which the quotation is made effective, as determined when creating it. Review pax, duration, services, quantities, catalog/contract prices, currency, exchange rate, and totals. To add services without an itinerary, use <strong>Add Service</strong> to select catalog services; use <strong>Additional Service → Add Item</strong> only for genuinely required manual additional items. The form cannot be saved without at least one quotation item. Save as a draft for review; do not send until service details and prices are verified and the required validation/approval is complete. An approved quotation can be converted into a booking. Vouchers are issued from Booking for services that are actually booked, not from the quotation.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Bookings — Booking Services & Operations</h3>
                    <p>Booking is the main workspace after a quotation is converted. In Edit Booking, review each service item, service date, quantity, booking status and operational progress. Use row actions to book, update, cancel, or manage operations according to your access.</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li><strong>Hotels:</strong> multiple nights can be booked together only when both the hotel and room are identical. Different rooms at the same hotel must be booked separately and use separate Hotel Confirmation Numbers. Each confirmation number is saved on the corresponding room booking and used on its vouchers.</li>
                        <li><strong>Cancelled services:</strong> a cancelled service can be booked again when it meets the system rules. Recheck the vendor, dates, and service details after rebooking.</li>
                        <li><strong>Vouchers:</strong> generate a voucher only for a service item that has actually been booked. If its previous voucher is Cancelled, use Generate Replacement Voucher. The previous voucher remains in history; do not send a cancelled voucher.</li>
                        <li><strong>Service changes:</strong> cancellations, additions, and replacements are applied to the booking immediately and recorded as Booking Adjustments. Keep the transaction history intact.</li>
                        <li><strong>Invoice and payment impact:</strong> before a final invoice is issued, changes update the Proforma immediately. After issue, the original invoice and payments remain in history; financial impact is recorded in a draft adjustment invoice or credit note and follows the invoice workflow. Record refunds as refund payments for Finance to confirm. Resolve adjustment invoices and pending payments/refunds before final settlement.</li>
                    </ul>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Invoices & Payments</h3>
                    <p>Use Invoices to view and manage invoices according to your access. Follow the available issue, void/cancellation, and payment-recording workflows. Payments must be confirmed or rejected by users with the relevant permission. Verify references and payment evidence before processing.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Reconciliation, Adjustments & Settlement</h3>
                    <p>Use reconciliation to match booking items with delivered services and actual costs. Booking Adjustments record booking changes applied immediately and their financial impact. Settlement is used to review booking/vendor settlement obligations. Check amounts and supporting evidence before marking items as settled or closing a booking.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Product & Reservation / Administration</h3>
                    <p>Airports, Destinations, Vendors/Providers, Hotels, Transports, Activities, F&B, Island Transfers, and Tourist Attractions maintain service master data. Company Settings, Currencies, Modules, Roles & Permissions, Access Matrix, and User Manager are available only to users with the appropriate administrative access. Make configuration and master-data changes carefully because they may affect future transactions.</p>
                </div>
            </div>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. Language, Currency & Profile</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Use the language selector in the header to change the application language when available.</li>
                    <li>Use the currency selector to change the displayed currency from the active options.</li>
                    <li>Open your profile to update account information and preferences available to your account.</li>
                    <li>Log out when you finish, especially when using a shared device.</li>
                </ul>
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">5. Recommended Working Practices</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Double-check dates, guest names, group size, and service details before saving.</li>
                    <li>Do not change transaction statuses merely to bypass required workflow steps.</li>
                    <li>Ensure each service is booked and its confirmation details are saved before treating it as confirmed.</li>
                    <li>Use only the latest active voucher. Keep older vouchers as historical records.</li>
                    <li>Record issues, changes, and cancellation reasons clearly and concisely.</li>
                    <li>If a menu or action is unavailable, your role, permissions, or enabled modules may not allow it. Contact an administrator.</li>
                </ul>
            </section>
        </div>

        <section class="rounded-xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900/60 dark:bg-amber-950/20">
            <h2 class="font-bold text-amber-900 dark:text-amber-200">6. Help & Troubleshooting</h2>
            <p class="mt-2 text-sm leading-6 text-amber-900/90 dark:text-amber-100/90">When reporting a problem, include the page/module, transaction reference, steps performed, the complete error message, and the time it occurred. Never share passwords, tokens, or private identity documents in a support report. Send the information to your administrator or internal support team.</p>
        </section>
    @endif

    <p class="pb-4 text-center text-xs text-gray-500 dark:text-gray-400">
        CRM BALI KAMI · {{ $manualLocale === 'id' ? 'Panduan ini mengikuti alur aplikasi yang tersedia. Hak akses dapat berbeda untuk setiap pengguna.' : 'This guide follows the available application workflows. Access may differ by user.' }}
    </p>
</div>
@endsection
