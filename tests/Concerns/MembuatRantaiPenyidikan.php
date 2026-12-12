<?php

namespace Tests\Concerns;

use App\Models\Lhp;
use App\Models\Lp;
use App\Models\Lpf;
use App\Models\Lphp;
use App\Models\Lpp;
use App\Models\Split;

/**
 * Pembuat rantai dokumen penyidikan (LPHP → LP → LPP → LPF → SPLIT → LHP) untuk test.
 * Class pemakai wajib menyediakan properti $sbp (Sbp), $petugas1, dan $petugas2 (Petugas).
 */
trait MembuatRantaiPenyidikan
{
    private function buatLphp(): Lphp
    {
        return Lphp::create([
            'sbp_id' => $this->sbp->id,
            'nomor_lphp' => 'LPHP-1/KBC.010202/2026',
            'tanggal_lphp' => '2026-01-16',
            'dugaan_pelanggaran' => 'Kepabeanan',
            'uraian_kegiatan' => 'Uraian kegiatan uji',
            'uraian_brg_lphp_lp' => 'Uraian barang uji',
            'pasal' => 'Pasal 1',
            'uu_terkait' => 'UU Uji',
            'konseptor_id' => $this->petugas1->id,
            'pengampu_id' => $this->petugas2->id,
            'pemeriksa_id' => $this->petugas1->id,
        ]);
    }

    private function buatLp(Lphp $lphp): Lp
    {
        return Lp::create([
            'lphp_id' => $lphp->id,
            'nomor_lp' => 'LP-1/KBC.010202/2026',
            'tanggal_lp' => '2026-01-17',
            'pejabat_penerbit_id' => $this->petugas1->id,
        ]);
    }

    private function buatLpp(Lp $lp): Lpp
    {
        return Lpp::create([
            'lp_id' => $lp->id,
            'nomor_lpp' => 'LPP-1/KBC.010202/2026',
            'tanggal_lpp' => '2026-01-18',
            'asal_perkara' => 'Asal perkara uji',
            'jenis_penindakan' => 'Jenis penindakan uji',
            'status_pelanggaran' => 'Status uji',
            'uraian_pelanggaran' => 'Uraian pelanggaran uji',
            'konseptor_id' => $this->petugas1->id,
            'pengampu_id' => $this->petugas2->id,
            'pemeriksa_id' => $this->petugas1->id,
        ]);
    }

    private function buatLpf(Lpp $lpp): Lpf
    {
        return Lpf::create([
            'lpp_id' => $lpp->id,
            'nomor_lpf' => 'LPF-1/KBC.010202/2026',
            'tanggal_lpf' => '2026-01-19',
            'status_penangkapan' => 'Status uji',
            'domain_perkara' => 'Kepabeanan',
            'lengkap_berkas' => 'Cukup',
            'cukup_barang_bukti' => 'Cukup',
            'cukup_alat_bukti' => 'Cukup',
            'keberadaan_pelaku' => 'Ada',
            'keterkaitan_bukti_pelaku' => 'Ada',
            'indikasi_pelanggaran' => 'Ada',
            'kesimpulan' => 'Kesimpulan uji',
            'usulan' => 'Usulan uji',
            'konseptor_id' => $this->petugas1->id,
            'pengampu_id' => $this->petugas2->id,
            'pemeriksa_id' => $this->petugas1->id,
        ]);
    }

    private function buatSplit(Lpf $lpf): Split
    {
        return Split::create([
            'lpf_id' => $lpf->id,
            'nomor_split' => 'SPLIT-1/KBC.010202/2026',
            'tanggal_split' => '2026-01-20',
            'dasar' => 'Dasar uji',
            'pertimbangan' => 'Pertimbangan uji',
            'petugas1_id' => $this->petugas1->id,
            'petugas2_id' => $this->petugas2->id,
            'penerbit_id' => $this->petugas1->id,
        ]);
    }

    private function buatLhp(Split $split): Lhp
    {
        return Lhp::create([
            'split_id' => $split->id,
            'nomor_lhp' => 'LHP-1/KBC.010202/2026',
            'tanggal_lhp' => '2026-01-21',
            'jenis_pelanggaran' => 'Kepabeanan',
            'modus_pelanggaran' => 'Modus uji',
            'pemenuhan_unsur_pasal' => 'Terpenuhi',
            'kesimpulan' => 'Kesimpulan uji',
            'konseptor_id' => $this->petugas1->id,
            'pengampu_id' => $this->petugas2->id,
            'pemeriksa_id' => $this->petugas1->id,
        ]);
    }
}
