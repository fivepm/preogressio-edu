<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class QuestionHtmlSanitizer
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowRelativeMedias(true)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('sub')
            ->allowElement('sup')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('code')
            ->allowElement('pre')
            ->allowElement('span')
            ->allowElement('div')
            ->allowElement('table')
            ->allowElement('thead')
            ->allowElement('tbody')
            ->allowElement('tr')
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('img', ['src', 'alt'])
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('iframe')
            ->dropElement('object')
            ->dropElement('embed')
            ->dropElement('form')
            ->dropElement('input')
            ->dropElement('button')
            ->dropElement('svg')
            ->dropElement('a');

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $trimmed = trim($html);
        if ($trimmed === '') {
            return null;
        }

        $clean = trim($this->sanitizer->sanitize($trimmed));
        $clean = $this->filterAllowedInlineImages($clean);

        return self::hasVisibleText($clean) ? $clean : null;
    }

    public static function hasVisibleText(?string $html): bool
    {
        if ($html === null) {
            return false;
        }

        if (QuestionMediaService::extractInlinePaths($html) !== []) {
            return true;
        }

        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\x{00A0}|\s+/u', '', $plain) ?? '';

        return $plain !== '';
    }

    /**
     * Hanya izinkan tag <img> dengan src gambar inline privat milik aplikasi ini.
     * Tag <img> dengan URL eksternal, data URI, atau path lain akan dibuang.
     */
    private function filterAllowedInlineImages(string $html): string
    {
        if (! str_contains($html, '<img')) {
            return $html;
        }

        return (string) preg_replace_callback('/<img\b[^>]*>/i', static function (array $match): string {
            $tag = $match[0];
            if (! preg_match('/\bsrc=(["\'])(\/media\/soal\/inline\/[A-Za-z0-9\-]+\.(?:jpg|png|webp))\1/i', $tag, $srcMatch)) {
                return '';
            }

            $src = $srcMatch[2];
            $alt = '';
            if (preg_match('/\balt=(["\'])(.*?)\1/i', $tag, $altMatch)) {
                $alt = htmlspecialchars(html_entity_decode($altMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            return $alt !== ''
                ? '<img src="'.$src.'" alt="'.$alt.'">'
                : '<img src="'.$src.'" alt="Gambar soal">';
        }, $html);
    }
}
