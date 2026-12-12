<?php

namespace App\Helpers;

use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Satu-satunya tempat yang mengatur ukuran kertas F4 untuk cetak dokumen PDF.
 *
 * Template Blade TIDAK boleh menulis `@page { size: ... }` (kecuali dokumen
 * yang memang beda ukuran, mis. lampiran landscape) karena CSS itu akan
 * menimpa setPaper(). Template cukup mengatur `margin` di @page.
 */
class CetakF4Pdf
{
    /** F4/Folio yang dipakai aplikasi: 215mm x 330mm (= 609.45 x 935.43 pt). */
    public const PAPER_F4 = [0, 0, 609.45, 935.43];

    public const ORIENTASI = 'portrait';

    /** Render view ke instance DomPDF berkertas F4 (untuk ->save() / ->output()). */
    public static function make(string $view, array $data = [])
    {
        return Pdf::loadView($view, $data)->setPaper(self::PAPER_F4, self::ORIENTASI);
    }

    /** Render view F4 dan tampilkan inline di browser. */
    public static function stream(string $view, array $data, string $filename)
    {
        return self::make($view, $data)->stream($filename);
    }

    /** Nomor dokumen -> nama file aman ("A/1/2025" => "A-1-2025.pdf"). */
    public static function namaFile(string $nomor, string $prefix = ''): string
    {
        return $prefix . str_replace('/', '-', $nomor) . '.pdf';
    }
}
