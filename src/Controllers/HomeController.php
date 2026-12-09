<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\Category;
use App\Models\FeaturedBanner;
use App\Models\Location;

class HomeController
{
    public function index(): void
    {
        $categoryId = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
        $opStatus = isset($_GET['op_status']) && array_key_exists($_GET['op_status'], Location::OPERATIONAL_STATUSES) ? $_GET['op_status'] : null;
        $myStatus = Auth::check() && isset($_GET['my_status']) && in_array($_GET['my_status'], ['wishlist', 'visited', 'favorite', 'recommended'], true) ? $_GET['my_status'] : null;
        $editorPick = !empty($_GET['editor_pick']);
        $showClosed = !empty($_GET['show_closed']);
        $sort = isset($_GET['sort']) && in_array($_GET['sort'], ['default', 'recommended', 'latest'], true) ? $_GET['sort'] : 'default';
        $search = isset($_GET['q']) ? trim($_GET['q']) : null;

        $filters = ['sort' => $sort];
        if ($categoryId) {
            $filters['category_id'] = $categoryId;
        }
        if ($opStatus) {
            $filters['operational_status'] = $opStatus;
        }
        if ($myStatus) {
            $filters['my_status'] = $myStatus;
        }
        if ($editorPick) {
            $filters['editor_pick'] = 1;
        }
        if ($showClosed) {
            $filters['show_closed'] = 1;
        }
        if (!empty($search)) {
            $filters['search'] = $search;
        }

        $allLocations = Location::allPublished($filters);
        $perPage = 9;
        $totalItems = count($allLocations);
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
        $offset = ($currentPage - 1) * $perPage;
        $locations = array_slice($allLocations, $offset, $perPage);

        if (($_GET['partial'] ?? '') === '1') {
            ob_start();
            foreach ($locations as $loc) {
                require dirname(__DIR__) . '/Views/home/_location_card.php';
            }
            $html = ob_get_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'html' => $html,
                'current_page' => $currentPage,
                'total_pages' => $totalPages,
                'total_items' => $totalItems,
                'has_more' => $currentPage < $totalPages,
            ]);
            exit;
        }

        $categories = Category::all();
        $featuredBanners = FeaturedBanner::allActive();

        require_once dirname(__DIR__) . '/Views/home/index.php';
    }
}
