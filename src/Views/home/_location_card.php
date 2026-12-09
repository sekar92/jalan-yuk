<?php
$opStatus = $loc['operational_status'] ?? 'active';
$isPermClosed = $opStatus === 'permanently_closed';
$isTempClosed = $opStatus === 'temporarily_closed';
$isNeedsVerif = $opStatus === 'needs_verification';
$isEditorPick = !empty($loc['is_editor_pick']);
$recCount = (int)($loc['recommendation_count'] ?? 0);
$myVisit = $loc['my_visit_status'] ?? null;
$myFav = !empty($loc['my_is_favorite']);
?>
<article class="group bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-200 flex flex-col <?= $isPermClosed ? 'opacity-70 grayscale-[35%]' : '' ?>">
    <!-- Card Media Header -->
    <?php $thumbSrc = \App\Models\Location::resolveThumbnailSrc($loc); ?>
    <div class="relative h-48 w-full bg-slate-100 overflow-hidden">
        <?php if (!empty($thumbSrc)): ?>
            <img src="<?= htmlspecialchars($thumbSrc) ?>" alt="<?= htmlspecialchars($loc['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
        <?php else: ?>
            <div class="w-full h-full flex items-center justify-center bg-gradient-to-tr from-slate-200 to-slate-100 text-slate-400">
                <svg class="w-12 h-12 opacity-50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
            </div>
        <?php endif; ?>

        <!-- Global Badges Overlay -->
        <div class="absolute top-3 left-3 right-3 flex flex-wrap items-center justify-between gap-1.5 pointer-events-none">
            <span class="badge badge-category shadow-sm"><?= htmlspecialchars($loc['category_name']) ?></span>
            <div class="flex flex-wrap items-center gap-1">
                <?php if ($isEditorPick): ?>
                    <span class="badge bg-amber-400 text-amber-950 shadow-sm">✨ Pilihan Editor</span>
                <?php endif; ?>
                <?php if ($isPermClosed): ?>
                    <span class="badge bg-red-600 text-white shadow-sm">Tutup Permanen</span>
                <?php elseif ($isTempClosed): ?>
                    <span class="badge bg-amber-500 text-white shadow-sm">Tutup Sementara</span>
                <?php elseif ($isNeedsVerif): ?>
                    <span class="badge bg-orange-500 text-white shadow-sm">Verifikasi Tutup</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($myVisit || $myFav): ?>
            <div class="absolute bottom-3 left-3 flex items-center gap-1 pointer-events-none">
                <?php if ($myVisit === 'visited'): ?>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-600/90 text-white text-[10px] font-bold shadow">✅ Dikunjungi</span>
                <?php elseif ($myVisit === 'wishlist'): ?>
                    <span class="px-2 py-0.5 rounded-md bg-indigo-600/90 text-white text-[10px] font-bold shadow">📌 Wishlist</span>
                <?php endif; ?>
                <?php if ($myFav): ?>
                    <span class="px-2 py-0.5 rounded-md bg-amber-500/90 text-white text-[10px] font-bold shadow">⭐ Favorit</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($loc['media_count'] > 0): ?>
            <span class="absolute bottom-3 right-3 bg-slate-900/80 backdrop-blur-md text-white text-[11px] font-semibold px-2 py-1 rounded-md flex items-center gap-1 shadow">
                <svg class="w-3.5 h-3.5 text-blue-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8 12.5v-9l6 4.5-6 4.5z"/></svg>
                <?= $loc['media_count'] ?> media
            </span>
        <?php endif; ?>
    </div>

    <!-- Card Body -->
    <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
        <div>
            <h3 class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-blue-600 transition-colors line-clamp-1 mb-1.5">
                <a href="/locations/<?= $loc['id'] ?>"><?= htmlspecialchars($loc['title']) ?></a>
            </h3>

            <?php if (!empty($loc['description'])): ?>
                <p class="text-xs sm:text-sm text-slate-600 line-clamp-2 leading-relaxed mb-3">
                    <?= htmlspecialchars(mb_strimwidth($loc['description'], 0, 110, '...')) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($loc['personal_notes'])): ?>
                <div class="bg-amber-50/90 border-l-3 border-amber-400 p-2.5 rounded-r-lg text-xs text-amber-900 leading-snug">
                    <span class="font-bold text-amber-800">💡 Tips:</span> <?= htmlspecialchars(mb_strimwidth($loc['personal_notes'], 0, 85, '...')) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Card Footer -->
        <div class="pt-3 border-t border-slate-100 space-y-2.5">
            <div class="flex items-center justify-between text-xs font-bold">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="text-amber-600">⭐ <?= number_format((float)($loc['avg_rating'] ?? 0), 1) ?></span>
                    <span class="text-rose-600">❤️ <?= (int)($loc['like_count'] ?? 0) ?></span>
                    <?php if ($recCount > 0): ?>
                        <span class="text-blue-600" title="Direkomendasikan oleh <?= $recCount ?> pengguna">👍 <?= $recCount ?></span>
                    <?php endif; ?>
                    <?php if (!empty($loc['google_rating'])): ?>
                        <span class="text-[11px] font-semibold text-slate-500">G-Maps <?= number_format((float)$loc['google_rating'], 1) ?></span>
                    <?php endif; ?>
                </div>
                <a href="/locations/<?= $loc['id'] ?>" class="btn btn-outline btn-xs">
                    Detail & Video
                </a>
            </div>

            <div class="flex items-center justify-between">
                <a href="/u/<?= urlencode($loc['author_name']) ?>" class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 hover:text-blue-600 transition-colors">
                    <?php if (!empty($loc['author_avatar'])): ?>
                        <img src="/uploads/avatars/<?= htmlspecialchars($loc['author_avatar']) ?>" alt="<?= htmlspecialchars($loc['author_name']) ?>" class="w-5 h-5 rounded-full object-cover">
                    <?php else: ?>
                        <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold inline-flex items-center justify-center"><?= strtoupper(substr($loc['author_name'], 0, 1)) ?></span>
                    <?php endif; ?>
                    <span class="font-semibold text-slate-700"><?= htmlspecialchars(!empty($loc['author_full_name']) ? $loc['author_full_name'] : $loc['author_name']) ?></span>
                </a>

                <a href="<?= htmlspecialchars($loc['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Buka Google Maps">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                </a>
            </div>
        </div>
    </div>
</article>
