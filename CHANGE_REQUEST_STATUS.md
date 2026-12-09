# Change Request: Revisi Arsitektur Status Tempat (Multi-User Ready)

**Proyek:** Jalan Yuk!  
**Dokumen Acuan:** `PRD.md` (Versi 1.0)  
**Tipe Perubahan:** Refactoring Terbatas (Database, Query Backend, dan UI Status)  
**Arsitektur:** PHP Multi-Page Application (MPA) + MySQL

---

## 1. Aturan Ketat untuk AI Agent (Guardrails)

Sebelum mengubah baris kode apa pun, AI agent **WAJIB** mematuhi aturan berikut:

1. **Verifikasi Skema Aktual Terlebih Dahulu:** Skrip di dokumen ini mengacu pada nama tabel `locations` dan kolom `approval_status` sesuai `PRD.md` awal. Sebelum menulis atau menjalankan migrasi, periksa file SQL/schema aktual di proyek (misalnya apakah tabel bernama `locations` atau `places`, serta format huruf besar/kecil pada `ENUM`) lalu sesuaikan tanpa mematahkan konvensi yang sudah ada.
2. **Jangan Merusak Fitur Eksisting:** Dilarang mengubah arsitektur dasar (tetap PHP MPA konvensional, **bukan** SPA), sistem autentikasi/login, RBAC dasar, ekstraksi koordinat Google Maps, _smart embed_ media sosial, upload/kompresi gambar, maupun layout utama.
3. **Migrasi Data Tanpa Kehilangan Data (Non-Destructive):** Dilarang melakukan `DROP DATABASE` atau `DROP TABLE locations`. Data status kunjungan yang sudah ada harus dipindahkan ke tabel baru terlebih dahulu sebelum kolom lama dihapus.
4. **Eksekusi Bertahap:** Jalankan pengerjaan secara berurutan dari Fase 0 hingga Fase 4. Berhenti setelah Fase 0 (Audit) untuk meminta persetujuan pengguna sebelum mengedit kode.

---

## 2. Ringkasan Perubahan

Sebelumnya, kolom `visit_status` (`Wishlist`, `Visited`, `Favorite`) menempel langsung pada tabel `locations`. Pada skala multi-user, struktur ini menyebabkan konflik karena perubahan status oleh satu pengguna akan menimpa status milik pengguna lain.

Perubahan ini memecah konsep status menjadi **3 lapisan terpisah**:

| Lapisan                              | Lokasi Penyimpanan                  | Cakupan                                  | Nilai / Atribut                                                                                       |
| :----------------------------------- | :---------------------------------- | :--------------------------------------- | :---------------------------------------------------------------------------------------------------- |
| **1. Status Operasional**            | Tabel `locations`                   | Global (semua user)                      | `active`, `temporarily_closed`, `permanently_closed`, `needs_verification`                            |
| **2. Status Moderasi**               | Tabel `locations`                   | Global (alur kurasi)                     | Pertahankan kolom `approval_status` (`Pending`, `Published`, `Rejected`)                              |
| **3. Status Personal & Rekomendasi** | Tabel baru `user_location_statuses` | Personal (per `user_id` & `location_id`) | `visit_status` (`wishlist`, `visited`), `is_favorite` (`0/1`), `is_recommended` (`0/1`), `visited_at` |

**Tambahan Kurasi:**

- Tambahkan kolom `is_editor_pick` (`TINYINT(1) DEFAULT 0`) pada tabel `locations` agar Admin/Moderator dapat memberikan lencana **"Pilihan Editor"**.

---

## 3. Spesifikasi Hak Akses (RBAC)

- **Pengunjung (Belum Login / Guest):**
  - Melihat lokasi berstatus moderasi `Published`.
  - Melihat badge status operasional, badge _Pilihan Editor_, dan total angka rekomendasi komunitas.
  - Tidak dapat menekan tombol _Wishlist_, _Visited_, _Favorite_, atau _Rekomendasikan_ (arahkan ke halaman login).
- **Kontributor (Login):**
  - Dapat mengatur status personal (`wishlist` / `visited`), `is_favorite`, dan `is_recommended` untuk lokasi mana pun yang sudah `Published` (serta lokasi miliknya sendiri).
  - **Aturan Rekomendasi:** Tombol _Rekomendasikan_ hanya aktif jika `visit_status = 'visited'` (atau jika diklik, sistem otomatis menandai lokasi tersebut sebagai `visited`).
  - Dapat mengirim laporan jika tempat sudah tutup (mengubah `operational_status` menjadi `needs_verification` atau mencatat laporan untuk Moderator).
- **Moderator & Admin:**
  - Memiliki seluruh hak akses Kontributor.
  - Dapat mengubah `operational_status` secara langsung (`active`, `temporarily_closed`, `permanently_closed`).
  - Dapat menyalakan/mematikan lencana `is_editor_pick`.
  - Tetap mengelola `approval_status` seperti rencana awal.

---

## 4. Skrip Migrasi Database MySQL

Simpan skrip ini sebagai file migrasi terpisah (misalnya `database/migrations/002_refactor_location_status.sql`) setelah disesuaikan dengan nama tabel aktual di proyek.

```sql
-- ==========================================================
-- MIGRASI 002: Refactor 3 Lapis Status & Rekomendasi Komunitas
-- CATATAN: Lakukan backup database (.sql) sebelum menjalankan ini!
-- ==========================================================

START TRANSACTION;

-- 1. Tambah kolom Status Operasional & Lencana Kurator di tabel locations
ALTER TABLE locations
    ADD COLUMN operational_status ENUM('active', 'temporarily_closed', 'permanently_closed', 'needs_verification')
        NOT NULL DEFAULT 'active' AFTER approval_status,
    ADD COLUMN is_editor_pick TINYINT(1)
        NOT NULL DEFAULT 0 AFTER operational_status;

-- Tambah index untuk optimasi filter pencarian
ALTER TABLE locations
    ADD INDEX idx_operational_status (operational_status),
    ADD INDEX idx_approval_operational (approval_status, operational_status);

-- 2. Buat tabel baru untuk Status Personal & Rekomendasi per User
CREATE TABLE IF NOT EXISTS user_location_statuses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    location_id INT NOT NULL,
    visit_status ENUM('wishlist', 'visited') NULL DEFAULT NULL,
    is_favorite TINYINT(1) NOT NULL DEFAULT 0,
    is_recommended TINYINT(1) NOT NULL DEFAULT 0,
    visited_at DATE NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_location (user_id, location_id),
    INDEX idx_location_recommended (location_id, is_recommended),
    INDEX idx_user_visit_status (user_id, visit_status),
    INDEX idx_user_favorite (user_id, is_favorite),
    CONSTRAINT fk_uls_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_uls_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Migrasi data lama dari locations.visit_status ke user_location_statuses
-- Pemetaan data lama milik pembuat lokasi (locations.user_id):
--   'Wishlist' -> visit_status = 'wishlist'
--   'Visited'  -> visit_status = 'visited'
--   'Favorite' -> visit_status = 'visited', is_favorite = 1, is_recommended = 1
INSERT INTO user_location_statuses (user_id, location_id, visit_status, is_favorite, is_recommended, visited_at)
SELECT
    user_id,
    id AS location_id,
    CASE
        WHEN visit_status = 'Wishlist' THEN 'wishlist'
        WHEN visit_status IN ('Visited', 'Favorite') THEN 'visited'
        ELSE NULL
    END AS visit_status,
    CASE WHEN visit_status = 'Favorite' THEN 1 ELSE 0 END AS is_favorite,
    CASE WHEN visit_status = 'Favorite' THEN 1 ELSE 0 END AS is_recommended,
    CASE WHEN visit_status IN ('Visited', 'Favorite') THEN DATE(created_at) ELSE NULL END AS visited_at
FROM locations
WHERE visit_status IS NOT NULL
ON DUPLICATE KEY UPDATE
    visit_status = VALUES(visit_status),
    is_favorite = VALUES(is_favorite),
    is_recommended = VALUES(is_recommended);

-- 4. Hapus kolom visit_status lama dari tabel locations
-- (Jalankan baris ini setelah memastikan query migrasi di langkah 3 sukses)
ALTER TABLE locations
    DROP COLUMN visit_status;

COMMIT;
```

---

## 5. Spesifikasi Perubahan Backend (PHP & MySQL)

### 5.1. Query Daftar Lokasi, Peta, & Pencarian

- Pertahankan mekanisme _MySQL Full-Text Search_ yang sudah berjalan.
- Gunakan `LEFT JOIN` ke `user_location_statuses` khusus untuk `user_id` yang sedang login agar setiap user melihat status personal miliknya sendiri.
- Hitung total rekomendasi komunitas per lokasi menggunakan agregasi berbasis index `idx_location_recommended`:

```sql
SELECT
    l.*,
    c.name AS category_name,
    uls.visit_status AS my_visit_status,
    COALESCE(uls.is_favorite, 0) AS my_is_favorite,
    COALESCE(uls.is_recommended, 0) AS my_is_recommended,
    COALESCE(rec.total_recommendations, 0) AS recommendation_count
FROM locations l
INNER JOIN categories c ON c.id = l.category_id
LEFT JOIN user_location_statuses uls
    ON uls.location_id = l.id AND uls.user_id = :current_user_id
LEFT JOIN (
    SELECT location_id, COUNT(*) AS total_recommendations
    FROM user_location_statuses
    WHERE is_recommended = 1
    GROUP BY location_id
) rec ON rec.location_id = l.id
WHERE l.approval_status = 'Published'
ORDER BY
    (l.operational_status = 'permanently_closed') ASC,
    l.is_editor_pick DESC,
    recommendation_count DESC,
    l.created_at DESC;
```

### 5.2. Filter Kombinasi

Perbarui parameter filter agar mendukung:

1. **Kategori** (`category_id`).
2. **Status Operasional** (`active`, `temporarily_closed`, `permanently_closed` — default menampilkan yang bukan `permanently_closed`, atau tampilkan semua dengan tempat tutup permanen di urutan terbawah).
3. **Status Personal Saya** (hanya muncul jika user sudah login: _Semua_, _Wishlist Saya_, _Sudah Dikunjungi_, _Favorit Saya_).
4. **Filter Kurasi** (_Hanya Pilihan Editor_ / urutkan berdasarkan _Paling Direkomendasikan_).

### 5.3. Form / Handler Status Personal

- Buat handler PHP (misalnya `actions/update_user_status.php` dengan metode `POST`, validasi session login, dan token CSRF jika proyek menggunakannya).
- Gunakan query `INSERT INTO user_location_statuses (...) VALUES (...) ON DUPLICATE KEY UPDATE ...` agar operasi tetap atomik dan aman dari duplikasi data.
- Saat user mencabut status `visited` (kembali ke `wishlist` atau kosong), otomatis set `is_recommended = 0`.
- Pada form tambah/edit lokasi (`locations`), hapus input `visit_status` global. Untuk Kontributor yang baru menambahkan lokasi, tetap boleh disediakan opsi awal _"Tandai di daftar saya sebagai: Wishlist / Sudah Dikunjungi"_ yang langsung disimpan ke `user_location_statuses` setelah `INSERT INTO locations` berhasil.

### 5.4. Moderasi & Status Operasional

- Pada halaman edit lokasi khusus **Admin/Moderator**, tambahkan dropdown `operational_status` dan checkbox `is_editor_pick`.
- Pada dashboard Moderator, tambahkan filter/tab khusus untuk lokasi berstatus `needs_verification` agar mudah ditinjau ulang.

---

## 6. Spesifikasi Perubahan Antarmuka (UI/UX)

1. **Pisahkan Informasi Global vs Aksi Personal:**
   - **Header/Badge Kartu Lokasi (Global):**
     - Badge kategori (tetap seperti sebelumnya).
     - Badge status operasional: tampilkan peringatan mencolok untuk `Tutup Sementara` (kuning/oranye) dan `Tutup Permanen` (merah + tampilan kartu sedikit diredupkan). Untuk status `active`, tidak perlu badge berlebihan atau cukup indikator hijau halus.
     - Badge `Pilihan Editor` (jika `is_editor_pick = 1`).
     - Indikator komunitas: _"Direkomendasikan oleh X pengguna"_.
   - **Baris Aksi Personal (Untuk User Login):**
     - Tombol toggle: **Wishlist** | **Sudah Dikunjungi** | **Simpan (Favorit)** | **Rekomendasikan**.
     - Di halaman detail lokasi, tampilkan tombol ringan **"Laporkan Tempat Tutup"** bagi user login jika `operational_status = 'active'`.
2. **Peta Interaktif (Master Map View):**
   - Pastikan filter peta mendukung pemilahan berdasarkan status personal dan tidak ikut menampilkan tempat `permanently_closed` secara default (kecuali user mencentang opsi tampilkan tempat tutup).

---

## 7. Rencana Eksekusi Bertahap (Checklist AI Agent)

### Fase 0: Audit & Pemetaan (WAJIB BERHENTI DI SINI SEBELUM EDIT KODE)

- [ ] Pindai seluruh proyek untuk menemukan setiap kemunculan `visit_status`, `approval_status`, dan tabel `locations`/`places`.
- [ ] Daftar seluruh file PHP, SQL, dan template yang terdampak.
- [ ] Laporkan daftar file terdampak dan konfirmasi kesesuaian skema ke pengguna. Tunggu persetujuan sebelum lanjut ke Fase 1.

### Fase 1: Migrasi Database

- [ ] Sesuaikan dan simpan skrip migrasi SQL (`002_refactor_location_status.sql`).
- [ ] Perbarui juga file skema utama (misal `schema.sql` / `database.sql`) agar instalasi baru tetap sinkron dengan struktur terbaru.
- [ ] Pastikan data lama pada `locations` berhasil terpindah ke `user_location_statuses` tanpa error.

### Fase 2: Pembaruan Backend PHP

- [ ] Perbarui seluruh query `SELECT`, pencarian _Full-Text_, filter, dan data peta (JSON/endpoint Leaflet).
- [ ] Buat handler `POST` untuk memperbarui `user_location_statuses` (Wishlist, Visited, Favorite, Rekomendasi).
- [ ] Perbarui form tambah/edit lokasi serta panel Admin/Moderator untuk `operational_status` dan `is_editor_pick`.

### Fase 3: Pembaruan Antarmuka (UI)

- [ ] Pisahkan tampilan badge global (operasional, pilihan editor, jumlah rekomendasi) dengan tombol aksi personal di halaman daftar dan detail lokasi.
- [ ] Pastikan tampilan tetap responsif untuk HP, tablet, dan desktop.

### Fase 4: Verifikasi Regresi

- [ ] Uji login sebagai **Guest**, **Kontributor**, **Moderator**, dan **Admin**.
- [ ] Uji skenario 2 akun berbeda memberi status berbeda pada 1 lokasi yang sama (pastikan tidak saling menimpa).
- [ ] Pastikan fitur pencarian _Full-Text_, peta Leaflet, _embed_ sosmed, dan _upload_ gambar tetap berjalan normal tanpa error PHP/SQL.
