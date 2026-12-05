<?php
$pageTitle = 'Log Aktivitas Sistem - Admin Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

$actionBadge = static function (string $action): string {
    if (str_contains($action, 'LOGIN_FAILED') || str_contains($action, 'DELETE') || str_contains($action, 'REJECT')) {
        return 'bg-red-100 text-red-800';
    }
    if (str_contains($action, 'APPROVE') || str_contains($action, 'CREATE') || str_contains($action, 'REGISTER')) {
        return 'bg-emerald-100 text-emerald-800';
    }
    if (str_contains($action, 'LOGIN') || str_contains($action, 'LOGOUT') || str_contains($action, 'PASSWORD')) {
        return 'bg-blue-100 text-blue-800';
    }
    return 'bg-slate-100 text-slate-700';
};
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
    <div class="flex flex-col lg:flex-row gap-6">
        <?php require_once dirname(__DIR__) . '/dashboard/_sidebar.php'; ?>
        <div class="flex-1 min-w-0 space-y-6">
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Log Aktivitas Sistem</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau riwayat login, input tempat, proses kurasi, ulasan, dan perubahan admin secara real-time.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700 self-start sm:self-auto">
            Total <?= (int)($totalItems ?? count($logs)) ?> aktivitas
        </span>
    </header>

    <!-- Filter Bar -->
    <form action="/admin/logs" method="GET" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div>
            <label for="log-action" class="form-label">Jenis Aktivitas</label>
            <select name="action" id="log-action" class="form-select text-xs py-2">
                <option value="">Semua Aktivitas</option>
                <?php foreach ($actions as $act): ?>
                    <option value="<?= htmlspecialchars($act) ?>" <?= ($actionFilter ?? '') === $act ? 'selected' : '' ?>><?= htmlspecialchars($act) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label for="log-q" class="form-label">Cari Pengguna / Deskripsi / IP</label>
            <input type="text" name="q" id="log-q" class="form-control text-xs py-2" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Contoh: admin, login, Gultik, 127.0.0.1...">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-1">Filter</button>
            <a href="/admin/logs" class="btn btn-outline btn-sm">Reset</a>
        </div>
    </form>

    <!-- Logs Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden" data-bulk-table>
        <form id="bulk-form-logs" action="/admin/logs/bulk-action" method="POST" data-bulk-form class="px-4 sm:px-5 py-3 bg-slate-50/90 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <input type="hidden" name="page" value="<?= (int)($currentPage ?? 1) ?>">
            <input type="hidden" name="filter_action" value="<?= htmlspecialchars($actionFilter ?? '') ?>">
            <input type="hidden" name="filter_q" value="<?= htmlspecialchars($search ?? '') ?>">
            <div class="flex items-center gap-2 text-xs text-slate-600">
                <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full bg-slate-200 text-slate-700 font-bold" data-bulk-count>0</span>
                <span>log dipilih di halaman ini</span>
            </div>
            <div class="flex items-center gap-2">
                <select name="bulk_action" class="form-select text-xs py-1.5 w-auto min-w-[160px]" data-bulk-action-select required>
                    <option value="">-- Pilih Aksi Massal --</option>
                    <option value="delete" data-confirm="Hapus semua entri log aktivitas yang dipilih?">Hapus Log Terpilih</option>
                </select>
                <button type="submit" class="btn btn-danger-outline btn-xs" data-bulk-submit disabled>Terapkan</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="pl-4 pr-2 py-3.5 w-10">
                            <input type="checkbox" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" data-bulk-select-all aria-label="Pilih semua log di halaman ini">
                        </th>
                        <th class="px-4 py-3.5">Waktu</th>
                        <th class="px-4 py-3.5">Pengguna</th>
                        <th class="px-4 py-3.5">Aksi</th>
                        <th class="px-4 py-3.5">Detail Aktivitas</th>
                        <th class="px-4 py-3.5">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada log aktivitas yang tercatat.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="pl-4 pr-2 py-3">
                                    <input type="checkbox" name="ids[]" value="<?= $log['id'] ?>" form="bulk-form-logs" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" data-bulk-checkbox aria-label="Pilih log #<?= $log['id'] ?>">
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap font-mono">
                                    <?= date('d M Y H:i:s', strtotime($log['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-800 whitespace-nowrap">
                                    <?php if (!empty($log['username'])): ?>
                                        <a href="/u/<?= urlencode($log['username']) ?>" class="hover:text-blue-600 hover:underline"><?= htmlspecialchars($log['username']) ?></a>
                                    <?php else: ?>
                                        <span class="text-slate-400">Tamu</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $actionBadge($log['action']) ?>">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-700 max-w-md">
                                    <?= htmlspecialchars($log['description'] ?? '-') ?>
                                    <?php if ($log['target_type'] === 'location' && !empty($log['target_id'])): ?>
                                        <a href="/locations/<?= (int)$log['target_id'] ?>" class="text-blue-600 text-xs font-semibold hover:underline ml-1">(#<?= (int)$log['target_id'] ?>)</a>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-xs font-mono text-slate-500 whitespace-nowrap">
                                    <?= htmlspecialchars($log['ip_address'] ?? '-') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require dirname(__DIR__) . '/dashboard/_table_pagination.php'; ?>
    </div>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
