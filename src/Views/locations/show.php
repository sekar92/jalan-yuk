<?php
use App\Helpers\Auth;
use App\Helpers\MediaHelper;
use App\Helpers\MentionHelper;
use App\Models\Location;

$pageTitle = mb_strimwidth($location['title'] . ' - Jalan Yuk!', 0, 60, '...');
$rawLocDesc = trim((string)($location['description'] ?? ''));
$metaDescription = $rawLocDesc !== ''
    ? mb_strimwidth($rawLocDesc, 0, 155, '...')
    : mb_strimwidth('Lihat detail lokasi, rute Google Maps, ulasan, dan video ' . $location['title'] . ' di Jalan Yuk!.', 0, 155, '...');
$ogType = 'article';
$locOgImg = Location::resolveThumbnailSrc($location);
if (!empty($locOgImg)) {
    $ogImage = $locOgImg;
}
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

$curatorDisplayName = !empty($location['author_full_name']) ? $location['author_full_name'] : $location['author_name'];
$thumbSrc = Location::resolveThumbnailSrc($location);
$avgRating = (float)($location['avg_rating'] ?? 0);
$reviewCount = (int)($location['review_count'] ?? count($reviews));

$encodedUrl = urlencode($shareUrl);
$shareText = $location['title'] . ' - Rekomendasi tempat seru di Jalan Yuk!';
$encodedText = urlencode($shareText);
$encodedExcerpt = urlencode(mb_strimwidth($location['description'] ?: $shareText, 0, 180, '...'));
$embedSnippet = '<div style="border:1px solid #e2e8f0;border-radius:12px;padding:16px;font-family:system-ui,sans-serif;max-width:480px;"><strong style="font-size:16px;color:#0f172a;">' . htmlspecialchars($location['title'], ENT_QUOTES, 'UTF-8') . '</strong><p style="margin:6px 0 12px;font-size:13px;color:#475569;">' . htmlspecialchars(mb_strimwidth($location['description'] ?: 'Lihat detail lokasi & peta di Jalan Yuk!', 0, 140, '...'), ENT_QUOTES, 'UTF-8') . '</p><a href="' . htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" style="display:inline-block;background:#2563eb;color:#fff;padding:8px 14px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">Lihat di Jalan Yuk! &rarr;</a></div>';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex-1">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <a href="/" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-blue-600 transition-colors">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
            Kembali ke Jelajah
        </a>
        <a href="/categories/<?= htmlspecialchars($location['category_slug']) ?>" class="text-xs font-semibold text-blue-600 hover:underline">
            Lihat Peringkat <?= htmlspecialchars($location['category_name']) ?> &rarr;
        </a>
    </div>

    <?php if ($location['approval_status'] === 'Pending'): ?>
        <div class="p-4 rounded-xl mb-6 flex items-center gap-3 bg-amber-50 border border-amber-200 text-amber-800 text-sm shadow-xs" role="alert">
            <svg class="w-5 h-5 flex-shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><strong>Status: Menunggu Kurasi (Pending).</strong> Tempat ini belum ditampilkan untuk publik hingga ditinjau oleh Moderator.</span>
        </div>
    <?php elseif ($location['approval_status'] === 'Rejected'): ?>
        <div class="p-4 rounded-xl mb-6 flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 text-sm shadow-xs" role="alert">
            <svg class="w-5 h-5 flex-shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
            <span><strong>Status: Ditolak (Rejected).</strong> Lokasi ini tidak lolos kurasi oleh Moderator.</span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Main Column: Header, Ratings, Tips, Description, Media, Share, Reviews -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Header Card -->
            <header class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-sm">
                <?php if ($thumbSrc): ?>
                    <div class="w-full h-56 sm:h-72 bg-slate-100 overflow-hidden">
                        <img src="<?= htmlspecialchars($thumbSrc) ?>" alt="<?= htmlspecialchars($location['title']) ?>" class="w-full h-full object-cover">
                    </div>
                <?php endif; ?>

                <div class="p-6 sm:p-8 space-y-5">
                    <?php
                    $opStatus = $location['operational_status'] ?? 'active';
                    $isEditorPick = !empty($location['is_editor_pick']);
                    $recCount = (int)($location['recommendation_count'] ?? 0);
                    $myVisit = $location['my_visit_status'] ?? null;
                    $myFav = !empty($location['my_is_favorite']);
                    $myRec = !empty($location['my_is_recommended']);
                    $isLoggedIn = Auth::check();
                    $loginRedirectUrl = '/login?redirect=' . urlencode('/locations/' . $location['id']);
                    ?>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="/categories/<?= htmlspecialchars($location['category_slug']) ?>" class="badge badge-category hover:opacity-90"><?= htmlspecialchars($location['category_name']) ?></a>
                            <?php if ($opStatus === 'permanently_closed'): ?>
                                <span class="badge bg-red-600 text-white">✕ Tutup Permanen</span>
                            <?php elseif ($opStatus === 'temporarily_closed'): ?>
                                <span class="badge bg-amber-500 text-white">⚠ Tutup Sementara</span>
                            <?php elseif ($opStatus === 'needs_verification'): ?>
                                <span class="badge bg-orange-500 text-white">⏳ Perlu Verifikasi Tutup</span>
                            <?php else: ?>
                                <span class="badge bg-emerald-100 text-emerald-800">● Buka / Aktif</span>
                            <?php endif; ?>
                            <?php if ($isEditorPick): ?>
                                <span class="badge bg-amber-400 text-amber-950">✨ Pilihan Editor</span>
                            <?php endif; ?>
                            <?php if (Auth::isModerator() || Auth::isAdmin()): ?>
                                <span class="badge badge-approval-<?= strtolower($location['approval_status']) ?>">
                                    Kurasi: <?= htmlspecialchars($location['approval_status']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Interactive Love Button -->
                        <form action="/locations/<?= $location['id'] ?>/like" method="POST" class="inline-block" id="like-location-form">
                            <button type="submit" id="btn-like-location" data-location-id="<?= $location['id'] ?>" data-liked="<?= $isLiked ? '1' : '0' ?>"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs sm:text-sm font-bold border transition-all cursor-pointer <?= $isLiked ? 'bg-rose-50 text-rose-600 border-rose-200 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200' ?>">
                                <span id="like-heart-icon"><?= $isLiked ? '❤️' : '🤍' ?></span>
                                <span id="like-count-value"><?= $likeCount ?></span>
                                <span>Love</span>
                            </button>
                        </form>
                    </div>

                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            <?= htmlspecialchars($location['title']) ?>
                        </h1>
                        <p class="text-xs font-semibold text-blue-700 mt-1.5" id="rec-summary-text">
                            👍 Direkomendasikan oleh <strong id="rec-count-value"><?= $recCount ?></strong> pengguna komunitas
                        </p>
                    </div>

                    <!-- Personal Status & Community Action Bar -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5" id="personal-status-bar" data-location-id="<?= $location['id'] ?>">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status Daftar Saya:</span>
                            <?php if ($opStatus === 'active'): ?>
                                <?php if ($isLoggedIn): ?>
                                    <form action="/locations/<?= $location['id'] ?>/report-closed" method="POST" onsubmit="return confirm('Laporkan bahwa tempat ini sudah tutup agar ditinjau Moderator?');">
                                        <button type="submit" class="text-[11px] font-semibold text-slate-500 hover:text-red-600 transition-colors cursor-pointer">
                                            🚩 Laporkan Tempat Tutup
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?= htmlspecialchars($loginRedirectUrl) ?>" class="text-[11px] font-semibold text-slate-400 hover:text-blue-600">
                                        🚩 Laporkan Tempat Tutup
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <?php if ($isLoggedIn): ?>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button"
                                        data-personal-status-btn="wishlist"
                                        data-active="<?= $myVisit === 'wishlist' ? '1' : '0' ?>"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer <?= $myVisit === 'wishlist' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-indigo-50' ?>">
                                    📌 Wishlist
                                </button>
                                <button type="button"
                                        data-personal-status-btn="visited"
                                        data-active="<?= $myVisit === 'visited' ? '1' : '0' ?>"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer <?= $myVisit === 'visited' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-emerald-50' ?>">
                                    ✅ Sudah Dikunjungi
                                </button>
                                <button type="button"
                                        data-personal-status-btn="favorite"
                                        data-active="<?= $myFav ? '1' : '0' ?>"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer <?= $myFav ? 'bg-amber-500 text-white border-amber-500 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-amber-50' ?>">
                                    ⭐ Favorit
                                </button>
                                <button type="button"
                                        data-personal-status-btn="recommend"
                                        data-active="<?= $myRec ? '1' : '0' ?>"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer <?= $myRec ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-blue-50' ?>"
                                        title="Otomatis menandai Sudah Dikunjungi">
                                    👍 Rekomendasikan
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                                <span>Masuk untuk menandai <strong>Wishlist</strong>, <strong>Sudah Dikunjungi</strong>, <strong>Favorit</strong>, atau <strong>Rekomendasikan</strong> tempat ini.</span>
                                <a href="<?= htmlspecialchars($loginRedirectUrl) ?>" class="btn btn-primary btn-xs shrink-0">Masuk Sekarang</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Dual Ratings Summary (Google Maps + JalanYuk Community) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/70 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Rating Komunitas JalanYuk</div>
                                <div class="flex items-baseline gap-1.5 mt-0.5">
                                    <span class="text-xl font-black text-amber-600">⭐ <?= number_format($avgRating, 1) ?></span>
                                    <span class="text-xs text-slate-600">/ 5.0 (<?= $reviewCount ?> ulasan)</span>
                                </div>
                            </div>
                            <a href="#reviews-section" class="text-xs font-bold text-amber-700 hover:underline shrink-0">Beri Skor &darr;</a>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rating Google Maps</div>
                                <?php if (!empty($location['google_rating'])): ?>
                                    <div class="flex items-baseline gap-1.5 mt-0.5">
                                        <span class="text-xl font-black text-slate-900">⭐ <?= number_format((float)$location['google_rating'], 1) ?></span>
                                        <?php if (!empty($location['google_reviews_count'])): ?>
                                            <span class="text-xs text-slate-500">(<?= number_format((int)$location['google_reviews_count']) ?> ulasan)</span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-xs text-slate-400 mt-1">Belum tersedia dari tautan Maps</div>
                                <?php endif; ?>
                            </div>
                            <a href="<?= htmlspecialchars($location['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-blue-600 hover:underline shrink-0">Maps &nearr;</a>
                        </div>
                    </div>

                    <!-- Curator Profile Strip -->
                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <a href="/u/<?= urlencode($location['author_name']) ?>" class="flex items-center gap-3 group">
                            <?php if (!empty($location['author_avatar'])): ?>
                                <img src="/uploads/avatars/<?= htmlspecialchars($location['author_avatar']) ?>" alt="<?= htmlspecialchars($curatorDisplayName) ?>" class="w-11 h-11 rounded-full object-cover border-2 border-blue-100 shadow-xs">
                            <?php else: ?>
                                <span class="w-11 h-11 rounded-full bg-blue-600 text-white font-bold text-base flex items-center justify-center shadow-xs">
                                    <?= strtoupper(substr($location['author_name'], 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                            <div>
                                <div class="text-[11px] text-slate-500">Dikurasi oleh</div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm font-bold text-slate-900 group-hover:text-blue-600 transition-colors"><?= htmlspecialchars($curatorDisplayName) ?></span>
                                    <span class="role-pill role-<?= strtolower($location['author_role'] ?? 'contributor') ?>"><?= htmlspecialchars($location['author_role'] ?? 'Contributor') ?></span>
                                </div>
                            </div>
                        </a>
                        <span class="text-xs text-slate-400">Ditambahkan <?= date('d M Y', strtotime($location['created_at'])) ?></span>
                    </div>
                </div>
            </header>

            <!-- Personal Notes / Lifehack Callout -->
            <?php if (!empty($location['personal_notes'])): ?>
                <section class="bg-amber-50/90 border border-amber-200/80 rounded-2xl p-5 shadow-xs">
                    <div class="flex items-center gap-2 font-bold text-amber-900 text-sm mb-1.5">
                        <span class="text-base">💡</span>
                        <h3>Catatan Khusus & Tips Lifehack:</h3>
                    </div>
                    <div class="text-xs sm:text-sm text-amber-950 leading-relaxed font-normal">
                        <?= nl2br(htmlspecialchars($location['personal_notes'])) ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Description -->
            <?php if (!empty($location['description'])): ?>
                <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-3">
                    <h2 class="text-lg font-bold text-slate-900">Deskripsi Tempat</h2>
                    <div class="text-sm sm:text-base text-slate-700 leading-relaxed space-y-3">
                        <?= nl2br(htmlspecialchars($location['description'])) ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php
            $photoMedia = [];
            $videoMedia = [];
            $socialMedia = [];
            foreach ($location['media'] ?? [] as $m) {
                if ($m['media_type'] === 'Image') {
                    $photoMedia[] = $m;
                } elseif ($m['media_type'] === 'Video') {
                    $videoMedia[] = $m;
                } else {
                    $socialMedia[] = $m;
                }
            }
            ?>

            <!-- Photo Gallery Carousel Section -->
            <?php if (!empty($photoMedia)): ?>
                <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">Galeri Foto</h2>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700" id="gallery-counter-badge">
                            <?= count($photoMedia) > 1 ? '1 / ' . count($photoMedia) . ' foto' : '1 foto' ?>
                        </span>
                    </div>

                    <div id="photo-gallery-carousel" class="space-y-3" data-total-photos="<?= count($photoMedia) ?>">
                        <!-- Main Slide Viewport -->
                        <div class="relative rounded-2xl overflow-hidden bg-slate-950 aspect-[16/10] sm:aspect-[16/9] select-none" id="gallery-carousel-viewport">
                            <?php foreach ($photoMedia as $pIdx => $pm): ?>
                                <?php
                                $pSrc = !empty($pm['file_path']) ? '/uploads/' . $pm['file_path'] : $pm['media_url'];
                                $pCaption = trim((string)($pm['caption'] ?? ''));
                                $pUploader = !empty($pm['uploader_username']) ? $pm['uploader_username'] : ($location['author_name'] ?? '');
                                ?>
                                <div class="gallery-carousel-slide absolute inset-0 <?= $pIdx === 0 ? '' : 'hidden' ?>"
                                     data-slide-index="<?= $pIdx ?>"
                                     data-media-id="<?= (int)$pm['id'] ?>"
                                     data-src="<?= htmlspecialchars($pSrc) ?>"
                                     data-caption="<?= htmlspecialchars($pCaption) ?>"
                                     data-uploader="<?= htmlspecialchars($pUploader) ?>">
                                    <button type="button"
                                            class="w-full h-full block cursor-zoom-in btn-lightbox-photo"
                                            data-index="<?= $pIdx ?>"
                                            data-src="<?= htmlspecialchars($pSrc) ?>"
                                            aria-label="Perbesar foto <?= $pIdx + 1 ?>">
                                        <img src="<?= htmlspecialchars($pSrc) ?>"
                                             alt="<?= htmlspecialchars($pCaption !== '' ? $pCaption : $location['title']) ?>"
                                             class="w-full h-full object-contain sm:object-cover"
                                             loading="lazy">
                                    </button>
                                </div>
                            <?php endforeach; ?>

                            <?php if (count($photoMedia) > 1): ?>
                                <button type="button" id="gallery-prev-btn"
                                        class="absolute left-3 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-black/55 hover:bg-black/80 text-white text-xl font-bold flex items-center justify-center shadow-lg transition-colors cursor-pointer"
                                        aria-label="Foto sebelumnya">&lsaquo;</button>
                                <button type="button" id="gallery-next-btn"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 z-10 w-10 h-10 rounded-full bg-black/55 hover:bg-black/80 text-white text-xl font-bold flex items-center justify-center shadow-lg transition-colors cursor-pointer"
                                        aria-label="Foto berikutnya">&rsaquo;</button>
                            <?php endif; ?>
                        </div>

                        <!-- Active Photo Meta (Caption + Uploader Credit + Report Button) -->
                        <?php
                        $firstPhoto = $photoMedia[0];
                        $firstCaption = trim((string)($firstPhoto['caption'] ?? ''));
                        $firstUploader = !empty($firstPhoto['uploader_username']) ? $firstPhoto['uploader_username'] : ($location['author_name'] ?? '');
                        ?>
                        <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-slate-600">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div id="gallery-active-caption" class="font-semibold text-slate-800 <?= $firstCaption === '' ? 'hidden' : '' ?>">
                                    <?= htmlspecialchars($firstCaption) ?>
                                </div>
                                <div id="gallery-active-uploader" class="text-[11px] text-slate-500">
                                    Diunggah oleh <a href="/u/<?= urlencode($firstUploader) ?>" class="font-semibold text-blue-600 hover:underline">@<?= htmlspecialchars($firstUploader) ?></a>
                                </div>
                            </div>

                            <?php if (Auth::check()): ?>
                                <button type="button"
                                        id="gallery-report-btn"
                                        data-media-id="<?= (int)$firstPhoto['id'] ?>"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-red-600 transition-colors cursor-pointer shrink-0">
                                    🚩 Laporkan Foto
                                </button>
                            <?php else: ?>
                                <a href="/login?redirect=<?= urlencode('/locations/' . $location['id']) ?>" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-400 hover:text-blue-600 shrink-0">
                                    🚩 Laporkan Foto
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Thumbnail Strip -->
                        <?php if (count($photoMedia) > 1): ?>
                            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                                <?php foreach ($photoMedia as $pIdx => $pm): ?>
                                    <?php $pSrc = !empty($pm['file_path']) ? '/uploads/' . $pm['file_path'] : $pm['media_url']; ?>
                                    <button type="button"
                                            class="gallery-thumb-btn relative w-16 h-16 rounded-xl overflow-hidden border-2 shrink-0 transition-all cursor-pointer <?= $pIdx === 0 ? 'border-blue-600 ring-2 ring-blue-500/30' : 'border-slate-200 opacity-70 hover:opacity-100' ?>"
                                            data-thumb-index="<?= $pIdx ?>"
                                            aria-label="Pilih foto <?= $pIdx + 1 ?>">
                                        <img src="<?= htmlspecialchars($pSrc) ?>" alt="Thumbnail <?= $pIdx + 1 ?>" class="w-full h-full object-cover" loading="lazy">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Video Gallery Section -->
            <?php if (!empty($videoMedia)): ?>
                <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">Galeri Video</h2>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700"><?= count($videoMedia) ?> video</span>
                    </div>
                    <div class="grid grid-cols-1 gap-4">
                        <?php foreach ($videoMedia as $vm): ?>
                            <div class="rounded-xl overflow-hidden border border-slate-200 bg-black">
                                <?= MediaHelper::renderEmbed($vm) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Smart Social Media Embeds Section -->
            <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h2 class="text-lg font-bold text-slate-900">Media Sosial & Review Terkait</h2>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                        <?= count($socialMedia) ?> tautan
                    </span>
                </div>

                <?php if (empty($socialMedia)): ?>
                    <p class="text-sm text-slate-500 py-4 text-center">Belum ada video atau tautan media sosial (TikTok, Instagram, YouTube) yang disematkan.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 gap-6">
                        <?php foreach ($socialMedia as $media): ?>
                            <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50 shadow-xs">
                                <div class="px-3.5 py-2 bg-white border-b border-slate-200 flex items-center justify-between">
                                    <span class="media-tag media-tag-<?= strtolower($media['media_type']) ?>">
                                        <?= htmlspecialchars($media['media_type']) ?>
                                    </span>
                                </div>
                                <div class="p-3">
                                    <?= MediaHelper::renderEmbed($media) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Photo Lightbox Dialog (Prev/Next + Swipe + Keyboard + Report) -->
            <dialog id="photo-lightbox" class="m-auto p-0 bg-transparent max-w-4xl w-[95vw] rounded-2xl backdrop:bg-slate-900/85 backdrop:backdrop-blur-sm">
                <div class="relative bg-slate-950 rounded-2xl overflow-hidden shadow-2xl">
                    <button type="button" id="btn-close-lightbox" class="absolute top-3 right-3 z-20 w-9 h-9 rounded-full bg-black/60 text-white text-xl font-bold flex items-center justify-center hover:bg-black/80 cursor-pointer" aria-label="Tutup foto">&times;</button>
                    <button type="button" id="lightbox-prev-btn" class="hidden absolute left-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/60 hover:bg-black/85 text-white text-2xl font-bold flex items-center justify-center cursor-pointer" aria-label="Foto sebelumnya">&lsaquo;</button>
                    <button type="button" id="lightbox-next-btn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/60 hover:bg-black/85 text-white text-2xl font-bold flex items-center justify-center cursor-pointer" aria-label="Foto berikutnya">&rsaquo;</button>

                    <div class="flex items-center justify-center bg-slate-950">
                        <img id="lightbox-img" src="" alt="Pratinjau foto" class="w-full max-h-[78vh] object-contain select-none">
                    </div>

                    <div class="px-4 py-3 bg-slate-900/95 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-200">
                        <div class="min-w-0 flex-1">
                            <span id="lightbox-counter" class="font-bold text-blue-300 mr-2"></span>
                            <span id="lightbox-caption" class="text-slate-100"></span>
                            <span id="lightbox-uploader" class="text-slate-400 ml-2"></span>
                        </div>
                        <?php if (Auth::check()): ?>
                            <button type="button" id="lightbox-report-btn" class="text-[11px] font-semibold text-slate-300 hover:text-red-400 transition-colors cursor-pointer shrink-0">
                                🚩 Laporkan Foto
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </dialog>

            <!-- Modal Laporkan Foto (Hak Cipta / Konten) -->
            <dialog id="modal-report-media" class="m-auto border-none rounded-3xl p-0 shadow-2xl max-w-md w-[92%] bg-white backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm" aria-labelledby="report-media-title">
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 id="report-media-title" class="text-lg font-extrabold text-slate-900">🚩 Laporkan Foto</h3>
                        <button type="button" class="text-2xl text-slate-400 hover:text-slate-600 leading-none cursor-pointer" onclick="document.getElementById('modal-report-media').close();" aria-label="Tutup">&times;</button>
                    </div>
                    <form id="form-report-media" action="" method="POST" class="space-y-4">
                        <div>
                            <label for="report_media_reason" class="form-label required">Alasan Laporan</label>
                            <select name="reason" id="report_media_reason" class="form-select" required>
                                <option value="copyright">Pelanggaran Hak Cipta (Foto milik saya/pihak lain)</option>
                                <option value="irrelevant">Foto Tidak Relevan / Salah Lokasi</option>
                                <option value="inappropriate">Konten Tidak Pantas / Spam</option>
                                <option value="other">Alasan Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label for="report_media_notes" class="form-label">Keterangan Tambahan (Opsional)</label>
                            <textarea name="notes" id="report_media_notes" rows="3" class="form-control" placeholder="Jelaskan singkat alasan laporan (misal sumber asli foto)..."></textarea>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modal-report-media').close();">Batal</button>
                            <button type="submit" class="btn btn-danger-outline btn-sm">Kirim Laporan</button>
                        </div>
                    </form>
                </div>
            </dialog>

            <!-- Share Link & Blog Embed Section -->
            <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Bagikan Tempat Ini</h2>
                        <p class="text-xs text-slate-500">Bagikan lewat tautan, media sosial, atau sematkan ke Blogspot & WordPress.</p>
                    </div>
                    <button type="button" id="btn-native-share" data-title="<?= htmlspecialchars($location['title']) ?>" data-url="<?= htmlspecialchars($shareUrl) ?>" class="hidden btn btn-primary btn-xs">
                        Bagikan via HP
                    </button>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline btn-sm btn-copy-text" data-copy="<?= htmlspecialchars($shareUrl) ?>" data-label="Salin Link">
                        🔗 Salin Link
                    </button>
                    <a href="https://wa.me/?text=<?= urlencode($shareText . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm bg-emerald-500 text-white hover:bg-emerald-600">
                        WhatsApp
                    </a>
                    <a href="https://twitter.com/intent/tweet?text=<?= $encodedText ?>&url=<?= $encodedUrl ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm bg-slate-900 text-white hover:bg-slate-800">
                        X / Twitter
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $encodedUrl ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm bg-blue-700 text-white hover:bg-blue-800">
                        Facebook
                    </a>
                    <a href="https://t.me/share/url?url=<?= $encodedUrl ?>&text=<?= $encodedText ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm bg-sky-500 text-white hover:bg-sky-600">
                        Telegram
                    </a>
                    <a href="https://www.blogger.com/blog-this.g?u=<?= $encodedUrl ?>&n=<?= urlencode($location['title']) ?>&t=<?= $encodedExcerpt ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm bg-orange-500 text-white hover:bg-orange-600">
                        Blogspot
                    </a>
                    <a href="https://wordpress.com/press-this.php?u=<?= $encodedUrl ?>&t=<?= urlencode($location['title']) ?>&s=<?= $encodedExcerpt ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm bg-cyan-700 text-white hover:bg-cyan-800">
                        WordPress
                    </a>
                    <button type="button" class="btn btn-outline btn-sm btn-copy-text" data-copy="<?= htmlspecialchars($embedSnippet, ENT_QUOTES, 'UTF-8') ?>" data-label="Salin Embed Blog">
                        &lt;/&gt; Salin Embed Blog
                    </button>
                </div>
            </section>

            <!-- Community Reviews & Star Ratings -->
            <section id="reviews-section" class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Ulasan & Skor Bintang Pengguna</h2>
                        <p class="text-xs text-slate-500">Rata-rata <strong>⭐ <?= number_format($avgRating, 1) ?></strong> dari <?= $reviewCount ?> ulasan pengguna Jalan Yuk!</p>
                    </div>
                </div>

                <!-- Review Form -->
                <?php if (Auth::check()): ?>
                    <form action="/locations/<?= $location['id'] ?>/review" method="POST" class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-bold text-slate-800"><?= $myReview ? 'Perbarui Ulasan Anda' : 'Tulis Ulasan & Beri Bintang' ?></span>
                            <div class="star-rating-picker flex flex-row-reverse items-center gap-1" role="radiogroup" aria-label="Pilih skor bintang">
                                <?php $selectedRating = (int)($myReview['rating'] ?? 5); ?>
                                <?php for ($s = 5; $s >= 1; $s--): ?>
                                    <input type="radio" name="rating" id="star-<?= $s ?>" value="<?= $s ?>" class="peer sr-only" <?= $selectedRating === $s ? 'checked' : '' ?> required>
                                    <label for="star-<?= $s ?>" class="text-2xl cursor-pointer text-slate-300 peer-checked:text-amber-400 hover:text-amber-400 transition-colors select-none" title="<?= $s ?> Bintang">&#9733;</label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div>
                            <label for="review_comment" class="sr-only">Komentar Ulasan</label>
                            <textarea name="comment" id="review_comment" rows="3" class="form-control" placeholder="Bagikan pengalaman berkunjung, rasa makanan, harga... Gunakan @username untuk menyebut pengguna lain." required><?= htmlspecialchars($myReview['comment'] ?? '') ?></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?= $myReview ? 'Perbarui Ulasan' : 'Kirim Ulasan' ?>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-100 text-xs sm:text-sm text-blue-900 flex flex-wrap items-center justify-between gap-3">
                        <span>Ingin memberi skor bintang, Love, dan komentar?</span>
                        <a href="/login?redirect=<?= urlencode('/locations/' . $location['id'] . '#reviews-section') ?>" class="btn btn-primary btn-xs">Masuk &amp; Beri Ulasan</a>
                    </div>
                <?php endif; ?>

                <!-- Reviews List (Pinned + Threaded Replies + @Mentions) -->
                <?php if (empty($reviews)): ?>
                    <p class="text-sm text-slate-500 text-center py-6">Belum ada ulasan pengguna. Jadilah yang pertama mengulas tempat ini!</p>
                <?php else: ?>
                    <?php $canPinReviews = Auth::check() && ((int)$location['user_id'] === (int)Auth::id() || Auth::isAdmin() || Auth::isModerator()); ?>
                    <div class="space-y-4">
                        <?php foreach ($reviews as $rev): ?>
                            <?php
                            $revName = !empty($rev['full_name']) ? $rev['full_name'] : $rev['username'];
                            $isPinned = !empty($rev['is_pinned']);
                            $revReplies = $repliesByReview[(int)$rev['id']] ?? [];
                            ?>
                            <div class="p-4 rounded-2xl border space-y-3 <?= $isPinned ? 'border-amber-300 bg-amber-50/40 shadow-xs' : 'border-slate-100 bg-slate-50/50' ?>">
                                <div class="flex items-start justify-between gap-3">
                                    <a href="/u/<?= urlencode($rev['username']) ?>" class="flex items-center gap-2.5 group min-w-0">
                                        <?php if (!empty($rev['avatar_path'])): ?>
                                            <img src="/uploads/avatars/<?= htmlspecialchars($rev['avatar_path']) ?>" alt="<?= htmlspecialchars($revName) ?>" class="w-9 h-9 rounded-full object-cover shrink-0">
                                        <?php else: ?>
                                            <span class="w-9 h-9 rounded-full bg-slate-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0"><?= strtoupper(substr($rev['username'], 0, 1)) ?></span>
                                        <?php endif; ?>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="text-sm font-bold text-slate-900 group-hover:text-blue-600 truncate"><?= htmlspecialchars($revName) ?></span>
                                                <span class="text-[11px] text-slate-400">@<?= htmlspecialchars($rev['username']) ?></span>
                                                <?php if ($isPinned): ?>
                                                    <span class="px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-900 text-[10px] font-extrabold">📌 Disematkan</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-[11px] text-slate-400"><?= date('d M Y, H:i', strtotime($rev['updated_at'] ?? $rev['created_at'])) ?></div>
                                        </div>
                                    </a>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold">
                                            <?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?>
                                        </span>
                                        <?php if ($canPinReviews): ?>
                                            <form action="/locations/reviews/<?= $rev['id'] ?>/pin" method="POST">
                                                <button type="submit" class="px-2 py-0.5 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer <?= $isPinned ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-slate-600 border-slate-200 hover:bg-amber-50' ?>" title="<?= $isPinned ? 'Lepas semat (Unpin)' : 'Sematkan komentar penting (Pin)' ?>">
                                                    📌 <?= $isPinned ? 'Pinned' : 'Pin' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if (Auth::check() && (Auth::id() === (int)$rev['user_id'] || Auth::isAdmin() || Auth::isModerator())): ?>
                                            <form action="/locations/reviews/<?= $rev['id'] ?>/delete" method="POST" onsubmit="return confirm('Hapus ulasan ini?');">
                                                <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-bold px-1.5 py-0.5 cursor-pointer" title="Hapus ulasan">&times;</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="text-sm text-slate-700 leading-relaxed pl-11">
                                    <?= MentionHelper::renderComment($rev['comment']) ?>
                                </div>

                                <!-- Reply Trigger -->
                                <div class="pl-11 flex items-center gap-3">
                                    <?php if (Auth::check()): ?>
                                        <button type="button"
                                                class="text-xs font-bold text-blue-600 hover:underline cursor-pointer"
                                                data-reply-toggle="reply-form-<?= $rev['id'] ?>"
                                                data-reply-target-user="<?= htmlspecialchars($rev['username']) ?>"
                                                data-parent-reply-id="">
                                            💬 Balas
                                        </button>
                                    <?php else: ?>
                                        <a href="/login?redirect=<?= urlencode('/locations/' . $location['id'] . '#reviews-section') ?>" class="text-xs font-semibold text-slate-500 hover:text-blue-600">
                                            💬 Masuk untuk membalas
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($revReplies)): ?>
                                        <span class="text-[11px] text-slate-400"><?= count($revReplies) ?> balasan</span>
                                    <?php endif; ?>
                                </div>

                                <!-- Threaded Replies List -->
                                <?php if (!empty($revReplies)): ?>
                                    <div class="ml-6 sm:ml-11 pl-3.5 border-l-2 border-slate-200 space-y-2.5 pt-1">
                                        <?php foreach ($revReplies as $rp): ?>
                                            <?php $rpName = !empty($rp['full_name']) ? $rp['full_name'] : $rp['username']; ?>
                                            <div class="p-3 rounded-xl bg-white border border-slate-200/80 space-y-1.5">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        <a href="/u/<?= urlencode($rp['username']) ?>" class="inline-flex items-center gap-1.5 group min-w-0">
                                                            <?php if (!empty($rp['avatar_path'])): ?>
                                                                <img src="/uploads/avatars/<?= htmlspecialchars($rp['avatar_path']) ?>" alt="<?= htmlspecialchars($rpName) ?>" class="w-6 h-6 rounded-full object-cover shrink-0">
                                                            <?php else: ?>
                                                                <span class="w-6 h-6 rounded-full bg-blue-600 text-white text-[10px] font-bold inline-flex items-center justify-center shrink-0"><?= strtoupper(substr($rp['username'], 0, 1)) ?></span>
                                                            <?php endif; ?>
                                                            <span class="text-xs font-bold text-slate-900 group-hover:text-blue-600 truncate"><?= htmlspecialchars($rpName) ?></span>
                                                        </a>
                                                        <span class="text-[10px] text-slate-400">&bull; <?= date('d M Y, H:i', strtotime($rp['created_at'])) ?></span>
                                                    </div>

                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <?php if (Auth::check()): ?>
                                                            <button type="button"
                                                                    class="text-[11px] font-semibold text-blue-600 hover:underline cursor-pointer"
                                                                    data-reply-toggle="reply-form-<?= $rev['id'] ?>"
                                                                    data-reply-target-user="<?= htmlspecialchars($rp['username']) ?>"
                                                                    data-parent-reply-id="<?= (int)$rp['id'] ?>">
                                                                Balas
                                                            </button>
                                                        <?php endif; ?>
                                                        <?php if (Auth::check() && (Auth::id() === (int)$rp['user_id'] || (int)$location['user_id'] === (int)Auth::id() || Auth::isAdmin() || Auth::isModerator())): ?>
                                                            <form action="/locations/replies/<?= $rp['id'] ?>/delete" method="POST" onsubmit="return confirm('Hapus balasan ini?');">
                                                                <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-bold cursor-pointer" title="Hapus balasan">&times;</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <?php if (!empty($rp['parent_username'])): ?>
                                                    <div class="text-[11px] text-slate-400">
                                                        ↳ Membalas <a href="/u/<?= urlencode($rp['parent_username']) ?>" class="font-semibold text-slate-600 hover:underline">@<?= htmlspecialchars($rp['parent_username']) ?></a>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                                    <?= MentionHelper::renderComment($rp['comment']) ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Inline Reply Form -->
                                <?php if (Auth::check()): ?>
                                    <form action="/locations/reviews/<?= $rev['id'] ?>/reply" method="POST" id="reply-form-<?= $rev['id'] ?>" class="hidden ml-6 sm:ml-11 p-3 rounded-xl bg-white border border-blue-200 space-y-2">
                                        <input type="hidden" name="parent_reply_id" value="">
                                        <textarea name="comment" rows="2" class="form-control text-xs" placeholder="Tulis balasan Anda... Gunakan @username untuk mention." required></textarea>
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button" class="btn btn-outline btn-xs" data-reply-cancel="reply-form-<?= $rev['id'] ?>">Batal</button>
                                            <button type="submit" class="btn btn-primary btn-xs">Kirim Balasan</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- Sidebar Column: Map & Quick Actions -->
        <aside class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-slate-900">Lokasi & Navigasi</h3>

                <?php if ($location['latitude'] !== null && $location['longitude'] !== null): ?>
                    <div class="flex items-center gap-2 p-2.5 rounded-lg bg-slate-100 text-slate-600 text-xs font-mono">
                        <svg class="w-4 h-4 text-blue-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1 4-10z"></path></svg>
                        <span><?= number_format($location['latitude'], 6) ?>, <?= number_format($location['longitude'], 6) ?></span>
                    </div>

                    <div 
                        id="single-spot-map" 
                        class="single-spot-map" 
                        data-lat="<?= $location['latitude'] ?>" 
                        data-lng="<?= $location['longitude'] ?>" 
                        data-title="<?= htmlspecialchars($location['title']) ?>"
                    ></div>
                <?php else: ?>
                    <p class="text-xs text-slate-400">Koordinat peta belum terisi.</p>
                <?php endif; ?>

                <div>
                    <a href="<?= htmlspecialchars($location['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-block flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                        <span>Buka di Google Maps</span>
                    </a>
                </div>
            </div>

            <!-- Moderator / Owner Actions -->
            <?php if (Auth::canManageLocation($location)): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Kelola Lokasi</h3>
                    <div class="flex flex-col gap-2.5">
                        <a href="/locations/<?= $location['id'] ?>/edit" class="btn btn-outline btn-block flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                            Edit Lokasi & Media
                        </a>

                        <form action="/locations/<?= $location['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus lokasi ini?');">
                            <button type="submit" class="btn btn-danger-outline btn-block flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                Hapus Lokasi
                            </button>
                        </form>
                    </div>

                    <?php if ((Auth::isModerator() || Auth::isAdmin()) && $location['approval_status'] === 'Pending'): ?>
                        <div class="pt-4 border-t border-slate-100 space-y-2">
                            <span class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Tindakan Kurasi:</span>
                            <div class="grid grid-cols-2 gap-2">
                                <form action="/moderator/<?= $location['id'] ?>/approve" method="POST">
                                    <button type="submit" class="btn btn-success btn-sm btn-block">Setujui (ACC)</button>
                                </form>
                                <form action="/moderator/<?= $location['id'] ?>/reject" method="POST">
                                    <button type="submit" class="btn btn-danger-outline btn-sm btn-block">Tolak</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
