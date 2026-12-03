<?php
use App\Helpers\Auth;
$curPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$me = Auth::user();
$isAdmin = Auth::isAdmin();

$navItems = [
    ['href' => '/dashboard',         'label' => 'Ringkasan & Statistik', 'icon' => '📊', 'adminOnly' => false],
    ['href' => '/moderator/queue',   'label' => 'Kurasi Lokasi',         'icon' => '✅', 'adminOnly' => false],
    ['href' => '/dashboard/banners', 'label' => 'Banner Tempat Pilihan', 'icon' => '🖼️', 'adminOnly' => false],
    ['href' => '/admin/users',       'label' => 'Kelola Pengguna',       'icon' => '👥', 'adminOnly' => true],
    ['href' => '/admin/categories',  'label' => 'Master Kategori',       'icon' => '🏷️', 'adminOnly' => true],
    ['href' => '/admin/logs',        'label' => 'Log Aktivitas Sistem',  'icon' => '📜', 'adminOnly' => true],
    ['href' => '/dashboard/pages',   'label' => 'Halaman Landing & Cookie','icon' => '📄', 'adminOnly' => true],
    ['href' => '/dashboard/settings','label' => 'Setting Logo & Email',  'icon' => '⚙️', 'adminOnly' => true],
    ['href' => '/profile/edit',      'label' => 'Profil Saya',           'icon' => '👤', 'adminOnly' => false],
];
?>
<aside class="w-full lg:w-64 shrink-0">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm space-y-4 lg:sticky lg:top-20">
        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
            <?php if (!empty($me['avatar_path'])): ?>
                <img src="/uploads/avatars/<?= htmlspecialchars($me['avatar_path']) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border border-slate-200">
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

        <nav class="flex lg:flex-col gap-1 overflow-x-auto lg:overflow-visible pb-1 lg:pb-0" aria-label="Menu Dashboard">
            <?php foreach ($navItems as $item): ?>
                <?php if ($item['adminOnly'] && !$isAdmin) continue; ?>
                <?php $active = ($curPath === $item['href']); ?>
                <a href="<?= $item['href'] ?>"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors <?= $active ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
                    <span><?= $item['icon'] ?></span>
                    <span><?= $item['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</aside>
