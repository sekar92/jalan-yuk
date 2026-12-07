<?php
$pageTitle = 'Pengaturan Halaman Landing & Cookie - Admin Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

$s = $settings ?? [];
$cookieEnabled = ($s['cookie_notice_enabled'] ?? '1') !== '0';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
    <div class="flex flex-col lg:flex-row gap-6">
        <?php require_once __DIR__ . '/_sidebar.php'; ?>

        <div class="flex-1 min-w-0 space-y-6">
            <header class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengaturan Halaman Landing &amp; Cookie</h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola halaman Tentang Kami, Kontak resmi, Bantuan / FAQ (SEO), serta Pemberitahuan Cookie pihak ketiga.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="/about" target="_blank" class="btn btn-outline btn-xs">Lihat About &nearr;</a>
                    <a href="/contact" target="_blank" class="btn btn-outline btn-xs">Lihat Kontak &nearr;</a>
                    <a href="/faq" target="_blank" class="btn btn-outline btn-xs">Lihat FAQ &nearr;</a>
                </div>
            </header>

            <div class="rounded-2xl bg-blue-50/80 border border-blue-200/80 px-4 py-3 text-xs text-blue-900 flex flex-wrap items-center gap-x-4 gap-y-1">
                <span class="font-extrabold">✨ Mendukung Markdown Ringan:</span>
                <span><code>**tebal**</code></span>
                <span><code>*miring*</code></span>
                <span><code>[teks link](https://...)</code></span>
                <span><code>![alt](https://.../gambar.jpg)</code></span>
                <span><code>## Subjudul</code></span>
                <span><code>- daftar</code></span>
            </div>

            <form action="/dashboard/pages" method="POST" class="space-y-6">
                <!-- 1. Tentang Kami (About) -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">1. Halaman Tentang Kami (<code>/about</code>)</h2>
                    <div>
                        <label for="about_title" class="form-label">Judul Halaman Tentang Kami</label>
                        <input type="text" name="about_title" id="about_title" class="form-control" value="<?= htmlspecialchars($s['about_title'] ?? 'Tentang Jalan Yuk!') ?>">
                    </div>
                    <div>
                        <label for="about_body" class="form-label">Penjelasan Tujuan Pembuatan Aplikasi</label>
                        <textarea name="about_body" id="about_body" rows="5" class="form-control"><?= htmlspecialchars($s['about_body'] ?? "Jalan Yuk! adalah platform kurasi lokasi berbasis komunitas yang dirancang untuk memudahkan siapa saja menyimpan tautan Google Maps, menyematkan ulasan media sosial (TikTok, Instagram, YouTube), serta membagikan catatan lifehack dan rekomendasi tempat favorit.\n\nDengan ekstraksi koordinat otomatis, Peta Master interaktif, dan sistem kurasi oleh Moderator, setiap tempat yang tampil diharapkan akurat dan bermanfaat.") ?></textarea>
                    </div>
                    <div>
                        <label for="about_manager" class="form-label">Informasi Pihak Pengelola</label>
                        <textarea name="about_manager" id="about_manager" rows="2" class="form-control"><?= htmlspecialchars($s['about_manager'] ?? 'Dikelola secara independen oleh Tim Pengelola Jalan Yuk! (kelautan.id) bersama komunitas kontributor dan moderator lokal.') ?></textarea>
                    </div>
                </section>

                <!-- 2. Kontak (Contact) -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">2. Halaman Kontak Resmi (<code>/contact</code>)</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="contact_email" class="form-label required">Email Resmi Pengelola</label>
                            <input type="email" name="contact_email" id="contact_email" class="form-control" value="<?= htmlspecialchars($s['contact_email'] ?? 'kontak@kelautan.id') ?>" required>
                            <small class="form-hint">Pesan dari formulir kontak akan dikirim ke alamat email ini.</small>
                        </div>
                        <div>
                            <label for="contact_manager" class="form-label">Nama Pengelola / Organisasi</label>
                            <input type="text" name="contact_manager" id="contact_manager" class="form-control" value="<?= htmlspecialchars($s['contact_manager'] ?? 'Tim Pengelola Jalan Yuk!') ?>">
                        </div>
                        <div>
                            <label for="contact_address" class="form-label">Lokasi / Alamat Pengelola</label>
                            <input type="text" name="contact_address" id="contact_address" class="form-control" value="<?= htmlspecialchars($s['contact_address'] ?? 'Indonesia') ?>">
                        </div>
                        <div>
                            <label for="contact_phone" class="form-label">Telepon / WhatsApp (Opsional)</label>
                            <input type="text" name="contact_phone" id="contact_phone" class="form-control" value="<?= htmlspecialchars($s['contact_phone'] ?? '') ?>" placeholder="+62 812-xxxx-xxxx">
                        </div>
                    </div>
                    <div>
                        <label for="contact_intro" class="form-label">Teks Pengantar Halaman Kontak</label>
                        <textarea name="contact_intro" id="contact_intro" rows="2" class="form-control"><?= htmlspecialchars($s['contact_intro'] ?? 'Punya pertanyaan, laporan tautan rusak, saran fitur, atau ingin bekerja sama? Hubungi pengelola kami melalui email resmi atau kirim pesan langsung lewat formulir di bawah ini.') ?></textarea>
                    </div>
                </section>

                <!-- 3. Bantuan / FAQ -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <h2 class="text-base font-extrabold text-slate-900">3. Halaman Bantuan / FAQ (<code>/faq</code> — SEO Schema)</h2>
                        <button type="button" id="btn-add-faq-row" class="btn btn-outline btn-xs">+ Tambah Pertanyaan FAQ</button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="faq_title" class="form-label">Judul Halaman FAQ</label>
                            <input type="text" name="faq_title" id="faq_title" class="form-control" value="<?= htmlspecialchars($s['faq_title'] ?? 'Pusat Bantuan & FAQ') ?>">
                        </div>
                        <div>
                            <label for="faq_intro" class="form-label">Pengantar FAQ</label>
                            <input type="text" name="faq_intro" id="faq_intro" class="form-control" value="<?= htmlspecialchars($s['faq_intro'] ?? 'Panduan cara menyimpan link Google Maps, embed TikTok/Instagram/YouTube, dan kurasi lokasi.') ?>">
                        </div>
                    </div>

                    <div id="faq-editor-list" class="space-y-3">
                        <?php foreach ($faqs as $idx => $fq): ?>
                            <div class="faq-editor-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-500">Item FAQ #<?= $idx + 1 ?></span>
                                    <button type="button" class="text-xs font-bold text-red-500 hover:text-red-700 cursor-pointer btn-remove-faq">Hapus</button>
                                </div>
                                <input type="text" name="faq_q[]" class="form-control text-xs" value="<?= htmlspecialchars($fq['q']) ?>" placeholder="Pertanyaan (contoh: Cara menyimpan link Google Maps?)">
                                <textarea name="faq_a[]" rows="2" class="form-control text-xs" placeholder="Jawaban lengkap..."><?= htmlspecialchars($fq['a']) ?></textarea>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- 4. Pemberitahuan Cookie (Cookie Notice) -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">4. Pemberitahuan Cookie (Cookie Notice Banner)</h2>
                    <label class="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="cookie_notice_enabled" value="1" class="w-4 h-4 accent-blue-600 cursor-pointer" <?= $cookieEnabled ? 'checked' : '' ?>>
                        <span>Aktifkan banner pemberitahuan cookie bagi pengunjung baru</span>
                    </label>
                    <div>
                        <label for="cookie_notice_text" class="form-label">Teks Pemberitahuan Cookie</label>
                        <textarea name="cookie_notice_text" id="cookie_notice_text" rows="3" class="form-control"><?= htmlspecialchars($s['cookie_notice_text'] ?? 'Jalan Yuk! menggunakan cookie fungsional serta menyematkan konten pihak ketiga dari Google Maps, TikTok, Instagram, dan YouTube yang dapat menempatkan cookie di browser Anda untuk pengalaman terbaik.') ?></textarea>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">Simpan Semua Pengaturan Landing</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const list = document.getElementById('faq-editor-list');
    const addBtn = document.getElementById('btn-add-faq-row');
    if (addBtn && list) {
        addBtn.addEventListener('click', () => {
            const div = document.createElement('div');
            div.className = 'faq-editor-item p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2';
            div.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500">Item FAQ Baru</span>
                    <button type="button" class="text-xs font-bold text-red-500 hover:text-red-700 cursor-pointer btn-remove-faq">Hapus</button>
                </div>
                <input type="text" name="faq_q[]" class="form-control text-xs" placeholder="Pertanyaan...">
                <textarea name="faq_a[]" rows="2" class="form-control text-xs" placeholder="Jawaban lengkap..."></textarea>
            `;
            list.appendChild(div);
        });
        list.addEventListener('click', (e) => {
            if (e.target && e.target.classList.contains('btn-remove-faq')) {
                e.target.closest('.faq-editor-item')?.remove();
            }
        });
    }
});
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
