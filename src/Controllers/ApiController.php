<?php

namespace App\Controllers;

use App\Helpers\AiHelper;
use App\Helpers\Auth;
use App\Helpers\MapsHelper;
use App\Helpers\MediaHelper;
use App\Models\Location;
use App\Models\SiteSetting;

class ApiController
{
    public function extractCoords(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        ini_set('serialize_precision', '14');

        $url = $_POST['url'] ?? '';
        if (empty($url)) {
            $input = json_decode(file_get_contents('php://input'), true);
            $url = $input['url'] ?? '';
        }

        $result = MapsHelper::extractCoordinates($url);
        echo json_encode([
            'success' => $result['latitude'] !== null && $result['longitude'] !== null,
            'latitude' => $result['latitude'],
            'longitude' => $result['longitude'],
            'place_name' => $result['place_name'] ?? null,
            'google_rating' => $result['google_rating'] ?? null,
            'google_reviews_count' => $result['google_reviews_count'] ?? null,
            'resolved_url' => $result['resolved_url'],
            'error' => $result['error'],
        ]);
        exit;
    }

    public function fetchThumbnail(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $url = trim($_POST['url'] ?? '');
        if ($url === '') {
            $input = json_decode(file_get_contents('php://input'), true);
            $url = trim($input['url'] ?? '');
        }

        if ($url === '') {
            echo json_encode(['success' => false, 'thumbnail_url' => null, 'error' => 'URL media kosong.']);
            exit;
        }

        $type = MediaHelper::detectMediaType($url);
        $thumb = MediaHelper::fetchSocialThumbnail($url);

        echo json_encode([
            'success' => $thumb !== null,
            'media_type' => $type,
            'thumbnail_url' => $thumb,
            'error' => $thumb === null ? 'Thumbnail tidak dapat diambil otomatis dari tautan tersebut.' : null,
        ]);
        exit;
    }

    public function generateDescription(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Silakan masuk terlebih dahulu untuk menggunakan fitur AI.']);
            exit;
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $categoryName = trim((string)($_POST['category_name'] ?? ''));
        $googleRating = trim((string)($_POST['google_rating'] ?? ''));
        $personalNotes = trim((string)($_POST['personal_notes'] ?? ''));

        if ($title === '') {
            echo json_encode(['success' => false, 'error' => 'Isi Nama Tempat terlebih dahulu sebelum membuat deskripsi AI.']);
            exit;
        }

        $apiUrl = SiteSetting::get('ai_api_url', $_ENV['AI_API_URL'] ?? '');
        $model = SiteSetting::get('ai_model', $_ENV['AI_MODEL'] ?? '');
        $apiKey = SiteSetting::get('ai_api_key', $_ENV['AI_API_KEY'] ?? '');

        $res = AiHelper::generatePlaceDescription(
            (string)$apiUrl,
            (string)$apiKey,
            (string)$model,
            $title,
            $categoryName,
            $googleRating !== '' ? $googleRating : null,
            $personalNotes
        );

        echo json_encode($res);
        exit;
    }

    public function mapLocations(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        $categoryId = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : null;
        $myStatus = Auth::check() && isset($_GET['my_status']) && in_array($_GET['my_status'], ['wishlist', 'visited', 'favorite', 'recommended'], true) ? $_GET['my_status'] : null;
        $showClosed = !empty($_GET['show_closed']);
        $search = isset($_GET['q']) ? trim($_GET['q']) : null;

        $filters = [];
        if ($categoryId) {
            $filters['category_id'] = $categoryId;
        }
        if ($myStatus) {
            $filters['my_status'] = $myStatus;
        }
        if ($showClosed) {
            $filters['show_closed'] = 1;
        }
        if (!empty($search)) {
            $filters['search'] = $search;
        }

        $locations = Location::allPublished($filters);

        $data = [];
        foreach ($locations as $loc) {
            if ($loc['latitude'] !== null && $loc['longitude'] !== null) {
                $data[] = [
                    'id' => (int)$loc['id'],
                    'title' => $loc['title'],
                    'latitude' => (float)$loc['latitude'],
                    'longitude' => (float)$loc['longitude'],
                    'category_name' => $loc['category_name'],
                    'category_slug' => $loc['category_slug'],
                    'operational_status' => $loc['operational_status'] ?? 'active',
                    'is_editor_pick' => (int)($loc['is_editor_pick'] ?? 0),
                    'recommendation_count' => (int)($loc['recommendation_count'] ?? 0),
                    'my_visit_status' => $loc['my_visit_status'] ?? null,
                    'my_is_favorite' => (int)($loc['my_is_favorite'] ?? 0),
                    'my_is_recommended' => (int)($loc['my_is_recommended'] ?? 0),
                    'personal_notes' => $loc['personal_notes'],
                    'maps_url' => $loc['maps_url'],
                    'avg_rating' => (float)($loc['avg_rating'] ?? 0),
                    'like_count' => (int)($loc['like_count'] ?? 0),
                    'thumbnail_url' => Location::resolveThumbnailSrc($loc),
                    'detail_url' => '/locations/' . $loc['id'],
                ];
            }
        }

        echo json_encode(['locations' => $data]);
        exit;
    }
}
