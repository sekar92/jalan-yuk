<?php

namespace App\Controllers;

use App\Models\Category;
use App\Models\Location;

class CategoryController
{
    /**
     * Category Ranking Directory: /categories
     */
    public function index(): void
    {
        $categories = Category::allWithStats();
        require_once dirname(__DIR__) . '/Views/categories/index.php';
    }

    /**
     * Ranked Leaderboard for a specific category: /categories/{slug}
     */
    public function show(string $slug): void
    {
        $category = Category::findBySlug($slug);
        if (!$category) {
            http_response_code(404);
            require_once dirname(__DIR__) . '/Views/errors/404.php';
            return;
        }

        $sort = $_GET['sort'] ?? 'popular';
        if (!in_array($sort, ['popular', 'rating', 'likes', 'latest'], true)) {
            $sort = 'popular';
        }

        $locations = Location::getRankedByCategory((int)$category['id'], $sort);
        $categories = Category::all();

        require_once dirname(__DIR__) . '/Views/categories/show.php';
    }
}
