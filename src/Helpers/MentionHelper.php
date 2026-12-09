<?php

namespace App\Helpers;

class MentionHelper
{
    /**
     * Extracts unique valid @usernames from comment text.
     *
     * @return string[]
     */
    public static function extractUsernames(string $text): array
    {
        if (!preg_match_all('/(?<!\w)@([a-zA-Z0-9_.-]{2,50})/', $text, $matches)) {
            return [];
        }
        return array_values(array_unique($matches[1]));
    }

    /**
     * Escapes comment text safely (anti-XSS), preserves newlines, and links @username mentions to /u/{username}.
     */
    public static function renderComment(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $linked = preg_replace_callback(
            '/(?<![a-zA-Z0-9_.-])@([a-zA-Z0-9_.-]{2,50})/',
            static function (array $m): string {
                $uname = $m[1];
                return '<a href="/u/' . urlencode($uname) . '" class="font-semibold text-blue-600 hover:underline">@' . $uname . '</a>';
            },
            $escaped
        );
        return nl2br($linked);
    }
}
