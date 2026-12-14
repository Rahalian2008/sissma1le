<?php

namespace App\Support;

class CbtContentRenderer
{
    public const ARABIC_REGEX = '/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';

    /**
     * Render teks soal/stimulus/opsi secara aman dengan dukungan gambar [IMG:...], arah teks Arab/Al-Qur'an, dan baris baru.
     */
    public static function toSafeHtml(?string $raw, string $imgClass = 'my-2 max-h-72 rounded-xl border border-slate-200 dark:border-slate-700 object-contain block'): string
    {
        if ($raw === null || trim($raw) === '') {
            return '';
        }

        $parts = preg_split('/(\[IMG:\/storage\/cbt_questions\/[a-zA-Z0-9_\/\.-]+\.(?:png|jpe?g|gif|webp)\])/i', $raw, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return nl2br(e($raw), false);
        }

        $out = '';
        foreach ($parts as $part) {
            if (preg_match('/^\[IMG:(\/storage\/cbt_questions\/[a-zA-Z0-9_\/\.-]+\.(?:png|jpe?g|gif|webp))\]$/i', $part, $m)) {
                $safeSrc = e($m[1]);
                $safeCls = e($imgClass);
                $out .= "<img src=\"{$safeSrc}\" alt=\"Gambar Soal\" class=\"{$safeCls}\">";

                continue;
            }

            $lines = preg_split("/\r\n|\n|\r/", $part) ?: [$part];
            $renderedLines = [];
            foreach ($lines as $line) {
                $escaped = e($line);
                if (preg_match(self::ARABIC_REGEX, $line) === 1) {
                    $renderedLines[] = '<span dir="auto" class="cbt-arabic-text inline-block max-w-full">'.$escaped.'</span>';
                } else {
                    $renderedLines[] = $escaped;
                }
            }

            $out .= implode("<br>\n", $renderedLines);
        }

        return $out;
    }

    /**
     * Deteksi apakah teks mengandung huruf Arab / Al-Qur'an.
     */
    public static function containsArabic(?string $text): bool
    {
        if ($text === null || $text === '') {
            return false;
        }

        return preg_match(self::ARABIC_REGEX, $text) === 1;
    }

    /**
     * Bersihkan token gambar untuk ekspor teks biasa (seperti Excel).
     */
    public static function stripImageTokens(?string $raw): string
    {
        if ($raw === null) {
            return '';
        }

        $clean = preg_replace('/\[IMG:[^\]]+\]/i', '[Gambar]', $raw);

        return trim((string) $clean);
    }
}
