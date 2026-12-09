# TUGAS: Implementasi Technical SEO & Metadata untuk "Jalan Yuk!" (https://jalanyuk.kelautan.id)

## Konteks Aplikasi

"Jalan Yuk!" adalah aplikasi manajemen dan penanda lokasi berbasis web yang memungkinkan pengguna menyimpan link Google Maps, menambahkan catatan detail, mengelompokkan lokasi ke dalam kategori khusus (misalnya "Kulineran", "Servis Motor"), serta menyematkan (embed) media sosial (TikTok, Instagram, YouTube).

## ATURAN KEAMANAN WAJIB (JANGAN DILANGGAR)

1. **INSPEKSI DULU, JANGAN LANGSUNG EDIT:** Sebelum mengubah atau membuat file apa pun, pindai struktur direktori proyek terlebih dahulu untuk memahami arsitektur aplikasi (apakah menggunakan template header terpusat seperti `header.php`/layout, atau file HTML/PHP terpisah), sistem routing, dan halaman publik apa saja yang sudah ada.
2. **DILARANG MENGUBAH LOGIKA INTI:** Jangan menyentuh kode backend, koneksi database, autentikasi (login/register/session), API, maupun tata letak/CSS antarmuka utama yang sudah berjalan.
3. **HINDARI BENTROK FILE:** Agent lain sedang/baru saja mengerjakan halaman publik (Landing Page, About, Contact, FAQ, ToS, Privacy Policy). Jangan menimpa isi konten utama (`<body>`) halaman-halaman tersebut. Fokus pengerjaanmu HANYA pada file root SEO (`robots.txt`, `sitemap.xml`) dan bagian `<head>` HTML.
4. **HATI-HATI DENGAN REDIRECT HTTPS:** Cek konfigurasi server atau `.htaccess` yang ada terlebih dahulu. JANGAN menambahkan aturan redirect HTTPS baru jika sudah ditangani di level server/VirtualHost atau `.htaccess`, agar tidak menyebabkan error _too many redirects_ (infinite loop).
5. **LAPORKAN RENCANA SEBELUM EKSEKUSI:** Tampilkan daftar file yang akan dibuat/diubah terlebih dahulu dan tunggu konfirmasi saya sebelum menulis perubahan ke file.

---

## RUANG LINGKUP PEKERJAAN

### BAGIAN A: Fondasi Teknis Mesin Pencari

1. **Buat `robots.txt` di root direktori publik:**
   - Izinkan crawler mengakses halaman publik (`Allow: /`).
   - Blokir (`Disallow:`) seluruh endpoint privat, halaman autentikasi, dashboard pengguna, admin, atau folder sistem/API yang ditemukan saat inspeksi (contoh: `/login`, `/register`, `/dashboard`, `/admin`, `/api/`, `/config/`, dll. — sesuaikan dengan path asli di proyek ini).
   - Sertakan baris `Sitemap: https://jalanyuk.kelautan.id/sitemap.xml`.

2. **Buat `sitemap.xml` di root direktori publik:**
   - Masukkan HANYA URL halaman publik yang benar-benar ada dan bisa diakses tanpa login (misalnya beranda, about, contact, faq, tos, privacy policy).
   - Gunakan format standar Sitemap XML (`<urlset>`, `<loc>`, `<lastmod>`, `<changefreq>`, `<priority>`).

3. **Canonical Tag:**
   - Tambahkan `<link rel="canonical" href="...">` yang dinamis atau sesuai dengan URL asli masing-masing halaman publik pada bagian `<head>`.

### BAGIAN B: Metadata, Open Graph & Structured Data (di dalam `<head>`)

1. **Title & Meta Description:**
   - Pastikan setiap halaman publik memiliki `<title>` (maksimal 60 karakter) dan `<meta name="description">` (maksimal 155 karakter) yang unik, relevan, dan tidak terduplikasi.
   - Jika proyek memakai header terpusat (misal `header.php`), buat variabel dinamis dengan nilai default agar halaman lain tidak rusak jika variabel belum didefinisikan.
   - Contoh default untuk Beranda:
     - Title: `Jalan Yuk! — Simpan Link Google Maps & Wishlist Lokasi`
     - Description: `Kelola link Google Maps, catatan detail, kategori khusus, hingga embed video TikTok, Instagram, dan YouTube dalam satu aplikasi web praktis.`

2. **Favicon:**
   - Cek apakah favicon sudah terpasang dan file gambarnya benar-benar ada. Jika belum ada atau path-nya rusak, laporkan kepada saya aset gambar apa yang perlu disiapkan dan siapkan tag `<link rel="icon">` yang tepat.

3. **Open Graph (OG) & Twitter Card:**
   - Tambahkan `og:type`, `og:url`, `og:title`, `og:description`, `og:site_name` ("Jalan Yuk!"), `og:locale` ("id_ID"), dan `og:image`.
   - Tambahkan `twitter:card` (`summary_large_image`), `twitter:title`, `twitter:description`, dan `twitter:image`.
   - Untuk `og:image`, cek apakah sudah ada gambar banner/poster di folder assets (gunakan URL absolut `https://jalanyuk.kelautan.id/...`). Jika belum ada, buat placeholder path yang jelas dan beri tahu saya nama file serta ukuran idealnya (1200x630 px) untuk saya unggah.

4. **Structured Data (JSON-LD):**
   - Pasang script `<script type="application/ld+json">` pada halaman utama menggunakan skema `WebApplication` dari `https://schema.org` (sertakan `name`, `url`, `description`, `applicationCategory: "TravelApplication"` atau `"UtilitiesApplication"`, `operatingSystem: "All"`, dan `offers` dengan `price: "0"` & `priceCurrency: "IDR"` jika gratis).

---

## OUTPUT YANG DIHARAPKAN

1. **Tahap 1 (Audit):** Ringkasan struktur file yang kamu temukan, daftar URL publik & privat yang terdeteksi, serta rencana file apa saja yang akan dibuat/dimodifikasi. (Berhenti di sini dan tunggu persetujuan saya).
2. **Tahap 2 (Eksekusi):** Setelah saya setujui, terapkan perubahan dengan rapi tanpa merusak kode yang sudah ada.
3. **Tahap 3 (Verifikasi):** Berikan daftar URL yang perlu saya buka di browser untuk memastikan `robots.txt`, `sitemap.xml`, dan tampilan halaman tetap berjalan normal tanpa error.
