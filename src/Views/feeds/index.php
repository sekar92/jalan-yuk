<?php
$pageTitle = 'Feeds & Notifikasi - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

$notifMeta = static function (string $type): array {
    return match ($type) {
        'review'  => ['icon' => '⭐', 'label' => 'Ulasan & Rating', 'badge' => 'bg-amber-100 text-amber-800'],
        'reply'   => ['icon' => '💬', 'label' => 'Balasan Komentar', 'badge' => 'bg-blue-100 text-blue-800'],
        'mention' => ['icon' => '📣', 'label' => 'Mention', 'badge' => 'bg-indigo-100 text-indigo-800'],
        'like'    => ['icon' => '❤️', 'label' => 'Love / Suka', 'badge' => 'bg-rose-100 text-rose-800'],
        default   => ['icon' => '🔔', 'label' => 'Aktivitas', 'badge' => 'bg-slate-100 text-slate-700'],
    };
};
?>

<main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1 space-y-6">
    <header class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Feeds &amp; Notifikasi</h1>
                <?php if (($unreadCount ?? 0) > 0): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-red-600 text-white">
                        <?= (int)$unreadCount ?> baru
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau ulasan baru, balasan komentar, mention <code>@username</code>, dan Love pada tempat kurasi Anda.</p>
        </div>

        <?php if (($unreadCount ?? 0) > 0): ?>
            <form action="/feeds/read-all" method="POST">
                <button type="submit" class="btn btn-outline btn-sm shrink-0">✓ Tandai Semua Dibaca</button>
            </form>
        <?php endif; ?>
    </header>

    <?php if (empty($notifications)): ?>
        <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center space-y-3">
            <div class="text-5xl">🔔</div>
            <h2 class="text-lg font-bold text-slate-800">Belum Ada Notifikasi di Feeds</h2>
            <p class="text-sm text-slate-500 max-w-md mx-auto">Notifikasi akan muncul di sini saat ada pengguna memberi ulasan/rating, Love, membalas komentar, atau me-mention <code>@username</code> Anda.</p>
            <a href="/" class="btn btn-primary btn-sm">Jelajahi Tempat</a>
        </div>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($notifications as $n): ?>
                <?php
                $meta = $notifMeta((string)($n['type'] ?? ''));
                $isUnread = empty($n['is_read']);
                $actorName = !empty($n['actor_full_name']) ? $n['actor_full_name'] : ($n['actor_username'] ?? 'Pengguna');
                $targetUrl = !empty($n['location_id']) ? '/locations/' . (int)$n['location_id'] . '#reviews-section' : '/feeds';
                ?>
                <div class="rounded-2xl border p-4 sm:p-5 shadow-xs transition-all flex items-start justify-between gap-4 <?= $isUnread ? 'bg-blue-50/60 border-blue-200' : 'bg-white border-slate-200/80' ?>">
                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <div class="w-10 h-10 rounded-full bg-white border border-slate-200 flex items-center justify-center text-lg shrink-0 shadow-xs">
                            <?= $meta['icon'] ?>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider <?= $meta['badge'] ?>">
                                    <?= htmlspecialchars($meta['label']) ?>
                                </span>
                                <?php if ($isUnread): ?>
                                    <span class="w-2 h-2 rounded-full bg-blue-600" title="Belum dibaca"></span>
                                <?php endif; ?>
                                <span class="text-[11px] text-slate-400"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></span>
                            </div>
                            <p class="text-sm text-slate-800 font-medium leading-relaxed">
                                <?= htmlspecialchars($n['message']) ?>
                            </p>
                            <?php if (!empty($n['actor_username'])): ?>
                                <div class="text-xs text-slate-500">
                                    Oleh <a href="/u/<?= urlencode($n['actor_username']) ?>" class="font-semibold text-blue-600 hover:underline">@<?= htmlspecialchars($n['actor_username']) ?></a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <form action="/feeds/<?= (int)$n['id'] ?>/read" method="POST">
                            <input type="hidden" name="redirect" value="<?= htmlspecialchars($targetUrl) ?>">
                            <button type="submit" class="btn <?= $isUnread ? 'btn-primary' : 'btn-outline' ?> btn-xs whitespace-nowrap">
                                Lihat &rarr;
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
