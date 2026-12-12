<?php
$pageTitle = 'Antrean Kurasi Konten - Moderator Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
    <div class="flex flex-col lg:flex-row gap-6">
        <?php require_once dirname(__DIR__) . '/dashboard/_sidebar.php'; ?>
        <div class="flex-1 min-w-0 space-y-10">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Kurasi & Peninjauan Lokasi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Tinjau kiriman lokasi dari Kontributor, setujui (ACC), tolak, atau perbaiki deskripsi dan link yang rusak.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                <?= count($pendingLocations) ?> menunggu kurasi
            </span>
            <a href="#verifikasi-tutup" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold <?= !empty($needsVerificationLocations) ? 'bg-orange-100 text-orange-800 hover:bg-orange-200' : 'bg-slate-100 text-slate-600' ?> transition-colors">
                <span>🚩</span>
                <?= count($needsVerificationLocations ?? []) ?> laporan tutup
            </a>
            <a href="#laporan-foto" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold <?= !empty($mediaReports) ? 'bg-rose-100 text-rose-800 hover:bg-rose-200' : 'bg-slate-100 text-slate-600' ?> transition-colors">
                <span>🖼️</span>
                <?= count($mediaReports ?? []) ?> laporan foto
            </a>
        </div>
    </div>

    <!-- Section 1: Antrean Pending -->
    <section class="space-y-4">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span>⏳</span> Menunggu Persetujuan (Pending Queue)
        </h2>

        <?php if (empty($pendingLocations)): ?>
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>Kerja bagus! Tidak ada kiriman lokasi yang menunggu kurasi saat ini.</span>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($pendingLocations as $loc): ?>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6 hover:shadow-md transition-shadow">
                        <div class="flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="badge badge-category"><?= htmlspecialchars($loc['category_name']) ?></span>
                                <?php $pendingOp = $loc['operational_status'] ?? 'active'; ?>
                                <span class="badge <?= $pendingOp === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>"><?= htmlspecialchars(\App\Models\Location::OPERATIONAL_STATUSES[$pendingOp] ?? $pendingOp) ?></span>
                                <span class="text-slate-500">Diajukan oleh: <strong class="text-slate-700"><?= htmlspecialchars($loc['author_name']) ?></strong></span>
                                <span class="text-slate-400">&bull; <?= date('d M Y, H:i', strtotime($loc['created_at'])) ?></span>
                            </div>

                            <h3 class="text-lg font-bold text-slate-900">
                                <a href="/locations/<?= $loc['id'] ?>" target="_blank" class="hover:text-blue-600 transition-colors inline-flex items-center gap-1">
                                    <span><?= htmlspecialchars($loc['title']) ?></span>
                                    <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                </a>
                            </h3>

                            <p class="text-sm text-slate-600 leading-relaxed"><?= htmlspecialchars($loc['description'] ?? 'Tidak ada deskripsi.') ?></p>

                            <?php if (!empty($loc['personal_notes'])): ?>
                                <div class="bg-amber-50/80 border-l-2 border-amber-400 px-3 py-1.5 rounded-r text-xs text-amber-900">
                                    <strong>Tips / Notes:</strong> <?= htmlspecialchars($loc['personal_notes']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="flex items-center gap-4 text-xs pt-1">
                                <a href="<?= htmlspecialchars($loc['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-blue-600 hover:text-blue-700">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                    Cek Link Google Maps
                                </a>
                                <?php if ($loc['latitude'] && $loc['longitude']): ?>
                                    <span class="font-mono text-slate-500">Lat: <?= $loc['latitude'] ?>, Lng: <?= $loc['longitude'] ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row md:flex-col gap-2 w-full md:w-44 flex-shrink-0">
                            <form action="/moderator/<?= $loc['id'] ?>/approve" method="POST" class="w-full">
                                <button type="submit" class="btn btn-success btn-block">
                                    ✓ Setujui (ACC)
                                </button>
                            </form>

                            <form action="/moderator/<?= $loc['id'] ?>/reject" method="POST" class="w-full" onsubmit="return confirm('Tolak lokasi ini?');">
                                <button type="submit" class="btn btn-danger-outline btn-block">
                                    ✕ Tolak (Reject)
                                </button>
                            </form>

                            <a href="/locations/<?= $loc['id'] ?>/edit" class="btn btn-outline btn-block btn-xs text-center">
                                ✎ Edit / Koreksi Link
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Section 1b: Verifikasi Laporan Tempat Tutup -->
    <section id="verifikasi-tutup" class="space-y-4">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span>🚩</span> Verifikasi Laporan Tempat Tutup
        </h2>

        <?php if (empty($needsVerificationLocations)): ?>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-slate-600 text-sm flex items-center gap-2.5">
                <span>Tidak ada tempat yang dilaporkan tutup oleh pengguna saat ini.</span>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($needsVerificationLocations as $vLoc): ?>
                    <div class="bg-white rounded-2xl border-2 border-orange-200 p-6 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                        <div class="flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="badge bg-orange-500 text-white">⏳ Perlu Verifikasi Tutup</span>
                                <span class="badge badge-category"><?= htmlspecialchars($vLoc['category_name']) ?></span>
                                <span class="text-slate-500">Kurator: <strong class="text-slate-700"><?= htmlspecialchars($vLoc['author_name']) ?></strong></span>
                            </div>

                            <h3 class="text-lg font-bold text-slate-900">
                                <a href="/locations/<?= $vLoc['id'] ?>" target="_blank" class="hover:text-blue-600 transition-colors inline-flex items-center gap-1">
                                    <span><?= htmlspecialchars($vLoc['title']) ?></span>
                                    <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                </a>
                            </h3>

                            <div class="flex flex-wrap items-center gap-4 text-xs">
                                <a href="<?= htmlspecialchars($vLoc['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-blue-600 hover:text-blue-700">
                                    📍 Cek Status di Google Maps &nearr;
                                </a>
                                <span class="text-slate-400">Diperbarui: <?= date('d M Y, H:i', strtotime($vLoc['updated_at'])) ?></span>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row md:flex-col gap-2 w-full md:w-52 shrink-0">
                            <form action="/moderator/<?= $vLoc['id'] ?>/operational" method="POST" class="w-full">
                                <input type="hidden" name="operational_status" value="active">
                                <button type="submit" class="btn btn-success btn-block btn-sm">
                                    ● Masih Buka (Aktif)
                                </button>
                            </form>

                            <form action="/moderator/<?= $vLoc['id'] ?>/operational" method="POST" class="w-full">
                                <input type="hidden" name="operational_status" value="temporarily_closed">
                                <button type="submit" class="btn btn-outline btn-block btn-xs text-amber-700 border-amber-300 hover:bg-amber-50">
                                    ⚠ Tandai Tutup Sementara
                                </button>
                            </form>

                            <form action="/moderator/<?= $vLoc['id'] ?>/operational" method="POST" class="w-full" onsubmit="return confirm('Tandai tempat ini sebagai Tutup Permanen?');">
                                <input type="hidden" name="operational_status" value="permanently_closed">
                                <button type="submit" class="btn btn-danger-outline btn-block btn-xs">
                                    ✕ Tandai Tutup Permanen
                                </button>
                            </form>

                            <a href="/locations/<?= $vLoc['id'] ?>/edit" class="btn btn-ghost btn-block btn-xs text-center">
                                ✎ Edit Detail
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Section 1c: Laporan Foto Galeri -->
    <section id="laporan-foto" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                <span>🖼️</span> Laporan Foto (Hak Cipta &amp; Konten)
            </h2>
            <?php if (!empty($mediaReports)): ?>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                    <?= count($mediaReports) ?> perlu ditinjau
                </span>
            <?php endif; ?>
        </div>

        <?php if (empty($mediaReports)): ?>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-slate-600 text-sm flex items-center gap-2.5">
                <span>✓</span>
                <span>Tidak ada laporan foto galeri yang tertunda saat ini.</span>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($mediaReports as $mr): ?>
                    <?php
                        $reasonLabel = \App\Models\MediaReport::REASONS[$mr['reason']] ?? $mr['reason'];
                        $photoSrc = !empty($mr['file_path']) ? '/' . ltrim($mr['file_path'], '/') : ($mr['media_url'] ?? '');
                    ?>
                    <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                        <div class="flex items-start gap-4 flex-1 min-w-0">
                            <?php if ($photoSrc): ?>
                                <a href="<?= htmlspecialchars($photoSrc) ?>" target="_blank" rel="noopener noreferrer" class="shrink-0 block w-20 h-20 rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                    <img src="<?= htmlspecialchars($photoSrc) ?>" alt="Foto dilaporkan" class="w-full h-full object-cover">
                                </a>
                            <?php endif; ?>
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800"><?= htmlspecialchars($reasonLabel) ?></span>
                                    <span class="text-slate-400">&bull; Dilaporkan oleh @<?= htmlspecialchars($mr['reporter_username'] ?? 'user') ?></span>
                                    <span class="text-slate-400">&bull; <?= date('d M Y H:i', strtotime($mr['created_at'])) ?></span>
                                </div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    <a href="/locations/<?= (int)$mr['location_id'] ?>" target="_blank" class="hover:text-blue-600">
                                        <?= htmlspecialchars($mr['location_title'] ?? ('Lokasi #' . $mr['location_id'])) ?>
                                    </a>
                                </h3>
                                <?php if (!empty($mr['caption'])): ?>
                                    <p class="text-xs text-slate-500 italic">Keterangan foto: &ldquo;<?= htmlspecialchars($mr['caption']) ?>&rdquo;</p>
                                <?php endif; ?>
                                <?php if (!empty($mr['notes'])): ?>
                                    <p class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5"><?= nl2br(htmlspecialchars($mr['notes'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0 w-full md:w-auto">
                            <form action="/moderator/media-reports/<?= (int)$mr['id'] ?>/resolve" method="POST" class="flex-1 sm:flex-initial">
                                <input type="hidden" name="report_action" value="delete_media">
                                <button type="submit" class="btn btn-danger btn-xs w-full sm:w-auto" onclick="return confirm('Hapus foto ini dari galeri lokasi?')">
                                    🗑️ Hapus Foto
                                </button>
                            </form>
                            <form action="/moderator/media-reports/<?= (int)$mr['id'] ?>/resolve" method="POST" class="flex-1 sm:flex-initial">
                                <input type="hidden" name="report_action" value="dismiss">
                                <button type="submit" class="btn btn-secondary btn-xs w-full sm:w-auto">
                                    ✓ Abaikan Laporan
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Section 2: Riwayat Semua Lokasi -->
    <section class="space-y-4">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span>📋</span> Semua Riwayat Kiriman Lokasi
        </h2>

        <!-- Filter Bar -->
        <form action="/moderator/queue" method="GET" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label for="queue-filter-status" class="form-label">Status Kurasi</label>
                <select name="status" id="queue-filter-status" class="form-select text-xs py-2">
                    <option value="">Semua Status</option>
                    <option value="Pending" <?= ($statusFilter ?? '') === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Published" <?= ($statusFilter ?? '') === 'Published' ? 'selected' : '' ?>>Published</option>
                    <option value="Rejected" <?= ($statusFilter ?? '') === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div>
                <label for="queue-filter-op" class="form-label">Status Operasional</label>
                <select name="op_status" id="queue-filter-op" class="form-select text-xs py-2">
                    <option value="">Semua Operasional</option>
                    <?php foreach (\App\Models\Location::OPERATIONAL_STATUSES as $opKey => $opLabel): ?>
                        <option value="<?= htmlspecialchars($opKey) ?>" <?= ($opFilter ?? '') === $opKey ? 'selected' : '' ?>><?= htmlspecialchars($opLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="queue-filter-category" class="form-label">Kategori</label>
                <select name="category" id="queue-filter-category" class="form-select text-xs py-2">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories ?? [] as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (int)($categoryFilter ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-1">Filter</button>
                <a href="/moderator/queue" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden" data-bulk-table>
            <form id="bulk-form-locations" action="/moderator/bulk-action" method="POST" data-bulk-form class="px-4 sm:px-5 py-3 bg-slate-50/90 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <input type="hidden" name="page" value="<?= (int)($currentPage ?? 1) ?>">
                <input type="hidden" name="filter_status" value="<?= htmlspecialchars($statusFilter ?? '') ?>">
                <input type="hidden" name="filter_category" value="<?= (int)($categoryFilter ?? 0) ?>">
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-2 rounded-full bg-slate-200 text-slate-700 font-bold" data-bulk-count>0</span>
                    <span>lokasi dipilih di halaman ini</span>
                </div>
                <div class="flex items-center gap-2">
                    <select name="bulk_action" class="form-select text-xs py-1.5 w-auto min-w-[185px]" data-bulk-action-select required>
                        <option value="">-- Pilih Aksi Massal --</option>
                        <option value="approve">✓ Setujui (ACC) Terpilih</option>
                        <option value="pending">⏳ Kembalikan ke Pending</option>
                        <option value="reject" data-confirm="Tandai semua lokasi yang dipilih sebagai Ditolak (Rejected)?">✕ Tolak (Reject) Terpilih</option>
                        <option value="delete" data-confirm="Hapus permanen semua lokasi yang dipilih beserta medianya?">🗑 Hapus Permanen Terpilih</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-xs" data-bulk-submit disabled>Terapkan</button>
                </div>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                            <th class="pl-5 pr-2 py-3.5 w-10">
                                <input type="checkbox" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" data-bulk-select-all aria-label="Pilih semua lokasi di halaman ini">
                            </th>
                            <th class="px-4 py-3.5">ID</th>
                            <th class="px-4 py-3.5">Nama Tempat</th>
                            <th class="px-4 py-3.5">Author</th>
                            <th class="px-4 py-3.5">Kategori</th>
                            <th class="px-4 py-3.5">Status Kurasi</th>
                            <th class="px-4 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($allLocations)): ?>
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-400 text-sm">Belum ada riwayat lokasi.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($allLocations as $loc): ?>
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="pl-5 pr-2 py-4">
                                        <input type="checkbox" name="ids[]" value="<?= $loc['id'] ?>" form="bulk-form-locations" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" data-bulk-checkbox aria-label="Pilih lokasi <?= htmlspecialchars($loc['title']) ?>">
                                    </td>
                                    <td class="px-4 py-4 text-xs font-mono text-slate-500">#<?= $loc['id'] ?></td>
                                    <td class="px-4 py-4 font-bold text-slate-900">
                                        <a href="/locations/<?= $loc['id'] ?>" class="hover:text-blue-600 transition-colors">
                                            <?= htmlspecialchars($loc['title']) ?>
                                        </a>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600 text-xs whitespace-nowrap"><?= htmlspecialchars($loc['author_name']) ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap"><span class="badge badge-category whitespace-nowrap"><?= htmlspecialchars($loc['category_name']) ?></span></td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <?php
                                        $statusColorClass = match ($loc['approval_status']) {
                                            'Published' => 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:border-emerald-400',
                                            'Rejected'  => 'bg-red-50 text-red-800 border-red-200 hover:border-red-400',
                                            default     => 'bg-amber-50 text-amber-800 border-amber-200 hover:border-amber-400',
                                        };
                                        ?>
                                        <form action="/moderator/<?= $loc['id'] ?>/status" method="POST" class="inline-flex items-center">
                                            <input type="hidden" name="page" value="<?= (int)($currentPage ?? 1) ?>">
                                            <input type="hidden" name="filter_status" value="<?= htmlspecialchars($statusFilter ?? '') ?>">
                                            <input type="hidden" name="filter_category" value="<?= (int)($categoryFilter ?? 0) ?>">
                                            <select name="approval_status"
                                                    onchange="this.form.submit()"
                                                    aria-label="Ubah status kurasi <?= htmlspecialchars($loc['title']) ?>"
                                                    class="text-[11px] font-bold uppercase tracking-wide rounded-full border px-2.5 py-1 cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition-colors <?= $statusColorClass ?>">
                                                <option value="Published" <?= $loc['approval_status'] === 'Published' ? 'selected' : '' ?>>Published</option>
                                                <option value="Pending" <?= $loc['approval_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="Rejected" <?= $loc['approval_status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="px-4 py-4 text-xs text-slate-500 whitespace-nowrap"><?= date('d M Y', strtotime($loc['created_at'])) ?></td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap">
                                            <a href="/locations/<?= $loc['id'] ?>" class="btn btn-ghost btn-xs whitespace-nowrap">Lihat</a>
                                            <a href="/locations/<?= $loc['id'] ?>/edit" class="btn btn-outline btn-xs whitespace-nowrap">Koreksi/Edit</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php require dirname(__DIR__) . '/dashboard/_table_pagination.php'; ?>
        </div>
    </section>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
