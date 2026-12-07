<?php
use App\Helpers\MarkdownHelper;

$pageTitle = mb_strimwidth($faqTitle . ' - Jalan Yuk!', 0, 60, '...');
$metaDescription = 'Panduan lengkap cara menyimpan link Google Maps, embed video TikTok/IG/YouTube, serta fitur kurasi komunitas Jalan Yuk!.';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

// JSON-LD FAQPage structured data for Google SEO
$faqSchemaEntities = [];
foreach ($faqs as $f) {
    $faqSchemaEntities[] = [
        '@type' => 'Question',
        'name' => $f['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $f['a'],
        ],
    ];
}
$faqJsonLd = json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $faqSchemaEntities,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>

<script type="application/ld+json"><?= $faqJsonLd ?></script>

<main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex-1 space-y-8">
    <header class="bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-800 text-white rounded-3xl p-8 sm:p-10 shadow-lg">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/15 text-blue-100 mb-3">Panduan &amp; Bantuan</span>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight"><?= htmlspecialchars($faqTitle) ?></h1>
        <p class="text-sm sm:text-base text-blue-100 mt-2 max-w-2xl"><?= MarkdownHelper::renderInline($faqIntro) ?></p>
    </header>

    <section class="space-y-3">
        <?php foreach ($faqs as $idx => $item): ?>
            <details class="group bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden" <?= $idx === 0 ? 'open' : '' ?>>
                <summary class="flex items-center justify-between gap-4 p-5 cursor-pointer list-none font-bold text-sm sm:text-base text-slate-900 hover:text-blue-600 transition-colors">
                    <span><?= htmlspecialchars($item['q']) ?></span>
                    <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center shrink-0 transition-transform duration-200 group-open:rotate-180">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </span>
                </summary>
                <div class="px-5 pb-5 pt-2 text-sm text-slate-600 leading-relaxed border-t border-slate-100 space-y-2">
                    <?= MarkdownHelper::render($item['a']) ?>
                </div>
            </details>
        <?php endforeach; ?>
    </section>

    <section class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Masih butuh bantuan lain?</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Tim pengelola kami siap membantu pertanyaan atau masukan Anda.</p>
        </div>
        <a href="/contact" class="btn btn-primary btn-sm shrink-0">Hubungi Kami &rarr;</a>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
