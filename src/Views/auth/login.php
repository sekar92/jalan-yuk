<?php
$pageTitle = 'Masuk - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="flex-1 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/80 p-8 sm:p-10 shadow-lg">
        <header class="text-center mb-8">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-blue-50 text-blue-600 mb-2">Selamat Datang</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Masuk ke Jalan Yuk!</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola daftar lokasi, wishlist liburan, dan tips kuliner favorit Anda.</p>
        </header>

        <form action="/login" method="POST" class="space-y-4">
            <?php if (!empty($redirectUrl)): ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectUrl) ?>">
            <?php endif; ?>
            <div>
                <label for="username_or_email" class="form-label required">Username atau Email</label>
                <input type="text" name="username_or_email" id="username_or_email" class="form-control" placeholder="Masukkan username atau email" autocomplete="username" autocorrect="off" autocapitalize="none" required autofocus>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="form-label required !mb-0">Password</label>
                    <a href="/forgot-password" class="text-xs font-semibold text-blue-600 hover:underline">Lupa password?</a>
                </div>
                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
            </div>

            <div class="flex items-center justify-between pt-1">
                <label for="remember" class="inline-flex items-center gap-2 text-xs sm:text-sm text-slate-600 cursor-pointer select-none">
                    <input type="checkbox" name="remember" id="remember" value="1" class="w-4 h-4 rounded border-slate-300 text-blue-600 accent-blue-600 cursor-pointer">
                    <span>Ingat saya selama 30 hari</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg mt-2 shadow-md">Masuk</button>

            <div class="text-center text-xs text-slate-500 pt-2">
                Belum punya akun? <a href="/register" class="text-blue-600 font-semibold hover:underline">Daftar sekarang</a>
            </div>
        </form>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
