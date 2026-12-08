<?php

namespace App\Helpers;

class AiHelper
{
    /**
     * Generates a concise Indonesian description for a curated place via an OpenAI-compatible Chat Completions API.
     *
     * @return array{success: bool, description: ?string, error: ?string}
     */
    public static function generatePlaceDescription(
        string $apiUrl,
        string $apiKey,
        string $model,
        string $title,
        string $categoryName = '',
        ?string $googleRating = null,
        string $personalNotes = ''
    ): array {
        $baseUrl = rtrim(trim($apiUrl), '/');
        if ($baseUrl === '' || trim($apiKey) === '' || trim($model) === '') {
            return [
                'success' => false,
                'description' => null,
                'error' => 'Pengaturan AI (Endpoint URL, Model, atau API Key) belum dikonfigurasi oleh Admin.',
            ];
        }

        if (!function_exists('curl_init')) {
            return [
                'success' => false,
                'description' => null,
                'error' => 'Ekstensi PHP cURL tidak tersedia di server.',
            ];
        }

        $endpoint = str_ends_with($baseUrl, '/chat/completions')
            ? $baseUrl
            : $baseUrl . '/chat/completions';

        $contextParts = ["Nama tempat: {$title}"];
        if ($categoryName !== '') {
            $contextParts[] = "Kategori: {$categoryName}";
        }
        if ($googleRating !== null && $googleRating !== '') {
            $contextParts[] = "Rating Google Maps: {$googleRating}/5";
        }
        if (trim($personalNotes) !== '') {
            $contextParts[] = "Catatan/tips tambahan: " . trim($personalNotes);
        }

        $prompt = "Buatkan deskripsi singkat, informatif, dan menarik dalam bahasa Indonesia (2 sampai 3 kalimat, maksimal 60 kata, tanpa tanda kutip pembuka/penutup dan tanpa markdown) untuk rekomendasi tempat berikut:\n"
            . implode("\n", $contextParts);

        $payload = json_encode([
            'model' => trim($model),
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Kamu adalah asisten penulis konten kurasi tempat wisata, kuliner, dan layanan lokal di Indonesia. Tulis dalam bahasa Indonesia yang natural, ringkas, dan tidak mengarang fakta spesifik yang tidak diberikan.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
            'max_tokens' => 450,
            'temperature' => 0.7,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init();
        $opts = [
            CURLOPT_URL => $endpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . trim($apiKey),
            ],
        ];
        if (defined('CURL_IPRESOLVE_V4')) {
            $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        curl_setopt_array($ch, $opts);

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $raw === '') {
            return [
                'success' => false,
                'description' => null,
                'error' => 'Gagal menghubungi layanan AI' . ($curlErr ? ': ' . $curlErr : '.'),
            ];
        }

        // Clean trailing SSE marker (e.g., "data: [DONE]") returned by some OpenAI-compatible routers
        $cleaned = preg_replace('/\s*data:\s*\[DONE\]\s*$/i', '', trim($raw));
        $data = json_decode($cleaned, true);

        if ($httpCode >= 400 || !is_array($data)) {
            $apiMsg = $data['error']['message'] ?? $data['message'] ?? ('HTTP ' . $httpCode);
            return [
                'success' => false,
                'description' => null,
                'error' => 'Layanan AI mengembalikan error: ' . $apiMsg,
            ];
        }

        $content = trim((string)($data['choices'][0]['message']['content'] ?? ''));
        if ($content === '') {
            return [
                'success' => false,
                'description' => null,
                'error' => 'AI tidak mengembalikan teks deskripsi. Coba gunakan model non-reasoning yang lebih cepat.',
            ];
        }

        // Strip accidental surrounding quotes
        $content = trim($content, "\"' \t\n\r");

        return [
            'success' => true,
            'description' => $content,
            'error' => null,
        ];
    }
}
