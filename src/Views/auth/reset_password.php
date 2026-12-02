<?php
$pageTitle = 'Atur Ulang Password - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="flex-1 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/80 p-8 sm:p-10 shadow-lg">
        <header class="text-center mb-8">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-blue-50 text-blue-600 mb-2">Password Baru</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Atur Ulang Password</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Buat password baru untuk akun <strong><?= htmlspecialchars($email ?? '') ?></strong>.</p>
        </header>

        <form action="/reset-password" method="POST" class="space-y-4">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email ?? '') ?>">

            <div>
                <label for="password" class="form-label required">Password Baru</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Minimal 6 karakter" autocomplete="new-password" minlength="6" required autofocus>
            </div>

            <div>
                <label for="password_confirm" class="form-label required">Konfirmasi Password Baru</label>
                <input type="password" name="password_confirm" id="password_confirm" class="form-control" placeholder="Ulangi password baru" autocomplete="new-password" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg mt-2 shadow-md">Simpan Password Baru</button>
        </form>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
