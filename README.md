# Jalan Yuk! 📍

[![Version](https://img.shields.io/badge/version-2.5.1-2563eb.svg)](CHANGELOG.md)
[![Ecosystem](https://img.shields.io/badge/Kelautan.ID-Portal%20Maritim%20Indonesia-0ea5e9.svg)](https://kelautan.id)

Aplikasi web responsif dan PWA-ready untuk penanda lokasi, kurasi tempat wisata/kuliner/servis, manajemen tautan Google Maps, serta embed review media sosial (TikTok, Instagram, YouTube) berbasis **PHP & MySQL** (dengan SQLite fallback).

🌐 **Live Production:** [https://jalanyuk.kelautan.id](https://jalanyuk.kelautan.id)  
📜 **Catatan Pembaruan:** Lihat [CHANGELOG.md](CHANGELOG.md)

---

## 🌟 Fitur Utama

1. **Manajemen Lokasi, Koordinat & Peta Interaktif:**
   - **Input Link Maps & Tombol Paste:** Mendukung URL Google Maps standar maupun shortlink (`maps.app.goo.gl`, `goo.gl/maps`) lengkap dengan tombol *Paste* cepat.
   - **Auto-Extract Koordinat, Rating & Nama Tempat:** Deteksi otomatis *Latitude*, *Longitude*, rating Google Maps, serta isi otomatis **Nama Tempat** dari tautan Google Maps via backend PHP.
   - **Peta Jelajah (`/map`):** Peta interaktif gabungan berbasis **Leaflet.js** yang otomatis mendeteksi lokasi pengguna, menampilkan titik terdekat sesuai area *zoom/pan*, dilengkapi tombol **Dekat Saya** / **Semua**, filter kategori & status, serta daftar sidebar yang responsif di desktop maupun mobile.

2. **Pengayaan Konten & Galeri Media:**
   - **Smart Embed & Auto-Thumbnail Sosmed:** Embed video TikTok, Instagram, dan YouTube sekaligus mengambil thumbnail otomatis dari tautan media sosial.
   - **Galeri Foto Carousel & Video:** Upload multi-foto (maks. 500 KB/foto dengan kompresi otomatis di browser, keterangan foto opsional, & kredit pengunggah) yang tampil dalam **Carousel** & **Lightbox** interaktif (mendukung tombol Prev/Next, *swipe* mobile, panah keyboard `←`/`→`, serta fitur **Laporkan Foto** ke Moderator), plus maksimal 2 video (maks. 20 MB/video).
   - **AI Deskripsi Otomatis (OpenAI-Compatible / 9router):** Tombol **✨ Bantu Isi dengan AI** di halaman Tambah & Edit Lokasi untuk menyusun draf deskripsi tempat secara otomatis dari Nama Tempat, Kategori, dan Rating Google Maps.
   - **Banner Hero Tempat Pilihan:** Carousel tempat unggulan di Beranda yang dapat dikelola dari Dashboard dengan dropdown bertingkat (**Kategori &rarr; Tempat Terpublikasi**).
   - **Edit Lokasi Bebas Reload:** Penghapusan media/link sosmed berjalan via AJAX sehingga teks ulasan yang belum disimpan tidak hilang.

3. **Status 3-Lapis Multi-User, Komunitas & Jelajah:**
   - **Status Operasional Global & Pilihan Editor:** Penanda kondisi tempat (*Aktif/Buka*, *Tutup Sementara*, *Tutup Permanen*, *Perlu Verifikasi Tutup*), lencana **Pilihan Editor**, serta fitur **Laporkan Tempat Tutup**.
   - **Status Personal per Pengguna:** Setiap pengguna dapat menandai **Wishlist**, **Sudah Dikunjungi**, **Favorit**, dan **Rekomendasikan** secara independen tanpa saling menimpa.
   - **Ulasan Pin, Threaded Reply, `@mention` & Feeds (`/feeds`):** Skor bintang 1–5, tombol Love AJAX, **Pin Komentar** penting (oleh Kurator/Moderator/Admin), **balasan komentar berantai**, **`@mention`** pengguna, serta halaman **Feeds Notifikasi** untuk ulasan, reply, mention, dan Love.
   - **Profil Publik Kurator (`/u/{username}`) & Koleksi Saya (`/my-locations`):** Foto profil, bio, tautan media sosial, statistik kurasi, serta tab **Tempat Kurasi**, **Wishlist**, **Sudah Dikunjungi**, dan **Favorit** (termasuk tempat yang ditandai dari kurator lain).
   - **Jelajah Responsif:** Filter kombinasi (*Pilihan Editor*, *Paling Direkomendasikan*, *Daftar Saya*), paginasi 9 tempat/halaman, *auto-load* saat scroll, dan tombol melayang **Back to Top**.
   - **Bagikan & Blog Embed:** Tombol salin link, share ke media sosial, serta cuplikan embed HTML untuk Blogspot/WordPress.

4. **Dashboard Admin, Moderator & RBAC:**
   - **Dashboard Terpadu (`/dashboard`):** Statistik lokasi, kategori, kurator teraktif, pengaturan logo, email SMTP, & AI Endpoint/Model/API Key (`/dashboard/settings`), manajemen banner, serta halaman publik dinamis (`/about`, `/contact`, `/faq`, dan *Cookie Notice*) yang mendukung **Markdown ringan** aman XSS.
   - **Mobile Hamburger Navigation Drawer:** Drawer navigasi lengkap ramah ponsel untuk seluruh menu Admin & Moderator.
   - **Filter, Checklist, Aksi Massal & Paginasi Tabel:** Seluruh tabel admin mendukung seleksi massal (Hapus Massal, Ubah Role, ACC/Pending/Tolak), ubah status cepat per baris, filter status/kategori/role, dan paginasi 10 item/halaman.
   - **Keamanan & Log Sistem (`/admin/logs`):** *Remember Me*, pemulihan lupa password via email, *smart return-URL redirect* saat login, dan log aktivitas sistem.

5. **PWA-Ready & Technical SEO:**
   - Manifest PWA (`manifest.webmanifest`), ikon aplikasi, dan Service Worker (`sw.js`).
   - `robots.txt`, `sitemap.xml`, `<link rel="canonical">`, Open Graph, Twitter Card, serta JSON-LD (`WebApplication` dan `FAQPage`).

---

## 🚀 Cara Menjalankan Aplikasi

### 1. Prasyarat
- PHP 8.1+ (dengan ekstensi `pdo`, `pdo_mysql` atau `pdo_sqlite`, `curl`, `gd`).
- Node.js & npm (opsional, untuk build ulang Tailwind CSS via `npm run build:css`).

### 2. Konfigurasi Database (`.env`)
```env
APP_NAME="Jalan Yuk!"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Pilihan DB_CONNECTION: mysql atau sqlite
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jalan_yuk
DB_USERNAME=root
DB_PASSWORD=

# SQLite fallback (otomatis aktif jika MySQL belum aktif/dikonfigurasi)
SQLITE_PATH=database/jalan_yuk.sqlite
AUTO_FALLBACK_SQLITE=true
```

### 3. Inisialisasi Database
```bash
php database/init.php
```

### 4. Menjalankan Server Lokal
```bash
php -S 127.0.0.1:8000 -t public
```
Buka browser di **`http://localhost:8000`**.

---

## 👥 Akun Default & Kredensial Awal

> **Password default untuk semua akun awal:** `password123`  
> *(Segera ubah password/email akun Admin setelah deployment pertama melalui menu **Kelola Pengguna**).*

| Role | Username | Email | Hak Akses Utama |
|---|---|---|---|
| **Admin** | `admin` | `admin@jalanyuk.test` | Akses penuh sistem, Kelola Pengguna, Master Kategori, Log, Pengaturan |
| **Moderator** | `moderator` | `mod@jalanyuk.test` | Antrean Kurasi (ACC/Tolak), Edit Konten & Header Lokasi, Atur Banner |
| **Contributor** | `contributor` | `user@jalanyuk.test` | Tambah Lokasi Baru, Kelola Tempat Sendiri, Profil & Ulasan |

---

## 📁 Struktur Direktori

```
jalan-yuk/
├── CHANGELOG.md              # Catatan riwayat pembaruan versi
├── README.md                 # Dokumentasi proyek
├── database/                 # Skema SQL, seeder, dan init.php
├── public/
│   ├── index.php             # Front controller
│   ├── robots.txt            # Aturan crawler mesin pencari
│   ├── sitemap.xml           # Peta situs XML publik
│   ├── manifest.webmanifest  # PWA manifest
│   ├── sw.js                 # PWA service worker
│   ├── assets/               # CSS terkompilasi, JS, Leaflet, dan ikon/OG image
│   └── uploads/              # Direktori upload foto, video, avatar, dan logo
└── src/
    ├── App.php               # Routing & kernel aplikasi
    ├── Config/               # AppInfo & Database
    ├── Controllers/          # Home, Location, Map, Category, Profile, Feed, Dashboard, Admin, Moderator, Page, Auth, Api
    ├── Helpers/              # Auth, AiHelper, MapsHelper, MediaHelper, MarkdownHelper, MentionHelper, Mailer
    ├── Models/               # User, Category, Location, UserLocationStatus, LocationReview, Notification, LocationMedia, MediaReport, FeaturedBanner, SiteSetting, ActivityLog, dll.
    └── Views/                # Layout (header/navbar/footer) & tampilan antarmuka
```

---

**Kelautan.ID**  
© 2026 **Kelautan.ID - Portal Maritim Indonesia**
