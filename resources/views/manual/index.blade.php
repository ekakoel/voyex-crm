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
                    <p>**Cara membuat Inquiry:** buka <strong>Inquiries</strong> lalu pilih <strong>Create</strong>. Pilih/isi customer atau agent, kontak, sumber permintaan bila tersedia, tanggal kedatangan dan kepulangan, jumlah Adult/Child, durasi, destinasi, prioritas, handler/assignee, deadline internal, serta catatan kebutuhan perjalanan. Simpan dan periksa kembali Inquiry Detail. Jika inquiry belum memiliki handler, pengguna Reservation/Manager/Director yang memenuhi permission perlu melakukan <strong>Claim/Assign</strong> terlebih dahulu. Hanya handler yang berwenang yang dapat melanjutkan pembuatan itinerary/quotation. Update detail inquiry tunduk pada permission dan ownership pembuat; setelah quotation terhubung, inquiry terkunci untuk perubahan detail. Catat komunikasi keluar kepada customer melalui <strong>Customer Communication</strong>; hanya pesan/panggilan yang benar-benar dilakukan dihitung sebagai First Response SLA (24 jam). Assignment, internal note, atau membuka halaman tidak dihitung sebagai respons. Quotation Deadline adalah target internal Reservation, berbeda dari SLA 24 jam dan tidak mengubah status transaksi. Periksa tanggal layanan: tanggal yang sudah lewat tidak boleh diproses menjadi quotation aktif.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Itineraries</h3>
                    <p>**Cara membuat Itinerary:** dari Inquiry Detail yang menjadi tanggung jawab Anda, pilih <strong>Create Itinerary</strong>. Itinerary bersifat opsional untuk quotation. Pada <strong>Basic Info</strong>, isi judul, destination, durasi hari/malam, tanggal dan informasi perjalanan. Pada <strong>Day Planner</strong>, susun layanan per hari dan region: hotel/room, transport, activity, tourist attraction, island transfer, serta F&amp;B/meal bila diperlukan. Pilih data katalog yang tersedia; lengkapi waktu, jumlah, pax, dan catatan layanan. Gunakan quick-add hanya jika diizinkan dan pastikan item baru melalui proses validasi yang tersedia. Pada <strong>Review</strong>, periksa urutan hari, item, durasi, dan penanda main experience/highlight sebelum menyimpan. Itinerary yang sudah ada boleh dipilih pada quotation hanya jika tujuan, jumlah hari/malam, dan susunan layanannya cocok dengan inquiry. Jangan memakai itinerary yang tidak sesuai hanya karena tersedia.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Quotations</h3>
                    <p>**Cara membuat Quotation:** buka Inquiry Detail yang aktif dan ditangani oleh Anda, lalu pilih <strong>Generate Quotation</strong>. Pilih itinerary yang sesuai bila ada; kolom itinerary opsional sehingga quotation dapat dibuat langsung dari inquiry. Isi <strong>Order Number</strong> menggunakan referensi order yang ditetapkan (contoh uji: <code>ABC261230</code>). <strong>Service Date</strong> adalah tanggal kedatangan customer. <strong>Validity Date</strong> diisi dengan tanggal berlaku quotation yang ditetapkan saat quotation dibuat; pastikan cakupan tanggal tersebut juga lolos validasi periode harga vendor untuk tanggal layanan. Isi pax Adult/Child, durasi, currency dan exchange rate quotation. Tambahkan layanan katalog lewat <strong>Add Service</strong> (kategori yang tersedia dapat mencakup hotel, transport, activity, island transfer, F&amp;B, dan tourist attraction). Atur tanggal/hari layanan, qty, room/pax, pilihan item, dan harga; periksa contract rate, markup, discount, subtotal, serta final amount. Gunakan <strong>Additional Service → Add Item</strong> hanya untuk kebutuhan tambahan manual yang tidak tersedia sebagai service katalog—jangan menggandakan layanan katalog. Minimal satu quotation item wajib ada agar form dapat disimpan. Simpan draft, kemudian lakukan validasi item/harga dan approval sesuai workflow sebelum quotation dikirim. Jangan mengirim draft yang belum diverifikasi. Quotation yang sudah melewati Service Date tidak boleh dikirim, disetujui, direvisi, atau dikonversi menjadi booking baru. Quotation yang disetujui menggunakan aksi <strong>Generate Booking</strong>; voucher dibuat dari Booking untuk layanan yang benar-benar dibooking, bukan dari quotation.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Bookings — Booking Services & Operations</h3>
                    <p>Booking dibuat dari quotation yang sudah disetujui melalui aksi <strong>Generate Booking</strong>. Nomor booking menjadi referensi transaksi berikutnya. Halaman Booking Detail terutama untuk melihat informasi; tindakan operasional dilakukan dari <strong>Edit Booking</strong> sesuai permission. Periksa tanggal, pax, vendor, room, qty, rate, dan seluruh service item sebelum menjalankan aksi. Booking Services &amp; Operations menampilkan layanan berdasarkan hari dan mendukung aksi booking/update/cancel sesuai status dan akses. Layanan hotel hanya dapat dikelompokkan jika hotel dan room sama; setiap room booking memerlukan Hotel Confirmation Number. Additional Services &amp; Charges merupakan biaya tambahan non-operasional, bukan vendor booking: tidak menghasilkan voucher atau dispatch. Perubahan layanan dicatat pada Booking Adjustment; jangan menghapus histori transaksi. Booking yang ditutup tidak dapat diedit.</p>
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
                    <p><strong>Invoice:</strong> periksa Proforma setelah booking dan layanan/biaya terkait tersinkron. Proforma adalah pratinjau tagihan; Final Invoice diterbitkan melalui aksi yang tersedia dan tunduk pada eligibility serta permission. Jangan membuat invoice duplikat untuk booking yang sama. Setelah invoice diterbitkan, jangan mengubah histori invoice asal; koreksi mengikuti alur adjustment invoice/credit note yang tersedia. <strong>Payment:</strong> pencatatan pembayaran dilakukan dari invoice melalui <strong>Record Payment</strong> atau aksi yang tersedia. Isi tanggal, metode, nominal dalam currency invoice/quotation, referensi transaksi, dan bukti bila diminta. Payment yang baru dicatat mengikuti status pending sampai dikonfirmasi/ditolak oleh pengguna berwenang. Periksa nilai dan bukti sebelum konfirmasi. Refund dicatat sebagai payment bertipe refund dan diproses oleh Finance; jangan menghapus pembayaran lama.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Reconciliation, Adjustments & Settlement</h3>
                    <p><strong>Reconciliation</strong> digunakan untuk mencocokkan service item booking dengan layanan yang benar-benar terlaksana, kuantitas, biaya aktual, dan bukti pendukung. Tinjau selisih sebelum menyelesaikan rekonsiliasi. <strong>Booking Adjustment</strong> mencatat penambahan, penggantian, atau pembatalan layanan dan dampak finansialnya. Sebelum Final Invoice, perubahan dapat memperbarui Proforma; setelah invoice terkunci/terbit, gunakan draft adjustment invoice atau credit note sesuai alur. <strong>Settlement</strong> dipakai untuk meninjau kewajiban dan penyelesaian vendor/booking. Pastikan rekonsiliasi, adjustment invoice, payment/refund pending, dan bukti telah diperiksa sebelum settlement final atau booking ditutup.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Product & Reservation / Administration</h3>
                    <p><strong>Master data produk/layanan:</strong> Airports dan Destinations menyediakan referensi lokasi; Vendors/Providers menyimpan rekanan; Hotels beserta room/rates menyimpan akomodasi; Transports menyimpan kendaraan/jenis transportasi; Activities, F&amp;B, Island Transfers, dan Tourist Attractions menyimpan layanan untuk itinerary/quotation. Saat membuat atau mengubah data, lengkapi identitas, lokasi/region, vendor, kapasitas/ketentuan, rate/contract rate, validity atau status aktif jika tersedia. Periksa detail sebelum digunakan pada transaksi. <strong>Administration:</strong> Company Settings mengelola identitas/pengaturan perusahaan; Currencies mengelola metadata currency dan rate master; Modules mengatur ketersediaan modul; Roles &amp; Permissions dan Access Matrix mengatur hak akses; User Manager mengelola akun. Menu administrasi memerlukan permission terkait. Perubahan master data tidak otomatis mengubah snapshot harga quotation yang sudah tersimpan; transaksi lama mengikuti mekanisme revalidation/revision yang berlaku.</p>
                </div>
            </div>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. Bahasa, Mata Uang & Profil</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Gunakan pemilih bahasa pada header untuk mengganti bahasa aplikasi jika tersedia.</li>
                    <li>Mata uang dan exchange rate dipilih pada form quotation dan menjadi snapshot transaksi; tidak ada penggantian mata uang global dari navigasi atas untuk transaksi yang sudah terhubung ke quotation.</li>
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
                    <p><strong>To create an Inquiry:</strong> open <strong>Inquiries</strong> and select <strong>Create</strong>. Select/enter the customer or agent, contact, request source when available, arrival and departure dates, Adult/Child counts, duration, destination, priority, handler/assignee, internal deadline, and trip requirements. Save and review Inquiry Detail. If no handler is assigned, an eligible Reservation/Manager/Director user must claim/assign the inquiry before creating an itinerary or quotation. Only the authorized handler can continue the workflow. Inquiry detail edits require the relevant permission and creator ownership; once a quotation is linked, inquiry details are locked. Log actual outbound messages/calls through <strong>Customer Communication</strong>; only a real customer contact counts toward the 24-hour First Response SLA. Assignment, internal notes, and page views do not count. Quotation Deadline is the internal Reservation target, separate from the 24-hour SLA, and does not change transaction status. Past service dates cannot be processed as active quotations.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Itineraries</h3>
                    <p><strong>To create an Itinerary:</strong> from the Inquiry Detail assigned to you, select <strong>Create Itinerary</strong>. An itinerary is optional for quotation creation. In <strong>Basic Info</strong>, enter its title, destination, days/nights, dates, and trip information. In <strong>Day Planner</strong>, arrange services by day and region: hotel/room, transport, activity, tourist attraction, island transfer, and F&amp;B/meal when needed. Select available catalog records and complete time, quantity, pax, and service notes. Use quick-add only when permitted and ensure new records follow the available validation process. In <strong>Review</strong>, check day order, service items, duration, and main-experience/highlight markers before saving. An existing itinerary may be selected for a quotation only when its destination, duration, and service plan fit the inquiry; do not select an unsuitable itinerary just because it exists.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Quotations</h3>
                    <p>Create a quotation from an inquiry. Select an itinerary only when a suitable one exists; itinerary selection is optional. Enter the Order Number using the assigned order reference. Service Date is the customer's arrival date. Set Validity Date to the date from which the quotation is made effective, as determined when creating it. Review pax, duration, services, quantities, catalog/contract prices, currency, exchange rate, and totals. To add services without an itinerary, use <strong>Add Service</strong> to select catalog services; use <strong>Additional Service → Add Item</strong> only for genuinely required manual additional items. The form cannot be saved without at least one quotation item. Save as a draft for review; do not send until service details and prices are verified and the required validation/approval is complete. An approved quotation can be converted into a booking. Vouchers are issued from Booking for services that are actually booked, not from the quotation.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Bookings — Booking Services & Operations</h3>
                    <p>A Booking is created from an approved quotation using <strong>Generate Booking</strong>. The booking number becomes the reference for subsequent work. Booking Detail is primarily for viewing; operational actions are performed in <strong>Edit Booking</strong> according to permission. Review dates, pax, provider, room, quantity, rates, and all service items before acting. Booking Services &amp; Operations groups services by day and provides booking/update/cancel actions according to item status and access. Hotel services can be grouped only when both hotel and room are identical; each room booking requires a Hotel Confirmation Number. Additional Services &amp; Charges are non-operational extra costs, not vendor bookings: they do not create vouchers or dispatch tasks. Service changes are recorded as Booking Adjustments; preserve transaction history. A closed Booking cannot be edited.</p>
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
                    <p><strong>Invoices:</strong> review the Proforma after booking and related services/charges have synchronized. Proforma is a billing preview; Final Invoice is issued using the available action and remains subject to eligibility and permission. Do not create duplicate invoices for the same booking. After issue, preserve the original invoice history; corrections follow the available adjustment-invoice/credit-note workflow. <strong>Payments:</strong> record a payment from the invoice using <strong>Record Payment</strong> or the available action. Enter date, method, amount in the invoice/quotation currency, transaction reference, and proof when requested. Newly recorded payments remain pending until confirmed/rejected by an authorized user. Verify amount and evidence before confirmation. Record refunds as refund-type payments for Finance to process; do not delete earlier payment records.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Reconciliation, Adjustments & Settlement</h3>
                    <p><strong>Reconciliation</strong> matches Booking service items against services actually delivered, quantities, actual costs, and supporting evidence. Review variances before completing reconciliation. <strong>Booking Adjustments</strong> record added, replaced, or cancelled services and their financial impact. Before Final Invoice, changes may update Proforma; after an invoice is issued/locked, use a draft adjustment invoice or credit note according to the workflow. <strong>Settlement</strong> reviews booking/vendor settlement obligations. Check reconciliation, adjustment invoices, pending payment/refund records, and evidence before final settlement or closing a booking.</p>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Product & Reservation / Administration</h3>
                    <p><strong>Product/service master data:</strong> Airports and Destinations maintain location references; Vendors/Providers maintain partners; Hotels and room/rate records maintain accommodation; Transports maintain vehicles/transport options; Activities, F&amp;B, Island Transfers, and Tourist Attractions maintain services for itineraries/quotations. When creating or editing records, complete identity, location/region, provider, capacity/conditions, rate/contract rate, validity, and active status where available. Review records before using them in transactions. <strong>Administration:</strong> Company Settings manages company identity/settings; Currencies manages currency metadata and master rates; Modules controls module availability; Roles &amp; Permissions and Access Matrix manage access; User Manager manages accounts. These menus require the relevant permissions. Master-data changes do not automatically rewrite saved quotation price snapshots; existing transactions follow the applicable revalidation/revision workflow.</p>
                </div>
            </div>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">4. Language, Currency & Profile</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-gray-600 dark:text-gray-300">
                    <li>Use the language selector in the header to change the application language when available.</li>
                    <li>Quotation currency and exchange rate are selected on the quotation form and become the transaction currency snapshot; there is no general top-navigation currency switch for an existing quotation-linked transaction.</li>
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
