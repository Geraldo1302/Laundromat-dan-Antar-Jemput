<?php

return [
    /*
    | Format nomor HP Indonesia: 08xx / 628xx / +628xx (9-13 digit).
    */
    'phone_regex' => '/^(\+62|62|0)8[1-9][0-9]{6,10}$/',

    /*
    | Nilai bawaan Pengaturan Sistem (MODUL III — dikelola admin di /admin/settings).
    | Nilai yang disimpan di tabel `settings` selalu menimpa nilai bawaan ini.
    | Format: 'kunci' => [label, grup, tipe (text|textarea|number), nilai bawaan, aturan validasi]
    */
    'settings' => [
        'business_name' => ['Nama usaha', 'Profil Outlet', 'text', 'WashGo', ['required', 'string', 'max:100']],
        'business_address' => ['Alamat outlet', 'Profil Outlet', 'textarea', 'Jalan Raya Telang No. 16 Gang 4 Pop Ice, samping Universitas Trunodjoyo Madura, Kec. Kamal, Kabupaten Bangkalan, Jawa Timur 69162', ['required', 'string', 'max:300']],
        'business_phone' => ['No. telepon / WhatsApp', 'Profil Outlet', 'text', '0812-3429-8880', ['required', 'string', 'max:30']],
        'business_hours' => ['Jam buka (teks)', 'Profil Outlet', 'text', '07.00 - 21.00 WIB', ['required', 'string', 'max:60']],
        'business_area' => ['Area layanan', 'Profil Outlet', 'text', 'Telang, Dan Sekitarnya', ['required', 'string', 'max:150']],

        // Titik outlet untuk menghitung jarak antar-jemput (ubah di Pengaturan Sistem sesuai lokasi sebenarnya).
        'outlet_lat' => ['Latitude outlet', 'Lokasi Outlet & Ongkos Kirim', 'text', '-7.1272158', ['required', 'numeric', 'between:-90,90']],
        'outlet_lng' => ['Longitude outlet', 'Lokasi Outlet & Ongkos Kirim', 'text', '112.7207478', ['required', 'numeric', 'between:-180,180']],
        'ship_zone1_fee' => ['Ongkir Zona 1 (0-3 km) Rp', 'Lokasi Outlet & Ongkos Kirim', 'number', '5000', ['required', 'integer', 'between:0,1000000']],
        'ship_zone2_fee' => ['Ongkir Zona 2 (3-7 km) Rp', 'Lokasi Outlet & Ongkos Kirim', 'number', '10000', ['required', 'integer', 'between:0,1000000']],
        'ship_zone3_fee' => ['Ongkir Zona 3 (7-12 km) Rp', 'Lokasi Outlet & Ongkos Kirim', 'number', '15000', ['required', 'integer', 'between:0,1000000']],
        'ship_extra_per_km' => ['Tambahan per 1 km di atas 12 km Rp', 'Lokasi Outlet & Ongkos Kirim', 'number', '2000', ['required', 'integer', 'between:0,1000000']],
        'ship_max_km' => ['Jangkauan maksimal antar-jemput (km)', 'Lokasi Outlet & Ongkos Kirim', 'number', '30', ['required', 'integer', 'between:12,200']],

        'payment_account_holder' => ['Atas nama rekening', 'Pembayaran', 'text', 'WashGo Laundry', ['required', 'string', 'max:80']],
        'payment_bri_number' => ['No. rekening BRI', 'Pembayaran', 'text', '123401000123505', ['required', 'string', 'regex:/^[0-9]{6,20}$/']],
        'payment_bca_number' => ['No. rekening BCA', 'Pembayaran', 'text', '8720456789', ['required', 'string', 'regex:/^[0-9]{6,20}$/']],
        'payment_bni_number' => ['No. rekening BNI', 'Pembayaran', 'text', '0987654321', ['required', 'string', 'regex:/^[0-9]{6,20}$/']],
        'payment_mandiri_number' => ['No. rekening Mandiri', 'Pembayaran', 'text', '1420012345678', ['required', 'string', 'regex:/^[0-9]{6,20}$/']],
        'payment_bsi_number' => ['No. rekening BSI', 'Pembayaran', 'text', '7123456789', ['required', 'string', 'regex:/^[0-9]{6,20}$/']],
        'payment_cimb_number' => ['No. rekening CIMB Niaga', 'Pembayaran', 'text', '800123456789', ['required', 'string', 'regex:/^[0-9]{6,20}$/']],
        'payment_dana_number' => ['No. DANA / QRIS', 'Pembayaran', 'text', '081234298880', ['required', 'string', 'regex:/^[0-9]{8,16}$/']],

        'ops_open_hour' => ['Jam mulai layanan (0-23)', 'Operasional Pesanan', 'number', '7', ['required', 'integer', 'between:0,23']],
        'ops_close_hour' => ['Jam akhir layanan (1-24)', 'Operasional Pesanan', 'number', '21', ['required', 'integer', 'between:1,24', 'gt:ops_open_hour']],
        'ops_min_lead_hours' => ['Pesan minimal berapa jam sebelumnya', 'Operasional Pesanan', 'number', '1', ['required', 'integer', 'between:0,48']],
        'ops_max_days' => ['Jadwal maksimal berapa hari ke depan', 'Operasional Pesanan', 'number', '14', ['required', 'integer', 'between:1,60']],
    ],

    /*
    | Daftar tujuan transfer: kode => [nama, kunci setting nomor rekening/nomor e-wallet].
    */
    'payment_banks' => [
        'bri' => ['BRI', 'payment_bri_number'],
        'bca' => ['BCA', 'payment_bca_number'],
        'bni' => ['BNI', 'payment_bni_number'],
        'mandiri' => ['Mandiri', 'payment_mandiri_number'],
        'bsi' => ['BSI', 'payment_bsi_number'],
        'cimb' => ['CIMB Niaga', 'payment_cimb_number'],
        'dana' => ['DANA', 'payment_dana_number'],
    ],

    /*
    | SOP pendaftaran & kerja kurir WashGo (ditampilkan di halaman daftar kurir dan wajib disetujui).
    */
    'courier_sop' => [
        'requirements' => [
            'Berusia minimal 18 tahun dan berdomisili di area layanan WashGo.',
            'Memiliki KTP yang masih berlaku (NIK 16 digit) dan mengunggah foto KTP serta selfie sambil memegang KTP.',
            'Memiliki SIM C (motor) / SIM A (mobil) yang masih berlaku minimal 30 hari ke depan.',
            'Memiliki kendaraan pribadi yang layak jalan beserta STNK atas nama sendiri/keluarga.',
            'Mencantumkan kontak darurat yang dapat dihubungi.',
        ],
        'procedure' => [
            'Isi formulir dan unggah seluruh dokumen. Akun berstatus Menunggu Verifikasi dan belum bisa login.',
            'Admin memeriksa kelengkapan & keaslian dokumen, lalu menghubungi Anda bila diperlukan.',
            'Jika disetujui, akun diaktifkan dan Anda dapat login ke dashboard kurir. Jika ditolak, alasan penolakan dicatat.',
            'Penugasan jemput/antar hanya diberikan oleh admin; kurir tidak mengambil pesanan sendiri.',
        ],
        'rules' => [
            'Menjaga cucian pelanggan: tidak dibuka, tidak ditukar, tidak hilang, dan tidak dititipkan kepada pihak lain.',
            'Datang tepat waktu sesuai jadwal; hubungi pelanggan/admin bila terlambat.',
            'Berpakaian rapi, bersikap sopan, memakai helm, dan mematuhi peraturan lalu lintas.',
            'Hanya mengerjakan tugas yang ditugaskan admin lewat aplikasi; tidak menerima order di luar sistem.',
            'Mengonfirmasi "sudah dijemput" / "sudah diterima" di aplikasi hanya setelah kejadian benar-benar terjadi.',
            'Untuk COD: menerima uang tunai sesuai tagihan dan menyetorkannya ke outlet pada hari yang sama.',
            'Menjaga kerahasiaan data dan alamat pelanggan; tidak menyalahgunakan untuk keperluan lain.',
            'Bersedia dinonaktifkan apabila terbukti melanggar SOP, data tidak benar, atau dokumen sudah tidak berlaku.',
        ],
    ],
];
