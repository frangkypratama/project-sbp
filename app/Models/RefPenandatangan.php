<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Petugas default per peran pada dokumen penyidikan (LPHP s.d. LHP). Hanya dipakai
 * untuk mengisi awal form create; dokumen yang sudah tersimpan tidak terpengaruh.
 */
class RefPenandatangan extends Model
{
    use LogsActivity;

    protected $table = 'ref_penandatangan';

    protected $fillable = [
        'dokumen',
        'peran',
        'petugas_id',
    ];

    /**
     * Daftar dokumen dan perannya. Nama peran + '_id' = nama kolom/field di form dokumen.
     */
    public const DOKUMEN = [
        'lphp' => [
            'label' => 'LPHP',
            'peran' => [
                'konseptor' => 'Konseptor LPHP',
                'pemeriksa' => 'Pemeriksa Bea dan Cukai Ahli Pertama',
                'pengampu' => 'Pengampu Pejabat Penyusun LPHP',
            ],
        ],
        'lp' => [
            'label' => 'Laporan Pelanggaran (LP)',
            'peran' => [
                'pejabat_penerbit' => 'Pejabat Penerbit LP',
            ],
        ],
        'lpp' => [
            'label' => 'LPP',
            'peran' => [
                'konseptor' => 'Konseptor LPP',
                'pemeriksa' => 'Pemeriksa Bea dan Cukai',
                'pengampu' => 'Kepala Seksi Penindakan dan Penyidikan',
            ],
        ],
        'lpf' => [
            'label' => 'LPF',
            'peran' => [
                'konseptor' => 'Konseptor LPF',
                'pemeriksa' => 'Pemeriksa Bea dan Cukai',
                'pengampu' => 'Kepala Seksi Penindakan dan Penyidikan',
            ],
        ],
        'split' => [
            'label' => 'SPLIT',
            'peran' => [
                'petugas2' => 'Petugas 2 (Pelaksana)',
                'petugas1' => 'Petugas 1 (Penanggung Jawab)',
                'penerbit' => 'Kepala Seksi Penindakan dan Penyidikan',
            ],
        ],
        'lhp' => [
            'label' => 'LHP',
            'peran' => [
                'konseptor' => 'Konseptor LHP',
                'pemeriksa' => 'Pemeriksa Bea dan Cukai',
                'pengampu' => 'Kepala Seksi Penindakan dan Penyidikan',
            ],
        ],
    ];

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class);
    }

    /**
     * Nilai awal field petugas untuk form create sebuah dokumen, mis. ['konseptor_id' => 3].
     * Petugas yang sudah dihapus (soft delete) diabaikan.
     *
     * @return array<string, int>
     */
    public static function defaultUntuk(string $dokumen): array
    {
        return self::where('dokumen', $dokumen)
            ->whereIn('peran', array_keys(self::DOKUMEN[$dokumen]['peran']))
            ->whereHas('petugas')
            ->pluck('petugas_id', 'peran')
            ->mapWithKeys(fn ($petugasId, $peran) => [$peran . '_id' => $petugasId])
            ->all();
    }
}
