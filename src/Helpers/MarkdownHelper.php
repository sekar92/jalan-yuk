<?php

namespace App\Helpers;

class MarkdownHelper
{
    /**
     * Renders lightweight, XSS-safe Markdown into clean Tailwind-styled HTML.
     * Supports headings (##, ###), bold (**text**), italic (*text*), inline code (`code`),
     * links ([label](url)), images (![alt](url)), and bullet/numbered lists.
     */
    public static function render(string $text): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($normalized === '') {
            return '';
        }

        $lines = explode("\n", $normalized);
        $html = [];
        $inUl = false;
        $inOl = false;
        $paragraphLines = [];

        $flushParagraph = static function () use (&$paragraphLines, &$html): void {
            if (empty($paragraphLines)) {
                return;
            }
            $joined = implode("<br>\n", array_map([self::class, 'renderInline'], $paragraphLines));
            $html[] = '<p class="leading-relaxed">' . $joined . '</p>';
            $paragraphLines = [];
        };

        $closeLists = static function () use (&$inUl, &$inOl, &$html): void {
            if ($inUl) {
                $html[] = '</ul>';
                $inUl = false;
            }
            if ($inOl) {
                $html[] = '</ol>';
                $inOl = false;
            }
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                $flushParagraph();
                $closeLists();
                continue;
            }

            if (preg_match('/^###\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeLists();
                $html[] = '<h3 class="text-base font-bold text-slate-900 mt-3 mb-1">' . self::renderInline($m[1]) . '</h3>';
                continue;
            }

            if (preg_match('/^##\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeLists();
                $html[] = '<h2 class="text-lg font-extrabold text-slate-900 mt-4 mb-1.5">' . self::renderInline($m[1]) . '</h2>';
                continue;
            }

            if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inOl) {
                    $html[] = '</ol>';
                    $inOl = false;
                }
                if (!$inUl) {
                    $html[] = '<ul class="list-disc pl-5 space-y-1 my-2">';
                    $inUl = true;
                }
                $html[] = '<li>' . self::renderInline($m[1]) . '</li>';
                continue;
            }

            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($inUl) {
                    $html[] = '</ul>';
                    $inUl = false;
                }
                if (!$inOl) {
                    $html[] = '<ol class="list-decimal pl-5 space-y-1 my-2">';
                    $inOl = true;
                }
                $html[] = '<li>' . self::renderInline($m[1]) . '</li>';
                continue;
            }

            $closeLists();
            $paragraphLines[] = $trimmed;
        }

        $flushParagraph();
        $closeLists();

        return implode("\n", $html);
    }

    /**
     * Renders inline Markdown (bold, italic, inline code, images, links) safely.
     */
    public static function renderInline(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // 1. Images: ![alt](url)
        $escaped = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', static function (array $m): string {
            $alt = $m[1];
            $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            if (!self::isSafeUrl($url, false)) {
                return $m[0];
            }
            return '<img src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="' . $alt . '" class="rounded-2xl max-w-full h-auto my-2 border border-slate-200 shadow-sm" loading="lazy">';
        }, $escaped);

        // 2. Links: [label](url)
        $escaped = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function (array $m): string {
            $label = $m[1];
            $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            if (!self::isSafeUrl($url, true)) {
                return $label;
            }
            $isExternal = (bool)preg_match('~^https?://~i', $url);
            $attrs = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $attrs . ' class="text-blue-600 hover:underline font-semibold">' . $label . '</a>';
        }, $escaped);

        // 3. Inline code: `code`
        $escaped = preg_replace('/`([^`]+)`/', '<code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-mono">$1</code>', $escaped);

        // 4. Bold: **text** or __text__
        $escaped = preg_replace('/\*\*([^*]+)\*\*/', '<strong class="font-bold text-slate-900">$1</strong>', $escaped);
        $escaped = preg_replace('/__([^_]+)__/', '<strong class="font-bold text-slate-900">$1</strong>', $escaped);

        // 5. Italic: *text* or _text_
        $escaped = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em class="italic">$1</em>', $escaped);
        $escaped = preg_replace('/(?<!\w)_([^_]+)_(?!\w)/', '<em class="italic">$1</em>', $escaped);

        return $escaped;
    }

    private static function isSafeUrl(string $url, bool $allowMailto): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//');
        }
        if (preg_match('~^https?://~i', $url)) {
            return true;
        }
        if ($allowMailto && preg_match('~^mailto:~i', $url)) {
            return true;
        }
        return false;
    }
}
