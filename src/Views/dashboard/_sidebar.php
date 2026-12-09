<?php
use App\Helpers\Auth;
$curPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$me = Auth::user();
$isAdmin = Auth::isAdmin();

$sidebarSections = [
    'Menu Utama' => [
        ['href' => '/dashboard',         'label' => 'Ringkasan & Statistik',   'icon' => '📊', 'adminOnly' => false],
        ['href' => '/moderator/queue',   'label' => 'Kurasi Lokasi',           'icon' => '✅', 'adminOnly' => false],
        ['href' => '/moderator/queue?op_status=needs_verification#verifikasi-tutup', 'label' => 'Verifikasi Tutup', 'icon' => '🚩', 'adminOnly' => false],
        ['href' => '/dashboard/banners', 'label' => 'Banner Tempat Pilihan',   'icon' => '🖼️', 'adminOnly' => false],
    ],
    'Administrasi' => [
        ['href' => '/admin/users',       'label' => 'Kelola Pengguna',         'icon' => '👥', 'adminOnly' => true],
        ['href' => '/admin/categories',  'label' => 'Master Kategori',         'icon' => '🏷️', 'adminOnly' => true],
        ['href' => '/admin/logs',        'label' => 'Log Aktivitas Sistem',    'icon' => '📜', 'adminOnly' => true],
        ['href' => '/dashboard/pages',   'label' => 'Halaman Landing & Cookie','icon' => '📄', 'adminOnly' => true],
        ['href' => '/dashboard/settings','label' => 'Setting Logo & Email',    'icon' => '⚙️', 'adminOnly' => true],
    ],
    'Akun Saya' => [
        ['href' => '/profile/edit',      'label' => 'Pengaturan Profil',       'icon' => '👤', 'adminOnly' => false],
        ['href' => '/my-locations',      'label' => 'Tempat Saya',             'icon' => '📍', 'adminOnly' => false],
    ],
];

$activeItemLabel = 'Dashboard';
$activeItemIcon = '📊';
foreach ($sidebarSections as $secItems) {
    foreach ($secItems as $it) {
        if ($curPath === $it['href']) {
            $activeItemLabel = $it['label'];
            $activeItemIcon = $it['icon'];
            break 2;
        }
    }
}
?>

<!-- Mobile / Tablet Hamburger Trigger Bar (< 1024px) -->
<div class="lg:hidden bg-white rounded-2xl border border-slate-200/80 p-3 shadow-sm flex items-center justify-between gap-3">
    <button
        type="button"
        data-open-dashboard-drawer
        aria-label="Buka Menu Dashboard"
        aria-expanded="false"
        aria-controls="dashboard-mobile-drawer"
        class="inline-flex items-center gap-2.5 px-3.5 py-2.5 min-h-[44px] rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-xs sm:text-sm font-bold shadow-xs cursor-pointer transition-colors shrink-0"
    >
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
        <span>Menu Dashboard</span>
    </button>

    <div class="flex items-center gap-2 min-w-0 text-right">
        <div class="min-w-0">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Halaman Aktif</div>
            <div class="text-xs sm:text-sm font-extrabold text-slate-800 truncate">
                <span aria-hidden="true"><?= $activeItemIcon ?></span>
                <span><?= htmlspecialchars($activeItemLabel) ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Desktop Sticky Sidebar (>= 1024px) -->
<aside class="hidden lg:block lg:w-64 shrink-0" aria-label="Sidebar Dashboard">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm space-y-4 lg:sticky lg:top-20">
        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
            <?php if (!empty($me['avatar_path'])): ?>
                <img src="/uploads/avatars/<?= htmlspecialchars($me['avatar_path']) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
            <?php else: ?>
                <span class="w-10 h-10 rounded-full bg-blue-600 text-white font-bold text-sm flex items-center justify-center shrink-0">
                    <?= strtoupper(substr($me['username'] ?? 'A', 0, 1)) ?>
                </span>
            <?php endif; ?>
            <div class="min-w-0">
                <div class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars(!empty($me['full_name']) ? $me['full_name'] : ($me['username'] ?? '')) ?></div>
                <span class="role-pill role-<?= strtolower($me['role'] ?? 'admin') ?>"><?= htmlspecialchars($me['role'] ?? '') ?></span>
            </div>
        </div>

        <nav class="space-y-4" aria-label="Menu Dashboard Desktop">
            <?php foreach ($sidebarSections as $secTitle => $secItems): ?>
                <?php
                $vis = array_filter($secItems, static fn($it) => !$it['adminOnly'] || $isAdmin);
                if (empty($vis)) continue;
                ?>
                <div>
                    <div class="px-2.5 mb-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400"><?= htmlspecialchars($secTitle) ?></div>
                    <div class="flex flex-col gap-1">
                        <?php foreach ($vis as $item): ?>
                            <?php $active = ($curPath === $item['href']); ?>
                            <a href="<?= htmlspecialchars($item['href']) ?>"
                               <?= $active ? 'aria-current="page"' : '' ?>
                               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors <?= $active ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
                                <span aria-hidden="true"><?= $item['icon'] ?></span>
                                <span class="truncate"><?= htmlspecialchars($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>
    </div>
</aside>
