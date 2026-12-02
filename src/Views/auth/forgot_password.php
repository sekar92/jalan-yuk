<?php
$pageTitle = 'Lupa Password - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="flex-1 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/80 p-8 sm:p-10 shadow-lg">
        <header class="text-center mb-8">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-50 text-amber-700 mb-2">Pemulihan Akun</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Lupa Password?</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang password.</p>
        </header>

        <form action="/forgot-password" method="POST" class="space-y-4">
            <div>
                <label for="email" class="form-label required">Alamat Email Terdaftar</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="nama@email.com" autocomplete="email" required autofocus>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg mt-2 shadow-md">Kirim Tautan Reset</button>

            <div class="text-center text-xs text-slate-500 pt-2">
                Ingat password Anda? <a href="/login" class="text-blue-600 font-semibold hover:underline">Kembali ke Masuk</a>
            </div>
        </form>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
