<?php
$pageTitle = 'Edit Profil Saya - Jalan Yuk!';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-3xl mx-auto px-4 sm:px-6 py-8 flex-1">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-10 shadow-sm">
        <header class="mb-8 pb-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Pengaturan Profil</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Lengkapi foto profil, bio kurator, dan tautan media sosial Anda.</p>
            </div>
            <a href="/u/<?= urlencode($profileUser['username']) ?>" class="btn btn-outline btn-sm">Lihat Profil Publik</a>
        </header>

        <form action="/profile/edit" method="POST" enctype="multipart/form-data" class="space-y-8" data-submit-loading="Menyimpan Profil...">
            <!-- Foto Profil & Identitas -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">1. Identitas & Foto Profil</legend>

                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                    <?php if (!empty($profileUser['avatar_path'])): ?>
                        <img src="/uploads/avatars/<?= htmlspecialchars($profileUser['avatar_path']) ?>" alt="Foto Profil" class="w-20 h-20 rounded-full object-cover border-2 border-slate-200 shrink-0">
                    <?php else: ?>
                        <div class="w-20 h-20 rounded-full bg-blue-600 text-white font-black text-2xl flex items-center justify-center shrink-0">
                            <?= strtoupper(substr($profileUser['username'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="flex-1 w-full">
                        <label for="image_file" class="form-label">Ganti Foto Profil (JPG/PNG/WebP)</label>
                        <input type="file" name="avatar_file" id="image_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                        <div id="image-preview"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="full_name" class="form-label">Nama Lengkap / Nama Tampilan</label>
                        <input type="text" name="full_name" id="full_name" class="form-control" value="<?= htmlspecialchars($profileUser['full_name'] ?? '') ?>" placeholder="Contoh: Budi Agung">
                    </div>
                    <div>
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control bg-slate-100 text-slate-500" value="@<?= htmlspecialchars($profileUser['username']) ?>" disabled>
                    </div>
                </div>

                <div>
                    <label for="bio" class="form-label">Bio Singkat Kurator</label>
                    <textarea name="bio" id="bio" rows="3" class="form-control" placeholder="Ceritakan minat jelajah, kuliner, atau hidden gem favorit Anda..."><?= htmlspecialchars($profileUser['bio'] ?? '') ?></textarea>
                </div>
            </fieldset>

            <!-- Tautan Media Sosial -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">2. Tautan Media Sosial</legend>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="social_instagram" class="form-label">Instagram URL</label>
                        <input type="url" name="social_instagram" id="social_instagram" class="form-control" value="<?= htmlspecialchars($profileUser['social_instagram'] ?? '') ?>" placeholder="https://instagram.com/username">
                    </div>
                    <div>
                        <label for="social_tiktok" class="form-label">TikTok URL</label>
                        <input type="url" name="social_tiktok" id="social_tiktok" class="form-control" value="<?= htmlspecialchars($profileUser['social_tiktok'] ?? '') ?>" placeholder="https://tiktok.com/@username">
                    </div>
                    <div>
                        <label for="social_youtube" class="form-label">YouTube URL</label>
                        <input type="url" name="social_youtube" id="social_youtube" class="form-control" value="<?= htmlspecialchars($profileUser['social_youtube'] ?? '') ?>" placeholder="https://youtube.com/@channel">
                    </div>
                    <div>
                        <label for="social_twitter" class="form-label">X / Twitter URL</label>
                        <input type="url" name="social_twitter" id="social_twitter" class="form-control" value="<?= htmlspecialchars($profileUser['social_twitter'] ?? '') ?>" placeholder="https://x.com/username">
                    </div>
                </div>

                <div>
                    <label for="social_website" class="form-label">Website / Blogspot / WordPress</label>
                    <input type="url" name="social_website" id="social_website" class="form-control" value="<?= htmlspecialchars($profileUser['social_website'] ?? '') ?>" placeholder="https://bloganda.com">
                </div>
            </fieldset>

            <!-- Ganti Password Opsional -->
            <fieldset class="p-5 sm:p-6 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                <legend class="text-xs font-bold uppercase tracking-wider text-blue-600 px-2">3. Ubah Password (Opsional)</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="new_password" class="form-label">Password Baru</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti" autocomplete="new-password" minlength="6">
                    </div>
                    <div>
                        <label for="new_password_confirm" class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="new_password_confirm" id="new_password_confirm" class="form-control" placeholder="Ulangi password baru" autocomplete="new-password" minlength="6">
                    </div>
                </div>
            </fieldset>

            <div class="pt-6 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="/u/<?= urlencode($profileUser['username']) ?>" class="btn btn-outline w-full sm:w-auto py-2.5">Batal</a>
                <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">Simpan Profil</button>
            </div>
        </form>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
