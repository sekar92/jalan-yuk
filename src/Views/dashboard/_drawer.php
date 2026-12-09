<?php
use App\Helpers\Auth;

if (!Auth::isModerator() && !Auth::isAdmin()) {
    return;
}

$drawerCurPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$drawerMe = Auth::user();
$drawerIsAdmin = Auth::isAdmin();

$dashboardMenuSections = [
    'Utama & Kurasi' => [
        ['href' => '/dashboard',         'label' => 'Ringkasan & Statistik',   'icon' => '📊', 'adminOnly' => false],
        ['href' => '/moderator/queue',   'label' => 'Kurasi Lokasi',           'icon' => '✅', 'adminOnly' => false],
        ['href' => '/moderator/queue?op_status=needs_verification#verifikasi-tutup', 'label' => 'Verifikasi Tutup', 'icon' => '🚩', 'adminOnly' => false],
        ['href' => '/dashboard/banners', 'label' => 'Banner Tempat Pilihan',   'icon' => '🖼️', 'adminOnly' => false],
    ],
    'Administrasi Sistem' => [
        ['href' => '/admin/users',       'label' => 'Kelola Pengguna',         'icon' => '👥', 'adminOnly' => true],
        ['href' => '/admin/categories',  'label' => 'Master Kategori',         'icon' => '🏷️', 'adminOnly' => true],
        ['href' => '/admin/logs',        'label' => 'Log Aktivitas Sistem',    'icon' => '📜', 'adminOnly' => true],
        ['href' => '/dashboard/pages',   'label' => 'Halaman Landing & Cookie','icon' => '📄', 'adminOnly' => true],
        ['href' => '/dashboard/settings','label' => 'Setting Logo & Email',    'icon' => '⚙️', 'adminOnly' => true],
    ],
    'Akun & Navigasi Cepat' => [
        ['href' => '/u/' . urlencode($drawerMe['username'] ?? ''), 'label' => 'Profil Publik Saya', 'icon' => '🌐', 'adminOnly' => false],
        ['href' => '/profile/edit',      'label' => 'Pengaturan Profil',       'icon' => '👤', 'adminOnly' => false],
        ['href' => '/my-locations',      'label' => 'Tempat Saya',             'icon' => '📍', 'adminOnly' => false],
        ['href' => '/locations/create',  'label' => 'Tambah Tempat Baru',      'icon' => '➕', 'adminOnly' => false],
        ['href' => '/',                  'label' => 'Beranda Jelajah',         'icon' => '🏠', 'adminOnly' => false],
        ['href' => '/map',               'label' => 'Peta Master',             'icon' => '🗺️', 'adminOnly' => false],
        ['href' => '/categories',        'label' => 'Peringkat Kategori',      'icon' => '🏆', 'adminOnly' => false],
    ],
];
?>
<dialog class="dashboard-drawer" id="dashboard-mobile-drawer" aria-labelledby="dashboard-drawer-title">
    <div class="dashboard-drawer-scroller">
        <nav class="dashboard-drawer-sheet" aria-label="Menu Lengkap Dashboard">
            <!-- Drawer Header -->
            <div class="p-4 border-b border-slate-200 bg-slate-50/80 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <?php if (!empty($drawerMe['avatar_path'])): ?>
                        <img src="/uploads/avatars/<?= htmlspecialchars($drawerMe['avatar_path']) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                    <?php else: ?>
                        <span class="w-10 h-10 rounded-full bg-blue-600 text-white font-bold text-sm flex items-center justify-center shrink-0">
                            <?= strtoupper(substr($drawerMe['username'] ?? 'A', 0, 1)) ?>
                        </span>
                    <?php endif; ?>
                    <div class="min-w-0">
                        <div id="dashboard-drawer-title" class="text-sm font-extrabold text-slate-900 truncate">
                            <?= htmlspecialchars(!empty($drawerMe['full_name']) ? $drawerMe['full_name'] : ($drawerMe['username'] ?? 'Dashboard')) ?>
                        </div>
                        <span class="role-pill role-<?= strtolower($drawerMe['role'] ?? 'admin') ?>"><?= htmlspecialchars($drawerMe['role'] ?? '') ?></span>
                    </div>
                </div>
                <button type="button" id="dashboard-drawer-close" class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center text-xl leading-none cursor-pointer shrink-0" aria-label="Tutup menu dashboard" autofocus>&times;</button>
            </div>

            <!-- Drawer Menu Sections -->
            <div class="flex-1 min-h-0 p-3.5 pb-8 space-y-5 overflow-y-auto">
                <?php foreach ($dashboardMenuSections as $sectionTitle => $items): ?>
                    <?php
                    $visibleItems = array_filter($items, static fn($it) => !$it['adminOnly'] || $drawerIsAdmin);
                    if (empty($visibleItems)) continue;
                    ?>
                    <div>
                        <div class="px-3 mb-1.5 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                            <?= htmlspecialchars($sectionTitle) ?>
                        </div>
                        <ul class="space-y-1">
                            <?php foreach ($visibleItems as $item): ?>
                                <?php $isActive = ($drawerCurPath === $item['href']); ?>
                                <li>
                                    <a href="<?= htmlspecialchars($item['href']) ?>"
                                       <?= $isActive ? 'aria-current="page"' : '' ?>
                                       class="flex items-center gap-3 px-3.5 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold transition-colors <?= $isActive ? 'bg-blue-600 text-white shadow-sm border-l-4 border-blue-900' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900' ?>">
                                        <span class="text-base shrink-0" aria-hidden="true"><?= $item['icon'] ?></span>
                                        <span class="truncate"><?= htmlspecialchars($item['label']) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>

                <div class="pt-3 border-t border-slate-200">
                    <a href="/logout" class="flex items-center gap-3 px-3.5 py-2.5 min-h-[44px] rounded-xl text-sm font-bold text-red-600 hover:bg-red-50 transition-colors">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <span>Keluar dari Sistem</span>
                    </a>
                </div>
            </div>
        </nav>
    </div>
</dialog>
