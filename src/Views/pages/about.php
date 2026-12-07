<?php
use App\Helpers\MarkdownHelper;

$pageTitle = mb_strimwidth($aboutTitle . ' - Jalan Yuk!', 0, 60, '...');
$metaDescription = 'Kenali tujuan platform kurasi tempat Jalan Yuk! untuk menyimpan link Google Maps, ulasan komunitas, dan tim pengelolanya.';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex-1 space-y-8">
    <header class="bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-800 text-white rounded-3xl p-8 sm:p-12 shadow-lg">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/15 text-blue-100 mb-3">Tentang Kami</span>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight"><?= htmlspecialchars($aboutTitle) ?></h1>
        <p class="text-sm sm:text-base text-blue-100 mt-2">Mengenal tujuan platform kurasi tempat dan tim pengelola di balik <?= htmlspecialchars($siteName) ?>.</p>
    </header>

    <section class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-10 shadow-sm space-y-6">
        <div class="space-y-3">
            <h2 class="text-xl font-extrabold text-slate-900">Tujuan Pembuatan Aplikasi</h2>
            <div class="text-sm sm:text-base text-slate-700 leading-relaxed space-y-3">
                <?= MarkdownHelper::render($aboutBody) ?>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-100 space-y-2">
            <h2 class="text-xl font-extrabold text-slate-900">Pihak Pengelola</h2>
            <div class="text-sm sm:text-base text-slate-700 leading-relaxed space-y-2">
                <?= MarkdownHelper::render($aboutManager) ?>
            </div>
        </div>

        <div id="kebijakan-cookie" class="pt-6 border-t border-slate-100 space-y-2">
            <h2 class="text-xl font-extrabold text-slate-900">Pemberitahuan Cookie &amp; Layanan Pihak Ketiga</h2>
            <div class="text-sm text-slate-600 leading-relaxed space-y-2">
                <?= MarkdownHelper::render($cookieText) ?>
            </div>
        </div>

        <div class="pt-4 flex flex-wrap gap-3">
            <a href="/faq" class="btn btn-outline btn-sm">Baca Bantuan &amp; FAQ</a>
            <a href="/contact" class="btn btn-primary btn-sm">Hubungi Pengelola</a>
        </div>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
