<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Identitas kantor pemakai aplikasi (satu baris, id = 1).
 *
 * Dipakai lewat helper global kantor(), mis. kantor('kota') atau kantor()->kopKanwil().
 */
class ProfilKantor extends Model
{
    use LogsActivity;

    protected $table = 'profil_kantor';

    public const CACHE_KEY = 'profil-kantor';

    /** Logo bawaan bila kantor belum mengunggah logo sendiri. */
    public const LOGO_BAWAAN = 'assets/img/logo-bc-banda-aceh.png';

    /** Disk & folder penyimpanan logo unggahan (privat, disajikan lewat route). */
    public const LOGO_DISK = 'local';

    protected $fillable = [
        'nama_aplikasi',
        'nama_kanwil',
        'nama_kantor',
        'nama_kantor_sedang',
        'nama_kantor_singkat',
        'alamat',
        'telepon',
        'faksimile',
        'laman',
        'kontak_layanan',
        'surel',
        'kota',
        'kode_nomor_kantor',
        'kode_nomor_seksi',
        'jabatan_kepala_seksi',
        'lokasi_tugas',
        'lokasi_tugas_singkat',
        'logo_path',
    ];

    /**
     * Label tiap isian, dipakai di form Profil Kantor, perintah p2:install, dan validasi.
     */
    public const LABEL = [
        'nama_aplikasi' => 'Nama Aplikasi',
        'nama_kanwil' => 'Nama Kantor Wilayah',
        'nama_kantor' => 'Nama Kantor (lengkap)',
        'nama_kantor_sedang' => 'Nama Kantor (sedang)',
        'nama_kantor_singkat' => 'Nama Kantor (singkat)',
        'alamat' => 'Alamat',
        'telepon' => 'Telepon',
        'faksimile' => 'Faksimile',
        'laman' => 'Laman',
        'kontak_layanan' => 'Pusat Kontak Layanan',
        'surel' => 'Surel',
        'kota' => 'Kota (tempat tanda tangan)',
        'kode_nomor_kantor' => 'Kode Nomor Kantor',
        'kode_nomor_seksi' => 'Kode Nomor Seksi',
        'jabatan_kepala_seksi' => 'Jabatan Kepala Seksi',
        'lokasi_tugas' => 'Lokasi Tugas (lengkap)',
        'lokasi_tugas_singkat' => 'Lokasi Tugas (singkat)',
    ];

    /** Isian yang wajib diisi. */
    public const WAJIB = [
        'nama_aplikasi', 'nama_kanwil', 'nama_kantor', 'nama_kantor_sedang', 'nama_kantor_singkat',
        'alamat', 'kota', 'kode_nomor_kantor', 'kode_nomor_seksi', 'jabatan_kepala_seksi',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Profil kantor yang berlaku (dari cache). Kalau tabel belum ada (mis. sebelum
     * migrate), kembalikan instance berisi nilai kosong supaya view tidak error.
     */
    public static function current(): self
    {
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached instanceof self) {
            return $cached;
        }

        // Jangan cache instance kosong: tabel bisa saja baru dibuat sesaat lagi (migrate).
        $profil = Schema::hasTable('profil_kantor') ? self::query()->find(1) : null;
        if (! $profil) {
            return new self;
        }

        Cache::forever(self::CACHE_KEY, $profil);

        return $profil;
    }

    /** Aturan validasi untuk form / perintah install. */
    public static function rules(): array
    {
        $rules = [];
        foreach (array_keys(self::LABEL) as $field) {
            $rules[$field] = (in_array($field, self::WAJIB, true) ? 'required' : 'nullable').'|string|max:255';
        }
        $rules['kode_nomor_kantor'] = 'required|string|max:50|regex:/^[A-Za-z0-9.\-]+$/';
        $rules['kode_nomor_seksi'] = 'required|string|max:50|regex:/^[A-Za-z0-9.\-]+$/';
        $rules['surel'] = 'nullable|email|max:255';

        return $rules;
    }

    // ------------------------------------------------------------------
    // Kop surat
    // ------------------------------------------------------------------

    public function kopKanwil(): string
    {
        return mb_strtoupper((string) $this->nama_kanwil);
    }

    public function kopKantor(): string
    {
        return mb_strtoupper((string) $this->nama_kantor);
    }

    /**
     * Baris kontak kop surat, mis. "TELEPON (0651) 43137; FAKSIMILE ...; SUREL ...".
     * Isian yang kosong dilewati.
     */
    public function kopKontak(): string
    {
        $bagian = array_filter([
            $this->telepon ? 'TELEPON '.$this->telepon : null,
            $this->faksimile ? 'FAKSIMILE '.$this->faksimile : null,
            $this->laman ? 'LAMAN '.$this->laman : null,
            $this->kontak_layanan ? 'PUSAT KONTAK LAYANAN '.$this->kontak_layanan : null,
            $this->surel ? 'SUREL '.$this->surel : null,
        ]);

        return implode('; ', $bagian);
    }

    // ------------------------------------------------------------------
    // Penomoran dokumen
    // ------------------------------------------------------------------

    /**
     * Susun nomor dokumen. $tingkat 'kantor' memakai kode kantor (mis. KBC.0102,
     * dipakai SBP & LPT), 'seksi' memakai kode seksi (mis. KBC.010202, dipakai BA &
     * rangkaian penyidikan). $sisipan opsional disisipkan setelah nomor urut,
     * mis. "RIKSA" → "BA-1/RIKSA/KBC.010202/2026".
     */
    public function nomor(string $prefix, int|string $urut, int|string $tahun, string $tingkat = 'seksi', ?string $sisipan = null): string
    {
        $kode = $tingkat === 'kantor' ? $this->kode_nomor_kantor : $this->kode_nomor_seksi;
        $tengah = $sisipan !== null && $sisipan !== '' ? "/{$sisipan}" : '';

        return "{$prefix}-{$urut}{$tengah}/{$kode}/{$tahun}";
    }

    // ------------------------------------------------------------------
    // Logo
    // ------------------------------------------------------------------

    public function punyaLogoUnggahan(): bool
    {
        return $this->logo_path && Storage::disk(self::LOGO_DISK)->exists($this->logo_path);
    }

    /** Path absolut file logo, untuk DomPDF (public_path / storage path). */
    public function logoFilePath(): string
    {
        if ($this->punyaLogoUnggahan()) {
            return Storage::disk(self::LOGO_DISK)->path($this->logo_path);
        }

        return public_path(self::LOGO_BAWAAN);
    }

    /** URL logo untuk tampilan web. */
    public function logoUrl(): string
    {
        if ($this->punyaLogoUnggahan()) {
            return route('profil-kantor.logo', ['v' => optional($this->updated_at)->timestamp]);
        }

        return asset(self::LOGO_BAWAAN);
    }
}
