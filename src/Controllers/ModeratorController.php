<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Location;
use App\Models\LocationMedia;
use App\Models\MediaReport;

class ModeratorController
{
    private function ensureModerator(): void
    {
        if (!Auth::check() || (!Auth::isModerator() && !Auth::isAdmin())) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/Views/errors/403.php';
            exit;
        }
    }

    public function queue(): void
    {
        $this->ensureModerator();
        $pendingLocations = Location::getPendingList();
        $needsVerificationLocations = Location::getNeedsVerificationList();
        $mediaReports = MediaReport::listPending();
        $allLocationsList = Location::allForModeration();

        $statusFilter = trim($_GET['status'] ?? '');
        if (!in_array($statusFilter, ['Pending', 'Published', 'Rejected'], true)) {
            $statusFilter = '';
        }
        $opFilter = trim($_GET['op_status'] ?? '');
        if (!array_key_exists($opFilter, Location::OPERATIONAL_STATUSES)) {
            $opFilter = '';
        }
        $categoryFilter = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : 0;

        if ($statusFilter !== '' || $opFilter !== '' || $categoryFilter > 0) {
            $allLocationsList = array_values(array_filter($allLocationsList, static function (array $loc) use ($statusFilter, $opFilter, $categoryFilter): bool {
                if ($statusFilter !== '' && ($loc['approval_status'] ?? '') !== $statusFilter) {
                    return false;
                }
                if ($opFilter !== '' && ($loc['operational_status'] ?? 'active') !== $opFilter) {
                    return false;
                }
                if ($categoryFilter > 0 && (int)($loc['category_id'] ?? 0) !== $categoryFilter) {
                    return false;
                }
                return true;
            }));
        }

        $categories = Category::all();
        $perPage = 10;
        $totalItems = count($allLocationsList);
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
        $offset = ($currentPage - 1) * $perPage;
        $allLocations = array_slice($allLocationsList, $offset, $perPage);
        require_once dirname(__DIR__) . '/Views/moderator/queue.php';
    }

    public function approve(int $id): void
    {
        $this->ensureModerator();
        $loc = Location::findWithDetails($id);
        Location::updateApprovalStatus($id, 'Published');
        ActivityLog::record('LOCATION_APPROVE', 'location', $id, 'Menyetujui (ACC) lokasi: ' . ($loc['title'] ?? '#' . $id));
        Auth::setFlash('success', 'Lokasi berhasil disetujui dan dipublikasikan.');
        header('Location: /moderator/queue');
        exit;
    }

    public function reject(int $id): void
    {
        $this->ensureModerator();
        $loc = Location::findWithDetails($id);
        Location::updateApprovalStatus($id, 'Rejected');
        ActivityLog::record('LOCATION_REJECT', 'location', $id, 'Menolak lokasi: ' . ($loc['title'] ?? '#' . $id));
        Auth::setFlash('warning', 'Lokasi ditandai sebagai Ditolak (Rejected).');
        header('Location: /moderator/queue');
        exit;
    }

    public function updateStatus(int $id): void
    {
        $this->ensureModerator();

        $status = trim($_POST['approval_status'] ?? '');
        $query = [];
        if (!empty($_POST['filter_status'])) $query['status'] = trim($_POST['filter_status']);
        if (!empty($_POST['filter_category']) && (int)$_POST['filter_category'] > 0) $query['category'] = (int)$_POST['filter_category'];
        if (!empty($_POST['page']) && (int)$_POST['page'] > 1) $query['page'] = (int)$_POST['page'];
        $redirectUrl = '/moderator/queue' . (!empty($query) ? '?' . http_build_query($query) : '');

        if (!in_array($status, ['Pending', 'Published', 'Rejected'], true)) {
            Auth::setFlash('danger', 'Status kurasi tidak valid.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $loc = Location::findWithDetails($id);
        if (!$loc) {
            Auth::setFlash('danger', 'Lokasi tidak ditemukan.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        Location::updateApprovalStatus($id, $status);
        ActivityLog::record('LOCATION_STATUS_CHANGE', 'location', $id, "Mengubah status kurasi '{$loc['title']}' menjadi {$status}");

        $flashType = $status === 'Published' ? 'success' : ($status === 'Rejected' ? 'warning' : 'info');
        Auth::setFlash($flashType, "Status lokasi \"{$loc['title']}\" berhasil diubah menjadi {$status}.");
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function updateOperationalStatus(int $id): void
    {
        $this->ensureModerator();

        $opStatus = trim($_POST['operational_status'] ?? '');
        $query = [];
        if (!empty($_POST['filter_status'])) $query['status'] = trim($_POST['filter_status']);
        if (!empty($_POST['filter_op_status'])) $query['op_status'] = trim($_POST['filter_op_status']);
        if (!empty($_POST['filter_category']) && (int)$_POST['filter_category'] > 0) $query['category'] = (int)$_POST['filter_category'];
        if (!empty($_POST['page']) && (int)$_POST['page'] > 1) $query['page'] = (int)$_POST['page'];
        $redirectUrl = '/moderator/queue' . (!empty($query) ? '?' . http_build_query($query) : '');

        if (!array_key_exists($opStatus, Location::OPERATIONAL_STATUSES)) {
            Auth::setFlash('danger', 'Status operasional tidak valid.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $loc = Location::findWithDetails($id);
        if (!$loc) {
            Auth::setFlash('danger', 'Lokasi tidak ditemukan.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        Location::updateOperationalStatus($id, $opStatus);
        $label = Location::OPERATIONAL_STATUSES[$opStatus] ?? $opStatus;
        ActivityLog::record('LOCATION_OPERATIONAL_STATUS', 'location', $id, "Memverifikasi status operasional '{$loc['title']}' menjadi {$label}");

        $flashType = $opStatus === 'active' ? 'success' : ($opStatus === 'permanently_closed' ? 'danger' : 'warning');
        Auth::setFlash($flashType, "Status operasional \"{$loc['title']}\" diperbarui menjadi: {$label}.");
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function resolveMediaReport(int $reportId): void
    {
        $this->ensureModerator();

        $report = MediaReport::find($reportId);
        if (!$report) {
            Auth::setFlash('danger', 'Laporan foto tidak ditemukan.');
            header('Location: /moderator/queue#laporan-foto');
            exit;
        }

        $action = trim((string)($_POST['report_action'] ?? 'dismiss'));
        if ($action === 'delete_media') {
            $mediaId = (int)$report['media_id'];
            MediaReport::updateStatus($reportId, 'resolved');
            LocationMedia::delete($mediaId);
            ActivityLog::record('MEDIA_REPORT_DELETE', 'location', (int)$report['location_id'], "Menghapus foto #{$mediaId} berdasarkan laporan hak cipta/konten");
            Auth::setFlash('success', 'Foto bermasalah telah dihapus dan laporan ditandai selesai.');
        } else {
            MediaReport::updateStatus($reportId, 'dismissed');
            ActivityLog::record('MEDIA_REPORT_DISMISS', 'location', (int)$report['location_id'], "Mengabaikan laporan foto #{$report['media_id']}");
            Auth::setFlash('info', 'Laporan foto diabaikan.');
        }

        header('Location: /moderator/queue#laporan-foto');
        exit;
    }

    public function bulkAction(): void
    {
        $this->ensureModerator();

        $action = trim($_POST['bulk_action'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('intval', $_POST['ids'] ?? []), static fn($id) => $id > 0)));
        $query = [];
        if (!empty($_POST['filter_status'])) $query['status'] = trim($_POST['filter_status']);
        if (!empty($_POST['filter_category']) && (int)$_POST['filter_category'] > 0) $query['category'] = (int)$_POST['filter_category'];
        if (!empty($_POST['page']) && (int)$_POST['page'] > 1) $query['page'] = (int)$_POST['page'];
        $redirectUrl = '/moderator/queue' . (!empty($query) ? '?' . http_build_query($query) : '');

        if (empty($ids) || empty($action)) {
            Auth::setFlash('warning', 'Pilih minimal satu lokasi dan aksi massal.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $affected = 0;
        if ($action === 'approve') {
            foreach ($ids as $id) {
                if (Location::updateApprovalStatus($id, 'Published')) {
                    $affected++;
                }
            }
            if ($affected > 0) {
                ActivityLog::record('LOCATION_BULK_APPROVE', 'location', null, "Menyetujui (ACC) {$affected} lokasi secara massal");
            }
            Auth::setFlash('success', "{$affected} lokasi berhasil disetujui dan dipublikasikan.");
        } elseif ($action === 'pending') {
            foreach ($ids as $id) {
                if (Location::updateApprovalStatus($id, 'Pending')) {
                    $affected++;
                }
            }
            if ($affected > 0) {
                ActivityLog::record('LOCATION_BULK_PENDING', 'location', null, "Mengembalikan {$affected} lokasi ke antrean Pending secara massal");
            }
            Auth::setFlash('info', "{$affected} lokasi berhasil dikembalikan ke status Pending (Menunggu Kurasi).");
        } elseif ($action === 'reject') {
            foreach ($ids as $id) {
                if (Location::updateApprovalStatus($id, 'Rejected')) {
                    $affected++;
                }
            }
            if ($affected > 0) {
                ActivityLog::record('LOCATION_BULK_REJECT', 'location', null, "Menolak {$affected} lokasi secara massal");
            }
            Auth::setFlash('warning', "{$affected} lokasi ditandai sebagai Ditolak (Rejected).");
        } elseif ($action === 'delete') {
            foreach ($ids as $id) {
                LocationMedia::deleteByLocation($id);
                if (Location::delete($id)) {
                    $affected++;
                }
            }
            if ($affected > 0) {
                ActivityLog::record('LOCATION_BULK_DELETE', 'location', null, "Menghapus {$affected} lokasi secara massal");
            }
            Auth::setFlash('success', "{$affected} lokasi berhasil dihapus permanen.");
        } else {
            Auth::setFlash('danger', 'Aksi massal tidak dikenali.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }
}
