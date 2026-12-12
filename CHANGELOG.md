# Changelog — Jalan Yuk!

Seluruh catatan pembaruan resmi aplikasi **Jalan Yuk!** (`https://jalanyuk.kelautan.id`), bagian dari ekosistem **Kelautan.ID - Portal Maritim Indonesia**.

---

## [2.5.1] — 2026-12-12

### Ditambahkan & Diubah
- **Urutan Tempat Terbaru:**
  - Beranda (`/`) kini menampilkan judul **"Daftar Tempat Terbaru Jalan Yuk!"** dan mengurutkan daftar tempat berdasarkan lokasi yang paling terakhir ditambahkan.
  - Tab **Tempat Kurasi** di halaman profil publik (`/u/{username}`) juga diurutkan dari tempat terbaru yang ditambahkan oleh kurator tersebut.
- **Galeri Foto Carousel & Lightbox Interaktif:**
  - Mengubah grid galeri foto pada halaman detail lokasi menjadi **Carousel** dengan tombol *Previous/Next* dan strip *thumbnail*.
  - Mendukung navigasi **swipe kiri/kanan** pada perangkat mobile serta tombol panah **keyboard (`←` / `→`)** baik di Carousel maupun di Lightbox (`#photo-lightbox`).
- **Keterangan Foto & Kredit Pengunggah:**
  - Menambahkan kolom opsional **Keterangan Foto (`caption`)** saat mengunggah foto baru maupun mengedit foto galeri yang sudah ada (`location_media.caption`), serta mencatat kredit pengunggah (`location_media.uploaded_by`).
- **Moderasi & Laporan Foto (`media_reports`):**
  - Pengguna login dapat melaporkan foto galeri (hak cipta, tidak relevan, atau konten tidak pantas) via `POST /locations/media/{id}/report`.
  - Moderator & Admin dapat meninjau antrean laporan di `/moderator/queue#laporan-foto` dengan aksi **Hapus Foto** atau **Abaikan Laporan** (`POST /moderator/media-reports/{id}/resolve`).
  - Menambahkan migrasi `004_gallery_captions_and_reports.sql` dan auto-upgrade skema pada `Database::getConnection()`.

---

## [2.5.0] — 2026-12-09

### Ditambahkan
- **Pin Komentar / Ulasan Penting:** Kurator pemilik lokasi, Moderator, dan Admin dapat menyematkan ulasan penting ke urutan paling atas (`is_pinned` pada `location_reviews` via `POST /locations/reviews/{id}/pin`).
- **Threaded Comments / Reply Berantai:** Pengguna dapat saling membalas ulasan maupun membalas balasan lain secara bertingkat (tabel `location_review_replies` via `POST /locations/reviews/{id}/reply`).
- **Mention `@username`:** Menyebut `@username` dalam ulasan atau balasan otomatis berubah menjadi tautan ke profil `/u/{username}` dan memicu notifikasi ke pengguna terkait (`MentionHelper`).
- **Halaman Feeds & Notifikasi (`/feeds`):**
  - Menampung notifikasi **Ulasan & Rating (⭐)**, **Balasan Komentar (💬)**, **Mention (📣)**, dan **Love (❤️)** pada tabel `notifications`.
  - Dilengkapi ikon lonceng **🔔** beserta badge jumlah notifikasi belum dibaca di navbar dan tombol **Tandai Semua Dibaca**.

---

## [2.4.1] — 2026-12-09

### Ditambahkan & Dirapikan
- **Antrean & Menu Verifikasi Laporan Tutup (`needs_verification`):**
  - Menambahkan menu **🚩 Verifikasi Tutup** di sidebar, mobile drawer, dan header Dashboard, serta seksi khusus **Verifikasi Laporan Tempat Tutup** di `/moderator/queue#verifikasi-tutup` dengan tombol 1-klik (`Aktif/Buka`, `Tutup Sementara`, `Tutup Permanen`) via `POST /moderator/{id}/operational`.
- **Tab Koleksi di Profil Pengguna (`/u/{username}`) & Tempat Saya (`/my-locations`):**
  - Pengguna kini dapat melihat daftar lokasi yang ditandai sebagai **📌 Wishlist**, **✅ Sudah Dikunjungi**, dan **⭐ Favorit** (termasuk tempat yang ditambahkan oleh kurator lain) lengkap dengan kredit kurator aslinya.
- **Perapihan Header & Penamaan Peta Jelajah:**
  - Menggabungkan menu **Dashboard** Admin ke dalam dropdown **Admin ▾**, memusatkan akses **Dashboard Panel** Moderator ke dalam dropdown profil, dan mengubah label **Peta Master** menjadi **Peta Jelajah** di header, footer, dan mobile drawer.

---

## [2.4.0] — 2026-12-09

### Diubah & Ditambahkan (Arsitektur 3-Lapis Status Tempat Multi-User)
- **Pemisahan 3 Lapis Status Lokasi:**
  - **Status Operasional Global (`operational_status`):** `active`, `temporarily_closed`, `permanently_closed`, dan `needs_verification` pada tabel `locations`. Kontributor dapat melaporkan tempat tutup (`POST /locations/{id}/report-closed`), dan Moderator dapat menyaring lokasi `needs_verification` di `/moderator/queue`.
  - **Lencana Pilihan Editor (`is_editor_pick`):** Admin & Moderator dapat menandai lokasi unggulan sebagai **Pilihan Editor** pada halaman Edit Lokasi (`/locations/{id}/edit`).
  - **Status Personal & Rekomendasi per Pengguna (`user_location_statuses`):** Memindahkan `visit_status` global ke tabel relasi per `(user_id, location_id)` agar status tiap pengguna (**Wishlist**, **Sudah Dikunjungi**, **Favorit**, dan **Rekomendasikan**) tidak saling menimpa (`POST /locations/{id}/status`).
- **Filter Kombinasi Jelajah & Peta Master:**
  - Beranda (`/`) dan Peta Master (`/map`) kini mendukung filter Kategori, Pilihan Editor, Paling Direkomendasikan, Status Operasional (default menyembunyikan `permanently_closed` kecuali dicentang), serta filter Daftar Saya (**Wishlist Saya**, **Sudah Dikunjungi**, **Favorit Saya**, **Direkomendasikan**) bagi pengguna yang login.
- **Migrasi Database Non-Destruktif (`002_refactor_location_status.sql`):**
  - Menambahkan skrip migrasi MySQL dan mekanisme auto-upgrade pada `Database::getConnection()` (MySQL & SQLite) agar data `visit_status` lama otomatis terpindah ke `user_location_statuses` tanpa kehilangan data.

---

## [2.3.3] — 2026-12-08

### Ditambahkan
- **AI Deskripsi Otomatis (OpenAI-Compatible / 9router):**
  - Menambahkan tombol **✨ Bantu Isi dengan AI** pada kolom **Deskripsi / Ulasan** di halaman Tambah & Edit Lokasi (`POST /api/generate-description` via `AiHelper`) untuk menyusun draf deskripsi bahasa Indonesia berdasarkan Nama Tempat, Kategori, Rating Google Maps, dan Catatan Personal.
  - Menambahkan pengaturan **Endpoint API URL**, **Nama Model AI**, dan **API Key** di **Pengaturan Sistem Admin** (`/dashboard/settings`) serta dukungan fallback `.env` agar kredensial AI tersimpan aman di server dan tidak pernah di-hardcode di repository.

---

## [2.3.2] — 2026-12-07

### Ditambahkan & Diperbaiki
- **Peta Master Berbasis Lokasi Pengguna & Area Pandang:**
  - Mendeteksi lokasi pengguna (`Geolocation`), memfokuskan peta ke posisi pengguna dengan penanda jarak (`m` / `km`), dan menyaring titik lokasi secara otomatis sesuai area pandang peta saat *zoom out* atau digeser (`moveend`), lengkap dengan tombol **Dekat Saya** dan **Semua**.
  - Memperbaiki tata letak `.map-page-sidebar` dan `.map-spots-sidebar-list` di CSS agar daftar lokasi pada **Peta Master** dapat di-scroll dengan mulus pada perangkat mobile.
- **Perapihan Tabel Kurasi Lokasi:** Memindahkan dropdown ubah status kurasi langsung ke kolom **Status Kurasi** dengan warna status, serta menyusun tombol **Lihat** dan **Koreksi/Edit** di kolom **Aksi** sejajar satu baris agar tidak bertumpuk.
- **Dukungan Markdown Ringan di Halaman Landing:** Menambahkan `MarkdownHelper` (aman XSS) pada halaman `/about`, `/contact`, dan `/faq` untuk mendukung format tebal, miring, link, gambar, subjudul, dan daftar poin, disertai panduan sintaks di `/dashboard/pages`.

---

## [2.3.1] — 2026-12-05

### Ditambahkan & Diperbaiki
- **Isi Otomatis Nama Tempat dari Google Maps:** Saat menempel/mengekstrak link Google Maps, kolom **Nama Tempat** otomatis terisi dari URL/embed Google Maps apabila masih kosong.
- **Filter & Ubah Status Cepat Tabel Admin:**
  - Tabel **Kurasi Lokasi** kini dilengkapi filter berdasarkan **Status Kurasi** (`Pending`, `Published`, `Rejected`) dan **Kategori**, tombol ubah status cepat per baris, serta opsi aksi massal **`Kembalikan ke Pending`**.
  - Tabel **Kelola Pengguna** dilengkapi filter berdasarkan **Role** (`Admin`, `Moderator`, `Contributor`).
- **Hapus Media AJAX di Edit Lokasi:** Penghapusan foto, video, atau link sosmed kini berjalan secara AJAX tanpa me-reload halaman sehingga ketikan **Deskripsi/Ulasan** dan **Catatan Personal** yang belum disimpan tetap aman.
- **Dropdown Bertingkat Banner Hero:** Pengaturan **Banner Hero Tempat Terpilih** (`/dashboard/banners`) kini menggunakan dropdown bertingkat **Pilih Kategori &rarr; Pilih Tempat Terpublikasi** agar tetap ringkas meskipun jumlah tempat sudah banyak.

---

## [2.3.0] — 2026-12-05

### Ditambahkan
- **Technical SEO & Metadata Lengkap:**
  - Menambahkan `public/robots.txt` dan `public/sitemap.xml` untuk pengindeksan mesin pencari.
  - Menambahkan `<link rel="canonical">`, Open Graph (`og:*`), Twitter Card (`summary_large_image`), serta gambar `public/assets/icons/og-jalanyuk.jpg` di `header.php`.
  - Menambahkan `<title>` (≤ 60 karakter) dan `<meta name="description">` (≤ 155 karakter) unik di seluruh halaman publik, plus JSON-LD `WebApplication` pada halaman utama.
- **Paginasi Jelajah, Infinite Scroll & Back-to-Top:**
  - Halaman Jelajah (`/`) kini menampilkan 9 tempat terkurasi per halaman dengan navigasi halaman responsif di web & mobile.
  - Menambahkan *auto-load* saat scroll (`/?partial=1&page=...`) beserta indikator loading dan tombol melayang **Back to Top** (`#btn-back-to-top`).
- **Checklist, Aksi Massal & Paginasi Tabel Admin:**
  - Seluruh tabel di Dashboard & Admin (Master Kategori, Manajemen Pengguna, Log Aktivitas Sistem, Kurasi Lokasi, dan Statistik Kategori) dilengkapi checkbox **Pilih Semua**, penghitung item terpilih, toolbar aksi massal (Hapus Massal, Ubah Role Massal, ACC/Tolak Massal), serta paginasi **10 item/halaman**.
- **Mobile Hamburger Navigation Drawer Dashboard:**
  - Menambahkan drawer navigasi mobile (`<dialog>`) dengan ikon hamburger di navbar dan halaman Dashboard/Admin/Moderator yang mendukung tutup via tombol, backdrop, `Esc`, maupun gestur *swipe*.

---

## [2.2.0] — 2026-12-03

### Ditambahkan
- **Pemilih Gambar Header Lokasi:** Admin dan Moderator dapat memilih gambar sampul utama lokasi dari Thumbnail Sosmed atau foto Galeri (`header_image_url`).
- **Halaman Landing Dinamis & Cookie Notice:**
  - Halaman publik `/about` (Tentang Kami), `/contact` (Kontak Resmi + formulir kirim pesan), dan `/faq` (Bantuan / FAQ lengkap dengan JSON-LD `FAQPage`) yang dapat diedit langsung oleh Admin di `/dashboard/pages`.
  - Banner pemberitahuan cookie (*Cookie Notice*) untuk embed pihak ketiga (Google Maps, TikTok, Instagram, YouTube).

---

## [2.1.0] — 2026-11-30

### Ditambahkan
- **Dashboard Terpadu Admin & Moderator (`/dashboard`):** Ringkasan statistik tempat, kategori, kurator teraktif, pengaturan logo/identitas situs & email SMTP (`/dashboard/settings`), serta tautan log pembaruan GitHub khusus di Dashboard Admin.
- **Banner Hero Tempat Terpilih (`/dashboard/banners`):** Carousel lokasi unggulan yang tampil di bawah banner pencarian utama di Beranda.
- **Galeri Foto & Video:** Upload multi-foto (maks. 500 KB/foto dengan kompresi otomatis di browser) lengkap dengan lightbox, serta maksimal 2 video (maks. 20 MB/video).
- **Tombol Paste Link Google Maps & Smart Login Redirect:** Tombol tempel cepat di kolom link Google Maps dan pengalihan otomatis kembali ke halaman tujuan setelah login (`?redirect=...`).

---

## [2.0.0] — 2026-11-20

### Ditambahkan
- **Ulasan Bintang, Love & Peringkat Kategori (`/categories`):** Skor bintang 1–5, tombol Love AJAX, dan halaman peringkat tempat per kategori.
- **Profil Kurator Publik (`/u/{username}`):** Foto profil, bio, tautan media sosial, statistik kurasi, dan tempat terpopuler.
- **Auto-Fetch Thumbnail Sosmed:** Mengambil thumbnail otomatis dari tautan YouTube, TikTok, dan Instagram.
- **Lupa Password, Ingat Saya & Log Aktivitas Sistem (`/admin/logs`):** Pemulihan password via email, sesi *Remember Me*, pencatatan log aktivitas untuk Super Admin, serta perbaikan Service Worker (`/api/*` tidak di-cache agar Peta Master selalu real-time).

---

## [1.0.0] — 2026-11-10

### Rilis Awal
- Platform kurasi tempat berbasis PHP & MySQL (dengan fallback SQLite), ekstraktor koordinat Google Maps otomatis, Peta Master Leaflet.js, pencarian Full-Text, RBAC (Admin, Moderator, Contributor), dan PWA-ready.

---

**Kelautan.ID** — © 2026 Kelautan.ID - Portal Maritim Indonesia
