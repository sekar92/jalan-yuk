<?php
$pageTitle = 'Jalan Yuk! - Simpan Link Google Maps & Wishlist Lokasi';
$metaDescription = 'Kelola link Google Maps, catatan detail, kategori khusus, hingga embed video TikTok, Instagram, dan YouTube dalam satu aplikasi web praktis.';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

$activeCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$activeOpStatus = $_GET['op_status'] ?? '';
$activeMyStatus = \App\Helpers\Auth::check() ? ($_GET['my_status'] ?? '') : '';
$activeEditorPick = !empty($_GET['editor_pick']);
$activeShowClosed = !empty($_GET['show_closed']);
$activeSort = $_GET['sort'] ?? 'default';
$searchQuery = $_GET['q'] ?? '';

$buildHomeUrl = static function (array $overrides = []) use ($activeCategory, $activeOpStatus, $activeMyStatus, $activeEditorPick, $activeShowClosed, $activeSort, $searchQuery): string {
    $params = [
        'category' => $activeCategory ?: null,
        'op_status' => $activeOpStatus ?: null,
        'my_status' => $activeMyStatus ?: null,
        'editor_pick' => $activeEditorPick ? '1' : null,
        'show_closed' => $activeShowClosed ? '1' : null,
        'sort' => ($activeSort && $activeSort !== 'default') ? $activeSort : null,
        'q' => $searchQuery !== '' ? $searchQuery : null,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v ?: null;
    }
    $clean = array_filter($params, static fn($v) => $v !== null && $v !== '');
    return '/' . (!empty($clean) ? '?' . http_build_query($clean) : '');
};
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex-1">
    <!-- Hero Search Section -->
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-800 text-white p-6 sm:p-12 shadow-xl <?= !empty($featuredBanners) ? 'mb-6' : 'mb-8' ?>">
        <!-- Subtle decorative glow circles -->
        <div class="absolute -right-20 -bottom-20 w-80 h-80 rounded-full bg-white/5 pointer-events-none" aria-hidden="true"></div>
        <div class="absolute -left-16 -top-16 w-64 h-64 rounded-full bg-white/5 pointer-events-none" aria-hidden="true"></div>

        <div class="relative max-w-2xl z-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/15 backdrop-blur-md text-blue-100 tracking-wide mb-4">
                Teman Kurasi Lokasi & Wisata
            </span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight mb-3">
                Simpan, Tandai & Jelajahi Lokasi Favoritmu
            </h1>
            <p class="text-base sm:text-lg text-blue-100 font-normal leading-relaxed mb-6">
                Kumpulkan link Google Maps, review media sosial TikTok & Instagram, serta tips lifehack tempat seru dalam satu platform terpusat.
            </p>

            <!-- Search Form with Full-Text Search -->
            <search class="block w-full">
                <form action="/" method="GET" class="w-full">
                    <?php if ($activeCategory): ?>
                        <input type="hidden" name="category" value="<?= $activeCategory ?>">
                    <?php endif; ?>
                    <?php if ($activeOpStatus): ?>
                        <input type="hidden" name="op_status" value="<?= htmlspecialchars($activeOpStatus) ?>">
                    <?php endif; ?>
                    <?php if ($activeMyStatus): ?>
                        <input type="hidden" name="my_status" value="<?= htmlspecialchars($activeMyStatus) ?>">
                    <?php endif; ?>
                    <?php if ($activeEditorPick): ?>
                        <input type="hidden" name="editor_pick" value="1">
                    <?php endif; ?>
                    <?php if ($activeShowClosed): ?>
                        <input type="hidden" name="show_closed" value="1">
                    <?php endif; ?>

                    <div class="flex items-center gap-1.5 bg-white rounded-full p-1.5 sm:p-2 shadow-2xl border border-white/20 w-full">
                        <div class="pl-3 pr-1 sm:pl-3.5 sm:pr-2 text-slate-400 shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </div>
                        <input 
                            type="search" 
                            name="q" 
                            value="<?= htmlspecialchars($searchQuery) ?>" 
                            placeholder="Cari tempat, kuliner, atau tips..."
                            enterkeyhint="search"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            class="min-w-0 flex-1 bg-transparent border-none outline-none text-slate-800 text-base placeholder-slate-400 px-1.5 py-1.5 [&::-webkit-search-cancel-button]:hidden"
                            aria-label="Pencarian tempat"
                        >
                        <?php if (!empty($searchQuery)): ?>
                            <a href="/<?= $activeCategory ? '?category=' . $activeCategory : '' ?>" class="shrink-0 w-8 h-8 inline-flex items-center justify-center rounded-full text-slate-400 hover:text-slate-600 hover:bg-slate-100 text-xl leading-none" aria-label="Hapus pencarian" title="Hapus pencarian">&times;</a>
                        <?php endif; ?>
                        <button type="submit" class="shrink-0 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-semibold text-sm px-5 sm:px-6 py-2.5 min-h-[44px] rounded-full transition-colors duration-150 shadow-md">
                            Cari
                        </button>
                    </div>
                </form>
            </search>
        </div>
    </section>

    <!-- Promoted / Featured Hero Banner Carousel (if configured in Dashboard) -->
    <?php if (!empty($featuredBanners)): ?>
        <section class="relative overflow-hidden rounded-3xl shadow-xl mb-8 bg-slate-900 text-white" id="featured-hero-carousel">
            <?php foreach ($featuredBanners as $bIdx => $fb): ?>
                <?php $fbImg = \App\Models\FeaturedBanner::resolveBannerImage($fb); ?>
                <div class="featured-banner-slide relative min-h-[260px] sm:min-h-[320px] flex items-end <?= $bIdx === 0 ? '' : 'hidden' ?>" data-slide-index="<?= $bIdx ?>">
                    <?php if ($fbImg): ?>
                        <img src="<?= htmlspecialchars($fbImg) ?>" alt="<?= htmlspecialchars($fb['headline'] ?: $fb['location_title']) ?>" class="absolute inset-0 w-full h-full object-cover">
                    <?php endif; ?>
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/55 to-slate-900/20"></div>
                    <div class="relative z-10 p-6 sm:p-10 w-full flex flex-col md:flex-row md:items-end justify-between gap-4">
                        <div class="max-w-2xl space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-amber-400 text-amber-950 shadow-sm">
                                    ✨ <?= htmlspecialchars($fb['badge_text'] ?: 'Tempat Pilihan') ?>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/15 backdrop-blur-md text-white">
                                    <?= htmlspecialchars($fb['category_name']) ?>
                                </span>
                            </div>
                            <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                                <?= htmlspecialchars($fb['headline'] ?: $fb['location_title']) ?>
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-200 line-clamp-2">
                                <?= htmlspecialchars($fb['subheadline'] ?: mb_strimwidth((string)$fb['location_description'], 0, 160, '...')) ?>
                            </p>
                            <div class="flex flex-wrap items-center gap-3 text-xs font-bold pt-1">
                                <span class="text-amber-300">⭐ <?= number_format((float)$fb['avg_rating'], 1) ?></span>
                                <span class="text-rose-300">❤️ <?= (int)$fb['like_count'] ?> Love</span>
                                <?php if (!empty($fb['google_rating'])): ?>
                                    <span class="text-slate-200">Google Maps: ⭐ <?= number_format((float)$fb['google_rating'], 1) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="shrink-0">
                            <a href="/locations/<?= $fb['location_id'] ?>" class="btn btn-primary btn-lg shadow-lg">
                                Jelajahi Tempat &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (count($featuredBanners) > 1): ?>
                <div class="absolute top-4 right-4 z-20 flex items-center gap-1.5">
                    <button type="button" id="banner-prev-btn" class="w-8 h-8 rounded-full bg-black/45 hover:bg-black/70 text-white flex items-center justify-center text-sm font-bold cursor-pointer" aria-label="Banner sebelumnya">&lsaquo;</button>
                    <button type="button" id="banner-next-btn" class="w-8 h-8 rounded-full bg-black/45 hover:bg-black/70 text-white flex items-center justify-center text-sm font-bold cursor-pointer" aria-label="Banner berikutnya">&rsaquo;</button>
                </div>
                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5">
                    <?php foreach ($featuredBanners as $bIdx => $fb): ?>
                        <button type="button" class="banner-dot w-2.5 h-2.5 rounded-full transition-all cursor-pointer <?= $bIdx === 0 ? 'bg-white w-6' : 'bg-white/40 hover:bg-white/70' ?>" data-dot-index="<?= $bIdx ?>" aria-label="Slide <?= $bIdx + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Filter & Categories Bar -->
    <section class="space-y-4 mb-8">
        <!-- Horizontal Scrollable Category Chips -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
            <a href="<?= htmlspecialchars($buildHomeUrl(['category' => null])) ?>" 
               class="px-4 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition-all duration-150 <?= empty($activeCategory) ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 hover:text-slate-900' ?>">
                Semua Kategori
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= htmlspecialchars($buildHomeUrl(['category' => (int)$cat['id']])) ?>" 
                   class="px-4 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition-all duration-150 <?= $activeCategory === (int)$cat['id'] ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 hover:text-slate-900' ?>">
                    <?= htmlspecialchars($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Combination Filter Bar (Kurasi, Operasional, Status Personal & Peta) -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Kurasi:</span>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['editor_pick' => null, 'sort' => null])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= !$activeEditorPick && $activeSort === 'default' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        Semua
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['editor_pick' => $activeEditorPick ? null : '1'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeEditorPick ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        ✨ Pilihan Editor
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['sort' => $activeSort === 'recommended' ? null : 'recommended'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeSort === 'recommended' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        👍 Paling Direkomendasikan
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['op_status' => $activeOpStatus === 'active' ? null : 'active'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeOpStatus === 'active' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        ● Sedang Buka
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['show_closed' => $activeShowClosed ? null : '1'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeShowClosed ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        <?= $activeShowClosed ? '✓ Termasuk Tutup Permanen' : 'Tampilkan Tutup Permanen' ?>
                    </a>
                </div>

                <div>
                    <a href="/map" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition-colors duration-150">
                        <svg class="w-4 h-4 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon><line x1="8" y1="2" x2="8" y2="18"></line><line x1="16" y1="6" x2="16" y2="22"></line></svg>
                        <span>Buka Peta Penuh</span>
                    </a>
                </div>
            </div>

            <?php if (\App\Helpers\Auth::check()): ?>
                <div class="pt-2.5 border-t border-slate-100 flex items-center gap-1.5 flex-wrap">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Daftar Saya:</span>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['my_status' => null])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= empty($activeMyStatus) ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        Semua
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['my_status' => 'wishlist'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeMyStatus === 'wishlist' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        📌 Wishlist Saya
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['my_status' => 'visited'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeMyStatus === 'visited' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        ✅ Sudah Dikunjungi
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['my_status' => 'favorite'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeMyStatus === 'favorite' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        ⭐ Favorit Saya
                    </a>
                    <a href="<?= htmlspecialchars($buildHomeUrl(['my_status' => 'recommended'])) ?>"
                       class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors <?= $activeMyStatus === 'recommended' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        👍 Direkomendasikan
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Location Cards Section -->
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 flex items-center gap-2.5">
                <?php if (!empty($searchQuery)): ?>
                    Hasil Pencarian: "<span class="text-blue-600"><?= htmlspecialchars($searchQuery) ?></span>"
                <?php else: ?>
                    Daftar Tempat Terbaru Jalan Yuk!
                <?php endif; ?>
                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-slate-200 text-slate-700"><?= (int)($totalItems ?? count($locations)) ?> tempat</span>
            </h2>
        </div>

        <?php if (empty($locations)): ?>
            <div class="text-center py-16 px-4 bg-white rounded-3xl border border-dashed border-slate-300 shadow-sm">
                <div class="text-5xl mb-3">📍</div>
                <h3 class="text-lg font-bold text-slate-800 mb-1">Belum Ada Tempat Ditemukan</h3>
                <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">Coba gunakan kata kunci lain atau bersihkan filter pencarian Anda.</p>
                <div class="flex items-center justify-center gap-3">
                    <a href="/" class="btn btn-outline btn-sm">Reset Filter</a>
                    <a href="/locations/create" class="btn btn-primary btn-sm">+ Tambah Tempat Baru</a>
                </div>
            </div>
        <?php else: ?>
            <div id="explore-locations-grid"
                 class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6"
                 data-current-page="<?= (int)($currentPage ?? 1) ?>"
                 data-total-pages="<?= (int)($totalPages ?? 1) ?>">
                <?php foreach ($locations as $loc): ?>
                    <?php require __DIR__ . '/_location_card.php'; ?>
                <?php endforeach; ?>
            </div>

            <!-- Scroll Auto-Load Indicator & Sentinel -->
            <div id="explore-scroll-sentinel" class="py-4 flex flex-col items-center justify-center gap-2 text-xs text-slate-500 <?= ($currentPage ?? 1) < ($totalPages ?? 1) ? '' : 'hidden' ?>">
                <div id="explore-scroll-loader" class="hidden items-center gap-2 px-4 py-2 rounded-full bg-white border border-slate-200 shadow-sm font-semibold text-blue-600">
                    <svg class="w-4 h-4 icon-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M21 12a9 9 0 1 1-6.219-8.56"></path></svg>
                    <span>Memuat tempat lainnya...</span>
                </div>
                <button type="button" id="btn-explore-load-more" class="btn btn-outline btn-xs">
                    Muat Lebih Banyak Tempat
                </button>
            </div>
            <div id="explore-scroll-done" class="py-2 text-center text-xs text-slate-400 font-medium <?= ($currentPage ?? 1) >= ($totalPages ?? 1) && ($totalItems ?? 0) > 0 ? '' : 'hidden' ?>">
                Semua tempat rekomendasi sudah ditampilkan ✓
            </div>

            <!-- Responsive Pagination Bar -->
            <div id="explore-pagination" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <?php require dirname(__DIR__) . '/dashboard/_table_pagination.php'; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
