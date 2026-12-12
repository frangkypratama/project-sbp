<?php

namespace Tests\Feature;

use App\Models\Lhp;
use App\Models\Lp;
use App\Models\Lpf;
use App\Models\Lphp;
use App\Models\Lpp;
use App\Models\Petugas;
use App\Models\Sbp;
use App\Models\Split;
use Tests\Concerns\MembuatRantaiPenyidikan;
use Tests\TestCase;

/**
 * Smoke test render + store happy-path untuk rangkaian modul penyidikan
 * (LPHP → LP → LPP → LPF → SPLIT → LHP). Setiap modul di rangkaian ini
 * punya pola yang sama: create() butuh dokumen induk dipilih lewat query
 * string, edit() butuh record sendiri. Dibikin satu file (bukan 6 file
 * terpisah) supaya pembangunan rantai dokumen induknya tidak diulang 6x.
 */
class PenyidikanChainTest extends TestCase
{
    use MembuatRantaiPenyidikan;

    private Petugas $petugas1;

    private Petugas $petugas2;

    private Sbp $sbp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loginSebagaiAdmin();
        [$this->petugas1, $this->petugas2] = $this->buatDuaPetugas();

        $this->sbp = $this->buatSbp();
    }

    // ─────────────────────────── LPHP ───────────────────────────

    public function test_index_lphp_render_ok(): void
    {
        $this->buatLphp();

        $this->get(route('lphp.index'))->assertOk();
    }

    public function test_create_lphp_render_ok(): void
    {
        $response = $this->get(route('lphp.create', ['sbp_id' => $this->sbp->id]));

        $response->assertOk();
        $response->assertSee('Dugaan Pelanggaran');
    }

    public function test_edit_lphp_render_ok(): void
    {
        $lphp = $this->buatLphp();

        $this->get(route('lphp.edit', $lphp->id))->assertOk();
    }

    public function test_store_lphp_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('lphp.store'), [
            'sbp_id' => $this->sbp->id,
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

        $response->assertRedirect(route('lphp.index'));
        $this->assertDatabaseCount('lphp', 1);
    }

    // ─────────────────────────── LP ───────────────────────────

    public function test_index_lp_render_ok(): void
    {
        $this->buatLp($this->buatLphp());

        $this->get(route('lp.index'))->assertOk();
    }

    public function test_create_lp_render_ok(): void
    {
        $lphp = $this->buatLphp();

        $response = $this->get(route('lp.create', ['lphp_id' => $lphp->id]));

        $response->assertOk();
        $response->assertSee('Pejabat Penerbit LP');
    }

    public function test_edit_lp_render_ok(): void
    {
        $lp = $this->buatLp($this->buatLphp());

        $this->get(route('lp.edit', $lp->id))->assertOk();
    }

    public function test_store_lp_dengan_data_valid_berhasil(): void
    {
        $lphp = $this->buatLphp();

        $response = $this->post(route('lp.store'), [
            'lphp_id' => $lphp->id,
            'tanggal_lp' => '2026-01-17',
            'pejabat_penerbit_id' => $this->petugas1->id,
        ]);

        $response->assertRedirect(route('lp.index'));
        $this->assertDatabaseCount('lp', 1);
    }

    // ─────────────────────────── LPP ───────────────────────────

    public function test_index_lpp_render_ok(): void
    {
        $this->buatLpp($this->buatLp($this->buatLphp()));

        $this->get(route('lpp.index'))->assertOk();
    }

    public function test_create_lpp_render_ok(): void
    {
        $lp = $this->buatLp($this->buatLphp());

        $response = $this->get(route('lpp.create', ['lp_id' => $lp->id]));

        $response->assertOk();
        $response->assertSee('Asal Perkara');
    }

    public function test_edit_lpp_render_ok(): void
    {
        $lpp = $this->buatLpp($this->buatLp($this->buatLphp()));

        $this->get(route('lpp.edit', $lpp->id))->assertOk();
    }

    public function test_store_lpp_dengan_data_valid_berhasil(): void
    {
        $lp = $this->buatLp($this->buatLphp());

        $response = $this->post(route('lpp.store'), [
            'lp_id' => $lp->id,
            'tanggal_lpp' => '2026-01-18',
            'asal_perkara' => 'Asal perkara uji',
            'jenis_penindakan' => 'Jenis penindakan uji',
            'status_pelanggaran' => 'Status uji',
            'uraian_pelanggaran' => 'Uraian pelanggaran uji',
            'konseptor_id' => $this->petugas1->id,
            'pengampu_id' => $this->petugas2->id,
            'pemeriksa_id' => $this->petugas1->id,
        ]);

        $response->assertRedirect(route('lpp.index'));
        $this->assertDatabaseCount('lpp', 1);
    }

    // ─────────────────────────── LPF ───────────────────────────

    public function test_index_lpf_render_ok(): void
    {
        $this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())));

        $this->get(route('lpf.index'))->assertOk();
    }

    public function test_create_lpf_render_ok(): void
    {
        $lpp = $this->buatLpp($this->buatLp($this->buatLphp()));

        $response = $this->get(route('lpf.create', ['lpp_id' => $lpp->id]));

        $response->assertOk();
        $response->assertSee('Status Penangkapan');
    }

    public function test_edit_lpf_render_ok(): void
    {
        $lpf = $this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())));

        $this->get(route('lpf.edit', $lpf->id))->assertOk();
    }

    public function test_store_lpf_dengan_data_valid_berhasil(): void
    {
        $lpp = $this->buatLpp($this->buatLp($this->buatLphp()));

        $response = $this->post(route('lpf.store'), [
            'lpp_id' => $lpp->id,
            'tanggal_lpf' => '2026-01-19',
            'status_penangkapan' => 'Status uji',
            'domain_perkara' => 'Kepabeanan',
            'lengkap_berkas' => 'Cukup',
            'cukup_barang_bukti' => 'Cukup',
            'cukup_alat_bukti' => 'Cukup',
            'keberadaan_pelaku' => 'Ada',
            'keterkaitan_bukti_pelaku' => 'Ada',
            'indikasi_pelanggaran' => 'Ada',
            'usulan' => 'Usulan uji',
            'konseptor_id' => $this->petugas1->id,
            'pengampu_id' => $this->petugas2->id,
            'pemeriksa_id' => $this->petugas1->id,
        ]);

        $response->assertRedirect(route('lpf.index'));
        $this->assertDatabaseCount('lpf', 1);
    }

    // ─────────────────────────── SPLIT ───────────────────────────

    public function test_index_split_render_ok(): void
    {
        $this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp()))));

        $this->get(route('split.index'))->assertOk();
    }

    public function test_create_split_render_ok(): void
    {
        $lpf = $this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())));

        $response = $this->get(route('split.create', ['lpf_id' => $lpf->id]));

        $response->assertOk();
        $response->assertSee('Dasar');
    }

    public function test_edit_split_render_ok(): void
    {
        $split = $this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp()))));

        $this->get(route('split.edit', $split->id))->assertOk();
    }

    public function test_store_split_dengan_data_valid_berhasil(): void
    {
        $lpf = $this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())));

        $response = $this->post(route('split.store'), [
            'lpf_id' => $lpf->id,
            'tanggal_split' => '2026-01-20',
            'dasar' => 'Dasar uji',
            'pertimbangan' => 'Pertimbangan uji',
            'petugas1_id' => $this->petugas1->id,
            'petugas2_id' => $this->petugas2->id,
            'penerbit_id' => $this->petugas1->id,
        ]);

        $response->assertRedirect(route('split.index'));
        $this->assertDatabaseCount('split', 1);
    }

    // ─────────────────────────── LHP ───────────────────────────

    public function test_index_lhp_render_ok(): void
    {
        $this->buatLhp($this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())))));

        $this->get(route('lhp.index'))->assertOk();
    }

    public function test_create_lhp_render_ok(): void
    {
        $split = $this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp()))));

        $response = $this->get(route('lhp.create', ['split_id' => $split->id]));

        $response->assertOk();
        $response->assertSee('Modus Pelanggaran');
    }

    public function test_edit_lhp_render_ok(): void
    {
        $lhp = $this->buatLhp($this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())))));

        $this->get(route('lhp.edit', $lhp->id))->assertOk();
    }

    public function test_store_lhp_dengan_data_valid_berhasil(): void
    {
        $split = $this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp()))));

        $response = $this->post(route('lhp.store'), [
            'split_id' => $split->id,
            'tanggal_lhp' => '2026-01-21',
            'jenis_pelanggaran' => 'Kepabeanan',
            'modus_pelanggaran' => 'Modus uji',
            'pemenuhan_unsur_pasal' => 'Terpenuhi',
            'kesimpulan' => 'Kesimpulan uji',
            'konseptor_id' => $this->petugas1->id,
            'pengampu_id' => $this->petugas2->id,
            'pemeriksa_id' => $this->petugas1->id,
        ]);

        $response->assertRedirect(route('lhp.index'));
        $this->assertDatabaseCount('lhp', 1);
    }
}
