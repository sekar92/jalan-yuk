<?php
$pageTitle = 'Tambah Lokasi Baru - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 flex-1">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-10 shadow-sm">
        <header class="mb-8 pb-5 border-b border-slate-100">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Tambah Lokasi Baru</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Masukkan tautan Google Maps tempat favorit Anda dan sematkan ulasan media sosial terkait.</p>
        </header>

        <form action="/locations" method="POST" enctype="multipart/form-data" class="space-y-8" id="create-location-form" data-submit-loading="Menyimpan Lokasi...">
            <!-- 1. Google Maps Link & Auto Extractor -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">1. Tautan Google Maps & Koordinat</legend>
                
                <div>
                    <label for="maps_url" class="form-label required">Link Google Maps / Shortlink</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input 
                            type="url" 
                            name="maps_url" 
                            id="maps_url" 
                            class="form-control min-w-0 flex-1" 
                            placeholder="https://maps.app.goo.gl/... atau https://maps.google.com/?q=..." 
                            required
                        >
                        <div class="flex gap-2 shrink-0">
                            <button type="button" id="btn-paste-maps" class="btn btn-outline flex-1 sm:flex-none flex items-center justify-center gap-1.5 text-xs py-2.5" title="Tempel dari Clipboard">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg>
                                <span>Paste</span>
                            </button>
                            <button type="button" id="btn-extract-coords" class="btn btn-secondary flex-1 sm:flex-none flex items-center justify-center gap-1.5 text-xs py-2.5">
                                <svg class="w-3.5 h-3.5 icon-spin-hidden" id="extract-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-dasharray="32" stroke-linecap="round"></circle></svg>
                                <span>Deteksi Koordinat</span>
                            </button>
                        </div>
                    </div>
                    <small class="form-hint" id="extract-status-hint">Masukkan shortlink atau link Maps, sistem PHP akan mengekstrak Latitude & Longitude otomatis.</small>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="latitude" class="form-label">Latitude</label>
                        <input type="text" inputmode="decimal" name="latitude" id="latitude" class="form-control" placeholder="-6.2088">
                    </div>
                    <div>
                        <label for="longitude" class="form-label">Longitude</label>
                        <input type="text" inputmode="decimal" name="longitude" id="longitude" class="form-control" placeholder="106.8456">
                    </div>
                </div>
                <input type="hidden" name="google_rating" id="google_rating" value="">
                <input type="hidden" name="google_reviews_count" id="google_reviews_count" value="">
                <input type="hidden" name="thumbnail_url" id="social_thumbnail_url" value="">
            </fieldset>

            <!-- 2. Detail Informasi Tempat -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">2. Informasi & Kategori Tempat</legend>

                <div>
                    <label for="title" class="form-label required">Nama Tempat</label>
                    <input type="text" name="title" id="title" class="form-control" placeholder="Contoh: Kopi Toko Djawa, Gultik Blok M..." required>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="category_id" class="form-label required">Kategori</label>
                        <select name="category_id" id="category_id" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="my_visit_status" class="form-label">Tandai di Daftar Saya Sebagai (Opsional)</label>
                        <select name="my_visit_status" id="my_visit_status" class="form-select">
                            <option value="wishlist" selected>📌 Ingin Dikunjungi (Wishlist)</option>
                            <option value="visited">✅ Sudah Pernah Dikunjungi (Visited)</option>
                            <option value="">-- Jangan tandai dulu --</option>
                        </select>
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label for="description" class="form-label !mb-0">Deskripsi / Ulasan Singkat</label>
                        <button type="button" id="btn-ai-generate-desc" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5 icon-spin-hidden" id="ai-desc-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke-dasharray="32" stroke-linecap="round"></circle></svg>
                            <span>✨ Bantu Isi dengan AI</span>
                        </button>
                    </div>
                    <textarea name="description" id="description" rows="3" class="form-control" placeholder="Ceritakan tentang daya tarik tempat ini, menu andalan, suasana..."></textarea>
                    <small class="form-hint" id="ai-desc-hint"></small>
                </div>

                <div>
                    <label for="personal_notes" class="form-label">Catatan Personal & Tips Khusus (Lifehacks)</label>
                    <textarea name="personal_notes" id="personal_notes" rows="2" class="form-control" placeholder="Contoh: Datang sebelum jam 5 sore biar dapat tempat duduk outdoor; parkir motor di sebelah timur..."></textarea>
                    <small class="form-hint">Tips berguna yang ingin Anda bagikan untuk pengunjung berikutnya.</small>
                </div>
            </fieldset>

            <!-- 3. Smart Embeds & Media -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">3. Media Sosial & Foto (Smart Embed)</legend>

                <div>
                    <label class="form-label">Link Media Sosial Terkait (TikTok, Instagram, YouTube)</label>
                    <div id="media-inputs-container" class="space-y-2">
                        <div class="media-input-row">
                            <input type="url" name="media_urls[]" class="form-control social-media-url-input" placeholder="https://www.tiktok.com/@... atau https://youtu.be/... atau Instagram">
                        </div>
                    </div>
                    <div id="social-thumb-preview" class="mt-2"></div>
                    <button type="button" id="btn-add-media-input" class="mt-2 text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors flex items-center gap-1 cursor-pointer">
                        + Tambah Kolom Link Media Lainnya
                    </button>
                    <small class="form-hint">Thumbnail akan diambil otomatis dari link YouTube, TikTok, atau Instagram sehingga Anda tidak wajib mengunggah foto manual.</small>
                </div>

                <div>
                    <label for="gallery_photos" class="form-label">Galeri Foto (Bisa pilih banyak foto, maks. 500 KB/foto)</label>
                    <input type="file" name="gallery_photos[]" id="gallery_photos" accept="image/*" multiple class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    <small class="form-hint">Foto yang melebihi 500 KB akan otomatis dikompresi oleh browser sebelum diunggah.</small>
                    <div id="gallery-photos-preview" class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 mt-2"></div>
                </div>

                <div class="pt-2 border-t border-slate-200/70">
                    <label for="gallery_videos" class="form-label">Galeri Video (Maks. 2 video per tempat, maks. 20 MB/video)</label>
                    <input type="file" name="gallery_videos[]" id="gallery_videos" accept="video/mp4,video/webm,video/quicktime" multiple data-max-videos="2" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    <small class="form-hint">Format yang didukung: MP4, WebM, MOV. Maksimal 2 video dalam satu postingan tempat (masing-masing maks. 20 MB).</small>
                    <div id="gallery-videos-preview" class="space-y-1.5 mt-2"></div>
                </div>
            </fieldset>

            <div class="pt-6 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="/" class="btn btn-outline w-full sm:w-auto py-2.5">Batal</a>
                <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">Simpan & Publikasikan</button>
            </div>
        </form>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
