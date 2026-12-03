<?php

namespace App\Helpers;

use App\Config\Database;
use App\Models\SiteSetting;

class Mailer
{
    /**
     * Sends an HTML email using SMTP (configured in Admin Dashboard Settings or .env)
     * or falls back to PHP's native mail() function.
     *
     * @return array{sent: bool, error: ?string}
     */
    public static function send(string $toEmail, string $subject, string $htmlBody): array
    {
        Database::loadEnv();

        $fromAddress = SiteSetting::get('mail_from_address', $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@jalanyuk.kelautan.id');
        $fromName = SiteSetting::get('mail_from_name', $_ENV['MAIL_FROM_NAME'] ?? 'Jalan Yuk!');
        $smtpHost = trim((string)SiteSetting::get('mail_host', $_ENV['MAIL_HOST'] ?? ''));

        if ($smtpHost !== '') {
            return self::sendViaSmtp(
                $smtpHost,
                (int)SiteSetting::get('mail_port', (string)($_ENV['MAIL_PORT'] ?? 587)),
                strtolower(trim((string)SiteSetting::get('mail_encryption', $_ENV['MAIL_ENCRYPTION'] ?? 'tls'))),
                (string)SiteSetting::get('mail_username', $_ENV['MAIL_USERNAME'] ?? ''),
                (string)SiteSetting::get('mail_password', $_ENV['MAIL_PASSWORD'] ?? ''),
                $fromAddress,
                $fromName,
                $toEmail,
                $subject,
                $htmlBody
            );
        }

        // Native PHP mail() fallback
        $encodedFrom = sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($fromName), $fromAddress);
        $encodedSubject = sprintf('=?UTF-8?B?%s?=', base64_encode($subject));
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $encodedFrom,
            'Reply-To: ' . $fromAddress,
            'X-Mailer: JalanYuk-PHP/' . phpversion(),
        ];

        $ok = @mail($toEmail, $encodedSubject, $htmlBody, implode("\r\n", $headers));
        if ($ok) {
            return ['sent' => true, 'error' => null];
        }

        return [
            'sent' => false,
            'error' => 'Pengiriman email melalui PHP mail() gagal. Konfigurasikan SMTP (MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD) di file .env server.'
        ];
    }

    private static function sendViaSmtp(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
        string $fromAddress,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody
    ): array {
        $transport = $encryption === 'ssl' ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);

        $socket = @stream_socket_client($transport, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            return ['sent' => false, 'error' => "Gagal terhubung ke SMTP {$host}:{$port} ({$errstr})."];
        }

        stream_set_timeout($socket, 10);

        $read = static function () use ($socket): string {
            $resp = '';
            while (($line = fgets($socket, 515)) !== false) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $resp;
        };

        $cmd = static function (string $command) use ($socket, $read): string {
            fwrite($socket, $command . "\r\n");
            return $read();
        };

        try {
            $greeting = $read();
            if (!str_starts_with($greeting, '220')) {
                throw new \RuntimeException('SMTP greeting error: ' . trim($greeting));
            }

            $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
            $ehlo = $cmd("EHLO {$serverName}");

            if ($encryption === 'tls' && str_contains($ehlo, 'STARTTLS')) {
                $startTls = $cmd('STARTTLS');
                if (!str_starts_with($startTls, '220')) {
                    throw new \RuntimeException('STARTTLS ditolak: ' . trim($startTls));
                }
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('Gagal negosiasi TLS SMTP.');
                }
                $cmd("EHLO {$serverName}");
            }

            if ($username !== '') {
                $authResp = $cmd('AUTH LOGIN');
                if (!str_starts_with($authResp, '334')) {
                    throw new \RuntimeException('SMTP AUTH LOGIN ditolak: ' . trim($authResp));
                }
                $cmd(base64_encode($username));
                $passResp = $cmd(base64_encode($password));
                if (!str_starts_with($passResp, '235')) {
                    throw new \RuntimeException('Autentikasi SMTP gagal: ' . trim($passResp));
                }
            }

            $mailFrom = $cmd("MAIL FROM:<{$fromAddress}>");
            if (!str_starts_with($mailFrom, '250')) {
                throw new \RuntimeException('MAIL FROM ditolak: ' . trim($mailFrom));
            }

            $rcptTo = $cmd("RCPT TO:<{$toEmail}>");
            if (!str_starts_with($rcptTo, '250') && !str_starts_with($rcptTo, '251')) {
                throw new \RuntimeException('RCPT TO ditolak: ' . trim($rcptTo));
            }

            $dataResp = $cmd('DATA');
            if (!str_starts_with($dataResp, '354')) {
                throw new \RuntimeException('DATA ditolak: ' . trim($dataResp));
            }

            $encodedFrom = sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($fromName), $fromAddress);
            $encodedSubject = sprintf('=?UTF-8?B?%s?=', base64_encode($subject));
            $message = implode("\r\n", [
                'Date: ' . date('r'),
                'From: ' . $encodedFrom,
                'To: <' . $toEmail . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($htmlBody)),
                '.',
            ]);

            $sendResp = $cmd($message);
            $cmd('QUIT');
            fclose($socket);

            if (!str_starts_with($sendResp, '250')) {
                return ['sent' => false, 'error' => 'SMTP menolak pengiriman pesan: ' . trim($sendResp)];
            }

            return ['sent' => true, 'error' => null];
        } catch (\Throwable $e) {
            @fclose($socket);
            return ['sent' => false, 'error' => $e->getMessage()];
        }
    }
}
