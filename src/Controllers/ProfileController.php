<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\User;

class ProfileController
{
    public function show(string $username): void
    {
        $profileUser = User::findByUsername(urldecode($username));
        if (!$profileUser) {
            http_response_code(404);
            require_once dirname(__DIR__) . '/Views/errors/404.php';
            return;
        }

        $targetUserId = (int)$profileUser['id'];
        $stats = User::getCuratorStats($targetUserId);
        $curatedLocations = Location::getPublishedByUser($targetUserId);
        $wishlistLocations = Location::getSavedByUser($targetUserId, 'wishlist');
        $visitedLocations = Location::getSavedByUser($targetUserId, 'visited');
        $favoriteLocations = Location::getSavedByUser($targetUserId, 'favorite');

        $activeTab = $_GET['tab'] ?? 'curated';
        if (!in_array($activeTab, ['curated', 'wishlist', 'visited', 'favorite'], true)) {
            $activeTab = 'curated';
        }
        $topLocation = null;
        if (!empty($curatedLocations)) {
            $sortedForTop = $curatedLocations;
            usort($sortedForTop, static function (array $a, array $b): int {
                $scoreA = ((int)$a['like_count'] * 2) + ((int)($a['recommendation_count'] ?? 0) * 3) + ((float)$a['avg_rating'] * 3) + (int)$a['review_count'];
                $scoreB = ((int)$b['like_count'] * 2) + ((int)($b['recommendation_count'] ?? 0) * 3) + ((float)$b['avg_rating'] * 3) + (int)$b['review_count'];
                return $scoreB <=> $scoreA;
            });
            $topLocation = $sortedForTop[0];
        }

        require_once dirname(__DIR__) . '/Views/profile/show.php';
    }

    public function edit(): void
    {
        if (!Auth::check()) {
            Auth::setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengatur profil Anda.');
            header('Location: /login');
            exit;
        }

        $profileUser = User::find(Auth::id());
        require_once dirname(__DIR__) . '/Views/profile/edit.php';
    }

    public function update(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        $userId = Auth::id();
        $current = User::find($userId);

        $fullName = trim($_POST['full_name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $socialInstagram = self::sanitizeUrl($_POST['social_instagram'] ?? '');
        $socialTiktok = self::sanitizeUrl($_POST['social_tiktok'] ?? '');
        $socialYoutube = self::sanitizeUrl($_POST['social_youtube'] ?? '');
        $socialTwitter = self::sanitizeUrl($_POST['social_twitter'] ?? '');
        $socialWebsite = self::sanitizeUrl($_POST['social_website'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $newPasswordConfirm = $_POST['new_password_confirm'] ?? '';

        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                Auth::setFlash('danger', 'Password baru minimal 6 karakter.');
                header('Location: /profile/edit');
                exit;
            }
            if ($newPassword !== $newPasswordConfirm) {
                Auth::setFlash('danger', 'Konfirmasi password baru tidak cocok.');
                header('Location: /profile/edit');
                exit;
            }
        }

        $updateData = [
            'full_name' => $fullName !== '' ? $fullName : null,
            'bio' => $bio !== '' ? $bio : null,
            'social_instagram' => $socialInstagram,
            'social_tiktok' => $socialTiktok,
            'social_youtube' => $socialYoutube,
            'social_twitter' => $socialTwitter,
            'social_website' => $socialWebsite,
        ];

        if ($newPassword !== '') {
            $updateData['password'] = $newPassword;
        }

        // Handle avatar upload
        if (isset($_FILES['avatar_file']) && ($_FILES['avatar_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$avatarFilename, $avatarError] = $this->handleAvatarUpload($userId, $_FILES['avatar_file']);
            if ($avatarError !== null) {
                Auth::setFlash('danger', 'Gagal mengunggah foto profil: ' . $avatarError);
                header('Location: /profile/edit');
                exit;
            }
            if ($avatarFilename !== null) {
                // Remove old avatar file if exists
                if (!empty($current['avatar_path'])) {
                    $oldPath = dirname(__DIR__, 2) . '/public/uploads/avatars/' . $current['avatar_path'];
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $updateData['avatar_path'] = $avatarFilename;
            }
        }

        User::update($userId, $updateData);
        Auth::refresh();
        ActivityLog::record('PROFILE_UPDATE', 'user', $userId, 'Memperbarui profil pengguna');

        Auth::setFlash('success', 'Profil Anda berhasil diperbarui.');
        header('Location: /u/' . urlencode($current['username']));
        exit;
    }

    private static function sanitizeUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'https://' . $url;
        }
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    /**
     * @return array{0: ?string, 1: ?string} [filename, error]
     */
    private function handleAvatarUpload(int $userId, array $file): array
    {
        $errCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($errCode !== UPLOAD_ERR_OK) {
            return [null, 'Ukuran foto profil terlalu besar atau gagal diunggah (kode: ' . $errCode . ').'];
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return [null, 'File foto profil tidak valid.'];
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
            $info = @getimagesize($file['tmp_name']);
            if ($info && !empty($info['mime'])) {
                $mime = strtolower($info['mime']);
            }
        }

        if ($mime === null || !isset($mimeMap[$mime])) {
            return [null, 'Format foto profil harus JPG, PNG, WebP, atau GIF.'];
        }

        $targetDir = dirname(__DIR__, 2) . '/public/uploads/avatars';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
            return [null, 'Direktori public/uploads/avatars tidak dapat dibuat. Periksa izin folder di server.'];
        }
        if (!is_writable($targetDir)) {
            @chmod($targetDir, 0775);
            if (!is_writable($targetDir)) {
                return [null, 'Folder public/uploads/avatars belum memiliki izin tulis untuk web server.'];
            }
        }

        $filename = 'avatar_' . $userId . '_' . uniqid() . '.' . $mimeMap[$mime];
        if (!@move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
            return [null, 'Gagal menyimpan file foto profil di server.'];
        }

        @chmod($targetDir . '/' . $filename, 0664);
        return [$filename, null];
    }
}
