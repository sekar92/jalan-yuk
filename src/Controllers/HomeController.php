<?php

namespace App\Controllers;

use App\Models\Category;
use App\Models\FeaturedBanner;
use App\Models\Location;

class HomeController
{
    public function index(): void
    {
        $categoryId = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
        $visitStatus = isset($_GET['status']) && in_array($_GET['status'], ['Wishlist', 'Visited', 'Favorite']) ? $_GET['status'] : null;
        $search = isset($_GET['q']) ? trim($_GET['q']) : null;

        $filters = [];
        if ($categoryId) {
            $filters['category_id'] = $categoryId;
        }
        if ($visitStatus) {
            $filters['visit_status'] = $visitStatus;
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
