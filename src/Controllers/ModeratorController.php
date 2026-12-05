<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\LocationMedia;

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
        $allLocationsList = Location::allForModeration();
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

    public function bulkAction(): void
    {
        $this->ensureModerator();

        $action = trim($_POST['bulk_action'] ?? '');
        $ids = array_values(array_unique(array_filter(array_map('intval', $_POST['ids'] ?? []), static fn($id) => $id > 0)));
        $redirectPage = max(1, (int)($_POST['page'] ?? 1));
        $redirectUrl = '/moderator/queue' . ($redirectPage > 1 ? '?page=' . $redirectPage : '');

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
