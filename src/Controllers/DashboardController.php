<?php

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Mailer;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\FeaturedBanner;
use App\Models\Location;
use App\Models\SiteSetting;

class DashboardController
{
    private function ensureStaff(): void
    {
        if (!Auth::check()) {
            Auth::redirectToLogin($_SERVER['REQUEST_URI'] ?? '/dashboard', 'Silakan masuk sebagai Admin atau Moderator.');
        }
        if (!Auth::isAdmin() && !Auth::isModerator()) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }
    }

    private function ensureAdmin(): void
    {
        if (!Auth::check()) {
            Auth::redirectToLogin($_SERVER['REQUEST_URI'] ?? '/dashboard', 'Silakan masuk sebagai Admin.');
        }
        if (!Auth::isAdmin()) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }
    }

    public function index(): void
    {
        $this->ensureStaff();
        $pdo = Database::getConnection();

        // Location counts by approval status
        $locStats = ['total' => 0, 'published' => 0, 'pending' => 0, 'rejected' => 0];
        foreach ($pdo->query("SELECT approval_status, COUNT(*) AS c FROM locations GROUP BY approval_status")->fetchAll() as $r) {
            $k = strtolower((string)$r['approval_status']);
            if (isset($locStats[$k])) {
                $locStats[$k] = (int)$r['c'];
            }
            $locStats['total'] += (int)$r['c'];
        }

        // User counts by role
        $userStats = ['total' => 0, 'admin' => 0, 'moderator' => 0, 'contributor' => 0];
        foreach ($pdo->query("SELECT role, COUNT(*) AS c FROM users GROUP BY role")->fetchAll() as $r) {
            $k = strtolower((string)$r['role']);
            if (isset($userStats[$k])) {
                $userStats[$k] = (int)$r['c'];
            }
            $userStats['total'] += (int)$r['c'];
        }

        // Engagement & Media counts
        $engRow = $pdo->query("
            SELECT
                (SELECT COUNT(*) FROM location_reviews) AS total_reviews,
                (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM location_reviews) AS avg_rating,
                (SELECT COUNT(*) FROM location_likes) AS total_likes,
                (SELECT COUNT(*) FROM location_media WHERE media_type = 'Image') AS total_photos,
                (SELECT COUNT(*) FROM location_media WHERE media_type = 'Video') AS total_videos,
                (SELECT COUNT(*) FROM featured_banners WHERE is_active = 1) AS active_banners
        ")->fetch();

        // Breakdown per category
        $allCategoryStats = $pdo->query("
            SELECT
                c.id, c.name, c.slug,
                SUM(CASE WHEN l.approval_status = 'Published' THEN 1 ELSE 0 END) AS published_count,
                SUM(CASE WHEN l.approval_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN l.approval_status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_count,
                COUNT(l.id) AS total_count,
                (SELECT COUNT(*) FROM location_likes lk JOIN locations lx ON lk.location_id = lx.id WHERE lx.category_id = c.id) AS total_likes,
                (SELECT COALESCE(ROUND(AVG(rv.rating), 1), 0) FROM location_reviews rv JOIN locations lx ON rv.location_id = lx.id WHERE lx.category_id = c.id) AS avg_rating
            FROM categories c
            LEFT JOIN locations l ON l.category_id = c.id
            GROUP BY c.id, c.name, c.slug
            ORDER BY total_count DESC, c.name ASC
        ")->fetchAll();

        $perPage = 10;
        $totalItems = count($allCategoryStats);
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
        $offset = ($currentPage - 1) * $perPage;
        $categoryStats = array_slice($allCategoryStats, $offset, $perPage);

        // Top 5 Curators
        $topCurators = $pdo->query("
            SELECT
                u.id, u.username, u.full_name, u.avatar_path, u.role,
                COUNT(l.id) AS curated_count,
                (SELECT COUNT(*) FROM location_likes lk JOIN locations lx ON lk.location_id = lx.id WHERE lx.user_id = u.id) AS total_likes
            FROM users u
            LEFT JOIN locations l ON l.user_id = u.id AND l.approval_status = 'Published'
            GROUP BY u.id, u.username, u.full_name, u.avatar_path, u.role
            ORDER BY curated_count DESC, total_likes DESC
            LIMIT 5
        ")->fetchAll();

        $pendingQueue = array_slice(Location::getPendingList(), 0, 5);
        $needsVerificationCount = count(Location::getNeedsVerificationList());
        $recentLogs = Auth::isAdmin() ? ActivityLog::list([], 8) : [];
        $activeDriver = Database::getDriver();

        require_once dirname(__DIR__) . '/Views/dashboard/index.php';
    }

    // --- Featured Banners Management (Admin & Moderator) ---

    public function banners(): void
    {
        $this->ensureStaff();
        $banners = FeaturedBanner::all();
        $publishedLocations = Location::allPublished();
        $categories = Category::all();
        require_once dirname(__DIR__) . '/Views/dashboard/banners.php';
    }

    public function storeBanner(): void
    {
        $this->ensureStaff();

        $locationId = (int)($_POST['location_id'] ?? 0);
        $badgeText = trim($_POST['badge_text'] ?? 'Tempat Pilihan');
        $headline = trim($_POST['headline'] ?? '');
        $subheadline = trim($_POST['subheadline'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if ($locationId <= 0) {
            Auth::setFlash('danger', 'Silakan pilih tempat yang ingin dipromosikan.');
            header('Location: /dashboard/banners');
            exit;
        }

        $customImagePath = null;
        if (isset($_FILES['banner_image']) && ($_FILES['banner_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$saved, $err] = $this->uploadStaticImage($_FILES['banner_image'], 'banners', 'banner_');
            if ($err !== null) {
                Auth::setFlash('danger', 'Gagal mengunggah gambar banner: ' . $err);
                header('Location: /dashboard/banners');
                exit;
            }
            $customImagePath = $saved;
        }

        $bannerId = FeaturedBanner::create([
            'location_id' => $locationId,
            'badge_text' => $badgeText,
            'headline' => $headline,
            'subheadline' => $subheadline,
            'custom_image_path' => $customImagePath,
            'sort_order' => $sortOrder,
            'is_active' => 1,
        ]);

        ActivityLog::record('BANNER_CREATE', 'banner', $bannerId, "Menambahkan banner promosi untuk lokasi #{$locationId}");
        Auth::setFlash('success', 'Banner tempat pilihan berhasil ditambahkan ke Homepage!');
        header('Location: /dashboard/banners');
        exit;
    }

    public function toggleBanner(int $id): void
    {
        $this->ensureStaff();
        FeaturedBanner::toggleActive($id);
        ActivityLog::record('BANNER_TOGGLE', 'banner', $id, "Mengubah status aktif banner #{$id}");
        Auth::setFlash('success', 'Status banner berhasil diperbarui.');
        header('Location: /dashboard/banners');
        exit;
    }

    public function deleteBanner(int $id): void
    {
        $this->ensureStaff();
        FeaturedBanner::delete($id);
        ActivityLog::record('BANNER_DELETE', 'banner', $id, "Menghapus banner #{$id}");
        Auth::setFlash('success', 'Banner berhasil dihapus.');
        header('Location: /dashboard/banners');
        exit;
    }

    // --- System Settings: Logo, Identity, Email SMTP (Admin Only) ---

    public function settings(): void
    {
        $this->ensureAdmin();
        $settings = SiteSetting::all();

        $uploadChecks = [
            'public/uploads'         => is_writable(dirname(__DIR__, 2) . '/public/uploads'),
            'public/uploads/videos'  => is_dir(dirname(__DIR__, 2) . '/public/uploads/videos') ? is_writable(dirname(__DIR__, 2) . '/public/uploads/videos') : is_writable(dirname(__DIR__, 2) . '/public/uploads'),
            'public/uploads/avatars' => is_dir(dirname(__DIR__, 2) . '/public/uploads/avatars') ? is_writable(dirname(__DIR__, 2) . '/public/uploads/avatars') : is_writable(dirname(__DIR__, 2) . '/public/uploads'),
            'public/uploads/banners' => is_dir(dirname(__DIR__, 2) . '/public/uploads/banners') ? is_writable(dirname(__DIR__, 2) . '/public/uploads/banners') : is_writable(dirname(__DIR__, 2) . '/public/uploads'),
            'public/uploads/site'    => is_dir(dirname(__DIR__, 2) . '/public/uploads/site') ? is_writable(dirname(__DIR__, 2) . '/public/uploads/site') : is_writable(dirname(__DIR__, 2) . '/public/uploads'),
        ];

        require_once dirname(__DIR__) . '/Views/dashboard/settings.php';
    }

    public function saveSettings(): void
    {
        $this->ensureAdmin();

        $pairs = [
            'site_name'         => trim($_POST['site_name'] ?? 'Jalan Yuk!'),
            'site_tagline'      => trim($_POST['site_tagline'] ?? 'Simpan, Kurasi, dan Jelajahi Tempat Menarik di Sekitar Anda.'),
            'mail_host'         => trim($_POST['mail_host'] ?? ''),
            'mail_port'         => trim($_POST['mail_port'] ?? '587'),
            'mail_encryption'   => trim($_POST['mail_encryption'] ?? 'tls'),
            'mail_username'     => trim($_POST['mail_username'] ?? ''),
            'mail_from_address' => trim($_POST['mail_from_address'] ?? ''),
            'mail_from_name'    => trim($_POST['mail_from_name'] ?? 'Jalan Yuk!'),
            'ai_api_url'        => trim($_POST['ai_api_url'] ?? ''),
            'ai_model'          => trim($_POST['ai_model'] ?? ''),
        ];

        // Only update mail_password if a new value was entered
        if (isset($_POST['mail_password']) && trim((string)$_POST['mail_password']) !== '') {
            $pairs['mail_password'] = trim((string)$_POST['mail_password']);
        }

        // Only update ai_api_key if a new value was entered
        if (isset($_POST['ai_api_key']) && trim((string)$_POST['ai_api_key']) !== '') {
            $pairs['ai_api_key'] = trim((string)$_POST['ai_api_key']);
        }

        // Remove custom logo if checked
        if (!empty($_POST['remove_logo'])) {
            $oldLogo = SiteSetting::get('site_logo');
            if ($oldLogo) {
                $oldPath = dirname(__DIR__, 2) . '/public/uploads/site/' . $oldLogo;
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $pairs['site_logo'] = '';
        }

        // Upload new custom logo if provided
        if (isset($_FILES['site_logo_file']) && ($_FILES['site_logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$savedLogo, $err] = $this->uploadStaticImage($_FILES['site_logo_file'], 'site', 'logo_');
            if ($err !== null) {
                Auth::setFlash('danger', 'Gagal mengunggah logo: ' . $err);
                header('Location: /dashboard/settings');
                exit;
            }
            $oldLogo = SiteSetting::get('site_logo');
            if ($oldLogo) {
                $oldPath = dirname(__DIR__, 2) . '/public/uploads/site/' . $oldLogo;
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $pairs['site_logo'] = $savedLogo;
        }

        SiteSetting::setMany($pairs);
        ActivityLog::record('SETTINGS_UPDATE', 'settings', null, 'Admin memperbarui pengaturan situs (Logo/Identitas/Email SMTP)');
        Auth::setFlash('success', 'Pengaturan sistem berhasil disimpan!');
        header('Location: /dashboard/settings');
        exit;
    }

    public function testEmail(): void
    {
        $this->ensureAdmin();

        $testTo = trim($_POST['test_email_to'] ?? '');
        if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            Auth::setFlash('danger', 'Masukkan alamat email tujuan pengujian yang valid.');
            header('Location: /dashboard/settings');
            exit;
        }

        $res = Mailer::send(
            $testTo,
            'Tes Konfigurasi Email - Jalan Yuk!',
            '<div style="font-family:system-ui,sans-serif;padding:20px;"><h2 style="color:#2563eb;">Tes Email Berhasil!</h2><p>Konfigurasi pengiriman email / SMTP pada aplikasi <strong>Jalan Yuk!</strong> telah berjalan dengan baik.</p><p style="font-size:12px;color:#64748b;">Dikirim pada: ' . date('d M Y H:i:s') . '</p></div>'
        );

        ActivityLog::record('SETTINGS_TEST_EMAIL', 'settings', null, 'Tes kirim email ke ' . $testTo . ' (' . ($res['sent'] ? 'Berhasil' : 'Gagal') . ')');

        if ($res['sent']) {
            Auth::setFlash('success', "Email pengujian berhasil dikirim ke {$testTo}!");
        } else {
            Auth::setFlash('danger', 'Gagal mengirim email tes: ' . ($res['error'] ?? 'Periksa pengaturan SMTP Anda.'));
        }

        header('Location: /dashboard/settings');
        exit;
    }

    // --- Admin Landing Pages & Cookie Notice Settings ---

    public function pages(): void
    {
        $this->ensureAdmin();
        $settings = SiteSetting::all();
        $faqs = PageController::parseFaqs($settings['faq_items'] ?? null);
        require_once dirname(__DIR__) . '/Views/dashboard/pages.php';
    }

    public function savePages(): void
    {
        $this->ensureAdmin();

        $faqQuestions = $_POST['faq_q'] ?? [];
        $faqAnswers = $_POST['faq_a'] ?? [];
        $faqList = [];
        if (is_array($faqQuestions) && is_array($faqAnswers)) {
            $count = count($faqQuestions);
            for ($i = 0; $i < $count; $i++) {
                $q = trim((string)($faqQuestions[$i] ?? ''));
                $a = trim((string)($faqAnswers[$i] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqList[] = ['q' => $q, 'a' => $a];
                }
            }
        }

        SiteSetting::setMany([
            'about_title'          => trim($_POST['about_title'] ?? 'Tentang Jalan Yuk!'),
            'about_body'           => trim($_POST['about_body'] ?? ''),
            'about_manager'        => trim($_POST['about_manager'] ?? ''),
            'contact_email'        => trim($_POST['contact_email'] ?? 'kontak@kelautan.id'),
            'contact_manager'      => trim($_POST['contact_manager'] ?? 'Tim Pengelola Jalan Yuk!'),
            'contact_address'      => trim($_POST['contact_address'] ?? ''),
            'contact_phone'        => trim($_POST['contact_phone'] ?? ''),
            'contact_intro'        => trim($_POST['contact_intro'] ?? ''),
            'faq_title'            => trim($_POST['faq_title'] ?? 'Pusat Bantuan & FAQ'),
            'faq_intro'            => trim($_POST['faq_intro'] ?? ''),
            'faq_items'            => !empty($faqList) ? json_encode($faqList, JSON_UNESCAPED_UNICODE) : '',
            'cookie_notice_enabled'=> !empty($_POST['cookie_notice_enabled']) ? '1' : '0',
            'cookie_notice_text'   => trim($_POST['cookie_notice_text'] ?? ''),
        ]);

        ActivityLog::record('PAGES_UPDATE', 'settings', null, 'Admin memperbarui konten Halaman Landing (About, Contact, FAQ & Cookie Notice)');
        Auth::setFlash('success', 'Pengaturan Halaman Landing & Pemberitahuan Cookie berhasil disimpan!');
        header('Location: /dashboard/pages');
        exit;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function uploadStaticImage(array $file, string $subFolder, string $prefix): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [null, 'File gagal diunggah (kode: ' . ($file['error'] ?? -1) . ').'];
        }
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return [null, 'File unggahan tidak valid.'];
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            'image/svg+xml' => 'svg',
        ];

        $mime = null;
        if (class_exists('\finfo')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = strtolower((string)$finfo->file($file['tmp_name']));
        }
        if (!$mime) {
            $info = @getimagesize($file['tmp_name']);
            $mime = $info && !empty($info['mime']) ? strtolower($info['mime']) : null;
        }

        if (!$mime || !isset($mimeMap[$mime])) {
            return [null, 'Format gambar tidak didukung. Gunakan PNG, JPG, WebP, atau SVG.'];
        }

        $targetDir = dirname(__DIR__, 2) . '/public/uploads/' . $subFolder;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
            return [null, "Folder public/uploads/{$subFolder} tidak dapat dibuat."];
        }
        if (!is_writable($targetDir)) {
            @chmod($targetDir, 0775);
            if (!is_writable($targetDir)) {
                return [null, "Folder public/uploads/{$subFolder} belum memiliki izin tulis."];
            }
        }

        $filename = $prefix . uniqid() . '.' . $mimeMap[$mime];
        if (!@move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
            return [null, 'Gagal memindahkan file ke server.'];
        }
        @chmod($targetDir . '/' . $filename, 0664);

        return [$filename, null];
    }
}
