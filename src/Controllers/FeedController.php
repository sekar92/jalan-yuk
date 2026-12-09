<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\Notification;

class FeedController
{
    public function index(): void
    {
        if (!Auth::check()) {
            Auth::redirectToLogin('/feeds', 'Silakan masuk terlebih dahulu untuk melihat Feeds notifikasi Anda.');
        }

        $userId = (int)Auth::id();
        $notifications = Notification::listForUser($userId, 60);
        $unreadCount = Notification::countUnread($userId);

        require_once dirname(__DIR__) . '/Views/feeds/index.php';
    }

    public function markAllRead(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        Notification::markAllRead((int)Auth::id());
        Auth::setFlash('success', 'Semua notifikasi di Feeds telah ditandai sudah dibaca.');
        header('Location: /feeds');
        exit;
    }

    public function markRead(int $id): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }

        Notification::markRead($id, (int)Auth::id());
        $redirect = trim((string)($_POST['redirect'] ?? '/feeds'));
        if (!Auth::sanitizeInternalUrl($redirect)) {
            $redirect = '/feeds';
        }
        header('Location: ' . $redirect);
        exit;
    }
}
