<?php
$pageTitle = 'Peringkat Tempat per Kategori - Jalan Yuk!';
$metaDescription = 'Jelajahi peringkat tempat terbaik berdasarkan kategori, jumlah Love, dan skor bintang ulasan komunitas Jalan Yuk!.';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1 space-y-8">
    <header class="bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-800 text-white rounded-3xl p-6 sm:p-10 shadow-lg">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/15 text-blue-100 mb-3">Leaderboard Kurasi</span>
        <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight mb-2">Peringkat Tempat per Kategori</h1>
        <p class="text-sm sm:text-base text-blue-100 max-w-2xl">Pilih kategori untuk melihat daftar tempat terbaik yang diurutkan berdasarkan jumlah Love dan skor bintang ulasan komunitas Jalan Yuk!</p>
    </header>

    <?php if (empty($categories)): ?>
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center text-slate-500">
            Belum ada kategori tersedia.
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($categories as $cat): ?>
                <a href="/categories/<?= htmlspecialchars($cat['slug']) ?>" class="group bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700">
                                <?= (int)$cat['location_count'] ?> Tempat
                            </span>
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                                <span class="inline-flex items-center gap-1 text-amber-600">⭐ <?= number_format((float)$cat['avg_rating'], 1) ?></span>
                                <span class="inline-flex items-center gap-1 text-rose-600">❤️ <?= (int)$cat['total_likes'] ?></span>
                            </div>
                        </div>
                        <h2 class="text-lg font-extrabold text-slate-900 group-hover:text-blue-600 transition-colors mb-1.5">
                            <?= htmlspecialchars($cat['name']) ?>
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                            <?= htmlspecialchars($cat['description'] ?: 'Lihat peringkat tempat terbaik di kategori ini.') ?>
                        </p>
                    </div>

                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-blue-600">
                        <span>Lihat Peringkat</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
