<?php
use App\Models\Location;

$pageTitle = mb_strimwidth('Peringkat ' . $category['name'] . ' - Jalan Yuk!', 0, 60, '...');
$metaDescription = mb_strimwidth('Daftar tempat terbaik kategori ' . $category['name'] . ' berdasarkan jumlah Love dan rating komunitas di Jalan Yuk!.', 0, 155, '...');
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="/categories" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-blue-600 transition-colors">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
            Semua Peringkat Kategori
        </a>

        <!-- Category Quick Switcher -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <?php foreach ($categories as $c): ?>
                <a href="/categories/<?= htmlspecialchars($c['slug']) ?>?sort=<?= urlencode($sort) ?>"
                   class="px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap transition-colors <?= (int)$c['id'] === (int)$category['id'] ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100' ?>">
                    <?= htmlspecialchars($c['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <header class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800 mb-2">Top Kategori</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight"><?= htmlspecialchars($category['name']) ?></h1>
            <?php if (!empty($category['description'])): ?>
                <p class="text-xs sm:text-sm text-slate-500 mt-1"><?= htmlspecialchars($category['description']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Sort Pills -->
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-slate-500 uppercase">Urutkan:</span>
            <?php
            $sortOptions = [
                'popular' => '🏆 Terpopuler',
                'likes'   => '❤️ Love Terbanyak',
                'rating'  => '⭐ Bintang Tertinggi',
                'latest'  => '🕒 Terbaru',
            ];
            foreach ($sortOptions as $key => $label):
            ?>
                <a href="/categories/<?= htmlspecialchars($category['slug']) ?>?sort=<?= $key ?>"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors <?= $sort === $key ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>
    </header>

    <?php if (empty($locations)): ?>
        <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center">
            <div class="text-4xl mb-2">📍</div>
            <h2 class="text-lg font-bold text-slate-800">Belum ada tempat di kategori ini</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-5">Jadilah yang pertama mengkurasi tempat favorit pada kategori <?= htmlspecialchars($category['name']) ?>.</p>
            <a href="/locations/create" class="btn btn-primary btn-sm">+ Tambah Tempat</a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($locations as $idx => $loc): ?>
                <?php
                $rank = $idx + 1;
                $medal = $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : '#' . $rank));
                $thumbSrc = Location::resolveThumbnailSrc($loc);
                $curatorName = !empty($loc['author_full_name']) ? $loc['author_full_name'] : $loc['author_name'];
                ?>
                <article class="bg-white rounded-2xl border <?= $rank <= 3 ? 'border-amber-200/90 shadow-md' : 'border-slate-200/80 shadow-sm' ?> p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-4 hover:shadow-lg transition-shadow">
                    <!-- Rank Badge -->
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="w-11 h-11 rounded-2xl flex items-center justify-center font-black <?= $rank === 1 ? 'bg-amber-100 text-amber-700 text-2xl' : ($rank === 2 ? 'bg-slate-200 text-slate-700 text-2xl' : ($rank === 3 ? 'bg-orange-100 text-orange-700 text-2xl' : 'bg-slate-100 text-slate-600 text-sm')) ?>">
                            <?= $medal ?>
                        </div>
                        <a href="/locations/<?= $loc['id'] ?>" class="w-20 h-20 rounded-xl overflow-hidden bg-slate-100 shrink-0 block">
                            <?php if ($thumbSrc): ?>
                                <img src="<?= htmlspecialchars($thumbSrc) ?>" alt="<?= htmlspecialchars($loc['title']) ?>" class="w-full h-full object-cover" loading="lazy">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-slate-400">📍</div>
                            <?php endif; ?>
                        </a>
                    </div>

                    <!-- Content -->
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="/locations/<?= $loc['id'] ?>" class="text-base sm:text-lg font-extrabold text-slate-900 hover:text-blue-600 transition-colors">
                                <?= htmlspecialchars($loc['title']) ?>
                            </a>
                            <?php if (!empty($loc['is_editor_pick'])): ?>
                                <span class="badge bg-amber-400 text-amber-950">✨ Pilihan Editor</span>
                            <?php endif; ?>
                            <?php if (($loc['operational_status'] ?? 'active') === 'permanently_closed'): ?>
                                <span class="badge bg-red-600 text-white">Tutup Permanen</span>
                            <?php elseif (($loc['operational_status'] ?? 'active') === 'temporarily_closed'): ?>
                                <span class="badge bg-amber-500 text-white">Tutup Sementara</span>
                            <?php endif; ?>
                            <?php if ((int)($loc['recommendation_count'] ?? 0) > 0): ?>
                                <span class="badge bg-blue-50 text-blue-700">👍 <?= (int)$loc['recommendation_count'] ?> Rekomendasi</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($loc['description'])): ?>
                            <p class="text-xs sm:text-sm text-slate-600 line-clamp-2"><?= htmlspecialchars(mb_strimwidth($loc['description'], 0, 140, '...')) ?></p>
                        <?php endif; ?>

                        <div class="flex flex-wrap items-center gap-3 pt-1 text-xs text-slate-500">
                            <a href="/u/<?= urlencode($loc['author_name']) ?>" class="inline-flex items-center gap-1.5 hover:text-blue-600 font-semibold text-slate-700">
                                <?php if (!empty($loc['author_avatar'])): ?>
                                    <img src="/uploads/avatars/<?= htmlspecialchars($loc['author_avatar']) ?>" alt="<?= htmlspecialchars($curatorName) ?>" class="w-5 h-5 rounded-full object-cover">
                                <?php else: ?>
                                    <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold inline-flex items-center justify-center"><?= strtoupper(substr($loc['author_name'], 0, 1)) ?></span>
                                <?php endif; ?>
                                <span><?= htmlspecialchars($curatorName) ?></span>
                            </a>
                            <span>&bull;</span>
                            <span class="font-bold text-amber-600">⭐ <?= number_format((float)$loc['avg_rating'], 1) ?> (<?= (int)$loc['review_count'] ?> ulasan)</span>
                            <span>&bull;</span>
                            <span class="font-bold text-rose-600">❤️ <?= (int)$loc['like_count'] ?> Love</span>
                            <?php if (!empty($loc['google_rating'])): ?>
                                <span>&bull;</span>
                                <span class="font-semibold text-slate-600">G-Maps: ⭐ <?= number_format((float)$loc['google_rating'], 1) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="shrink-0 w-full sm:w-auto flex sm:flex-col gap-2">
                        <a href="/locations/<?= $loc['id'] ?>" class="btn btn-primary btn-sm flex-1 sm:flex-none">Buka Detail</a>
                        <a href="<?= htmlspecialchars($loc['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm flex-1 sm:flex-none">Google Maps</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
