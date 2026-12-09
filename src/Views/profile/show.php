<?php
use App\Helpers\Auth;
use App\Models\Location;

$displayName = !empty($profileUser['full_name']) ? $profileUser['full_name'] : $profileUser['username'];
$pageTitle = mb_strimwidth($displayName . ' (@' . $profileUser['username'] . ') - Jalan Yuk!', 0, 60, '...');
$metaDescription = mb_strimwidth('Profil kurator ' . $displayName . ' di Jalan Yuk!. Lihat daftar tempat rekomendasi favorit dan statistik kurasinya.', 0, 155, '...');
$ogType = 'profile';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

$isOwnProfile = Auth::check() && Auth::id() === (int)$profileUser['id'];
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1 space-y-8">
    <!-- Profile Header Card -->
    <section class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
                <?php if (!empty($profileUser['avatar_path'])): ?>
                    <img src="/uploads/avatars/<?= htmlspecialchars($profileUser['avatar_path']) ?>" alt="<?= htmlspecialchars($displayName) ?>" class="w-20 h-20 sm:w-24 sm:h-24 rounded-full object-cover border-4 border-blue-50 shadow-md shrink-0">
                <?php else: ?>
                    <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-full bg-gradient-to-br from-blue-600 to-indigo-700 text-white font-black text-3xl flex items-center justify-center shadow-md shrink-0">
                        <?= strtoupper(substr($profileUser['username'], 0, 1)) ?>
                    </div>
                <?php endif; ?>

                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight"><?= htmlspecialchars($displayName) ?></h1>
                        <span class="role-pill role-<?= strtolower($profileUser['role']) ?>"><?= htmlspecialchars($profileUser['role']) ?></span>
                    </div>
                    <p class="text-xs sm:text-sm font-semibold text-slate-500">@<?= htmlspecialchars($profileUser['username']) ?> &bull; Bergabung <?= date('M Y', strtotime($profileUser['created_at'])) ?></p>

                    <?php if (!empty($profileUser['bio'])): ?>
                        <p class="text-sm text-slate-700 max-w-xl leading-relaxed pt-1"><?= nl2br(htmlspecialchars($profileUser['bio'])) ?></p>
                    <?php endif; ?>

                    <!-- Social Media Links -->
                    <?php
                    $socials = [
                        ['key' => 'social_instagram', 'label' => 'Instagram', 'bg' => 'bg-pink-50 text-pink-700 hover:bg-pink-100'],
                        ['key' => 'social_tiktok',    'label' => 'TikTok',    'bg' => 'bg-slate-900 text-white hover:bg-slate-800'],
                        ['key' => 'social_youtube',   'label' => 'YouTube',   'bg' => 'bg-red-50 text-red-700 hover:bg-red-100'],
                        ['key' => 'social_twitter',   'label' => 'X / Twitter','bg' => 'bg-sky-50 text-sky-700 hover:bg-sky-100'],
                        ['key' => 'social_website',   'label' => 'Website / Blog', 'bg' => 'bg-blue-50 text-blue-700 hover:bg-blue-100'],
                    ];
                    $hasSocials = false;
                    foreach ($socials as $s) {
                        if (!empty($profileUser[$s['key']])) { $hasSocials = true; break; }
                    }
                    ?>
                    <?php if ($hasSocials): ?>
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            <?php foreach ($socials as $s): ?>
                                <?php if (!empty($profileUser[$s['key']])): ?>
                                    <a href="<?= htmlspecialchars($profileUser[$s['key']]) ?>" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full text-xs font-bold transition-colors <?= $s['bg'] ?>">
                                        <?= $s['label'] ?> &nearr;
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($isOwnProfile): ?>
                <div class="shrink-0 flex flex-wrap gap-2">
                    <a href="/profile/edit" class="btn btn-primary btn-sm">Edit Profil</a>
                    <a href="/my-locations" class="btn btn-outline btn-sm">Kelola Tempat Saya</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Curator Stats Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 pt-6 border-t border-slate-100">
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 text-center">
                <div class="text-xl sm:text-2xl font-black text-slate-900"><?= $stats['curated_count'] ?></div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mt-0.5">Tempat Dikurasi</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-100 text-center">
                <div class="text-xl sm:text-2xl font-black text-amber-600">⭐ <?= number_format($stats['avg_rating'], 1) ?></div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-800 mt-0.5">Rata-rata Bintang</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-rose-50/70 border border-rose-100 text-center">
                <div class="text-xl sm:text-2xl font-black text-rose-600">❤️ <?= $stats['total_likes'] ?></div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-rose-800 mt-0.5">Total Love</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-blue-50/70 border border-blue-100 text-center">
                <div class="text-xl sm:text-2xl font-black text-blue-700">💬 <?= $stats['total_reviews'] ?></div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-blue-800 mt-0.5">Total Ulasan</div>
            </div>
        </div>
    </section>

    <!-- Highlight: Most Popular Curated Spot -->
    <?php if ($topLocation): ?>
        <?php $topThumb = Location::resolveThumbnailSrc($topLocation); ?>
        <section class="bg-gradient-to-br from-amber-50 via-white to-blue-50 rounded-3xl border border-amber-200/80 p-6 sm:p-8 shadow-sm">
            <div class="flex items-center gap-2 mb-4">
                <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-amber-400 text-amber-950 shadow-xs">🏆 Tempat Paling Terkenal Hasil Kurasi</span>
            </div>
            <div class="flex flex-col md:flex-row gap-6 items-start md:items-center">
                <a href="/locations/<?= $topLocation['id'] ?>" class="w-full md:w-56 h-40 rounded-2xl overflow-hidden bg-slate-100 shrink-0 block shadow-sm">
                    <?php if ($topThumb): ?>
                        <img src="<?= htmlspecialchars($topThumb) ?>" alt="<?= htmlspecialchars($topLocation['title']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-4xl text-slate-400">📍</div>
                    <?php endif; ?>
                </a>
                <div class="flex-1 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="/categories/<?= htmlspecialchars($topLocation['category_slug']) ?>" class="badge badge-category hover:opacity-90"><?= htmlspecialchars($topLocation['category_name']) ?></a>
                        <?php if (!empty($topLocation['is_editor_pick'])): ?>
                            <span class="badge bg-amber-400 text-amber-950">✨ Pilihan Editor</span>
                        <?php endif; ?>
                        <?php if ((int)($topLocation['recommendation_count'] ?? 0) > 0): ?>
                            <span class="badge bg-blue-50 text-blue-700">👍 <?= (int)$topLocation['recommendation_count'] ?> Rekomendasi</span>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                        <a href="/locations/<?= $topLocation['id'] ?>" class="hover:text-blue-600 transition-colors"><?= htmlspecialchars($topLocation['title']) ?></a>
                    </h2>
                    <?php if (!empty($topLocation['description'])): ?>
                        <p class="text-sm text-slate-600 leading-relaxed"><?= htmlspecialchars(mb_strimwidth($topLocation['description'], 0, 180, '...')) ?></p>
                    <?php endif; ?>
                    <div class="flex flex-wrap items-center gap-4 pt-1 text-xs sm:text-sm font-bold">
                        <span class="text-amber-600">⭐ <?= number_format((float)$topLocation['avg_rating'], 1) ?> (<?= (int)$topLocation['review_count'] ?> ulasan)</span>
                        <span class="text-rose-600">❤️ <?= (int)$topLocation['like_count'] ?> Love</span>
                        <?php if (!empty($topLocation['google_rating'])): ?>
                            <span class="text-slate-600">Google Maps: ⭐ <?= number_format((float)$topLocation['google_rating'], 1) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="shrink-0 w-full md:w-auto">
                    <a href="/locations/<?= $topLocation['id'] ?>" class="btn btn-primary w-full md:w-auto">Lihat Detail</a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Tabbed Lists: Kurasi Sendiri vs Wishlist / Sudah Dikunjungi / Favorit -->
    <?php
    $profileTabs = [
        'curated'  => ['label' => 'Tempat Kurasi',     'icon' => '📍', 'items' => $curatedLocations ?? []],
        'wishlist' => ['label' => 'Wishlist',          'icon' => '📌', 'items' => $wishlistLocations ?? []],
        'visited'  => ['label' => 'Sudah Dikunjungi',  'icon' => '✅', 'items' => $visitedLocations ?? []],
        'favorite' => ['label' => 'Favorit',           'icon' => '⭐', 'items' => $favoriteLocations ?? []],
    ];
    $currentTabKey = $activeTab ?? 'curated';
    $currentTabInfo = $profileTabs[$currentTabKey] ?? $profileTabs['curated'];
    $tabLocations = $currentTabInfo['items'];
    $profileBaseUrl = '/u/' . urlencode($profileUser['username']);
    ?>
    <section class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <?php foreach ($profileTabs as $tKey => $tData): ?>
                    <?php $isAct = ($tKey === $currentTabKey); ?>
                    <a href="<?= $profileBaseUrl ?>?tab=<?= $tKey ?>"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs sm:text-sm font-bold whitespace-nowrap transition-all <?= $isAct ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100' ?>">
                        <span><?= $tData['icon'] ?></span>
                        <span><?= htmlspecialchars($tData['label']) ?></span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] <?= $isAct ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' ?>"><?= count($tData['items']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (empty($tabLocations)): ?>
            <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center text-slate-500 text-sm">
                <?php if ($currentTabKey === 'curated'): ?>
                    Pengguna ini belum memiliki tempat terpublikasi.
                <?php else: ?>
                    Belum ada tempat yang ditandai sebagai <strong><?= htmlspecialchars($currentTabInfo['label']) ?></strong>.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($tabLocations as $loc): ?>
                    <?php $thumb = Location::resolveThumbnailSrc($loc); ?>
                    <article class="group bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-200 flex flex-col">
                        <a href="/locations/<?= $loc['id'] ?>" class="relative h-44 w-full bg-slate-100 overflow-hidden block">
                            <?php if ($thumb): ?>
                                <img src="<?= htmlspecialchars($thumb) ?>" alt="<?= htmlspecialchars($loc['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-3xl text-slate-400">📍</div>
                            <?php endif; ?>
                            <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-1.5 pointer-events-none">
                                <span class="badge badge-category shadow-sm"><?= htmlspecialchars($loc['category_name']) ?></span>
                                <?php if (!empty($loc['is_editor_pick'])): ?>
                                    <span class="badge bg-amber-400 text-amber-950 shadow-sm">✨ Editor</span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 group-hover:text-blue-600 line-clamp-1 mb-1">
                                    <a href="/locations/<?= $loc['id'] ?>"><?= htmlspecialchars($loc['title']) ?></a>
                                </h3>
                                <?php if ($currentTabKey !== 'curated' && !empty($loc['author_name'])): ?>
                                    <div class="text-[11px] text-slate-500 mb-1.5">
                                        Kurator: <a href="/u/<?= urlencode($loc['author_name']) ?>" class="font-semibold text-blue-600 hover:underline">@<?= htmlspecialchars($loc['author_name']) ?></a>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($loc['description'])): ?>
                                    <p class="text-xs text-slate-600 line-clamp-2"><?= htmlspecialchars(mb_strimwidth($loc['description'], 0, 100, '...')) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold">
                                <div class="flex items-center gap-3">
                                    <span class="text-amber-600">⭐ <?= number_format((float)$loc['avg_rating'], 1) ?></span>
                                    <span class="text-rose-600">❤️ <?= (int)$loc['like_count'] ?></span>
                                </div>
                                <a href="/locations/<?= $loc['id'] ?>" class="text-blue-600 hover:underline">Detail &rarr;</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
