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
use App\Models\MediaReport;
use App\Models\Notification;
use App\Models\UserLocationStatus;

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
        $repliesByReview = LocationReview::getRepliesGroupedByReview($id);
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
            Auth::redirectToLogin('/locations/create', 'Silakan masuk terlebih dahulu untuk menambahkan tempat.');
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
        $myInitialStatus = trim((string)($_POST['my_visit_status'] ?? ''));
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
        $hasPhotoUpload = self::hasUploadedFiles($_FILES['gallery_photos'] ?? null)
            || (isset($_FILES['image_file']) && ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
        if ($thumbnailUrl === null && !$hasPhotoUpload && !empty($_POST['media_urls']) && is_array($_POST['media_urls'])) {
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
            'approval_status' => $approvalStatus,
            'operational_status' => 'active',
            'is_editor_pick' => 0,
        ]);

        // Save contributor's optional initial personal status into user_location_statuses
        if (in_array($myInitialStatus, ['wishlist', 'visited'], true)) {
            UserLocationStatus::upsert((int)Auth::id(), $locationId, $myInitialStatus, 0, 0);
        }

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

        $uploadErrors = [];
        if (self::hasUploadedFiles($_FILES['gallery_photos'] ?? null)) {
            $uploadErrors = array_merge($uploadErrors, $this->handleMultiplePhotoUploads($locationId, $_FILES['gallery_photos']));
        } elseif (isset($_FILES['image_file']) && ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $err = $this->handleSinglePhotoUpload($locationId, $_FILES['image_file']);
            if ($err !== null) {
                $uploadErrors[] = $err;
            }
        }

        if (self::hasUploadedFiles($_FILES['gallery_videos'] ?? null)) {
            $uploadErrors = array_merge($uploadErrors, $this->handleVideoUploads($locationId, $_FILES['gallery_videos']));
        }

        if (!empty($uploadErrors)) {
            Auth::setFlash('danger', 'Lokasi tersimpan, namun sebagian media gagal diunggah: ' . implode(' ', $uploadErrors));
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
        ];

        if (Auth::isAdmin() || Auth::isModerator()) {
            if (!empty($_POST['approval_status'])) {
                $dataToUpdate['approval_status'] = $_POST['approval_status'];
            }
            if (!empty($_POST['operational_status']) && array_key_exists($_POST['operational_status'], Location::OPERATIONAL_STATUSES)) {
                $dataToUpdate['operational_status'] = $_POST['operational_status'];
            }
            $dataToUpdate['is_editor_pick'] = !empty($_POST['is_editor_pick']) ? 1 : 0;
            if (array_key_exists('header_image_url', $_POST)) {
                $chosenHeader = trim((string)$_POST['header_image_url']);
                $dataToUpdate['header_image_url'] = $chosenHeader !== '' ? $chosenHeader : null;
            }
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

        // Update captions of existing photos if edited
        if (!empty($_POST['existing_captions']) && is_array($_POST['existing_captions'])) {
            foreach ($_POST['existing_captions'] as $mId => $capText) {
                $mRow = LocationMedia::find((int)$mId);
                if ($mRow && (int)$mRow['location_id'] === $id) {
                    LocationMedia::updateCaption((int)$mId, (string)$capText);
                }
            }
        }

        $uploadErrors = [];
        if (self::hasUploadedFiles($_FILES['gallery_photos'] ?? null)) {
            $uploadErrors = array_merge($uploadErrors, $this->handleMultiplePhotoUploads($id, $_FILES['gallery_photos']));
        } elseif (isset($_FILES['image_file']) && ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $err = $this->handleSinglePhotoUpload($id, $_FILES['image_file']);
            if ($err !== null) {
                $uploadErrors[] = $err;
            }
        }

        if (self::hasUploadedFiles($_FILES['gallery_videos'] ?? null)) {
            $uploadErrors = array_merge($uploadErrors, $this->handleVideoUploads($id, $_FILES['gallery_videos']));
        }

        if (!empty($uploadErrors)) {
            Auth::setFlash('danger', 'Data tersimpan, namun sebagian media gagal diunggah: ' . implode(' ', $uploadErrors));
            header('Location: /locations/' . $id . '/edit');
            exit;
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
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!Auth::check()) {
            if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Silakan masuk terlebih dahulu.']);
                exit;
            }
            header('Location: /login');
            exit;
        }

        $locationId = (int)($_POST['location_id'] ?? 0);
        $location = Location::findWithDetails($locationId);
        if (!$location || !Auth::canManageLocation($location)) {
            if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Akses ditolak.']);
                exit;
            }
            http_response_code(403);
            exit;
        }

        LocationMedia::delete($mediaId);
        if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'media_id' => $mediaId,
                'message' => 'Media berhasil dihapus.',
            ]);
            exit;
        }

        Auth::setFlash('success', 'Media berhasil dihapus.');
        header('Location: /locations/' . $locationId . '/edit');
        exit;
    }

    public function reportMedia(int $mediaId): void
    {
        $media = LocationMedia::find($mediaId);
        if (!$media) {
            http_response_code(404);
            return;
        }
        $locationId = (int)$media['location_id'];

        if (!Auth::check()) {
            Auth::redirectToLogin('/locations/' . $locationId, 'Silakan masuk terlebih dahulu untuk melaporkan foto.');
        }

        $reason = trim((string)($_POST['reason'] ?? 'copyright'));
        $notes = trim((string)($_POST['notes'] ?? ''));

        MediaReport::create($mediaId, $locationId, (int)Auth::id(), $reason, $notes);
        $reasonLabel = MediaReport::REASONS[$reason] ?? $reason;
        ActivityLog::record('MEDIA_REPORT', 'location', $locationId, "Melaporkan foto #{$mediaId} ({$reasonLabel})");

        Auth::setFlash('info', 'Terima kasih! Laporan foto telah dikirim ke Moderator untuk ditinjau.');
        header('Location: /locations/' . $locationId);
        exit;
    }

    public function toggleLike(int $id): void
    {
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!Auth::check()) {
            $returnPath = '/locations/' . $id;
            if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
                Auth::setIntendedUrl($returnPath);
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'error' => 'Silakan masuk terlebih dahulu untuk memberi Love.',
                    'login_url' => '/login?redirect=' . urlencode($returnPath),
                ]);
                exit;
            }
            Auth::redirectToLogin($returnPath, 'Silakan masuk terlebih dahulu untuk memberi Love.');
        }

        $location = Location::findWithDetails($id);
        if (!$location) {
            if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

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

        if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'liked' => $result['liked'], 'count' => $result['count']]);
            exit;
        }

        header('Location: /locations/' . $id);
        exit;
    }

    public function updateUserStatus(int $id): void
    {
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!Auth::check()) {
            $redirectTarget = '/locations/' . $id;
            $loginUrl = '/login?redirect=' . urlencode($redirectTarget);
            if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Silakan masuk terlebih dahulu.', 'login_url' => $loginUrl]);
                exit;
            }
            Auth::redirectToLogin($redirectTarget, 'Silakan masuk untuk menandai status kunjungan atau rekomendasi tempat.');
        }

        $location = Location::findWithDetails($id);
        if (!$location || ($location['approval_status'] !== 'Published' && !Auth::canManageLocation($location))) {
            if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Lokasi tidak ditemukan.']);
                exit;
            }
            http_response_code(404);
            return;
        }

        $action = trim((string)($_POST['status_action'] ?? ''));
        if (!in_array($action, ['wishlist', 'visited', 'favorite', 'recommend'], true)) {
            if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Aksi status tidak valid.']);
                exit;
            }
            Auth::setFlash('danger', 'Aksi status tidak valid.');
            header('Location: /locations/' . $id);
            exit;
        }

        $res = UserLocationStatus::applyAction((int)Auth::id(), $id, $action);

        if ($result['liked']) {
            $actor = Auth::user();
            $actorName = $actor['username'] ?? 'Pengguna';
            Notification::create([
                'user_id' => (int)$location['user_id'],
                'actor_id' => (int)Auth::id(),
                'type' => 'like',
                'location_id' => $id,
                'message' => "@{$actorName} menyukai (❤️) lokasi Anda \"{$location['title']}\".",
            ]);
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array_merge(['success' => true], $res));
            exit;
        }

        Auth::setFlash('success', 'Status pribadi Anda pada tempat ini berhasil diperbarui.');
        header('Location: /locations/' . $id);
        exit;
    }

    public function reportClosed(int $id): void
    {
        if (!Auth::check()) {
            Auth::redirectToLogin('/locations/' . $id, 'Silakan masuk terlebih dahulu untuk melaporkan status tempat.');
        }

        $location = Location::findWithDetails($id);
        if (!$location || $location['approval_status'] !== 'Published') {
            http_response_code(404);
            return;
        }

        if (($location['operational_status'] ?? 'active') === 'active') {
            Location::updateOperationalStatus($id, 'needs_verification');
            ActivityLog::record('LOCATION_REPORT_CLOSED', 'location', $id, "Melaporkan tempat '{$location['title']}' mungkin tutup (needs_verification)");
            Auth::setFlash('info', 'Terima kasih! Laporan Anda telah dikirim ke Moderator untuk ditinjau.');
        } else {
            Auth::setFlash('info', 'Status tempat ini sudah dalam peninjauan atau ditandai tutup.');
        }

        header('Location: /locations/' . $id);
        exit;
    }

    public function storeReview(int $id): void
    {
        if (!Auth::check()) {
            Auth::redirectToLogin('/locations/' . $id . '#reviews-section', 'Silakan masuk terlebih dahulu untuk memberikan ulasan dan skor bintang.');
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

        $reviewId = LocationReview::upsert($id, Auth::id(), $rating, $comment);
        ActivityLog::record('REVIEW_POST', 'location', $id, "Memberi ulasan {$rating} bintang pada: {$location['title']}");

        $actor = Auth::user();
        $actorId = (int)Auth::id();
        $actorName = $actor['username'] ?? 'Pengguna';
        $ownerId = (int)$location['user_id'];

        $excludedForMentions = [];
        if ($ownerId !== $actorId) {
            Notification::create([
                'user_id' => $ownerId,
                'actor_id' => $actorId,
                'type' => 'review',
                'location_id' => $id,
                'review_id' => $reviewId,
                'message' => "@{$actorName} memberi ulasan ⭐ {$rating}/5 pada lokasi Anda \"{$location['title']}\".",
            ]);
            $excludedForMentions[] = $ownerId;
        }
        Notification::notifyMentions($comment, $actorId, $actorName, $id, $location['title'], $reviewId, null, $excludedForMentions);

        Auth::setFlash('success', 'Terima kasih! Ulasan dan skor bintang Anda telah disimpan.');
        header('Location: /locations/' . $id . '#reviews-section');
        exit;
    }

    public function togglePinReview(int $reviewId): void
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

        $locationId = (int)$review['location_id'];
        $location = Location::findWithDetails($locationId);
        if (!$location || (!Auth::isAdmin() && !Auth::isModerator() && (int)$location['user_id'] !== (int)Auth::id())) {
            http_response_code(403);
            exit;
        }

        LocationReview::togglePin($reviewId);
        $nowPinned = empty($review['is_pinned']);
        ActivityLog::record('REVIEW_PIN', 'location', $locationId, ($nowPinned ? 'Menyematkan (Pin)' : 'Melepas Pin') . " ulasan #{$reviewId} di {$location['title']}");
        Auth::setFlash('success', $nowPinned ? 'Ulasan penting berhasil disematkan (Pin) di paling atas.' : 'Semat (Pin) ulasan dilepas.');
        header('Location: /locations/' . $locationId . '#reviews-section');
        exit;
    }

    public function storeReply(int $reviewId): void
    {
        $review = LocationReview::find($reviewId);
        if (!$review) {
            http_response_code(404);
            return;
        }

        $locationId = (int)$review['location_id'];
        if (!Auth::check()) {
            Auth::redirectToLogin('/locations/' . $locationId . '#reviews-section', 'Silakan masuk terlebih dahulu untuk membalas ulasan.');
        }

        $location = Location::findWithDetails($locationId);
        if (!$location) {
            http_response_code(404);
            return;
        }

        $comment = trim((string)($_POST['comment'] ?? ''));
        $parentReplyId = isset($_POST['parent_reply_id']) && is_numeric($_POST['parent_reply_id']) ? (int)$_POST['parent_reply_id'] : null;

        if ($comment === '') {
            Auth::setFlash('danger', 'Balasan komentar tidak boleh kosong.');
            header('Location: /locations/' . $locationId . '#reviews-section');
            exit;
        }

        $parentReply = null;
        if ($parentReplyId !== null && $parentReplyId > 0) {
            $parentReply = LocationReview::findReply($parentReplyId);
            if (!$parentReply || (int)$parentReply['review_id'] !== $reviewId) {
                $parentReplyId = null;
                $parentReply = null;
            }
        }

        $actorId = (int)Auth::id();
        $actor = Auth::user();
        $actorName = $actor['username'] ?? 'Pengguna';

        $replyId = LocationReview::createReply($reviewId, $actorId, $comment, $parentReplyId);
        ActivityLog::record('REVIEW_REPLY', 'location', $locationId, "Membalas ulasan #{$reviewId} di: {$location['title']}");

        // Notify parent reply author / review author / location owner (avoid duplicates & self)
        $notifiedIds = [$actorId];
        if ($parentReply && !in_array((int)$parentReply['user_id'], $notifiedIds, true)) {
            $targetUid = (int)$parentReply['user_id'];
            Notification::create([
                'user_id' => $targetUid,
                'actor_id' => $actorId,
                'type' => 'reply',
                'location_id' => $locationId,
                'review_id' => $reviewId,
                'reply_id' => $replyId,
                'message' => "@{$actorName} membalas komentar Anda di \"{$location['title']}\".",
            ]);
            $notifiedIds[] = $targetUid;
        }

        $reviewAuthorId = (int)$review['user_id'];
        if (!in_array($reviewAuthorId, $notifiedIds, true)) {
            Notification::create([
                'user_id' => $reviewAuthorId,
                'actor_id' => $actorId,
                'type' => 'reply',
                'location_id' => $locationId,
                'review_id' => $reviewId,
                'reply_id' => $replyId,
                'message' => "@{$actorName} membalas ulasan Anda di \"{$location['title']}\".",
            ]);
            $notifiedIds[] = $reviewAuthorId;
        }

        $locationOwnerId = (int)$location['user_id'];
        if (!in_array($locationOwnerId, $notifiedIds, true)) {
            Notification::create([
                'user_id' => $locationOwnerId,
                'actor_id' => $actorId,
                'type' => 'reply',
                'location_id' => $locationId,
                'review_id' => $reviewId,
                'reply_id' => $replyId,
                'message' => "@{$actorName} menambahkan balasan komentar di lokasi Anda \"{$location['title']}\".",
            ]);
            $notifiedIds[] = $locationOwnerId;
        }

        Notification::notifyMentions($comment, $actorId, $actorName, $locationId, $location['title'], $reviewId, $replyId, $notifiedIds);

        Auth::setFlash('success', 'Balasan komentar Anda berhasil dikirim.');
        header('Location: /locations/' . $locationId . '#reviews-section');
        exit;
    }

    public function deleteReply(int $replyId): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        $reply = LocationReview::findReply($replyId);
        if (!$reply) {
            header('Location: /');
            exit;
        }

        $locationId = (int)$reply['location_id'];
        $location = Location::findWithDetails($locationId);
        $isLocationOwner = $location && (int)$location['user_id'] === (int)Auth::id();

        if ((int)$reply['user_id'] !== (int)Auth::id() && !$isLocationOwner && !Auth::isAdmin() && !Auth::isModerator()) {
            http_response_code(403);
            exit;
        }

        LocationReview::deleteReply($replyId);
        Auth::setFlash('success', 'Balasan komentar berhasil dihapus.');
        header('Location: /locations/' . $locationId . '#reviews-section');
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
            Auth::redirectToLogin('/my-locations', 'Silakan masuk terlebih dahulu untuk melihat daftar tempat Anda.');
        }

        $uid = (int)Auth::id();
        $locations = Location::getByUser($uid);
        $wishlistLocations = Location::getSavedByUser($uid, 'wishlist', $uid);
        $visitedLocations = Location::getSavedByUser($uid, 'visited', $uid);
        $favoriteLocations = Location::getSavedByUser($uid, 'favorite', $uid);

        $activeTab = $_GET['tab'] ?? 'added';
        if (!in_array($activeTab, ['added', 'wishlist', 'visited', 'favorite'], true)) {
            $activeTab = 'added';
        }

        require_once dirname(__DIR__) . '/Views/locations/my_locations.php';
    }

    private static function hasUploadedFiles(?array $fileBag): bool
    {
        if (!$fileBag || !isset($fileBag['error'])) {
            return false;
        }
        if (is_array($fileBag['error'])) {
            foreach ($fileBag['error'] as $err) {
                if ((int)$err !== UPLOAD_ERR_NO_FILE) {
                    return true;
                }
            }
            return false;
        }
        return (int)$fileBag['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Normalizes a PHP multiple-file $_FILES array into a flat list of single file arrays.
     */
    private static function normalizeFileArray(array $fileBag): array
    {
        if (!is_array($fileBag['name'])) {
            return [$fileBag];
        }
        $files = [];
        $count = count($fileBag['name']);
        for ($i = 0; $i < $count; $i++) {
            if (($fileBag['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => $fileBag['name'][$i] ?? '',
                'type' => $fileBag['type'][$i] ?? '',
                'tmp_name' => $fileBag['tmp_name'][$i] ?? '',
                'error' => $fileBag['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $fileBag['size'][$i] ?? 0,
            ];
        }
        return $files;
    }

    private function handleMultiplePhotoUploads(int $locationId, array $fileBag): array
    {
        $errors = [];
        $captions = $_POST['photo_captions'] ?? [];
        foreach (self::normalizeFileArray($fileBag) as $idx => $file) {
            $caption = is_array($captions) ? trim((string)($captions[$idx] ?? '')) : '';
            $err = $this->handleSinglePhotoUpload($locationId, $file, $caption !== '' ? $caption : null);
            if ($err !== null) {
                $errors[] = $err;
            }
        }
        return $errors;
    }

    /**
     * Uploads a single photo for the photo gallery (max 500 KB per photo).
     */
    private function handleSinglePhotoUpload(int $locationId, array $file, ?string $caption = null): ?string
    {
        $maxPhotoBytes = 500 * 1024; // 500 KB
        $fileNameLabel = htmlspecialchars((string)($file['name'] ?? 'foto'));

        $errCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($errCode !== UPLOAD_ERR_OK) {
            return match ($errCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Foto '{$fileNameLabel}' melebihi batas unggah server.",
                UPLOAD_ERR_PARTIAL => "Foto '{$fileNameLabel}' hanya terunggah sebagian.",
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server gagal menyimpan file sementara.',
                default => "Gagal mengunggah foto '{$fileNameLabel}' (kode: {$errCode}).",
            };
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return "File foto '{$fileNameLabel}' tidak valid.";
        }

        if ((int)($file['size'] ?? 0) > $maxPhotoBytes) {
            $kb = round(((int)$file['size']) / 1024);
            return "Ukuran foto '{$fileNameLabel}' ({$kb} KB) melebihi batas maksimum 500 KB.";
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/pjpeg'=> 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            'image/avif' => 'avif',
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
            return "Format foto '{$fileNameLabel}' tidak didukung. Gunakan JPG, PNG, WebP, atau GIF.";
        }

        $ext = $mimeMap[$mime];
        $filename = 'loc_' . $locationId . '_' . uniqid('', true) . '.' . $ext;
        $targetDir = dirname(__DIR__, 2) . '/public/uploads';

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
            return 'Direktori public/uploads tidak dapat dibuat di server.';
        }
        if (!is_writable($targetDir)) {
            @chmod($targetDir, 0775);
            if (!is_writable($targetDir)) {
                return 'Folder public/uploads di server belum memiliki izin tulis.';
            }
        }

        $targetPath = $targetDir . '/' . $filename;
        if (!@move_uploaded_file($file['tmp_name'], $targetPath)) {
            return "Gagal menyimpan foto '{$fileNameLabel}' ke server.";
        }

        @chmod($targetPath, 0664);

        LocationMedia::create([
            'location_id' => $locationId,
            'media_type' => 'Image',
            'media_url' => '/uploads/' . $filename,
            'file_path' => $filename,
            'caption' => $caption,
            'uploaded_by' => Auth::id(),
        ]);

        return null;
    }

    /**
     * Uploads up to 2 videos per location, max 20 MB per video.
     */
    private function handleVideoUploads(int $locationId, array $fileBag): array
    {
        $maxVideosPerLocation = 2;
        $maxVideoBytes = 20 * 1024 * 1024; // 20 MB
        $existingCount = LocationMedia::countVideosByLocation($locationId);
        $files = self::normalizeFileArray($fileBag);
        $errors = [];

        $allowedVideoMimes = [
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            'video/x-m4v' => 'm4v',
        ];

        $targetDir = dirname(__DIR__, 2) . '/public/uploads/videos';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
            return ['Direktori public/uploads/videos tidak dapat dibuat di server.'];
        }
        if (!is_writable($targetDir)) {
            @chmod($targetDir, 0775);
            if (!is_writable($targetDir)) {
                return ['Folder public/uploads/videos belum memiliki izin tulis di server.'];
            }
        }

        foreach ($files as $file) {
            $nameLabel = htmlspecialchars((string)($file['name'] ?? 'video'));

            if ($existingCount >= $maxVideosPerLocation) {
                $errors[] = "Video '{$nameLabel}' dilewati: maksimal {$maxVideosPerLocation} video per tempat.";
                continue;
            }

            $errCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($errCode !== UPLOAD_ERR_OK) {
                $errors[] = match ($errCode) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Video '{$nameLabel}' melebihi batas unggah server (" . (ini_get('upload_max_filesize') ?: '20M') . ').',
                    default => "Gagal mengunggah video '{$nameLabel}' (kode: {$errCode}).",
                };
                continue;
            }

            if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
                $errors[] = "File video '{$nameLabel}' tidak valid.";
                continue;
            }

            if ((int)($file['size'] ?? 0) > $maxVideoBytes) {
                $mb = round(((int)$file['size']) / (1024 * 1024), 1);
                $errors[] = "Ukuran video '{$nameLabel}' ({$mb} MB) melebihi batas maksimum 20 MB.";
                continue;
            }

            $mime = null;
            if (class_exists('\finfo')) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $detected = $finfo->file($file['tmp_name']);
                if (is_string($detected) && $detected !== '') {
                    $mime = strtolower($detected);
                }
            }

            if ($mime === null || !isset($allowedVideoMimes[$mime])) {
                $errors[] = "Format video '{$nameLabel}' tidak didukung. Gunakan MP4, WebM, atau MOV.";
                continue;
            }

            $ext = $allowedVideoMimes[$mime];
            $filename = 'vid_' . $locationId . '_' . uniqid('', true) . '.' . $ext;
            $targetPath = $targetDir . '/' . $filename;

            if (!@move_uploaded_file($file['tmp_name'], $targetPath)) {
                $errors[] = "Gagal menyimpan video '{$nameLabel}' ke server.";
                continue;
            }

            @chmod($targetPath, 0664);

            LocationMedia::create([
                'location_id' => $locationId,
                'media_type' => 'Video',
                'media_url' => '/uploads/videos/' . $filename,
                'file_path' => $filename,
            ]);
            $existingCount++;
        }

        return $errors;
    }
}
