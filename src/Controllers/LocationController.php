<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\MapsHelper;
use App\Helpers\MediaHelper;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Location;
use App\Models\LocationLike;
use App\Models\LocationMedia;
use App\Models\LocationReview;

class LocationController
{
    public function show(int $id): void
    {
        $location = Location::findWithDetails($id);
        if (!$location) {
            http_response_code(404);
            require_once dirname(__DIR__) . '/Views/errors/404.php';
            return;
        }

        if ($location['approval_status'] !== 'Published') {
            if (!Auth::check() || (!Auth::isAdmin() && !Auth::isModerator() && (int)$location['user_id'] !== Auth::id())) {
                http_response_code(403);
                require_once dirname(__DIR__) . '/Views/errors/403.php';
                return;
            }
        }

        $reviews = LocationReview::getByLocation($id);
        $myReview = Auth::check() ? LocationReview::getUserReview($id, Auth::id()) : null;
        $likeCount = (int)($location['like_count'] ?? LocationLike::countByLocation($id));
        $isLiked = LocationLike::isLikedByUser($id, Auth::id());

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        $shareUrl = "{$scheme}://{$host}/locations/{$id}";

        require_once dirname(__DIR__) . '/Views/locations/show.php';
    }

    public function create(): void
    {
        if (!Auth::check()) {
            Auth::setFlash('warning', 'Silakan masuk terlebih dahulu untuk menambahkan tempat.');
            header('Location: /login');
            exit;
        }

        $categories = Category::all();
        require_once dirname(__DIR__) . '/Views/locations/create.php';
    }

    public function store(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $maxPost = ini_get('post_max_size') ?: '8M';
            Auth::setFlash('danger', "Ukuran foto yang diunggah terlalu besar melebihi batas server ({$maxPost}). Silakan pilih foto dengan ukuran lebih kecil.");
            header('Location: /locations/create');
            exit;
        }

        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $mapsUrl = MapsHelper::normalizeUrl($_POST['maps_url'] ?? '');
        $latitude = (isset($_POST['latitude']) && trim((string)$_POST['latitude']) !== '') ? (float)str_replace(',', '.', trim((string)$_POST['latitude'])) : null;
        $longitude = (isset($_POST['longitude']) && trim((string)$_POST['longitude']) !== '') ? (float)str_replace(',', '.', trim((string)$_POST['longitude'])) : null;
        $googleRating = (isset($_POST['google_rating']) && trim((string)$_POST['google_rating']) !== '') ? round((float)str_replace(',', '.', trim((string)$_POST['google_rating'])), 1) : null;
        $googleReviewsCount = (isset($_POST['google_reviews_count']) && trim((string)$_POST['google_reviews_count']) !== '') ? (int)$_POST['google_reviews_count'] : null;
        $thumbnailUrl = trim($_POST['thumbnail_url'] ?? '') ?: null;
        $visitStatus = $_POST['visit_status'] ?? 'Wishlist';
        $description = trim($_POST['description'] ?? '');
        $personalNotes = trim($_POST['personal_notes'] ?? '');

        if (empty($title) || empty($categoryId) || empty($mapsUrl)) {
            Auth::setFlash('danger', 'Nama Tempat, Kategori, dan Link Google Maps wajib diisi.');
            header('Location: /locations/create');
            exit;
        }

        // Auto extract coordinates and Google Maps rating if missing
        if ($latitude === null || $longitude === null || $googleRating === null) {
            $extracted = MapsHelper::extractCoordinates($mapsUrl);
            if ($latitude === null && $extracted['latitude'] !== null) {
                $latitude = $extracted['latitude'];
            }
            if ($longitude === null && $extracted['longitude'] !== null) {
                $longitude = $extracted['longitude'];
            }
            if ($googleRating === null && !empty($extracted['google_rating'])) {
                $googleRating = $extracted['google_rating'];
            }
            if ($googleReviewsCount === null && !empty($extracted['google_reviews_count'])) {
                $googleReviewsCount = $extracted['google_reviews_count'];
            }
        }

        // Auto-fetch thumbnail from first social media link if no manual thumbnail URL or file upload
        $hasFileUpload = isset($_FILES['image_file']) && ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($thumbnailUrl === null && !$hasFileUpload && !empty($_POST['media_urls']) && is_array($_POST['media_urls'])) {
            foreach ($_POST['media_urls'] as $mUrl) {
                $mUrl = trim((string)$mUrl);
                if ($mUrl !== '') {
                    $fetched = MediaHelper::fetchSocialThumbnail($mUrl);
                    if ($fetched !== null) {
                        $thumbnailUrl = $fetched;
                        break;
                    }
                }
            }
        }

        $approvalStatus = (Auth::isAdmin() || Auth::isModerator()) ? 'Published' : 'Pending';

        $locationId = Location::create([
            'user_id' => Auth::id(),
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $description,
            'personal_notes' => $personalNotes,
            'maps_url' => $mapsUrl,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'google_rating' => $googleRating,
            'google_reviews_count' => $googleReviewsCount,
            'thumbnail_url' => $thumbnailUrl,
            'visit_status' => in_array($visitStatus, ['Wishlist', 'Visited', 'Favorite']) ? $visitStatus : 'Wishlist',
            'approval_status' => $approvalStatus,
        ]);

        ActivityLog::record('LOCATION_CREATE', 'location', $locationId, "Menambahkan tempat baru: {$title} ({$approvalStatus})");

        if (!empty($_POST['media_urls']) && is_array($_POST['media_urls'])) {
            foreach ($_POST['media_urls'] as $mUrl) {
                $mUrl = trim((string)$mUrl);
                if ($mUrl !== '') {
                    $mediaType = MediaHelper::detectMediaType($mUrl);
                    LocationMedia::create([
                        'location_id' => $locationId,
                        'media_type' => $mediaType,
                        'media_url' => $mUrl,
                        'file_path' => null,
                    ]);
                }
            }
        }

        $uploadError = null;
        if ($hasFileUpload) {
            $uploadError = $this->handleFileUpload($locationId, $_FILES['image_file']);
        }

        if ($uploadError !== null) {
            Auth::setFlash('danger', 'Lokasi tersimpan, namun gagal mengunggah gambar: ' . $uploadError);
            header('Location: /locations/' . $locationId . '/edit');
            exit;
        }

        if ($approvalStatus === 'Pending') {
            Auth::setFlash('success', 'Lokasi berhasil ditambahkan! Lokasi Anda akan ditinjau oleh Moderator sebelum dipublikasikan.');
        } else {
            Auth::setFlash('success', 'Lokasi baru berhasil dipublikasikan!');
        }

        header('Location: /locations/' . $locationId);
        exit;
    }

    public function edit(int $id): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        $location = Location::findWithDetails($id);
        if (!$location) {
            http_response_code(404);
            require_once dirname(__DIR__) . '/Views/errors/404.php';
            return;
        }

        if (!Auth::canManageLocation($location)) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/Views/errors/403.php';
            return;
        }

        $categories = Category::all();
        require_once dirname(__DIR__) . '/Views/locations/edit.php';
    }

    public function update(int $id): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $maxPost = ini_get('post_max_size') ?: '8M';
            Auth::setFlash('danger', "Ukuran foto yang diunggah terlalu besar melebihi batas server ({$maxPost}). Silakan pilih foto dengan ukuran lebih kecil.");
            header('Location: /locations/' . $id . '/edit');
            exit;
        }

        $location = Location::findWithDetails($id);
        if (!$location || !Auth::canManageLocation($location)) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/Views/errors/403.php';
            return;
        }

        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $mapsUrl = MapsHelper::normalizeUrl($_POST['maps_url'] ?? '');
        $latitude = (isset($_POST['latitude']) && trim((string)$_POST['latitude']) !== '') ? (float)str_replace(',', '.', trim((string)$_POST['latitude'])) : null;
        $longitude = (isset($_POST['longitude']) && trim((string)$_POST['longitude']) !== '') ? (float)str_replace(',', '.', trim((string)$_POST['longitude'])) : null;
        $googleRating = (isset($_POST['google_rating']) && trim((string)$_POST['google_rating']) !== '') ? round((float)str_replace(',', '.', trim((string)$_POST['google_rating'])), 1) : ($location['google_rating'] ?? null);
        $googleReviewsCount = (isset($_POST['google_reviews_count']) && trim((string)$_POST['google_reviews_count']) !== '') ? (int)$_POST['google_reviews_count'] : ($location['google_reviews_count'] ?? null);
        $thumbnailUrl = isset($_POST['thumbnail_url']) && trim((string)$_POST['thumbnail_url']) !== '' ? trim((string)$_POST['thumbnail_url']) : ($location['thumbnail_url'] ?? null);
        $visitStatus = $_POST['visit_status'] ?? 'Wishlist';
        $description = trim($_POST['description'] ?? '');
        $personalNotes = trim($_POST['personal_notes'] ?? '');

        if (empty($title) || empty($categoryId) || empty($mapsUrl)) {
            Auth::setFlash('danger', 'Nama Tempat, Kategori, dan Link Google Maps wajib diisi.');
            header('Location: /locations/' . $id . '/edit');
            exit;
        }

        if ($latitude === null || $longitude === null || $googleRating === null) {
            $extracted = MapsHelper::extractCoordinates($mapsUrl);
            if ($latitude === null && $extracted['latitude'] !== null) {
                $latitude = $extracted['latitude'];
            }
            if ($longitude === null && $extracted['longitude'] !== null) {
                $longitude = $extracted['longitude'];
            }
            if ($googleRating === null && !empty($extracted['google_rating'])) {
                $googleRating = $extracted['google_rating'];
            }
            if ($googleReviewsCount === null && !empty($extracted['google_reviews_count'])) {
                $googleReviewsCount = $extracted['google_reviews_count'];
            }
        }

        // Auto-fetch thumbnail from new media URL if location has no thumbnail yet
        $newMediaUrl = trim($_POST['new_media_url'] ?? '');
        if ($newMediaUrl !== '' && empty($thumbnailUrl) && empty($location['thumbnail_path'])) {
            $fetched = MediaHelper::fetchSocialThumbnail($newMediaUrl);
            if ($fetched !== null) {
                $thumbnailUrl = $fetched;
            }
        }

        $dataToUpdate = [
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $description,
            'personal_notes' => $personalNotes,
            'maps_url' => $mapsUrl,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'google_rating' => $googleRating,
            'google_reviews_count' => $googleReviewsCount,
            'thumbnail_url' => $thumbnailUrl,
            'visit_status' => in_array($visitStatus, ['Wishlist', 'Visited', 'Favorite']) ? $visitStatus : 'Wishlist',
        ];

        if ((Auth::isAdmin() || Auth::isModerator()) && !empty($_POST['approval_status'])) {
            $dataToUpdate['approval_status'] = $_POST['approval_status'];
        }

        Location::update($id, $dataToUpdate);
        ActivityLog::record('LOCATION_UPDATE', 'location', $id, "Memperbarui data tempat: {$title}");

        if ($newMediaUrl !== '') {
            $mediaType = MediaHelper::detectMediaType($newMediaUrl);
            LocationMedia::create([
                'location_id' => $id,
                'media_type' => $mediaType,
                'media_url' => $newMediaUrl,
                'file_path' => null,
            ]);
        }

        if (isset($_FILES['image_file']) && ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadError = $this->handleFileUpload($id, $_FILES['image_file']);
            if ($uploadError !== null) {
                Auth::setFlash('danger', 'Gagal mengunggah gambar: ' . $uploadError);
                header('Location: /locations/' . $id . '/edit');
                exit;
            }
        }

        Auth::setFlash('success', 'Data lokasi berhasil diperbarui.');
        header('Location: /locations/' . $id);
        exit;
    }

    public function delete(int $id): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        $location = Location::findWithDetails($id);
        if (!$location || !Auth::canManageLocation($location)) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/Views/errors/403.php';
            return;
        }

        $title = $location['title'];
        LocationMedia::deleteByLocation($id);
        Location::delete($id);
        ActivityLog::record('LOCATION_DELETE', 'location', $id, "Menghapus tempat: {$title}");

        Auth::setFlash('success', 'Lokasi berhasil dihapus.');
        header('Location: /');
        exit;
    }

    public function deleteMedia(int $mediaId): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        $locationId = (int)($_POST['location_id'] ?? 0);
        $location = Location::findWithDetails($locationId);
        if (!$location || !Auth::canManageLocation($location)) {
            http_response_code(403);
            exit;
        }

        LocationMedia::delete($mediaId);
        Auth::setFlash('success', 'Media berhasil dihapus.');
        header('Location: /locations/' . $locationId . '/edit');
        exit;
    }

    public function toggleLike(int $id): void
    {
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!Auth::check()) {
            if ($isAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Silakan masuk terlebih dahulu untuk memberi Love.']);
                exit;
            }
            Auth::setFlash('warning', 'Silakan masuk terlebih dahulu untuk memberi Love.');
            header('Location: /login');
            exit;
        }

        $location = Location::findWithDetails($id);
        if (!$location) {
            if ($isAjax) {
                http_response_code(404);
                echo json_encode(['error' => 'Lokasi tidak ditemukan.']);
                exit;
            }
            header('Location: /');
            exit;
        }

        $result = LocationLike::toggle($id, Auth::id());
        ActivityLog::record(
            $result['liked'] ? 'LOCATION_LIKE' : 'LOCATION_UNLIKE',
            'location',
            $id,
            ($result['liked'] ? 'Memberi Love pada: ' : 'Membatalkan Love pada: ') . $location['title']
        );

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'liked' => $result['liked'], 'count' => $result['count']]);
            exit;
        }

        header('Location: /locations/' . $id);
        exit;
    }

    public function storeReview(int $id): void
    {
        if (!Auth::check()) {
            Auth::setFlash('warning', 'Silakan masuk terlebih dahulu untuk memberikan ulasan dan rating.');
            header('Location: /login');
            exit;
        }

        $location = Location::findWithDetails($id);
        if (!$location) {
            http_response_code(404);
            require_once dirname(__DIR__) . '/Views/errors/404.php';
            return;
        }

        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if ($rating < 1 || $rating > 5) {
            Auth::setFlash('danger', 'Silakan pilih skor bintang antara 1 hingga 5.');
            header('Location: /locations/' . $id . '#reviews-section');
            exit;
        }

        if ($comment === '') {
            Auth::setFlash('danger', 'Komentar ulasan tidak boleh kosong.');
            header('Location: /locations/' . $id . '#reviews-section');
            exit;
        }

        LocationReview::upsert($id, Auth::id(), $rating, $comment);
        ActivityLog::record('REVIEW_POST', 'location', $id, "Memberi ulasan {$rating} bintang pada: {$location['title']}");

        Auth::setFlash('success', 'Terima kasih! Ulasan dan skor bintang Anda telah disimpan.');
        header('Location: /locations/' . $id . '#reviews-section');
        exit;
    }

    public function deleteReview(int $reviewId): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        $review = LocationReview::find($reviewId);
        if (!$review) {
            header('Location: /');
            exit;
        }

        $locId = (int)$review['location_id'];
        if ((int)$review['user_id'] !== Auth::id() && !Auth::isAdmin() && !Auth::isModerator()) {
            http_response_code(403);
            exit;
        }

        LocationReview::delete($reviewId);
        ActivityLog::record('REVIEW_DELETE', 'location', $locId, "Menghapus ulasan #{$reviewId}");

        Auth::setFlash('success', 'Ulasan berhasil dihapus.');
        header('Location: /locations/' . $locId . '#reviews-section');
        exit;
    }

    public function myLocations(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        $locations = Location::getByUser(Auth::id());
        require_once dirname(__DIR__) . '/Views/locations/my_locations.php';
    }

    private function handleFileUpload(int $locationId, array $file): ?string
    {
        $errCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($errCode !== UPLOAD_ERR_OK) {
            return match ($errCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file gambar melebihi batas unggah server (' . (ini_get('upload_max_filesize') ?: '2M') . ').',
                UPLOAD_ERR_PARTIAL => 'File gambar hanya terunggah sebagian. Silakan coba lagi.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server gagal menyimpan file sementara.',
                default => 'Terjadi kesalahan saat mengunggah file (kode: ' . $errCode . ').',
            };
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return 'File unggahan tidak valid atau tidak ditemukan.';
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/pjpeg'=> 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            'image/avif' => 'avif',
            'image/heic' => 'heic',
            'image/heif' => 'heif',
        ];

        $mime = null;
        if (class_exists('\finfo')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($file['tmp_name']);
            if (is_string($detected) && $detected !== '') {
                $mime = strtolower($detected);
            }
        }
        if ($mime === null) {
            $imgInfo = @getimagesize($file['tmp_name']);
            if ($imgInfo && !empty($imgInfo['mime'])) {
                $mime = strtolower($imgInfo['mime']);
            }
        }

        if ($mime === null || !isset($mimeMap[$mime])) {
            return 'Format gambar tidak didukung (' . htmlspecialchars((string)$mime) . '). Gunakan JPG, PNG, WebP, atau GIF.';
        }

        $ext = $mimeMap[$mime];
        $filename = 'loc_' . $locationId . '_' . uniqid('', true) . '.' . $ext;
        $targetDir = dirname(__DIR__, 2) . '/public/uploads';

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
            return 'Direktori public/uploads tidak dapat dibuat di server. Pastikan izin folder sudah diatur.';
        }

        if (!is_writable($targetDir)) {
            @chmod($targetDir, 0775);
            if (!is_writable($targetDir)) {
                return 'Folder public/uploads di server belum memiliki izin tulis (jalankan chown -R www-data:www-data public/uploads && chmod -R 775 public/uploads di VPS).';
            }
        }

        $targetPath = $targetDir . '/' . $filename;
        if (!@move_uploaded_file($file['tmp_name'], $targetPath)) {
            return 'Gagal memindahkan file gambar ke folder public/uploads. Periksa izin tulis folder di server.';
        }

        @chmod($targetPath, 0664);

        LocationMedia::create([
            'location_id' => $locationId,
            'media_type' => 'Image',
            'media_url' => '/uploads/' . $filename,
            'file_path' => $filename,
        ]);

        return null;
    }
}
