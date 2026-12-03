<?php

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Mailer;
use App\Models\ActivityLog;
use App\Models\SiteSetting;

class PageController
{
    public static function defaultFaqs(): array
    {
        return [
            [
                'q' => 'Bagaimana cara menyimpan link Google Maps dari HP di Jalan Yuk!?',
                'a' => 'Buka aplikasi Google Maps di HP Anda, pilih tempat yang diinginkan, tekan tombol "Bagikan" lalu "Salin Link". Buka menu Tambah Tempat di Jalan Yuk!, klik tombol "Paste" di sebelah kolom Link Google Maps, dan sistem akan otomatis mengekstrak koordinat Latitude, Longitude, serta rating Google Maps.'
            ],
            [
                'q' => 'Bagaimana cara embed video TikTok, Instagram, dan YouTube?',
                'a' => 'Saat menambah atau mengedit tempat, cukup salin tautan postingan TikTok, Reels/Post Instagram, atau video YouTube lalu tempelkan pada kolom "Link Media Sosial Terkait". Sistem akan otomatis mengubah tautan menjadi pemutar interaktif sekaligus mengambil gambar thumbnail-nya.'
            ],
            [
                'q' => 'Apakah saya bisa mengunggah galeri foto dan video sendiri?',
                'a' => 'Ya! Anda dapat mengunggah beberapa foto sekaligus ke Galeri Foto (maksimal 500 KB per foto dengan kompresi otomatis di browser) dan maksimal 2 video lokal per tempat (MP4/WebM/MOV, maksimal 20 MB per video).'
            ],
            [
                'q' => 'Mengapa tempat yang baru saya tambahkan belum muncul di halaman utama?',
                'a' => 'Untuk menjaga kualitas dan keakuratan informasi, kiriman baru dari akun Contributor akan berstatus "Pending" terlebih dahulu untuk ditinjau oleh Moderator atau Admin. Setelah disetujui (Published), tempat akan langsung muncul di Beranda dan Peta Master.'
            ],
            [
                'q' => 'Bagaimana cara kerja skor bintang, Love, dan Peringkat Kategori?',
                'a' => 'Pengguna yang sudah masuk dapat memberikan Love (❤️) serta skor bintang 1 sampai 5 beserta komentar ulasan di halaman detail tempat. Daftar peringkat pada menu Peringkat Kategori diurutkan secara otomatis berdasarkan kombinasi jumlah Love dan skor bintang tertinggi.'
            ],
        ];
    }

    public static function parseFaqs(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return self::defaultFaqs();
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && !empty($decoded)) {
            return $decoded;
        }
        // Fallback line-based Q::A format
        $items = [];
        foreach (preg_split('/\r?\n/', trim($raw)) as $line) {
            if (str_contains($line, '::')) {
                [$q, $a] = explode('::', $line, 2);
                $q = trim($q);
                $a = trim($a);
                if ($q !== '' && $a !== '') {
                    $items[] = ['q' => $q, 'a' => $a];
                }
            }
        }
        return !empty($items) ? $items : self::defaultFaqs();
    }

    public function about(): void
    {
        $siteName = SiteSetting::get('site_name', 'Jalan Yuk!');
        $aboutTitle = SiteSetting::get('about_title', 'Tentang ' . $siteName);
        $aboutBody = SiteSetting::get(
            'about_body',
            "Jalan Yuk! adalah platform kurasi lokasi berbasis komunitas yang dirancang untuk memudahkan siapa saja menyimpan tautan Google Maps, menyematkan ulasan media sosial (TikTok, Instagram, YouTube), serta membagikan catatan lifehack dan rekomendasi tempat favorit seperti kuliner, kafe, bengkel, hingga wisata alam.\n\nDengan fitur ekstraksi koordinat otomatis, Peta Master interaktif, serta sistem kurasi oleh Moderator, setiap tempat yang tampil diharapkan akurat, informatif, dan bermanfaat bagi penjelajah lainnya."
        );
        $aboutManager = SiteSetting::get(
            'about_manager',
            'Dikelola secara independen oleh Tim Pengelola Jalan Yuk! (kelautan.id) bersama komunitas kontributor dan moderator lokal.'
        );
        $cookieText = SiteSetting::get(
            'cookie_notice_text',
            'Jalan Yuk! menggunakan cookie fungsional untuk sesi login ("Ingat Saya") serta menyematkan konten pihak ketiga dari Google Maps, TikTok, Instagram, dan YouTube yang dapat menempatkan cookie di browser Anda.'
        );

        require_once dirname(__DIR__) . '/Views/pages/about.php';
    }

    public function contact(): void
    {
        $contactEmail = SiteSetting::get('contact_email', 'kontak@kelautan.id');
        $contactManager = SiteSetting::get('contact_manager', 'Tim Pengelola Jalan Yuk!');
        $contactAddress = SiteSetting::get('contact_address', 'Indonesia');
        $contactPhone = SiteSetting::get('contact_phone', '');
        $contactIntro = SiteSetting::get(
            'contact_intro',
            'Punya pertanyaan, laporan tautan rusak, saran fitur, atau ingin bekerja sama? Hubungi pengelola kami melalui email resmi atau kirim pesan langsung lewat formulir di bawah ini.'
        );

        require_once dirname(__DIR__) . '/Views/pages/contact.php';
    }

    public function submitContact(): void
    {
        // Honeypot anti-spam field
        if (!empty($_POST['website_hp'])) {
            Auth::setFlash('success', 'Terima kasih, pesan Anda telah kami terima.');
            header('Location: /contact');
            exit;
        }

        $senderName = trim($_POST['name'] ?? '');
        $senderEmail = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($senderName === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) || $message === '') {
            Auth::setFlash('danger', 'Nama, alamat email yang valid, dan isi pesan wajib diisi.');
            header('Location: /contact');
            exit;
        }

        $targetEmail = SiteSetting::get('contact_email', 'kontak@kelautan.id');
        $mailSubject = '[Kontak Jalan Yuk!] ' . ($subject !== '' ? $subject : 'Pesan dari ' . $senderName);
        $html = '
            <div style="font-family:system-ui,sans-serif;max-width:560px;padding:20px;color:#1e293b;">
                <h2 style="color:#2563eb;margin-bottom:12px;">Pesan Baru dari Formulir Kontak</h2>
                <p><strong>Nama:</strong> ' . htmlspecialchars($senderName) . '</p>
                <p><strong>Email:</strong> ' . htmlspecialchars($senderEmail) . '</p>
                <p><strong>Subjek:</strong> ' . htmlspecialchars($subject ?: '-') . '</p>
                <hr style="border:none;border-top:1px solid #e2e8f0;margin:16px 0;">
                <p style="white-space:pre-wrap;">' . nl2br(htmlspecialchars($message)) . '</p>
            </div>
        ';

        $res = Mailer::send($targetEmail, $mailSubject, $html);
        ActivityLog::record(
            'CONTACT_MESSAGE',
            'contact',
            null,
            "Pesan kontak dari {$senderName} ({$senderEmail}): " . mb_strimwidth($subject ?: $message, 0, 120, '...')
        );

        if ($res['sent']) {
            Auth::setFlash('success', 'Terima kasih! Pesan Anda telah berhasil dikirim ke tim pengelola.');
        } else {
            Auth::setFlash('success', 'Pesan Anda telah dicatat di sistem pengelola. Anda juga dapat menghubungi kami langsung melalui email ' . htmlspecialchars($targetEmail) . '.');
        }

        header('Location: /contact');
        exit;
    }

    public function faq(): void
    {
        $faqTitle = SiteSetting::get('faq_title', 'Pusat Bantuan & FAQ');
        $faqIntro = SiteSetting::get(
            'faq_intro',
            'Temukan jawaban cepat mengenai cara menyimpan link Google Maps, menyematkan video TikTok/Instagram/YouTube, mengunggah galeri foto & video, hingga proses kurasi tempat di Jalan Yuk!.'
        );
        $faqs = self::parseFaqs(SiteSetting::get('faq_items'));

        require_once dirname(__DIR__) . '/Views/pages/faq.php';
    }
}
