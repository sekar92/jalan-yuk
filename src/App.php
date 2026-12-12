<?php

namespace App;

use App\Controllers\AdminController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\DashboardController;
use App\Controllers\FeedController;
use App\Controllers\HomeController;
use App\Controllers\LocationController;
use App\Controllers\MapController;
use App\Controllers\ModeratorController;
use App\Controllers\PageController;
use App\Controllers\ProfileController;
use App\Helpers\Auth;

class App
{
    public static function run(): void
    {
        Auth::initSession();

        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];
        $isGet = in_array($method, ['GET', 'HEAD'], true);

        if ($uri !== '/' && str_ends_with($uri, '/')) {
            $uri = rtrim($uri, '/');
        }

        // --- Public & Home ---
        if ($uri === '/' && $isGet) {
            (new HomeController())->index();
            return;
        }
        if ($uri === '/about' && $isGet) {
            (new PageController())->about();
            return;
        }
        if ($uri === '/contact' && $isGet) {
            (new PageController())->contact();
            return;
        }
        if ($uri === '/contact' && $method === 'POST') {
            (new PageController())->submitContact();
            return;
        }
        if ($uri === '/faq' && $isGet) {
            (new PageController())->faq();
            return;
        }

        if ($uri === '/feeds' && $isGet) {
            (new FeedController())->index();
            return;
        }
        if ($uri === '/feeds/read-all' && $method === 'POST') {
            (new FeedController())->markAllRead();
            return;
        }
        if (preg_match('~^/feeds/(\d+)/read$~', $uri, $matches) && $method === 'POST') {
            (new FeedController())->markRead((int)$matches[1]);
            return;
        }

        // --- Category Rankings ---
        if ($uri === '/categories' && $isGet) {
            (new CategoryController())->index();
            return;
        }
        if (preg_match('~^/categories/([a-zA-Z0-9_-]+)$~', $uri, $matches) && $isGet) {
            (new CategoryController())->show($matches[1]);
            return;
        }

        // --- Auth & Password Recovery Routes ---
        if ($uri === '/login' && $isGet) {
            (new AuthController())->showLogin();
            return;
        }
        if ($uri === '/login' && $method === 'POST') {
            (new AuthController())->login();
            return;
        }
        if ($uri === '/register' && $isGet) {
            (new AuthController())->showRegister();
            return;
        }
        if ($uri === '/register' && $method === 'POST') {
            (new AuthController())->register();
            return;
        }
        if ($uri === '/logout' && ($isGet || $method === 'POST')) {
            (new AuthController())->logout();
            return;
        }
        if ($uri === '/forgot-password' && $isGet) {
            (new AuthController())->showForgotPassword();
            return;
        }
        if ($uri === '/forgot-password' && $method === 'POST') {
            (new AuthController())->sendResetLink();
            return;
        }
        if ($uri === '/reset-password' && $isGet) {
            (new AuthController())->showResetPassword();
            return;
        }
        if ($uri === '/reset-password' && $method === 'POST') {
            (new AuthController())->resetPassword();
            return;
        }

        // --- User Profiles ---
        if ($uri === '/profile/edit' && $isGet) {
            (new ProfileController())->edit();
            return;
        }
        if ($uri === '/profile/edit' && $method === 'POST') {
            (new ProfileController())->update();
            return;
        }
        if (preg_match('~^/u/([^/]+)$~', $uri, $matches) && $isGet) {
            (new ProfileController())->show($matches[1]);
            return;
        }

        // --- Master Map View ---
        if ($uri === '/map' && $isGet) {
            (new MapController())->index();
            return;
        }

        // --- Locations ---
        if ($uri === '/locations/create' && $isGet) {
            (new LocationController())->create();
            return;
        }
        if ($uri === '/locations' && $method === 'POST') {
            (new LocationController())->store();
            return;
        }
        if ($uri === '/my-locations' && $isGet) {
            (new LocationController())->myLocations();
            return;
        }

        if (preg_match('~^/locations/(\d+)$~', $uri, $matches) && $isGet) {
            (new LocationController())->show((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/(\d+)/edit$~', $uri, $matches)) {
            if ($isGet) {
                (new LocationController())->edit((int)$matches[1]);
                return;
            }
            if ($method === 'POST') {
                (new LocationController())->update((int)$matches[1]);
                return;
            }
        }
        if (preg_match('~^/locations/(\d+)/delete$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->delete((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/(\d+)/like$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->toggleLike((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/(\d+)/status$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->updateUserStatus((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/(\d+)/report-closed$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->reportClosed((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/(\d+)/review$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->storeReview((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/reviews/(\d+)/delete$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->deleteReview((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/reviews/(\d+)/pin$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->togglePinReview((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/reviews/(\d+)/reply$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->storeReply((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/replies/(\d+)/delete$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->deleteReply((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/media/(\d+)/delete$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->deleteMedia((int)$matches[1]);
            return;
        }
        if (preg_match('~^/locations/media/(\d+)/report$~', $uri, $matches) && $method === 'POST') {
            (new LocationController())->reportMedia((int)$matches[1]);
            return;
        }

        // --- Unified Admin & Moderator Dashboard Routes ---
        if ($uri === '/dashboard' && $isGet) {
            (new DashboardController())->index();
            return;
        }
        if ($uri === '/dashboard/banners' && $isGet) {
            (new DashboardController())->banners();
            return;
        }
        if ($uri === '/dashboard/banners' && $method === 'POST') {
            (new DashboardController())->storeBanner();
            return;
        }
        if (preg_match('~^/dashboard/banners/(\d+)/toggle$~', $uri, $matches) && $method === 'POST') {
            (new DashboardController())->toggleBanner((int)$matches[1]);
            return;
        }
        if (preg_match('~^/dashboard/banners/(\d+)/delete$~', $uri, $matches) && $method === 'POST') {
            (new DashboardController())->deleteBanner((int)$matches[1]);
            return;
        }
        if ($uri === '/dashboard/settings' && $isGet) {
            (new DashboardController())->settings();
            return;
        }
        if ($uri === '/dashboard/settings' && $method === 'POST') {
            (new DashboardController())->saveSettings();
            return;
        }
        if ($uri === '/dashboard/settings/test-email' && $method === 'POST') {
            (new DashboardController())->testEmail();
            return;
        }
        if ($uri === '/dashboard/pages' && $isGet) {
            (new DashboardController())->pages();
            return;
        }
        if ($uri === '/dashboard/pages' && $method === 'POST') {
            (new DashboardController())->savePages();
            return;
        }

        // --- Admin Routes ---
        if ($uri === '/admin/users' && $isGet) {
            (new AdminController())->users();
            return;
        }
        if ($uri === '/admin/users' && $method === 'POST') {
            (new AdminController())->createUser();
            return;
        }
        if ($uri === '/admin/users/bulk-action' && $method === 'POST') {
            (new AdminController())->bulkUsers();
            return;
        }
        if (preg_match('~^/admin/users/(\d+)/edit$~', $uri, $matches) && $method === 'POST') {
            (new AdminController())->updateUser((int)$matches[1]);
            return;
        }
        if (preg_match('~^/admin/users/(\d+)/delete$~', $uri, $matches) && $method === 'POST') {
            (new AdminController())->deleteUser((int)$matches[1]);
            return;
        }

        if ($uri === '/admin/categories' && $isGet) {
            (new AdminController())->categories();
            return;
        }
        if ($uri === '/admin/categories' && $method === 'POST') {
            (new AdminController())->createCategory();
            return;
        }
        if ($uri === '/admin/categories/bulk-action' && $method === 'POST') {
            (new AdminController())->bulkCategories();
            return;
        }
        if (preg_match('~^/admin/categories/(\d+)/edit$~', $uri, $matches) && $method === 'POST') {
            (new AdminController())->updateCategory((int)$matches[1]);
            return;
        }
        if (preg_match('~^/admin/categories/(\d+)/delete$~', $uri, $matches) && $method === 'POST') {
            (new AdminController())->deleteCategory((int)$matches[1]);
            return;
        }

        if ($uri === '/admin/logs' && $isGet) {
            (new AdminController())->logs();
            return;
        }
        if ($uri === '/admin/logs/bulk-action' && $method === 'POST') {
            (new AdminController())->bulkLogs();
            return;
        }

        // --- Moderator Routes ---
        if ($uri === '/moderator/queue' && $isGet) {
            (new ModeratorController())->queue();
            return;
        }
        if ($uri === '/moderator/bulk-action' && $method === 'POST') {
            (new ModeratorController())->bulkAction();
            return;
        }
        if (preg_match('~^/moderator/(\d+)/approve$~', $uri, $matches) && $method === 'POST') {
            (new ModeratorController())->approve((int)$matches[1]);
            return;
        }
        if (preg_match('~^/moderator/(\d+)/reject$~', $uri, $matches) && $method === 'POST') {
            (new ModeratorController())->reject((int)$matches[1]);
            return;
        }
        if (preg_match('~^/moderator/(\d+)/status$~', $uri, $matches) && $method === 'POST') {
            (new ModeratorController())->updateStatus((int)$matches[1]);
            return;
        }
        if (preg_match('~^/moderator/(\d+)/operational$~', $uri, $matches) && $method === 'POST') {
            (new ModeratorController())->updateOperationalStatus((int)$matches[1]);
            return;
        }
        if (preg_match('~^/moderator/media-reports/(\d+)/resolve$~', $uri, $matches) && $method === 'POST') {
            (new ModeratorController())->resolveMediaReport((int)$matches[1]);
            return;
        }

        // --- API Routes ---
        if ($uri === '/api/extract-coords' && $method === 'POST') {
            (new ApiController())->extractCoords();
            return;
        }
        if ($uri === '/api/fetch-thumbnail' && $method === 'POST') {
            (new ApiController())->fetchThumbnail();
            return;
        }
        if ($uri === '/api/generate-description' && $method === 'POST') {
            (new ApiController())->generateDescription();
            return;
        }
        if ($uri === '/api/map-locations' && $isGet) {
            (new ApiController())->mapLocations();
            return;
        }

        // 404 fallback
        http_response_code(404);
        require_once dirname(__DIR__) . '/src/Views/errors/404.php';
    }
}
