<?php

namespace App\Models;

use App\Traits\Cacheable;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * Referensi Kota/Kabupaten beserta daftar kecamatannya (kolom JSON).
 *
 * @property int $id
 * @property string $nama
 * @property array<int, string> $kecamatan
 * @property int $urutan
 */
class RefKota extends Model
{
    use Cacheable, LogsActivity;

    protected $table = 'ref_kota';

    protected $fillable = ['nama', 'kecamatan', 'urutan'];

    protected $casts = [
        'kecamatan' => 'array',
        'urutan' => 'integer',
    ];

    protected static function cacheOrderBy(): ?string
    {
        return 'urutan';
    }

    /** Daftar kecamatan untuk satu nama kota (kosong bila kota tidak dikenal). */
    public static function kecamatanUntuk(?string $kota): array
    {
        if ($kota === null || $kota === '') {
            return [];
        }

        return static::cached()->firstWhere('nama', $kota)?->kecamatan ?? [];
    }

    /**
     * Ubah teks satu-kecamatan-per-baris (atau dipisah koma) menjadi array rapi:
     * spasi dipangkas, baris kosong & duplikat dibuang, urutan asli dipertahankan.
     */
    public static function parseKecamatan(?string $teks): array
    {
        $bagian = preg_split('/[\r\n,]+/', (string) $teks) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $bagian), fn ($v) => $v !== '')));
    }
}
