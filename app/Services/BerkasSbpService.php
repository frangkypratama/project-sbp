<?php

namespace App\Services;

use App\Helpers\CetakF4Pdf;
use App\Models\Lhp;
use App\Models\Lp;
use App\Models\Lpf;
use App\Models\Lphp;
use App\Models\Lpp;
use App\Models\Sbp;
use App\Models\Split;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Daftar dokumen berkas satu SBP (Checklist, LPHP, LP, LPP, LPF, SPLIT, LHP)
 * dan penggabungannya menjadi satu PDF. Urutan di sini = urutan cetak.
 */
class BerkasSbpService
{
    /** Kunci => [label, view]. */
    private const DOKUMEN = [
        'checklist' => ['Checklist Kelengkapan', 'templatecetak.template-checklist-sbp'],
        'lphp' => ['LPHP', 'templatecetak.template-lphp'],
        'lp' => ['LP', 'templatecetak.template-lp'],
        'lpp' => ['LPP', 'templatecetak.template-lpp'],
        'lpf' => ['LPF', 'templatecetak.template-lpf'],
        'split' => ['SPLIT', 'templatecetak.template-split'],
        'lhp' => ['LHP', 'templatecetak.template-lhp'],
    ];

    public static function kunci(): array
    {
        return array_keys(self::DOKUMEN);
    }

    /**
     * Daftar dokumen untuk SBP ini. `ada` = false bila dokumennya belum dibuat.
     * Checklist selalu ada karena isinya dihitung dari data SBP.
     */
    public function daftar(Sbp $sbp): array
    {
        $rantai = $this->rantai($sbp);

        $meta = [
            'checklist' => [null, null],
            'lphp' => [$rantai['lphp']?->nomor_lphp, $rantai['lphp']?->tanggal_lphp],
            'lp' => [$rantai['lp']?->nomor_lp, $rantai['lp']?->tanggal_lp],
            'lpp' => [$rantai['lpp']?->nomor_lpp, $rantai['lpp']?->tanggal_lpp],
            'lpf' => [$rantai['lpf']?->nomor_lpf, $rantai['lpf']?->tanggal_lpf],
            'split' => [$rantai['split']?->nomor_split, $rantai['split']?->tanggal_split],
            'lhp' => [$rantai['lhp']?->nomor_lhp, $rantai['lhp']?->tanggal_lhp],
        ];

        $daftar = [];
        foreach (self::DOKUMEN as $kunci => [$label, $view]) {
            $daftar[$kunci] = [
                'kunci' => $kunci,
                'label' => $label,
                'nomor' => $meta[$kunci][0],
                'tanggal' => $meta[$kunci][1],
                'ada' => $kunci === 'checklist' || $rantai[$kunci] !== null,
            ];
        }

        return $daftar;
    }

    /** Kunci dokumen yang sudah jadi, sesuai urutan cetak. */
    public function kunciTersedia(Sbp $sbp): array
    {
        return array_keys(array_filter($this->daftar($sbp), fn ($d) => $d['ada']));
    }

    /**
     * Gabungkan dokumen terpilih jadi satu PDF (string). Dokumen yang belum jadi
     * atau tidak dikenal dilewati; urutan selalu mengikuti urutan cetak baku.
     * Mengembalikan null bila tidak ada satu pun yang bisa dicetak.
     */
    public function gabung(Sbp $sbp, array $kunciDipilih): ?string
    {
        $tersedia = array_intersect($this->kunciTersedia($sbp), $kunciDipilih);
        if ($tersedia === []) {
            return null;
        }

        $rantai = $this->rantai($sbp);
        $fpdi = new Fpdi();

        // Tiap dokumen dirender terpisah dengan template-nya sendiri lalu halamannya
        // digabung (bukan satu HTML besar) supaya CSS antar-template tidak bertabrakan.
        foreach ($tersedia as $kunci) {
            $data = $kunci === 'checklist'
                ? ['sbp' => $sbp, 'checklistItems' => $this->susunItem($sbp, $rantai)]
                : [$kunci => $rantai[$kunci]];

            $isi = CetakF4Pdf::make(self::DOKUMEN[$kunci][1], $data)->output();
            $jumlah = $fpdi->setSourceFile(StreamReader::createByString($isi));

            for ($hal = 1; $hal <= $jumlah; $hal++) {
                $templateId = $fpdi->importPage($hal);
                $ukuran = $fpdi->getTemplateSize($templateId);
                $fpdi->AddPage($ukuran['orientation'], $ukuran);
                $fpdi->useTemplate($templateId);
            }
        }

        return $fpdi->Output('S');
    }

    /** Item checklist (sama dengan isi PDF checklist); item yang punya 'kunci' bisa dicetak sebagai dokumen. */
    public function itemChecklist(Sbp $sbp, ?array $rantai = null): array
    {
        return $this->susunItem($sbp, $rantai ?? $this->rantai($sbp));
    }

    public function namaFile(Sbp $sbp, array $kunciDipilih): string
    {
        $nomor = str_replace('/', '-', $sbp->nomor_sbp);
        $semua = count($kunciDipilih) === 1 ? strtoupper($kunciDipilih[0]) : 'Berkas';

        return "{$semua} {$nomor}.pdf";
    }

    /** Dokumen rantai penyidikan milik SBP (null bila belum dibuat), dengan relasi yang dibutuhkan template. */
    private function rantai(Sbp $sbp): array
    {
        $lphp = Lphp::with(['sbp.petugas1', 'sbp.petugas2', 'konseptor', 'pengampu', 'pemeriksa'])
            ->where('sbp_id', $sbp->id)->first();
        $lp = $lphp ? Lp::with(['lphp.sbp.petugas1', 'lphp.sbp.petugas2', 'lphp.konseptor', 'pejabatPenerbit'])
            ->where('lphp_id', $lphp->id)->first() : null;
        $lpp = $lp ? Lpp::with(['lp.lphp.sbp.petugas1', 'lp.lphp.sbp.petugas2', 'lp.pejabatPenerbit', 'konseptor', 'pengampu', 'pemeriksa'])
            ->where('lp_id', $lp->id)->first() : null;
        $lpf = $lpp ? Lpf::with(['lpp.lp.lphp.sbp', 'konseptor', 'pengampu', 'pemeriksa'])
            ->where('lpp_id', $lpp->id)->first() : null;
        $split = $lpf ? Split::with(['lpf.lpp.lp.lphp.sbp', 'petugas1', 'petugas2', 'penerbit'])
            ->where('lpf_id', $lpf->id)->first() : null;
        $lhp = $split ? Lhp::with(['split.lpf.lpp.lp.lphp.sbp', 'konseptor', 'pengampu', 'pemeriksa'])
            ->where('split_id', $split->id)->first() : null;

        return compact('lphp', 'lp', 'lpp', 'lpf', 'split', 'lhp');
    }

    private function susunItem(Sbp $sbp, array $rantai): array
    {
        return [
            ['nama' => 'SURAT TUGAS (INTELIJEN)', 'status' => false],
            ['nama' => 'LAPORAN PELAKSANAAN TUGAS (INTELIJEN)', 'status' => false],
            ['nama' => 'LEMBAR PENGUMPULAN DAN PENILAIAN INFORMASI (LPPI)', 'status' => false],
            ['nama' => 'LEMBAR KERJA ANALISIS INTELIJEN (LKAI)', 'status' => false],
            ['nama' => 'NOTA HASIL INTELIJEN (NHI)', 'status' => false],
            ['nama' => 'NOTA INFORMASI (NI)', 'status' => false],
            ['nama' => 'LEMBAR INFORMasi (LI-1)', 'status' => false],
            ['nama' => 'LEMBAR ANALISIS PRAPENINDAKAN (LAP)', 'status' => false],
            ['nama' => 'NOTA PENGEMBALIAN INFORMASI (NPI)', 'status' => false],
            ['nama' => 'MEMO PELIMPAHAN PENINDAKAN (MPP)', 'status' => false],
            ['nama' => 'SURAT PERINTAH (PENINDAKAN)*', 'status' => !empty($sbp->nomor_surat_perintah)],
            ['nama' => 'BERITA ACARA PEMERIKSAAN*', 'status' => !empty($sbp->nomor_ba_riksa)],
            ['nama' => 'BERITA ACARA PENGAMBILAN CONTOH BARANG', 'status' => false],
            ['nama' => 'BERITA ACARA PENEGAHAN*', 'status' => !empty($sbp->nomor_ba_tegah)],
            ['nama' => 'BERITA ACARA PENYEGELAN*', 'status' => !empty($sbp->nomor_ba_segel)],
            ['nama' => 'BERITA ACARA PENGAMBILAN DOKUMENTASI', 'status' => false],
            ['nama' => 'BERITA ACARA MEMBAWA SARANA PENGANGKUT DAN/ATAU BARANG', 'status' => false],
            ['nama' => 'SURAT BUKTI PENINDAKAN (SBP)*', 'status' => !empty($sbp->nomor_sbp)],
            ['nama' => 'BERITA ACARA PENOLAKAN TANDA TANGAN SURAT BUKTI PENINDAKAN', 'status' => false],
            ['nama' => 'BERITA ACARA PENOLAKAN TANDA TANGAN TERHADAP BERITA ACARA PENOLAKAN TANDA TANGAN SURAT BUKTI PENINDAKAN', 'status' => false],
            ['nama' => 'PENINDAKAN SEGERA', 'status' => false],
            ['nama' => 'LAPORAN PELAKSANAAN TUGAS (LPT)*', 'status' => !empty($sbp->lpt)],
            ['nama' => 'LAPORAN DAN PENENTUAN HASIL PENINDAKAN (LPHP)*', 'status' => !empty($rantai['lphp']), 'kunci' => 'lphp'],
            ['nama' => 'LAPORAN PELANGGARAN (LP)*', 'status' => !empty($rantai['lp']), 'kunci' => 'lp'],
            ['nama' => 'BERITA ACARA SERAH TERIMA (BAST KE PENYIDIKAN)', 'status' => !empty($sbp->bast)],
            ['nama' => 'BERITA ACARA PEMUSNAHAN', 'status' => !empty($sbp->nomor_ba_musnah)],
            ['nama' => 'LEMBAR PENERIMAAN PERKARA (LPP)*', 'status' => !empty($rantai['lpp']), 'kunci' => 'lpp'],
            ['nama' => 'LEMBAR PENELITIAN FORMAL (LPF)*', 'status' => !empty($rantai['lpf']), 'kunci' => 'lpf'],
            ['nama' => 'LAPORAN PELANGGARAN DARI UNIT/INSTANSI LAIN (LP-1)', 'status' => false],
            ['nama' => 'SURAT PERINTAH PENELITIAN (SPLIT)*', 'status' => !empty($rantai['split']), 'kunci' => 'split'],
            ['nama' => 'LEMBAR HASIL PENELITIAN (LHP)*', 'status' => !empty($rantai['lhp']), 'kunci' => 'lhp'],
            ['nama' => 'LEMBAR RESUME PERKARA (LRP)*', 'status' => false],
            ['nama' => 'BERITA ACARA PENCACAHAN', 'status' => false],
            ['nama' => 'KEP BDN', 'status' => false],
            ['nama' => 'BERITA ACARA WAWANCARA', 'status' => false],
            ['nama' => 'Lainnya........................', 'status' => false],
        ];
    }
}
