<?php

namespace App\Helpers;

class MapsHelper
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';

    /**
     * Extracts coordinates (lat, lng) from a Google Maps URL.
     * Supports standard URLs, embed URLs, mobile share shortlinks (maps.app.goo.gl/?g_st=ic),
     * feature IDs (ftid / cid), place queries, and DMS coordinates.
     *
     * @param string $url
     * @return array{latitude: ?float, longitude: ?float, resolved_url: string, error: ?string}
     */
    public static function extractCoordinates(string $url): array
    {
        $cleanUrl = self::normalizeUrl($url);
        if ($cleanUrl === '') {
            return [
                'latitude' => null,
                'longitude' => null,
                'google_rating' => null,
                'google_reviews_count' => null,
                'resolved_url' => '',
                'error' => 'URL peta tidak boleh kosong.'
            ];
        }

        $resolvedUrl = $cleanUrl;

        // 1. If shortlink (maps.app.goo.gl, goo.gl, g.co), expand redirect hops
        if (self::isShortlink($cleanUrl)) {
            $expanded = self::expandShortlink($cleanUrl);
            if ($expanded) {
                $resolvedUrl = $expanded;
            }
        }

        // 2. Check coordinates directly in URL
        $coords = self::parseCoordsFromString($resolvedUrl) ?? self::parseCoordsFromString($cleanUrl);

        // 3. Also query lightweight Google Maps Embed payload to resolve coordinates (when missing)
        //    and extract Google Maps rating, review count, and place name whenever available.
        $embedMeta = self::resolveViaGoogleEmbed($resolvedUrl);
        $lat = $coords['lat'] ?? ($embedMeta['lat'] ?? null);
        $lng = $coords['lng'] ?? ($embedMeta['lng'] ?? null);
        $googleRating = $embedMeta['google_rating'] ?? null;
        $googleReviewsCount = $embedMeta['google_reviews_count'] ?? null;
        $placeName = self::extractPlaceNameFromUrl($resolvedUrl)
            ?? ($embedMeta['place_name'] ?? null)
            ?? self::extractPlaceNameFromUrl($cleanUrl);

        if ($lat !== null && $lng !== null) {
            return [
                'latitude' => $lat,
                'longitude' => $lng,
                'place_name' => $placeName,
                'google_rating' => $googleRating,
                'google_reviews_count' => $googleReviewsCount,
                'resolved_url' => $resolvedUrl,
                'error' => null
            ];
        }

        return [
            'latitude' => null,
            'longitude' => null,
            'place_name' => $placeName,
            'google_rating' => $googleRating,
            'google_reviews_count' => $googleReviewsCount,
            'resolved_url' => $resolvedUrl,
            'error' => 'Koordinat tidak ditemukan secara otomatis dari URL. Anda dapat memasukkan Latitude dan Longitude secara manual.'
        ];
    }

    /**
     * Extracts a human-readable place name from Google Maps URL path or query parameters.
     */
    public static function extractPlaceNameFromUrl(string $url): ?string
    {
        if (preg_match('~/maps/(?:place|search)/([^/?#]+)~i', $url, $m)) {
            $name = trim(rawurldecode(str_replace('+', ' ', $m[1])));
            if (self::isUsablePlaceName($name)) {
                return mb_strimwidth($name, 0, 150, '');
            }
        }

        $queryStr = parse_url($url, PHP_URL_QUERY);
        if ($queryStr) {
            parse_str($queryStr, $queryParams);
            $qVal = trim((string)($queryParams['q'] ?? $queryParams['query'] ?? ''));
            if ($qVal !== '' && !str_starts_with($qVal, 'http') && !str_starts_with($qVal, 'loc:')) {
                if (self::isUsablePlaceName($qVal)) {
                    return mb_strimwidth($qVal, 0, 150, '');
                }
            }
        }

        return null;
    }

    private static function isUsablePlaceName(string $name): bool
    {
        if ($name === '' || str_starts_with($name, 'data=')) {
            return false;
        }
        // Reject raw decimal coordinates like "-6.2088, 106.8456"
        if (preg_match('~^-?\d{1,2}(?:\.\d+)?\s*,\s*-?\d{1,3}(?:\.\d+)?$~', $name)) {
            return false;
        }
        // Reject DMS coordinates like 6°12'31.7"S 106°50'44.2"E
        if (preg_match('~^\d{1,3}°\d{1,2}\'\d~u', $name)) {
            return false;
        }
        return true;
    }

    /**
     * Cleans input and extracts URL even if pasted with surrounding share text from mobile apps.
     */
    public static function normalizeUrl(string $input): string
    {
        $input = trim($input);
        if ($input === '') {
            return '';
        }

        if (preg_match('~https?://[^\s"\'<>]+~i', $input, $matches)) {
            return rtrim($matches[0], '.,;)');
        }

        if (!preg_match('~^https?://~i', $input)) {
            return 'https://' . $input;
        }

        return $input;
    }

    public static function isShortlink(string $url): bool
    {
        return (bool)preg_match('~^https?://(?:maps\.app\.goo\.gl|app\.goo\.gl|goo\.gl|g\.co|bit\.ly|tinyurl\.com)/~i', $url);
    }

    /**
     * Expands shortlink redirects hop-by-hop without downloading massive SPA bundles.
     */
    public static function expandShortlink(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $currentUrl = $url;
            $maxHops = 6;

            for ($hop = 0; $hop < $maxHops; $hop++) {
                $ch = curl_init();
                $opts = [
                    CURLOPT_URL => $currentUrl,
                    CURLOPT_HEADER => true,
                    CURLOPT_NOBODY => false,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_TIMEOUT => 8,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_USERAGENT => self::USER_AGENT,
                    CURLOPT_SSL_VERIFYPEER => false,
                ];
                if (defined('CURL_IPRESOLVE_V4')) {
                    $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
                }
                curl_setopt_array($ch, $opts);

                $raw = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
                curl_close($ch);

                if ($raw === false) {
                    break;
                }

                $headers = substr($raw, 0, $headerSize);
                $body = substr($raw, $headerSize);

                if (empty($redirectUrl) && preg_match('~^Location:\s*(.+)$~mi', $headers, $m)) {
                    $redirectUrl = trim($m[1]);
                }

                if ($httpCode >= 300 && $httpCode < 400 && !empty($redirectUrl)) {
                    // Handle relative Location headers if any
                    if (str_starts_with($redirectUrl, '/')) {
                        $parts = parse_url($currentUrl);
                        $redirectUrl = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? 'www.google.com') . $redirectUrl;
                    }
                    $currentUrl = $redirectUrl;

                    // Stop early if coordinates are already visible in the redirected URL
                    if (self::parseCoordsFromString($currentUrl) !== null) {
                        return $currentUrl;
                    }

                    // Stop early if we reached Google Maps with place identifiers (ftid, cid, q, /place/)
                    if (preg_match('~^https?://(?:www\.|maps\.)?google\.[a-z.]+/maps~i', $currentUrl)
                        && preg_match('~(?:[?&](?:ftid|cid|q|query)=|/maps/place/)~i', $currentUrl)) {
                        return $currentUrl;
                    }

                    continue;
                }

                // If 200 OK HTML (e.g. Firebase Dynamic Link interstitial), look for embedded Google Maps URL
                if ($body && preg_match('~https?://(?:www\.|maps\.)?google\.[a-z.]+/maps[^\s"\'<>]+~i', $body, $m)) {
                    return html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5);
                }

                break;
            }

            return $currentUrl !== $url ? $currentUrl : null;
        }

        // Stream fallback when cURL extension is unavailable
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'follow_location' => 0,
                'timeout' => 8,
                'header' => 'User-Agent: ' . self::USER_AGENT . "\r\n",
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        $headers = @get_headers($url, true, $context);
        if ($headers && isset($headers['Location'])) {
            return is_array($headers['Location']) ? (string)end($headers['Location']) : (string)$headers['Location'];
        }

        return null;
    }

    /**
     * Resolves coordinates for Google Maps URLs that carry ftid, cid, or place query instead of @lat,lng.
     *
     * @return ?array{lat: float, lng: float}
     */
    public static function resolveViaGoogleEmbed(string $url): ?array
    {
        $embedUrls = [];

        // 1. Direct numeric CID (?cid=123456789)
        if (preg_match('~[?&]cid=(\d{6,22})~i', $url, $m)) {
            $embedUrls[] = 'https://maps.google.com/maps?cid=' . $m[1] . '&output=embed';
        }

        // 2. Hex Feature ID (ftid=0x...:0x... or !1s0x...:0x...)
        $decodedUrl = rawurldecode($url);
        if (preg_match('~0x[0-9a-f]+:0x([0-9a-f]{8,16})~i', $decodedUrl, $m)) {
            $cid = self::hex64ToDecimal($m[1]);
            if ($cid !== '0') {
                $embedUrls[] = 'https://maps.google.com/maps?cid=' . $cid . '&output=embed';
            }
        }

        // 3. Place query parameter (?q=... or ?query=...) or /maps/place/<Name>
        $queryStr = parse_url($url, PHP_URL_QUERY);
        if ($queryStr) {
            parse_str($queryStr, $queryParams);
            $qVal = trim((string)($queryParams['q'] ?? $queryParams['query'] ?? ''));
            if ($qVal !== '' && !str_starts_with($qVal, 'http')) {
                $embedUrls[] = 'https://maps.google.com/maps?q=' . urlencode($qVal) . '&output=embed';
            }
        }

        if (preg_match('~/maps/(?:place|search)/([^/?#]+)~i', $url, $m)) {
            $placeSegment = trim(rawurldecode(str_replace('+', ' ', $m[1])));
            if ($placeSegment !== '' && !str_starts_with($placeSegment, 'data=')) {
                $embedUrls[] = 'https://maps.google.com/maps?q=' . urlencode($placeSegment) . '&output=embed';
            }
        }

        $embedUrls = array_values(array_unique($embedUrls));

        foreach ($embedUrls as $embedUrl) {
            $html = self::httpGet($embedUrl);
            if ($html === null || $html === '') {
                continue;
            }

            $coords = self::parseCoordsFromEmbedHtml($html);
            if ($coords !== null) {
                return $coords;
            }
        }

        return null;
    }

    /**
     * Parses [lat, lng] from Google Maps lightweight output=embed initEmbed(...) payload.
     *
     * @return ?array{lat: float, lng: float}
     */
    public static function parseCoordsFromEmbedHtml(string $html): ?array
    {
        $lat = null;
        $lng = null;

        // 1. Place entity coordinate pair: [-6.5714529,106.7991772]
        if (preg_match('~\[(-?\d{1,2}\.\d{3,}),(-?\d{1,3}\.\d{3,})\]~', $html, $m)) {
            $candLat = round((float)$m[1], 7);
            $candLng = round((float)$m[2], 7);
            if (self::isValidLatLng($candLat, $candLng)) {
                $lat = $candLat;
                $lng = $candLng;
            }
        }

        // 2. Camera target block: [[[3963.604,106.7991772,-6.5714529],[0,0,0] -> [altitude, lng, lat]
        if ($lat === null && preg_match('~\[\[\[\d+(?:\.\d+)?,(-?\d{1,3}\.\d{3,}),(-?\d{1,2}\.\d{3,})\],\[0,0,0\]~', $html, $m)) {
            $candLat = round((float)$m[2], 7);
            $candLng = round((float)$m[1], 7);
            if (self::isValidLatLng($candLat, $candLng)) {
                $lat = $candLat;
                $lng = $candLng;
            }
        }

        if ($lat === null || $lng === null) {
            return null;
        }

        // Extract Google Maps star rating and reviews count: e.g. ],4.300000190734863,"80 reviews"
        $googleRating = null;
        $googleReviewsCount = null;
        if (preg_match('~\],(\d(?:\.\d+)?),"([0-9,.]+)\s*(?:reviews?|ulasan)"~i', $html, $rm)) {
            $rVal = round((float)$rm[1], 1);
            if ($rVal >= 1.0 && $rVal <= 5.0) {
                $googleRating = $rVal;
            }
            $digits = preg_replace('/[^0-9]/', '', $rm[2]);
            if ($digits !== '') {
                $googleReviewsCount = (int)$digits;
            }
        }

        // Extract place name from embed HTML if present
        $placeName = null;
        if (preg_match('~class="place-name"[^>]*>([^<]+)<~i', $html, $pm)) {
            $candName = trim(html_entity_decode($pm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (self::isUsablePlaceName($candName)) {
                $placeName = mb_strimwidth($candName, 0, 150, '');
            }
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'place_name' => $placeName,
            'google_rating' => $googleRating,
            'google_reviews_count' => $googleReviewsCount,
        ];
    }

    public static function parseCoordsFromString(string $str): ?array
    {
        // 1. !3d-6.123456!4d106.123456 (Exact Google Maps pin data — highest priority)
        if (preg_match('~!3d(-?\d+\.\d{3,})!4d(-?\d+\.\d{3,})~', $str, $matches)) {
            $lat = round((float)$matches[1], 7);
            $lng = round((float)$matches[2], 7);
            if (self::isValidLatLng($lat, $lng)) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }

        // 2. @-6.123456,106.123456
        if (preg_match('~@(-?\d+\.\d{3,}),\+?(-?\d+\.\d{3,})~', $str, $matches)) {
            $lat = round((float)$matches[1], 7);
            $lng = round((float)$matches[2], 7);
            if (self::isValidLatLng($lat, $lng)) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }

        // 3. Query params: ?q=-6.123456,106.123456 or query= / ll= / center= / destination=
        if (preg_match('~[?&](?:q|query|ll|center|sll|destination|origin|daddr|saddr)=(-?\d+\.\d{3,})(?:%2C|,)(?:\+|%20|%2B|\s)*(-?\d+\.\d{3,})~i', $str, $matches)) {
            $lat = round((float)$matches[1], 7);
            $lng = round((float)$matches[2], 7);
            if (self::isValidLatLng($lat, $lng)) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }

        $decoded = rawurldecode(str_replace('+', ' ', $str));

        // 4. /place/.../-6.1234,106.1234 or /search/-6.1234, 106.1234
        if (preg_match('~/(?:place/[^/?#]+|search)/(-?\d+\.\d{3,})\s*,\s*\+?(-?\d+\.\d{3,})~i', $decoded, $matches)) {
            $lat = round((float)$matches[1], 7);
            $lng = round((float)$matches[2], 7);
            if (self::isValidLatLng($lat, $lng)) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }

        // 5. DMS format (e.g. 6°34'17.2"S 106°47'57.0"E)
        $dms = self::parseDmsFromString($decoded);
        if ($dms !== null) {
            return $dms;
        }

        // 6. Raw coordinate pair in URL path or query
        if (preg_match('~(?<![0-9.])(-?\d{1,2}\.\d{4,})\s*,\s*\+?(-?\d{1,3}\.\d{4,})(?![0-9.])~', $decoded, $matches)) {
            $lat = round((float)$matches[1], 7);
            $lng = round((float)$matches[2], 7);
            if (self::isValidLatLng($lat, $lng)) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }

        return null;
    }

    private static function parseDmsFromString(string $str): ?array
    {
        $pattern = '~(\d{1,2})°\s*(\d{1,2})\'\s*(\d{1,2}(?:\.\d+)?)"?\s*([NS])\s*[, ]+\s*(\d{1,3})°\s*(\d{1,2})\'\s*(\d{1,2}(?:\.\d+)?)"?\s*([EW])~iu';
        if (!preg_match($pattern, $str, $m)) {
            return null;
        }

        $lat = (int)$m[1] + ((int)$m[2] / 60) + ((float)$m[3] / 3600);
        if (strtoupper($m[4]) === 'S') {
            $lat = -$lat;
        }

        $lng = (int)$m[5] + ((int)$m[6] / 60) + ((float)$m[7] / 3600);
        if (strtoupper($m[8]) === 'W') {
            $lng = -$lng;
        }

        $lat = round($lat, 7);
        $lng = round($lng, 7);

        return self::isValidLatLng($lat, $lng) ? ['lat' => $lat, 'lng' => $lng] : null;
    }

    private static function isValidLatLng(float $lat, float $lng): bool
    {
        if ($lat === 0.0 && $lng === 0.0) {
            return false;
        }
        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0;
    }

    /**
     * Converts a 64-bit hexadecimal string to an unsigned 64-bit decimal string (CID).
     */
    private static function hex64ToDecimal(string $hex): string
    {
        $hex = preg_replace('~^0x~i', '', trim($hex));
        if ($hex === '' || !ctype_xdigit($hex)) {
            return '0';
        }

        $hex = str_pad(strtolower($hex), 16, '0', STR_PAD_LEFT);
        if (PHP_INT_SIZE >= 8) {
            $unpacked = unpack('J', hex2bin($hex));
            if ($unpacked && isset($unpacked[1])) {
                return sprintf('%u', $unpacked[1]);
            }
        }

        // Portable arbitrary-precision fallback for 32-bit PHP without extensions
        $dec = '0';
        $len = strlen($hex);
        for ($i = 0; $i < $len; $i++) {
            $carry = hexdec($hex[$i]);
            $out = '';
            for ($j = strlen($dec) - 1; $j >= 0; $j--) {
                $prod = ((int)$dec[$j] * 16) + $carry;
                $out = ($prod % 10) . $out;
                $carry = intdiv($prod, 10);
            }
            while ($carry > 0) {
                $out = ($carry % 10) . $out;
                $carry = intdiv($carry, 10);
            }
            $dec = ltrim($out, '0') ?: '0';
        }
        return $dec;
    }

    private static function httpGet(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            $opts = [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_USERAGENT => self::USER_AGENT,
                CURLOPT_SSL_VERIFYPEER => false,
            ];
            if (defined('CURL_IPRESOLVE_V4')) {
                $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
            }
            curl_setopt_array($ch, $opts);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ($res !== false && $code >= 200 && $code < 400) ? (string)$res : null;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'follow_location' => 1,
                'max_redirects' => 4,
                'timeout' => 8,
                'header' => 'User-Agent: ' . self::USER_AGENT . "\r\n",
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        $res = @file_get_contents($url, false, $context);
        return $res !== false ? $res : null;
    }
}
