<?php
$pageTitle = 'Pengaturan Sistem (Logo & Email) - Admin Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';

$s = $settings ?? [];
$currentLogo = $s['site_logo'] ?? '';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
    <div class="flex flex-col lg:flex-row gap-6">
        <?php require_once __DIR__ . '/_sidebar.php'; ?>

        <div class="flex-1 min-w-0 space-y-6">
            <header class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengaturan Logo, Identitas &amp; Email SMTP</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Atur tampilan logo aplikasi, tagline, serta konfigurasi server email untuk fitur Lupa Password.</p>
            </header>

            <form action="/dashboard/settings" method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- 1. Logo & Site Identity -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">1. Logo &amp; Identitas Aplikasi</h2>

                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                        <?php if (!empty($currentLogo)): ?>
                            <img src="/uploads/site/<?= htmlspecialchars($currentLogo) ?>" alt="Logo Saat Ini" class="h-14 w-auto max-w-[160px] object-contain rounded-xl border border-slate-200 p-1.5 bg-slate-50">
                        <?php else: ?>
                            <div class="w-14 h-14 rounded-xl bg-blue-600 text-white flex items-center justify-center font-black text-xl shadow-sm">JY</div>
                        <?php endif; ?>
                        <div class="flex-1 w-full space-y-2">
                            <label for="site_logo_file" class="form-label">Unggah Logo Baru (PNG, SVG, WebP, JPG)</label>
                            <input type="file" name="site_logo_file" id="site_logo_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                            <?php if (!empty($currentLogo)): ?>
                                <label class="inline-flex items-center gap-2 text-xs text-red-600 cursor-pointer">
                                    <input type="checkbox" name="remove_logo" value="1" class="accent-red-600">
                                    <span>Hapus logo kustom dan kembalikan ke ikon bawaan</span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="site_name" class="form-label">Nama Aplikasi</label>
                            <input type="text" name="site_name" id="site_name" class="form-control" value="<?= htmlspecialchars($s['site_name'] ?? 'Jalan Yuk!') ?>">
                        </div>
                        <div>
                            <label for="site_tagline" class="form-label">Tagline Footer</label>
                            <input type="text" name="site_tagline" id="site_tagline" class="form-control" value="<?= htmlspecialchars($s['site_tagline'] ?? 'Simpan, Kurasi, dan Jelajahi Tempat Menarik di Sekitar Anda.') ?>">
                        </div>
                    </div>
                </section>

                <!-- 2. Email / SMTP Settings -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">2. Pengaturan Email / SMTP (Lupa Password &amp; Notifikasi)</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label for="mail_host" class="form-label">SMTP Host</label>
                            <input type="text" name="mail_host" id="mail_host" class="form-control" value="<?= htmlspecialchars($s['mail_host'] ?? ($_ENV['MAIL_HOST'] ?? '')) ?>" placeholder="Contoh: smtp.gmail.com atau mail.kelautan.id">
                        </div>
                        <div>
                            <label for="mail_port" class="form-label">SMTP Port</label>
                            <input type="number" name="mail_port" id="mail_port" class="form-control" value="<?= htmlspecialchars($s['mail_port'] ?? ($_ENV['MAIL_PORT'] ?? '587')) ?>">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="mail_encryption" class="form-label">Enkripsi</label>
                            <?php $enc = $s['mail_encryption'] ?? ($_ENV['MAIL_ENCRYPTION'] ?? 'tls'); ?>
                            <select name="mail_encryption" id="mail_encryption" class="form-select">
                                <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS - Port 587)</option>
                                <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (Port 465)</option>
                                <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>Tanpa Enkripsi</option>
                            </select>
                        </div>
                        <div>
                            <label for="mail_username" class="form-label">SMTP Username</label>
                            <input type="text" name="mail_username" id="mail_username" class="form-control" value="<?= htmlspecialchars($s['mail_username'] ?? ($_ENV['MAIL_USERNAME'] ?? '')) ?>" placeholder="email@domain.com">
                        </div>
                        <div>
                            <label for="mail_password" class="form-label">SMTP Password / App Password</label>
                            <input type="password" name="mail_password" id="mail_password" class="form-control" placeholder="<?= !empty($s['mail_password']) ? '•••••••• (tersimpan, isi untuk ubah)' : 'Masukkan password SMTP' ?>">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="mail_from_address" class="form-label">Email Pengirim (From Address)</label>
                            <input type="email" name="mail_from_address" id="mail_from_address" class="form-control" value="<?= htmlspecialchars($s['mail_from_address'] ?? ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@jalanyuk.kelautan.id')) ?>">
                        </div>
                        <div>
                            <label for="mail_from_name" class="form-label">Nama Pengirim (From Name)</label>
                            <input type="text" name="mail_from_name" id="mail_from_name" class="form-control" value="<?= htmlspecialchars($s['mail_from_name'] ?? ($_ENV['MAIL_FROM_NAME'] ?? 'Jalan Yuk!')) ?>">
                        </div>
                    </div>
                </section>

                <!-- 3. AI Description Generator Settings (OpenAI-compatible / 9router) -->
                <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h2 class="text-base font-extrabold text-slate-900 border-b border-slate-100 pb-3">3. Pengaturan AI Deskripsi Otomatis (OpenAI-Compatible / 9router)</h2>
                    <p class="text-xs text-slate-500">Digunakan untuk tombol <strong>Bantu Isi dengan AI</strong> pada kolom Deskripsi di halaman Tambah &amp; Edit Lokasi. API Key tersimpan aman di database server.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="ai_api_url" class="form-label">Endpoint API URL</label>
                            <input type="url" name="ai_api_url" id="ai_api_url" class="form-control" value="<?= htmlspecialchars($s['ai_api_url'] ?? ($_ENV['AI_API_URL'] ?? '')) ?>" placeholder="https://router.kelautan.id/v1">
                            <small class="form-hint">Contoh: <code>https://router.kelautan.id/v1</code> atau <code>https://api.openai.com/v1</code></small>
                        </div>
                        <div>
                            <label for="ai_model" class="form-label">Nama Model AI</label>
                            <input type="text" name="ai_model" id="ai_model" class="form-control" value="<?= htmlspecialchars($s['ai_model'] ?? ($_ENV['AI_MODEL'] ?? '')) ?>" placeholder="cf/@cf/meta/llama-3.3-70b-instruct-fp8-fast">
                            <small class="form-hint">Disarankan model cepat non-reasoning, misal <code>cf/@cf/meta/llama-3.3-70b-instruct-fp8-fast</code>.</small>
                        </div>
                    </div>

                    <div>
                        <label for="ai_api_key" class="form-label">API Key</label>
                        <input type="password" name="ai_api_key" id="ai_api_key" class="form-control" autocomplete="new-password" placeholder="<?= !empty($s['ai_api_key']) ? '•••••••• (tersimpan aman, isi hanya jika ingin mengganti)' : 'sk-...' ?>">
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn btn-primary btn-lg">Simpan Pengaturan</button>
                    </div>
                </section>
            </form>

            <!-- 3. Test Email Form -->
            <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-3">
                <h2 class="text-base font-extrabold text-slate-900">3. Uji Pengiriman Email</h2>
                <form action="/dashboard/settings/test-email" method="POST" class="flex flex-col sm:flex-row gap-3">
                    <input type="email" name="test_email_to" class="form-control flex-1" placeholder="Masukkan email tujuan tes (contoh: nama@gmail.com)" required>
                    <button type="submit" class="btn btn-secondary shrink-0">Kirim Email Tes</button>
                </form>
            </section>

            <!-- 4. Server Diagnostics -->
            <section class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-3">
                <h2 class="text-base font-extrabold text-slate-900">4. Status Direktori &amp; Batas Unggah Server</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                    <?php foreach ($uploadChecks as $dirLabel => $writable): ?>
                        <div class="p-3 rounded-xl border <?= $writable ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800' ?> flex items-center justify-between">
                            <span class="font-mono font-semibold"><?= htmlspecialchars($dirLabel) ?></span>
                            <span class="font-bold"><?= $writable ? '✓ Writable' : '✗ Read-Only' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-xs text-slate-500">
                    Batas PHP saat ini: <code>upload_max_filesize = <?= htmlspecialchars((string)ini_get('upload_max_filesize')) ?></code> &bull;
                    <code>post_max_size = <?= htmlspecialchars((string)ini_get('post_max_size')) ?></code>
                </p>
            </section>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
