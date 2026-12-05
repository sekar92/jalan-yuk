<?php
use App\Helpers\Auth;
$currentUser = Auth::user();

$siteBaseUrl = 'https://jalanyuk.kelautan.id';
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$normalizedPath = $requestPath === '/' ? '/' : rtrim($requestPath, '/');

$seoTitle = $pageTitle ?? 'Jalan Yuk! - Simpan Link Google Maps & Wishlist Lokasi';
$seoDescription = $metaDescription ?? 'Kelola link Google Maps, catatan detail, kategori khusus, hingga embed video TikTok, Instagram, dan YouTube dalam satu aplikasi web praktis.';
$seoCanonical = $canonicalUrl ?? ($siteBaseUrl . $normalizedPath);
$seoOgType = $ogType ?? 'website';
$seoOgImage = $ogImage ?? ($siteBaseUrl . '/assets/icons/og-jalanyuk.jpg');
if (str_starts_with($seoOgImage, '/')) {
    $seoOgImage = $siteBaseUrl . $seoOgImage;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= htmlspecialchars($seoTitle) ?></title>

    <!-- Meta tags for PWA & SEO -->
    <meta name="description" content="<?= htmlspecialchars($seoDescription) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($seoCanonical) ?>">
    <meta name="theme-color" content="#2563eb">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/assets/icons/icon.svg">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">

    <!-- Open Graph -->
    <meta property="og:type" content="<?= htmlspecialchars($seoOgType) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($seoCanonical) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($seoTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($seoDescription) ?>">
    <meta property="og:site_name" content="Jalan Yuk!">
    <meta property="og:locale" content="id_ID">
    <meta property="og:image" content="<?= htmlspecialchars($seoOgImage) ?>">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($seoTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($seoDescription) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($seoOgImage) ?>">

    <?php if ($normalizedPath === '/'): ?>
        <!-- Structured Data (WebApplication) -->
        <script type="application/ld+json"><?= json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => 'Jalan Yuk!',
            'url' => $siteBaseUrl . '/',
            'description' => $seoDescription,
            'applicationCategory' => 'TravelApplication',
            'operatingSystem' => 'All',
            'inLanguage' => 'id',
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'IDR',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php endif; ?>

    <!-- Leaflet CSS (Local high-performance with CDN fallback) -->
    <link rel="stylesheet" href="/assets/leaflet/leaflet.css">

    <!-- App Stylesheet (with auto-cache busting) -->
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= file_exists(dirname(__DIR__, 3) . '/public/assets/css/app.css') ? filemtime(dirname(__DIR__, 3) . '/public/assets/css/app.css') : time() ?>">
</head>
<body>
<div class="site-wrapper">
