<?php
use App\Models\FeaturedBanner;

$pageTitle = 'Atur Banner Tempat Terpilih - Dashboard Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
    <div class="flex flex-col lg:flex-row gap-6">
        <?php require_once __DIR__ . '/_sidebar.php'; ?>

        <div class="flex-1 min-w-0 space-y-6">
            <header class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengaturan Banner Hero Tempat Terpilih</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Promosikan tempat rekomendasi unggulan agar tampil di Banner Hero utama pada halaman Beranda.</p>
            </header>

            <!-- Add New Featured Banner Form -->
            <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">+ Tambah Tempat ke Banner Hero</h2>
                <?php
                $countByCategory = [];
                $locationOptionsData = [];
                foreach ($publishedLocations as $pl) {
                    $cid = (int)$pl['category_id'];
                    $countByCategory[$cid] = ($countByCategory[$cid] ?? 0) + 1;
                    $locationOptionsData[] = [
                        'id' => (int)$pl['id'],
                        'title' => $pl['title'],
                        'category_id' => $cid,
                        'category_name' => $pl['category_name'],
                    ];
                }
                ?>
                <form action="/dashboard/banners" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="banner_category_id" class="form-label required">1. Pilih Kategori</label>
                            <select id="banner_category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories ?? [] as $cat): ?>
                                    <?php $catCount = $countByCategory[(int)$cat['id']] ?? 0; ?>
                                    <?php if ($catCount > 0): ?>
                                        <option value="<?= (int)$cat['id'] ?>">
                                            <?= htmlspecialchars($cat['name']) ?> (<?= $catCount ?> tempat)
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="location_id" class="form-label required">2. Pilih Tempat Terpublikasi</label>
                            <select name="location_id"
                                    id="location_id"
                                    class="form-select disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed"
                                    data-locations="<?= htmlspecialchars(json_encode($locationOptionsData, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>"
                                    disabled
                                    required>
                                <option value="">-- Pilih Kategori Terlebih Dahulu --</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="badge_text" class="form-label">Label Badge Promosi</label>
                        <input type="text" name="badge_text" id="badge_text" class="form-control" value="Tempat Pilihan Minggu Ini" placeholder="Contoh: Rekomendasi Editor, Hidden Gem...">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label for="headline" class="form-label">Judul Banner (Opsional, default nama tempat)</label>
                            <input type="text" name="headline" id="headline" class="form-control" placeholder="Kosongkan untuk memakai nama tempat asli">
                        </div>
                        <div>
                            <label for="sort_order" class="form-label">Urutan Tampil</label>
                            <input type="number" name="sort_order" id="sort_order" class="form-control" value="1" min="0">
                        </div>
                    </div>

                    <div>
                        <label for="subheadline" class="form-label">Deskripsi Singkat Banner (Opsional)</label>
                        <textarea name="subheadline" id="subheadline" rows="2" class="form-control" placeholder="Kosongkan untuk memakai deskripsi tempat asli"></textarea>
                    </div>

                    <div>
                        <label for="banner_image" class="form-label">Gambar Banner Kustom (Opsional — jika kosong, otomatis pakai foto/thumbnail tempat)</label>
                        <input type="file" name="banner_image" id="banner_image" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary">Tambahkan ke Banner Hero</button>
                    </div>
                </form>
            </section>

            <!-- Existing Banners List -->
            <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-extrabold text-slate-900">Daftar Banner Terpasang (<?= count($banners) ?>)</h2>
                <?php if (empty($banners)): ?>
                    <p class="text-sm text-slate-500 py-6 text-center">Belum ada banner tempat terpilih. Halaman Beranda saat ini menampilkan banner default.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($banners as $b): ?>
                            <?php $bImg = FeaturedBanner::resolveBannerImage($b); ?>
                            <div class="p-4 rounded-2xl border <?= !empty($b['is_active']) ? 'border-blue-200 bg-blue-50/30' : 'border-slate-200 bg-slate-50 opacity-75' ?> flex flex-col sm:flex-row items-start sm:items-center gap-4">
                                <div class="w-full sm:w-32 h-20 rounded-xl overflow-hidden bg-slate-200 shrink-0">
                                    <?php if ($bImg): ?>
                                        <img src="<?= htmlspecialchars($bImg) ?>" alt="Banner" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs">Tanpa Foto</div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800"><?= htmlspecialchars($b['badge_text']) ?></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($b['is_active']) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' ?>">
                                            <?= !empty($b['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                        <span class="text-[11px] text-slate-400">Urutan: #<?= (int)$b['sort_order'] ?></span>
                                    </div>
                                    <div class="text-sm font-extrabold text-slate-900 truncate">
                                        <?= htmlspecialchars($b['headline'] ?: $b['location_title']) ?>
                                    </div>
                                    <div class="text-xs text-slate-500 truncate">
                                        Tempat: <a href="/locations/<?= $b['location_id'] ?>" class="text-blue-600 hover:underline"><?= htmlspecialchars($b['location_title']) ?></a> &bull; <?= htmlspecialchars($b['category_name']) ?>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                                    <form action="/dashboard/banners/<?= $b['id'] ?>/toggle" method="POST" class="flex-1 sm:flex-none">
                                        <button type="submit" class="btn btn-outline btn-xs w-full">
                                            <?= !empty($b['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <form action="/dashboard/banners/<?= $b['id'] ?>/delete" method="POST" onsubmit="return confirm('Hapus banner ini?');">
                                        <button type="submit" class="btn btn-danger-outline btn-xs">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
