<?php
use App\Helpers\MarkdownHelper;

$pageTitle = 'Kontak Resmi Pengelola - Jalan Yuk!';
$metaDescription = 'Hubungi tim pengelola Jalan Yuk! untuk pertanyaan, masukan fitur, kerja sama kurasi tempat, atau pelaporan konten.';
require_once dirname(__DIR__) . '/layouts/header.php';
require_once dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex-1 space-y-8">
    <header class="bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-800 text-white rounded-3xl p-8 sm:p-10 shadow-lg">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/15 text-blue-100 mb-3">Hubungi Kami</span>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">Kontak Pengelola</h1>
        <p class="text-sm sm:text-base text-blue-100 mt-2 max-w-2xl"><?= MarkdownHelper::renderInline($contactIntro) ?></p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Official Contact Info -->
        <aside class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm space-y-5 h-fit">
            <h2 class="text-lg font-extrabold text-slate-900">Informasi Resmi</h2>

            <div class="space-y-4 text-sm">
                <div class="p-3.5 rounded-2xl bg-blue-50/70 border border-blue-100">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Email Resmi</div>
                    <a href="mailto:<?= htmlspecialchars($contactEmail) ?>" class="font-bold text-slate-900 hover:text-blue-600 break-all block mt-0.5">
                        <?= htmlspecialchars($contactEmail) ?>
                    </a>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pengelola</div>
                    <div class="font-bold text-slate-800 mt-0.5"><?= MarkdownHelper::renderInline($contactManager) ?></div>
                    <?php if (!empty($contactAddress)): ?>
                        <div class="text-xs text-slate-500 mt-1"><?= MarkdownHelper::renderInline($contactAddress) ?></div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($contactPhone)): ?>
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Telepon / WhatsApp</div>
                        <div class="font-bold text-slate-800 mt-0.5"><?= htmlspecialchars($contactPhone) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Contact Form -->
        <section class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
            <h2 class="text-lg font-extrabold text-slate-900 mb-5">Kirim Pesan Langsung</h2>
            <form action="/contact" method="POST" class="space-y-4">
                <!-- Anti-spam honeypot -->
                <div class="hidden" aria-hidden="true">
                    <label for="website_hp">Website</label>
                    <input type="text" name="website_hp" id="website_hp" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contact_name" class="form-label required">Nama Anda</label>
                        <input type="text" name="name" id="contact_name" class="form-control" placeholder="Nama lengkap" required>
                    </div>
                    <div>
                        <label for="contact_email" class="form-label required">Alamat Email</label>
                        <input type="email" name="email" id="contact_email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                </div>

                <div>
                    <label for="contact_subject" class="form-label">Subjek / Topik</label>
                    <input type="text" name="subject" id="contact_subject" class="form-control" placeholder="Contoh: Laporan link rusak, saran fitur, kerja sama...">
                </div>

                <div>
                    <label for="contact_message" class="form-label required">Isi Pesan</label>
                    <textarea name="message" id="contact_message" rows="5" class="form-control" placeholder="Tuliskan pesan Anda secara jelas..." required></textarea>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto">Kirim Pesan</button>
                </div>
            </form>
        </section>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
