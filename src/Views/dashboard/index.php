<?php
use App\Config\AppInfo;
use App\Helpers\Auth;

$pageTitle = 'Dashboard ' . (Auth::isAdmin() ? 'Admin' : 'Moderator') . ' - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
    <div class="flex flex-col lg:flex-row gap-6">
        <?php require_once __DIR__ . '/_sidebar.php'; ?>

        <div class="flex-1 min-w-0 space-y-6">
            <!-- Header -->
            <header class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 mb-1.5">
                        Panel <?= Auth::isAdmin() ? 'Super Admin' : 'Moderator' ?>
                    </span>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dashboard &amp; Statistik Sistem</h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Ringkasan kurasi tempat, statistik kategori, pengguna, dan aktivitas terbaru.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="/moderator/queue" class="btn btn-primary btn-sm">Antrean Kurasi (<?= $locStats['pending'] ?>)</a>
                    <a href="/moderator/queue?op_status=needs_verification#verifikasi-tutup" class="btn btn-sm <?= !empty($needsVerificationCount) ? 'bg-orange-500 text-white hover:bg-orange-600' : 'btn-outline' ?>">
                        🚩 Verifikasi Tutup (<?= (int)($needsVerificationCount ?? 0) ?>)
                    </a>
                    <a href="/dashboard/banners" class="btn btn-outline btn-sm">Atur Banner</a>
                </div>
            </header>

            <!-- KPI Cards -->
            <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Tempat</div>
                    <div class="text-3xl font-black text-slate-900 mt-1"><?= $locStats['total'] ?></div>
                    <div class="flex flex-wrap gap-1.5 mt-2 text-[11px] font-bold">
                        <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full"><?= $locStats['published'] ?> Terbit</span>
                        <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full"><?= $locStats['pending'] ?> Pending</span>
                        <span class="text-red-700 bg-red-50 px-2 py-0.5 rounded-full"><?= $locStats['rejected'] ?> Ditolak</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Pengguna</div>
                    <div class="text-3xl font-black text-blue-700 mt-1"><?= $userStats['total'] ?></div>
                    <div class="flex flex-wrap gap-1.5 mt-2 text-[11px] font-semibold text-slate-600">
                        <span><?= $userStats['admin'] ?> Admin</span> &bull;
                        <span><?= $userStats['moderator'] ?> Mod</span> &bull;
                        <span><?= $userStats['contributor'] ?> User</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Interaksi Komunitas</div>
                    <div class="text-3xl font-black text-amber-600 mt-1">⭐ <?= number_format((float)($engRow['avg_rating'] ?? 0), 1) ?></div>
                    <div class="text-[11px] font-semibold text-slate-600 mt-2">
                        💬 <?= (int)($engRow['total_reviews'] ?? 0) ?> Ulasan &bull; ❤️ <?= (int)($engRow['total_likes'] ?? 0) ?> Love
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Galeri &amp; Promosi</div>
                    <div class="text-3xl font-black text-indigo-700 mt-1"><?= (int)($engRow['total_photos'] ?? 0) + (int)($engRow['total_videos'] ?? 0) ?></div>
                    <div class="text-[11px] font-semibold text-slate-600 mt-2">
                        📷 <?= (int)($engRow['total_photos'] ?? 0) ?> Foto &bull; 🎬 <?= (int)($engRow['total_videos'] ?? 0) ?> Video &bull; 🖼️ <?= (int)($engRow['active_banners'] ?? 0) ?> Banner
                    </div>
                </div>
            </section>

            <!-- Category Statistics Table -->
            <section class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden" data-bulk-table>
                <div class="p-5 sm:p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Statistik Tempat per Kategori</h2>
                        <p class="text-xs text-slate-500">Distribusi tempat yang terbit, menunggu kurasi, ditolak, beserta skor komunitas.</p>
                    </div>
                    <?php if (Auth::isAdmin()): ?>
                        <a href="/admin/categories" class="text-xs font-bold text-blue-600 hover:underline">Kelola Kategori &rarr;</a>
                    <?php endif; ?>
                </div>
                <?php if (Auth::isAdmin()): ?>
                    <form id="bulk-form-dash-categories" action="/admin/categories/bulk-action" method="POST" data-bulk-form class="px-4 sm:px-5 py-3 bg-slate-50/90 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <input type="hidden" name="page" value="<?= (int)($currentPage ?? 1) ?>">
                        <div class="flex items-center gap-2 text-xs text-slate-600">
                            <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full bg-slate-200 text-slate-700 font-bold" data-bulk-count>0</span>
                            <span>kategori dipilih</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <select name="bulk_action" class="form-select text-xs py-1.5 w-auto min-w-[160px]" data-bulk-action-select required>
                                <option value="">-- Pilih Aksi Massal --</option>
                                <option value="delete" data-confirm="Hapus kategori yang dipilih? Kategori yang masih memiliki lokasi akan dilewati.">Hapus Kategori Terpilih</option>
                            </select>
                            <button type="submit" class="btn btn-danger-outline btn-xs" data-bulk-submit disabled>Terapkan</button>
                        </div>
                    </form>
                <?php endif; ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <?php if (Auth::isAdmin()): ?>
                                    <th class="pl-5 pr-2 py-3 w-10">
                                        <input type="checkbox" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" data-bulk-select-all aria-label="Pilih semua kategori di halaman ini">
                                    </th>
                                <?php endif; ?>
                                <th class="px-5 py-3">Kategori</th>
                                <th class="px-4 py-3 text-center">Terbit</th>
                                <th class="px-4 py-3 text-center">Pending</th>
                                <th class="px-4 py-3 text-center">Ditolak</th>
                                <th class="px-4 py-3 text-center">Love</th>
                                <th class="px-4 py-3 text-center">Skor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($categoryStats as $cs): ?>
                                <?php $pct = $locStats['total'] > 0 ? round(((int)$cs['total_count'] / $locStats['total']) * 100) : 0; ?>
                                <tr class="hover:bg-slate-50/70">
                                    <?php if (Auth::isAdmin()): ?>
                                        <td class="pl-5 pr-2 py-3.5">
                                            <input type="checkbox" name="ids[]" value="<?= $cs['id'] ?>" form="bulk-form-dash-categories" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" data-bulk-checkbox aria-label="Pilih kategori <?= htmlspecialchars($cs['name']) ?>">
                                        </td>
                                    <?php endif; ?>
                                    <td class="px-5 py-3.5">
                                        <a href="/categories/<?= htmlspecialchars($cs['slug']) ?>" class="font-bold text-slate-900 hover:text-blue-600"><?= htmlspecialchars($cs['name']) ?></a>
                                        <div class="w-full max-w-[160px] h-1.5 bg-slate-100 rounded-full mt-1.5 overflow-hidden">
                                            <div class="h-full bg-blue-600 rounded-full" style="width: <?= $pct ?>%"></div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-bold text-emerald-700"><?= (int)$cs['published_count'] ?></td>
                                    <td class="px-4 py-3.5 text-center font-bold text-amber-600"><?= (int)$cs['pending_count'] ?></td>
                                    <td class="px-4 py-3.5 text-center font-bold text-red-600"><?= (int)$cs['rejected_count'] ?></td>
                                    <td class="px-4 py-3.5 text-center font-bold text-rose-600">❤️ <?= (int)$cs['total_likes'] ?></td>
                                    <td class="px-4 py-3.5 text-center font-bold text-amber-600">⭐ <?= number_format((float)$cs['avg_rating'], 1) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php require __DIR__ . '/_table_pagination.php'; ?>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <!-- Pending Moderation Quick List -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-slate-900">Antrean Kurasi Terbaru</h2>
                        <a href="/moderator/queue" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua &rarr;</a>
                    </div>
                    <?php if (empty($pendingQueue)): ?>
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                            Semua kiriman lokasi sudah ditinjau!
                        </div>
                    <?php else: ?>
                        <div class="space-y-2.5">
                            <?php foreach ($pendingQueue as $pq): ?>
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="/locations/<?= $pq['id'] ?>" class="text-sm font-bold text-slate-900 hover:text-blue-600 truncate block"><?= htmlspecialchars($pq['title']) ?></a>
                                        <div class="text-[11px] text-slate-500">Oleh <?= htmlspecialchars($pq['author_name']) ?> &bull; <?= htmlspecialchars($pq['category_name']) ?></div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <form action="/moderator/<?= $pq['id'] ?>/approve" method="POST">
                                            <button type="submit" class="btn btn-success btn-xs">ACC</button>
                                        </form>
                                        <form action="/moderator/<?= $pq['id'] ?>/reject" method="POST">
                                            <button type="submit" class="btn btn-danger-outline btn-xs">Tolak</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Top Curators -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900">Kurator Paling Aktif</h2>
                    <div class="space-y-2.5">
                        <?php foreach ($topCurators as $tc): ?>
                            <?php $tcName = !empty($tc['full_name']) ? $tc['full_name'] : $tc['username']; ?>
                            <a href="/u/<?= urlencode($tc['username']) ?>" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-blue-50/60 border border-slate-200/70 transition-colors">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <?php if (!empty($tc['avatar_path'])): ?>
                                        <img src="/uploads/avatars/<?= htmlspecialchars($tc['avatar_path']) ?>" alt="<?= htmlspecialchars($tcName) ?>" class="w-8 h-8 rounded-full object-cover shrink-0">
                                    <?php else: ?>
                                        <span class="w-8 h-8 rounded-full bg-blue-600 text-white text-xs font-bold inline-flex items-center justify-center shrink-0"><?= strtoupper(substr($tc['username'], 0, 1)) ?></span>
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <div class="text-xs sm:text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($tcName) ?></div>
                                        <div class="text-[11px] text-slate-500">@<?= htmlspecialchars($tc['username']) ?></div>
                                    </div>
                                </div>
                                <div class="text-right text-xs font-bold shrink-0">
                                    <div class="text-blue-700"><?= (int)$tc['curated_count'] ?> tempat</div>
                                    <div class="text-rose-600 text-[11px]">❤️ <?= (int)$tc['total_likes'] ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <?php if (Auth::isAdmin()): ?>
                <!-- Admin Only: System Info & GitHub Update Log -->
                <section class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-3xl p-6 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="text-base font-extrabold">Jalan Yuk!</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/20 text-blue-200 border border-blue-400/30">v<?= htmlspecialchars(AppInfo::VERSION) ?></span>
                        </div>
                        <p class="text-xs text-slate-300">
                            PHP <?= htmlspecialchars(PHP_VERSION) ?> &bull; Driver Database: <strong class="uppercase text-white"><?= htmlspecialchars($activeDriver) ?></strong> &bull; Rilis <?= htmlspecialchars(AppInfo::RELEASE_DATE) ?>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="<?= htmlspecialchars(AppInfo::GITHUB_CHANGELOG) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-slate-900 hover:bg-blue-50 text-xs font-bold transition-colors shadow-sm">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
                            <span>Log Pembaruan (GitHub)</span>
                        </a>
                        <a href="/admin/logs" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold transition-colors">
                            Buka Log Sistem &rarr;
                        </a>
                    </div>
                </section>

                <!-- Admin Recent Activity Logs Preview -->
                <?php if (!empty($recentLogs)): ?>
                    <section class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-extrabold text-slate-900">Aktivitas Sistem Terbaru</h2>
                            <a href="/admin/logs" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua Log &rarr;</a>
                        </div>
                        <div class="divide-y divide-slate-100 text-xs">
                            <?php foreach ($recentLogs as $rl): ?>
                                <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold text-slate-800"><?= htmlspecialchars($rl['username'] ?? 'Tamu') ?></span>
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] mx-1"><?= htmlspecialchars($rl['action']) ?></span>
                                        <span class="text-slate-600"><?= htmlspecialchars($rl['description'] ?? '') ?></span>
                                    </div>
                                    <span class="text-slate-400 font-mono text-[11px]"><?= date('d M H:i', strtotime($rl['created_at'])) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
