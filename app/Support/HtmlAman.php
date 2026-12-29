<?php

namespace App\Support;

/**
 * Pesan sukses/galat boleh memuat sedikit format (tebal, baris baru, daftar), tapi tidak boleh memuat
 * skrip atau atribut berbahaya. Semua tag lain dibuang; atribut dibuang kecuali class pada span.
 */
class HtmlAman
{
    private const TAG_BOLEH = '<strong><b><em><i><br><span><ul><ol><li><small><code>';

    public static function bersih($teks): string
    {
        $teks = strip_tags((string) $teks, self::TAG_BOLEH);

        // buang semua atribut; hanya class berisi huruf, angka, spasi, strip, garis bawah yang dipertahankan
        return preg_replace_callback(
            '/<\s*(\/?)\s*([a-z0-9]+)([^>]*)>/i',
            function ($m) {
                $tutup = $m[1];
                $tag   = strtolower($m[2]);
                $class = '';
                if ($tutup === '' && preg_match('/\bclass\s*=\s*("([A-Za-z0-9 _\-]*)"|\'([A-Za-z0-9 _\-]*)\')/', $m[3], $c)) {
                    $class = ' class="' . ($c[2] !== '' ? $c[2] : ($c[3] ?? '')) . '"';
                }
                $mandiri = ($tutup === '' && preg_match('#/\s*$#', $m[3])) ? ' /' : '';

                return '<' . $tutup . $tag . $class . $mandiri . '>';
            },
            $teks
        );
    }
}
