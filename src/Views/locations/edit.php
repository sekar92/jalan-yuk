<?php
use App\Helpers\Auth;
$pageTitle = 'Edit ' . htmlspecialchars($location['title']) . ' - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 flex-1">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-10 shadow-sm">
        <header class="mb-8 pb-5 border-b border-slate-100">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Edit Lokasi: <?= htmlspecialchars($location['title']) ?></h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Perbarui informasi, perbaiki link peta, atau kelola media tersemat.</p>
        </header>

        <form id="edit-location-form" action="/locations/<?= $location['id'] ?>/edit" method="POST" enctype="multipart/form-data" class="space-y-8" data-submit-loading="Menyimpan Perubahan...">
            <!-- 1. Google Maps Link & Auto Extractor -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">1. Tautan Google Maps & Koordinat</legend>
                
                <div>
                    <label for="maps_url" class="form-label required">Link Google Maps</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input 
                            type="url" 
                            name="maps_url" 
                            id="maps_url" 
                            class="form-control min-w-0 flex-1" 
                            value="<?= htmlspecialchars($location['maps_url']) ?>" 
                            required
                        >
                        <div class="flex gap-2 shrink-0">
                            <button type="button" id="btn-paste-maps" class="btn btn-outline flex-1 sm:flex-none flex items-center justify-center gap-1.5 text-xs py-2.5" title="Tempel dari Clipboard">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg>
                                <span>Paste</span>
                            </button>
                            <button type="button" id="btn-extract-coords" class="btn btn-secondary flex-1 sm:flex-none flex items-center justify-center gap-1.5 text-xs py-2.5">
                                <svg class="w-3.5 h-3.5 icon-spin-hidden" id="extract-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-dasharray="32" stroke-linecap="round"></circle></svg>
                                <span>Deteksi Ulang</span>
                            </button>
                        </div>
                    </div>
                    <small class="form-hint" id="extract-status-hint">Anda bisa mengganti URL atau mengekstrak ulang koordinat.</small>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="latitude" class="form-label">Latitude</label>
                        <input type="text" inputmode="decimal" name="latitude" id="latitude" class="form-control" value="<?= htmlspecialchars($location['latitude'] ?? '') ?>" placeholder="-6.2088">
                    </div>
                    <div>
                        <label for="longitude" class="form-label">Longitude</label>
                        <input type="text" inputmode="decimal" name="longitude" id="longitude" class="form-control" value="<?= htmlspecialchars($location['longitude'] ?? '') ?>" placeholder="106.8456">
                    </div>
                </div>
                <input type="hidden" name="google_rating" id="google_rating" value="<?= htmlspecialchars($location['google_rating'] ?? '') ?>">
                <input type="hidden" name="google_reviews_count" id="google_reviews_count" value="<?= htmlspecialchars($location['google_reviews_count'] ?? '') ?>">
                <input type="hidden" name="thumbnail_url" id="social_thumbnail_url" value="<?= htmlspecialchars($location['thumbnail_url'] ?? '') ?>">
            </fieldset>

            <!-- 2. Detail Informasi Tempat -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">2. Informasi & Kategori Tempat</legend>

                <div>
                    <label for="title" class="form-label required">Nama Tempat</label>
                    <input type="text" name="title" id="title" class="form-control" value="<?= htmlspecialchars($location['title']) ?>" required>
                </div>

                <div>
                    <label for="category_id" class="form-label required">Kategori</label>
                    <select name="category_id" id="category_id" class="form-select" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (int)$cat['id'] === (int)$location['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (Auth::isModerator() || Auth::isAdmin()): ?>
                    <?php $curOp = $location['operational_status'] ?? 'active'; ?>
                    <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-200/80 space-y-3">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-blue-700">Kurasi &amp; Operasional (Moderator/Admin)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="approval_status" class="form-label">Status Kurasi</label>
                                <select name="approval_status" id="approval_status" class="form-select">
                                    <option value="Pending" <?= $location['approval_status'] === 'Pending' ? 'selected' : '' ?>>Menunggu Kurasi (Pending)</option>
                                    <option value="Published" <?= $location['approval_status'] === 'Published' ? 'selected' : '' ?>>Disetujui (Published)</option>
                                    <option value="Rejected" <?= $location['approval_status'] === 'Rejected' ? 'selected' : '' ?>>Ditolak (Rejected)</option>
                                </select>
                            </div>
                            <div>
                                <label for="operational_status" class="form-label">Status Operasional Tempat</label>
                                <select name="operational_status" id="operational_status" class="form-select">
                                    <option value="active" <?= $curOp === 'active' ? 'selected' : '' ?>>● Aktif / Buka</option>
                                    <option value="temporarily_closed" <?= $curOp === 'temporarily_closed' ? 'selected' : '' ?>>⚠ Tutup Sementara</option>
                                    <option value="permanently_closed" <?= $curOp === 'permanently_closed' ? 'selected' : '' ?>>✕ Tutup Permanen</option>
                                    <option value="needs_verification" <?= $curOp === 'needs_verification' ? 'selected' : '' ?>>⏳ Perlu Verifikasi Tutup</option>
                                </select>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer pt-1">
                            <input type="checkbox" name="is_editor_pick" value="1" class="w-4 h-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500" <?= !empty($location['is_editor_pick']) ? 'checked' : '' ?>>
                            <span>✨ Tandai sebagai <strong>Pilihan Editor</strong></span>
                        </label>
                    </div>
                <?php endif; ?>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label for="description" class="form-label !mb-0">Deskripsi / Ulasan</label>
                        <button type="button" id="btn-ai-generate-desc" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5 icon-spin-hidden" id="ai-desc-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke-dasharray="32" stroke-linecap="round"></circle></svg>
                            <span>✨ Bantu Isi dengan AI</span>
                        </button>
                    </div>
                    <textarea name="description" id="description" rows="3" class="form-control"><?= htmlspecialchars($location['description'] ?? '') ?></textarea>
                    <small class="form-hint" id="ai-desc-hint"></small>
                </div>

                <div>
                    <label for="personal_notes" class="form-label">Catatan Personal & Tips Khusus (Lifehacks)</label>
                    <textarea name="personal_notes" id="personal_notes" rows="2" class="form-control"><?= htmlspecialchars($location['personal_notes'] ?? '') ?></textarea>
                </div>
            </fieldset>

            <!-- 3. Existing Media & Add New Media -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">3. Kelola Media Tersemat</legend>

                <?php if (!empty($location['media'])): ?>
                    <div id="existing-media-section">
                        <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Media Saat Ini:</h4>
                        <div id="existing-media-list" class="space-y-2">
                            <?php foreach ($location['media'] as $med): ?>
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-xl bg-white border border-slate-200 text-xs transition-opacity duration-200" data-media-item="<?= $med['id'] ?>">
                                    <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                        <span class="media-tag media-tag-<?= strtolower($med['media_type']) ?> shrink-0"><?= htmlspecialchars($med['media_type']) ?></span>
                                        <span class="truncate text-slate-600 max-w-xs" title="<?= htmlspecialchars($med['media_url']) ?>"><?= htmlspecialchars($med['media_url']) ?></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <?php if ($med['media_type'] === 'Image'): ?>
                                            <input type="text"
                                                   name="existing_captions[<?= (int)$med['id'] ?>]"
                                                   value="<?= htmlspecialchars($med['caption'] ?? '') ?>"
                                                   maxlength="200"
                                                   placeholder="Keterangan foto (opsional)"
                                                   class="w-full sm:w-52 px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-700 focus:outline-none focus:border-blue-400">
                                        <?php endif; ?>
                                        <button type="submit"
                                                form="delete-media-<?= $med['id'] ?>"
                                                data-ajax-delete-media
                                                data-media-id="<?= $med['id'] ?>"
                                                data-location-id="<?= $location['id'] ?>"
                                                class="shrink-0 w-7 h-7 inline-flex items-center justify-center text-red-500 hover:text-red-700 hover:bg-red-50 font-bold rounded-lg text-base cursor-pointer"
                                                aria-label="Hapus media"
                                                title="Hapus media">&times;</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (Auth::isAdmin() || Auth::isModerator()): ?>
                    <?php
                    // Build selectable header image candidates: Social Thumbnail + Gallery Photos
                    $headerCandidates = [];
                    if (!empty($location['thumbnail_url'])) {
                        $headerCandidates[] = [
                            'url' => $location['thumbnail_url'],
                            'label' => 'Thumbnail Sosmed',
                            'badge' => 'Sosmed',
                        ];
                    }
                    // Also check YouTube media items if thumbnail_url wasn't saved yet
                    foreach ($location['media'] ?? [] as $mItem) {
                        if ($mItem['media_type'] === 'YouTube') {
                            $ytId = \App\Helpers\MediaHelper::extractYouTubeId($mItem['media_url']);
                            if ($ytId) {
                                $ytThumb = "https://i.ytimg.com/vi/{$ytId}/hqdefault.jpg";
                                $exists = false;
                                foreach ($headerCandidates as $hc) {
                                    if ($hc['url'] === $ytThumb) { $exists = true; break; }
                                }
                                if (!$exists) {
                                    $headerCandidates[] = [
                                        'url' => $ytThumb,
                                        'label' => 'Thumbnail YouTube',
                                        'badge' => 'YouTube',
                                    ];
                                }
                            }
                        } elseif ($mItem['media_type'] === 'Image') {
                            $imgSrc = !empty($mItem['file_path']) ? '/uploads/' . $mItem['file_path'] : $mItem['media_url'];
                            $headerCandidates[] = [
                                'url' => $imgSrc,
                                'label' => 'Foto Galeri #' . $mItem['id'],
                                'badge' => 'Galeri',
                            ];
                        }
                    }
                    $selectedHeader = $location['header_image_url'] ?? '';
                    ?>
                    <div class="pt-3 border-t border-slate-200/70 space-y-2.5">
                        <div>
                            <label class="form-label !mb-0.5">Pilih Gambar Header / Sampul Lokasi (Admin &amp; Moderator)</label>
                            <small class="form-hint !mt-0">Tentukan gambar utama yang tampil di header halaman tempat &amp; kartu beranda (bisa dari Thumbnail Sosmed atau Galeri Foto).</small>
                        </div>

                        <?php if (empty($headerCandidates)): ?>
                            <p class="text-xs text-slate-500 bg-white border border-slate-200 rounded-xl px-3.5 py-2.5">Belum ada foto galeri atau thumbnail sosmed pada lokasi ini. Unggah foto atau tambahkan link sosmed terlebih dahulu.</p>
                        <?php else: ?>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <!-- Default Auto Option -->
                                <label class="cursor-pointer block">
                                    <input type="radio" name="header_image_url" value="" class="peer sr-only" <?= $selectedHeader === '' ? 'checked' : '' ?>>
                                    <div class="h-full rounded-xl border-2 border-slate-200 bg-white p-2.5 flex flex-col items-center justify-center text-center transition-all peer-checked:border-blue-600 peer-checked:bg-blue-50/50 peer-checked:ring-2 peer-checked:ring-blue-500/20">
                                        <span class="text-xl mb-1">✨</span>
                                        <span class="text-xs font-bold text-slate-800">Otomatis</span>
                                        <span class="text-[10px] text-slate-500">Foto terbaru / sosmed</span>
                                    </div>
                                </label>

                                <?php foreach ($headerCandidates as $hc): ?>
                                    <label class="cursor-pointer block">
                                        <input type="radio" name="header_image_url" value="<?= htmlspecialchars($hc['url']) ?>" class="peer sr-only" <?= $selectedHeader === $hc['url'] ? 'checked' : '' ?>>
                                        <div class="rounded-xl border-2 border-slate-200 bg-white overflow-hidden transition-all peer-checked:border-blue-600 peer-checked:ring-2 peer-checked:ring-blue-500/20">
                                            <div class="relative h-20 bg-slate-100">
                                                <img src="<?= htmlspecialchars($hc['url']) ?>" alt="<?= htmlspecialchars($hc['label']) ?>" class="w-full h-full object-cover">
                                                <span class="absolute top-1 left-1 px-1.5 py-0.5 rounded bg-slate-900/75 text-white text-[10px] font-bold"><?= htmlspecialchars($hc['badge']) ?></span>
                                            </div>
                                            <div class="px-2 py-1.5 text-[11px] font-semibold text-slate-700 truncate"><?= htmlspecialchars($hc['label']) ?></div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div>
                    <label for="new_media_url" class="form-label">Tambah Tautan Media Baru (TikTok, Instagram, YouTube)</label>
                    <input type="url" name="new_media_url" id="new_media_url" class="form-control social-media-url-input" placeholder="https://www.tiktok.com/@... atau https://youtu.be/...">
                    <div id="social-thumb-preview" class="mt-2"></div>
                    <small class="form-hint">Thumbnail akan otomatis diambil dari link sosmed jika tempat ini belum memiliki foto sampul.</small>
                </div>

                <?php
                $existingVideos = 0;
                foreach ($location['media'] ?? [] as $mItem) {
                    if (($mItem['media_type'] ?? '') === 'Video') $existingVideos++;
                }
                $remainingVideoSlots = max(0, 2 - $existingVideos);
                ?>
                <div>
                    <label for="gallery_photos" class="form-label">Tambah Galeri Foto (Bisa banyak foto, maks. 500 KB/foto)</label>
                    <input type="file" name="gallery_photos[]" id="gallery_photos" accept="image/*" multiple class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    <small class="form-hint">Foto yang melebihi 500 KB akan otomatis dikompresi di browser sebelum diunggah.</small>
                    <div id="gallery-photos-preview" class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 mt-2"></div>
                </div>

                <div class="pt-2 border-t border-slate-200/70">
                    <label for="gallery_videos" class="form-label">Tambah Galeri Video (Sisa kuota: <?= $remainingVideoSlots ?>/2 video, maks. 20 MB/video)</label>
                    <?php if ($remainingVideoSlots > 0): ?>
                        <input type="file" name="gallery_videos[]" id="gallery_videos" accept="video/mp4,video/webm,video/quicktime" multiple data-max-videos="<?= $remainingVideoSlots ?>" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                        <small class="form-hint">Format: MP4, WebM, MOV. Maksimal 2 video per tempat (maks. 20 MB/video).</small>
                        <div id="gallery-videos-preview" class="space-y-1.5 mt-2"></div>
                    <?php else: ?>
                        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Kuota video sudah penuh (2/2). Hapus salah satu video di daftar Media Saat Ini jika ingin mengganti.</p>
                    <?php endif; ?>
                </div>
            </fieldset>

            <div class="pt-6 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="/locations/<?= $location['id'] ?>" class="btn btn-outline w-full sm:w-auto py-2.5">Batal</a>
                <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">Perbarui Lokasi</button>
            </div>
        </form>

        <?php if (!empty($location['media'])): ?>
            <?php foreach ($location['media'] as $med): ?>
                <form id="delete-media-<?= $med['id'] ?>" action="/locations/media/<?= $med['id'] ?>/delete" method="POST" class="hidden" onsubmit="return confirm('Hapus media ini?');">
                    <input type="hidden" name="location_id" value="<?= $location['id'] ?>">
                </form>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
