<?php

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Mailer;
use App\Models\ActivityLog;
use App\Models\User;

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: /');
            exit;
        }
        if (!empty($_GET['redirect'])) {
            Auth::setIntendedUrl((string)$_GET['redirect']);
        }
        $redirectUrl = Auth::sanitizeInternalUrl($_GET['redirect'] ?? ($_SESSION['intended_url'] ?? null));
        require_once dirname(__DIR__) . '/Views/auth/login.php';
    }

    public function login(): void
    {
        $usernameOrEmail = trim($_POST['username_or_email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);
        $postRedirect = Auth::sanitizeInternalUrl($_POST['redirect'] ?? null);

        if (empty($usernameOrEmail) || empty($password)) {
            Auth::setFlash('danger', 'Username/Email dan Password wajib diisi.');
            $qs = $postRedirect ? '?redirect=' . urlencode($postRedirect) : '';
            header('Location: /login' . $qs);
            exit;
        }

        try {
            if (Auth::login($usernameOrEmail, $password, $remember)) {
                $u = Auth::user();
                $suffix = $remember ? ' (Ingat Saya aktif)' : '';
                ActivityLog::record('LOGIN', 'auth', (int)$u['id'], 'Berhasil masuk ke sistem' . $suffix, (int)$u['id'], $u['username']);
                Auth::setFlash('success', 'Selamat datang kembali, ' . htmlspecialchars($u['username']) . '!');
                $target = $postRedirect ?? Auth::pullIntendedUrl('/');
                header('Location: ' . $target);
                exit;
            }

            ActivityLog::record('LOGIN_FAILED', 'auth', null, 'Percobaan login gagal untuk: ' . $usernameOrEmail, null, $usernameOrEmail);
            Auth::setFlash('danger', 'Username/Email atau Password tidak valid.');
            $qs = $postRedirect ? '?redirect=' . urlencode($postRedirect) : '';
            header('Location: /login' . $qs);
            exit;
        } catch (\Throwable $e) {
            error_log("[Login Error] " . $e->getMessage());
            Auth::setFlash('danger', 'Terjadi kesalahan sistem saat proses masuk: ' . htmlspecialchars($e->getMessage()));
            header('Location: /login');
            exit;
        }
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            header('Location: /');
            exit;
        }
        require_once dirname(__DIR__) . '/Views/auth/register.php';
    }

    public function register(): void
    {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            Auth::setFlash('danger', 'Semua kolom registrasi wajib diisi.');
            header('Location: /register');
            exit;
        }

        if (strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            Auth::setFlash('danger', 'Username harus 3 - 50 karakter (hanya huruf, angka, titik, strip, atau underscore).');
            header('Location: /register');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Auth::setFlash('danger', 'Format email tidak valid.');
            header('Location: /register');
            exit;
        }

        if ($password !== $passwordConfirm) {
            Auth::setFlash('danger', 'Konfirmasi password tidak cocok.');
            header('Location: /register');
            exit;
        }

        if (strlen($password) < 6) {
            Auth::setFlash('danger', 'Password minimal 6 karakter.');
            header('Location: /register');
            exit;
        }

        try {
            $newId = User::create([
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'role' => 'Contributor',
            ]);

            Auth::login($username, $password, true);
            ActivityLog::record('REGISTER', 'user', $newId, 'Mendaftar akun baru sebagai Contributor', $newId, $username);
            Auth::setFlash('success', 'Akun berhasil dibuat! Selamat bergabung di Jalan Yuk!');
            $target = Auth::pullIntendedUrl('/');
            header('Location: ' . $target);
            exit;
        } catch (\PDOException $e) {
            Auth::setFlash('danger', 'Gagal mendaftar. Username atau email mungkin sudah terdaftar.');
            header('Location: /register');
            exit;
        }
    }

    public function logout(): void
    {
        if (Auth::check()) {
            $u = Auth::user();
            ActivityLog::record('LOGOUT', 'auth', (int)$u['id'], 'Keluar dari sistem', (int)$u['id'], $u['username']);
        }
        Auth::logout();
        Auth::setFlash('success', 'Anda telah keluar dari sistem.');
        header('Location: /login');
        exit;
    }

    // --- Forgot & Reset Password ---

    public function showForgotPassword(): void
    {
        if (Auth::check()) {
            header('Location: /');
            exit;
        }
        require_once dirname(__DIR__) . '/Views/auth/forgot_password.php';
    }

    public function sendResetLink(): void
    {
        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Auth::setFlash('danger', 'Masukkan alamat email yang valid.');
            header('Location: /forgot-password');
            exit;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            // Invalidate previous unused tokens for this email
            $del = $pdo->prepare("DELETE FROM password_resets WHERE email = :email");
            $del->execute([':email' => $user['email']]);

            $ins = $pdo->prepare("
                INSERT INTO password_resets (email, token_hash, expires_at)
                VALUES (:email, :token_hash, :expires_at)
            ");
            $ins->execute([
                ':email' => $user['email'],
                ':token_hash' => $tokenHash,
                ':expires_at' => $expiresAt,
            ]);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
            $baseUrl = rtrim($_ENV['APP_URL'] ?? "{$scheme}://{$host}", '/');
            $resetUrl = "{$baseUrl}/reset-password?token=" . urlencode($rawToken) . '&email=' . urlencode($user['email']);

            $htmlBody = '
                <div style="font-family: system-ui, sans-serif; max-width: 520px; margin: 0 auto; padding: 24px; color: #1e293b;">
                    <h2 style="color: #2563eb; margin-bottom: 12px;">Reset Password Jalan Yuk!</h2>
                    <p>Halo <strong>' . htmlspecialchars($user['username']) . '</strong>,</p>
                    <p>Kami menerima permintaan untuk mengatur ulang password akun Jalan Yuk! Anda. Klik tombol di bawah ini untuk membuat password baru:</p>
                    <p style="margin: 24px 0;">
                        <a href="' . htmlspecialchars($resetUrl) . '" style="background: #2563eb; color: #ffffff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 700; display: inline-block;">
                            Atur Ulang Password
                        </a>
                    </p>
                    <p style="font-size: 13px; color: #64748b;">Tautan ini berlaku selama 60 menit. Jika Anda tidak merasa meminta reset password, abaikan email ini.</p>
                    <p style="font-size: 12px; color: #94a3b8; word-break: break-all;">Atau salin tautan berikut: ' . htmlspecialchars($resetUrl) . '</p>
                </div>
            ';

            $mailResult = Mailer::send($user['email'], 'Reset Password Akun Jalan Yuk!', $htmlBody);
            ActivityLog::record('PASSWORD_RESET_REQUEST', 'auth', (int)$user['id'], 'Meminta link reset password via email', (int)$user['id'], $user['username']);

            if (!$mailResult['sent']) {
                error_log('[Password Reset Mail Error] ' . ($mailResult['error'] ?? 'Unknown error') . ' | Reset URL: ' . $resetUrl);
                if (filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    Auth::setFlash('warning', 'Mode Debug (SMTP belum aktif): Gunakan link reset berikut: ' . $resetUrl);
                    header('Location: /forgot-password');
                    exit;
                }
            }
        }

        Auth::setFlash('success', 'Jika email terdaftar di sistem, tautan untuk mengatur ulang password telah dikirim ke kotak masuk (atau folder spam) Anda.');
        header('Location: /forgot-password');
        exit;
    }

    public function showResetPassword(): void
    {
        $token = trim($_GET['token'] ?? '');
        $email = trim($_GET['email'] ?? '');

        if ($token === '' || $email === '') {
            Auth::setFlash('danger', 'Tautan reset password tidak valid atau tidak lengkap.');
            header('Location: /forgot-password');
            exit;
        }

        require_once dirname(__DIR__) . '/Views/auth/reset_password.php';
    }

    public function resetPassword(): void
    {
        $token = trim($_POST['token'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if ($token === '' || $email === '') {
            Auth::setFlash('danger', 'Token reset password tidak valid.');
            header('Location: /forgot-password');
            exit;
        }

        if (strlen($password) < 6) {
            Auth::setFlash('danger', 'Password baru minimal 6 karakter.');
            header('Location: /reset-password?token=' . urlencode($token) . '&email=' . urlencode($email));
            exit;
        }

        if ($password !== $passwordConfirm) {
            Auth::setFlash('danger', 'Konfirmasi password baru tidak cocok.');
            header('Location: /reset-password?token=' . urlencode($token) . '&email=' . urlencode($email));
            exit;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM password_resets
            WHERE email = :email AND token_hash = :token_hash AND used_at IS NULL
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([
            ':email' => $email,
            ':token_hash' => hash('sha256', $token),
        ]);
        $resetRow = $stmt->fetch();

        if (!$resetRow || strtotime($resetRow['expires_at']) < time()) {
            Auth::setFlash('danger', 'Tautan reset password sudah kedaluwarsa atau telah digunakan. Silakan ajukan permintaan baru.');
            header('Location: /forgot-password');
            exit;
        }

        $uStmt = $pdo->prepare("SELECT id, username FROM users WHERE email = :email LIMIT 1");
        $uStmt->execute([':email' => $email]);
        $user = $uStmt->fetch();

        if (!$user) {
            Auth::setFlash('danger', 'Akun pengguna tidak ditemukan.');
            header('Location: /forgot-password');
            exit;
        }

        $upd = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        $upd->execute([
            ':hash' => password_hash($password, PASSWORD_BCRYPT),
            ':id' => $user['id'],
        ]);

        $mark = $pdo->prepare("UPDATE password_resets SET used_at = :now WHERE id = :id");
        $mark->execute([':now' => date('Y-m-d H:i:s'), ':id' => $resetRow['id']]);

        // Revoke old remember tokens for security
        $delRem = $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = :uid");
        $delRem->execute([':uid' => $user['id']]);

        ActivityLog::record('PASSWORD_RESET_SUCCESS', 'auth', (int)$user['id'], 'Berhasil mengatur ulang password', (int)$user['id'], $user['username']);
        Auth::setFlash('success', 'Password berhasil diperbarui! Silakan masuk menggunakan password baru Anda.');
        header('Location: /login');
        exit;
    }
}
