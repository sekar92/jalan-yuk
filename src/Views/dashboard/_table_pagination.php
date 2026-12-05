<?php
/**
 * Shared pagination bar for Admin & Dashboard tables (10 items/page).
 * Expected variables: $currentPage, $totalPages, $totalItems, $perPage (default 10)
 */
$perPage = $perPage ?? 10;
$totalItems = (int)($totalItems ?? 0);
$totalPages = max(1, (int)($totalPages ?? 1));
$currentPage = max(1, min($totalPages, (int)($currentPage ?? 1)));

$startItem = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$endItem = min($totalItems, $currentPage * $perPage);

$buildPageUrl = static function (int $page): string {
    $params = $_GET;
    $params['page'] = $page;
    $basePath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    return $basePath . '?' . http_build_query($params);
};

// Build compact page window with ellipsis
$pagesToShow = [];
if ($totalPages <= 7) {
    $pagesToShow = range(1, $totalPages);
} else {
    $pagesToShow = [1];
    $left = max(2, $currentPage - 1);
    $right = min($totalPages - 1, $currentPage + 1);
    if ($left > 2) $pagesToShow[] = '...';
    for ($p = $left; $p <= $right; $p++) {
        $pagesToShow[] = $p;
    }
    if ($right < $totalPages - 1) $pagesToShow[] = '...';
    $pagesToShow[] = $totalPages;
}
?>
<div class="px-4 sm:px-5 py-3.5 border-t border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
    <div class="text-slate-500 font-medium">
        <?php if ($totalItems > 0): ?>
            Menampilkan <strong class="text-slate-800"><?= $startItem ?>&ndash;<?= $endItem ?></strong> dari <strong class="text-slate-800"><?= $totalItems ?></strong> data
            <span class="text-slate-400">(Halaman <?= $currentPage ?>/<?= $totalPages ?>)</span>
        <?php else: ?>
            Tidak ada data untuk ditampilkan
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="flex flex-wrap items-center gap-1" aria-label="Navigasi halaman tabel">
            <?php if ($currentPage > 1): ?>
                <a href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 transition-colors">&laquo; Prev</a>
            <?php else: ?>
                <span class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed">&laquo; Prev</span>
            <?php endif; ?>

            <?php foreach ($pagesToShow as $p): ?>
                <?php if ($p === '...'): ?>
                    <span class="px-2 py-1 text-slate-400">&hellip;</span>
                <?php elseif ($p === $currentPage): ?>
                    <span class="px-3 py-1.5 rounded-lg bg-blue-600 text-white font-bold shadow-sm" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($buildPageUrl($p)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 transition-colors"><?= $p ?></a>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 transition-colors">Next &raquo;</a>
            <?php else: ?>
                <span class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed">Next &raquo;</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
