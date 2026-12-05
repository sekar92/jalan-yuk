<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;

class AdminController
{
    private function ensureAdmin(): void
    {
        if (!Auth::check() || !Auth::isAdmin()) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }
    }

    // --- User Management ---

    public function users(): void
    {
        $this->ensureAdmin();
        $allUsers = User::all();
        $roleFilter = trim($_GET['role'] ?? '');
        if (!in_array($roleFilter, ['Admin', 'Moderator', 'Contributor'], true)) {
            $roleFilter = '';
        }
        if ($roleFilter !== '') {
            $allUsers = array_values(array_filter($allUsers, static fn(array $u): bool => ($u['role'] ?? '') === $roleFilter));
        }

        $perPage = 10;
        $totalItems = count($allUsers);
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
        $offset = ($currentPage - 1) * $perPage;
        $users = array_slice($allUsers, $offset, $perPage);
        require_once dirname(__DIR__) . '/Views/admin/users.php';
    }

    public function createUser(): void
    {
        $this->ensureAdmin();

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'Contributor';

        if (empty($username) || empty($email) || empty($password)) {
            Auth::setFlash('danger', 'Semua bidang wajib diisi.');
            header('Location: /admin/users');
            exit;
        }

        try {
            $newUid = User::create([
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'role' => in_array($role, ['Admin', 'Moderator', 'Contributor']) ? $role : 'Contributor',
            ]);
            ActivityLog::record('ADMIN_USER_CREATE', 'user', $newUid, "Admin membuat akun {$username} ({$role})");
            Auth::setFlash('success', "Pengguna {$username} berhasil dibuat.");
        } catch (\PDOException $e) {
            Auth::setFlash('danger', 'Gagal membuat pengguna. Username atau Email mungkin sudah digunakan.');
        }

        header('Location: /admin/users');
        exit;
    }

    public function updateUser(int $id): void
    {
        $this->ensureAdmin();

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'Contributor';
        $password = $_POST['password'] ?? '';

        $data = [
            'username' => $username,
            'email' => $email,
            'role' => in_array($role, ['Admin', 'Moderator', 'Contributor']) ? $role : 'Contributor',
        ];

        if (!empty($password)) {
            $data['password'] = $password;
        }

        User::update($id, $data);
        ActivityLog::record('ADMIN_USER_UPDATE', 'user', $id, "Admin memperbarui akun {$username} ({$data['role']})");
        Auth::setFlash('success', 'Data pengguna berhasil diperbarui.');
        header('Location: /admin/users');
        exit;
    }

    public function deleteUser(int $id): void
    {
        $this->ensureAdmin();

        if ($id === Auth::id()) {
            Auth::setFlash('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
            header('Location: /admin/users');
            exit;
        }

        User::delete($id);
        ActivityLog::record('ADMIN_USER_DELETE', 'user', $id, "Admin menghapus akun pengguna #{$id}");
        Auth::setFlash('success', 'Pengguna berhasil dihapus.');
        header('Location: /admin/users');
        exit;
    }

    public function bulkUsers(): void
    {
        $this->ensureAdmin();

        $action = trim($_POST['bulk_action'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('intval', $_POST['ids'] ?? []), static fn($id) => $id > 0)));
        $query = [];
        if (!empty($_POST['filter_role'])) $query['role'] = trim($_POST['filter_role']);
        if (!empty($_POST['page']) && (int)$_POST['page'] > 1) $query['page'] = (int)$_POST['page'];
        $redirectUrl = '/admin/users' . (!empty($query) ? '?' . http_build_query($query) : '');

        if (empty($ids) || empty($action)) {
            Auth::setFlash('warning', 'Pilih minimal satu pengguna dan aksi massal.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $selfId = Auth::id();
        $affected = 0;
        $skippedSelf = false;

        if ($action === 'delete') {
            foreach ($ids as $id) {
                if ($id === $selfId) {
                    $skippedSelf = true;
                    continue;
                }
                if (User::delete($id)) {
                    $affected++;
                }
            }
            if ($affected > 0) {
                ActivityLog::record('ADMIN_USER_BULK_DELETE', 'user', null, "Admin menghapus {$affected} akun pengguna secara massal");
            }
            $msg = "{$affected} pengguna berhasil dihapus.";
            if ($skippedSelf) {
                $msg .= ' Akun Anda sendiri dilewati demi keamanan.';
            }
            Auth::setFlash($affected > 0 ? 'success' : 'warning', $msg);
        } elseif (str_starts_with($action, 'role_')) {
            $newRole = substr($action, 5);
            if (!in_array($newRole, ['Admin', 'Moderator', 'Contributor'], true)) {
                Auth::setFlash('danger', 'Role tidak valid.');
                header('Location: ' . $redirectUrl);
                exit;
            }
            foreach ($ids as $id) {
                if ($id === $selfId) {
                    $skippedSelf = true;
                    continue;
                }
                if (User::update($id, ['role' => $newRole])) {
                    $affected++;
                }
            }
            if ($affected > 0) {
                ActivityLog::record('ADMIN_USER_BULK_ROLE', 'user', null, "Admin mengubah role {$affected} pengguna menjadi {$newRole}");
            }
            $msg = "Role {$affected} pengguna berhasil diubah menjadi {$newRole}.";
            if ($skippedSelf) {
                $msg .= ' Akun Anda sendiri dilewati.';
            }
            Auth::setFlash($affected > 0 ? 'success' : 'warning', $msg);
        } else {
            Auth::setFlash('danger', 'Aksi massal tidak dikenali.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    // --- Master Category Management ---

    public function categories(): void
    {
        $this->ensureAdmin();
        $allCategories = Category::all();
        $perPage = 10;
        $totalItems = count($allCategories);
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
        $offset = ($currentPage - 1) * $perPage;
        $categories = array_slice($allCategories, $offset, $perPage);
        require_once dirname(__DIR__) . '/Views/admin/categories.php';
    }

    public function createCategory(): void
    {
        $this->ensureAdmin();

        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($name)) {
            Auth::setFlash('danger', 'Nama kategori wajib diisi.');
            header('Location: /admin/categories');
            exit;
        }

        $catId = Category::create([
            'name' => $name,
            'slug' => !empty($slug) ? $slug : $name,
            'description' => $description,
        ]);

        ActivityLog::record('ADMIN_CATEGORY_CREATE', 'category', $catId, "Admin menambah kategori: {$name}");
        Auth::setFlash('success', "Kategori '{$name}' berhasil ditambahkan.");
        header('Location: /admin/categories');
        exit;
    }

    public function updateCategory(int $id): void
    {
        $this->ensureAdmin();

        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($name)) {
            Auth::setFlash('danger', 'Nama kategori wajib diisi.');
            header('Location: /admin/categories');
            exit;
        }

        Category::update($id, [
            'name' => $name,
            'slug' => !empty($slug) ? $slug : $name,
            'description' => $description,
        ]);

        ActivityLog::record('ADMIN_CATEGORY_UPDATE', 'category', $id, "Admin memperbarui kategori: {$name}");
        Auth::setFlash('success', 'Kategori berhasil diperbarui.');
        header('Location: /admin/categories');
        exit;
    }

    public function deleteCategory(int $id): void
    {
        $this->ensureAdmin();

        try {
            Category::delete($id);
            ActivityLog::record('ADMIN_CATEGORY_DELETE', 'category', $id, "Admin menghapus kategori #{$id}");
            Auth::setFlash('success', 'Kategori berhasil dihapus.');
        } catch (\PDOException $e) {
            Auth::setFlash('danger', 'Gagal menghapus kategori: Masih terdapat lokasi yang terdaftar pada kategori ini.');
        }

        header('Location: /admin/categories');
        exit;
    }

    public function bulkCategories(): void
    {
        $this->ensureAdmin();

        $action = trim($_POST['bulk_action'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('intval', $_POST['ids'] ?? []), static fn($id) => $id > 0)));
        $redirectPage = max(1, (int)($_POST['page'] ?? 1));
        $redirectUrl = '/admin/categories' . ($redirectPage > 1 ? '?page=' . $redirectPage : '');

        if (empty($ids) || $action !== 'delete') {
            Auth::setFlash('warning', 'Pilih minimal satu kategori untuk dihapus.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $deleted = 0;
        $failed = 0;
        foreach ($ids as $id) {
            try {
                if (Category::delete($id)) {
                    $deleted++;
                }
            } catch (\PDOException $e) {
                $failed++;
            }
        }

        if ($deleted > 0) {
            ActivityLog::record('ADMIN_CATEGORY_BULK_DELETE', 'category', null, "Admin menghapus {$deleted} kategori secara massal");
        }

        if ($deleted > 0 && $failed === 0) {
            Auth::setFlash('success', "{$deleted} kategori berhasil dihapus.");
        } elseif ($deleted > 0 && $failed > 0) {
            Auth::setFlash('warning', "{$deleted} kategori berhasil dihapus, namun {$failed} kategori dilewati karena masih memiliki lokasi terdaftar.");
        } else {
            Auth::setFlash('danger', 'Gagal menghapus kategori terpilih karena masih terdapat lokasi yang terdaftar.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    // --- System Activity Logs (Super Admin) ---

    public function logs(): void
    {
        $this->ensureAdmin();

        $actionFilter = trim($_GET['action'] ?? '');
        $search = trim($_GET['q'] ?? '');
        $filters = [
            'action' => $actionFilter,
            'search' => $search,
        ];

        $perPage = 10;
        $totalItems = ActivityLog::countAll($filters);
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
        $offset = ($currentPage - 1) * $perPage;

        $logs = ActivityLog::list($filters, $perPage, $offset);
        $actions = ActivityLog::distinctActions();

        require_once dirname(__DIR__) . '/Views/admin/logs.php';
    }

    public function bulkLogs(): void
    {
        $this->ensureAdmin();

        $action = trim($_POST['bulk_action'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('intval', $_POST['ids'] ?? []), static fn($id) => $id > 0)));

        $query = [];
        if (!empty($_POST['filter_action'])) $query['action'] = trim($_POST['filter_action']);
        if (!empty($_POST['filter_q'])) $query['q'] = trim($_POST['filter_q']);
        if (!empty($_POST['page']) && (int)$_POST['page'] > 1) $query['page'] = (int)$_POST['page'];
        $redirectUrl = '/admin/logs' . (!empty($query) ? '?' . http_build_query($query) : '');

        if (empty($ids) || $action !== 'delete') {
            Auth::setFlash('warning', 'Pilih minimal satu log aktivitas untuk dihapus.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $deleted = ActivityLog::deleteMany($ids);
        if ($deleted > 0) {
            ActivityLog::record('ADMIN_LOG_BULK_DELETE', 'activity_log', null, "Admin menghapus {$deleted} entri log aktivitas secara massal");
            Auth::setFlash('success', "{$deleted} entri log aktivitas berhasil dihapus.");
        } else {
            Auth::setFlash('warning', 'Tidak ada log yang dihapus.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }
}
