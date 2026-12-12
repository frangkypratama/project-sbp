<?php

namespace Tests\Feature;

use App\Models\Petugas;
use App\Models\Sbp;
use Tests\Concerns\MembuatRantaiPenyidikan;
use Tests\TestCase;

class ChecklistBerkasSbpTest extends TestCase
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

    public function test_daftar_berkas_menandai_dokumen_yang_belum_dibuat(): void
    {
        $this->get(route('sbp.berkas.index', $this->sbp->id))
            ->assertOk()
            ->assertSee('Checklist Kelengkapan')
            ->assertSee('Belum dibuat');
    }

    public function test_cetak_checklist_saja_menghasilkan_pdf(): void
    {
        $response = $this->get(route('sbp.berkas.cetak', ['id' => $this->sbp->id, 'dokumen' => ['checklist']]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_cetak_semua_melewati_dokumen_yang_belum_jadi_dan_menggabungkan_yang_ada(): void
    {
        $lphp = $this->buatLphp();
        $lp = $this->buatLp($lphp);
        $this->buatLpp($lp);

        $semua = $this->get(route('sbp.berkas.cetak', $this->sbp->id));
        $checklist = $this->get(route('sbp.berkas.cetak', ['id' => $this->sbp->id, 'dokumen' => ['checklist']]));

        $semua->assertOk();
        $this->assertStringStartsWith('%PDF', $semua->getContent());
        $this->assertGreaterThan(strlen($checklist->getContent()), strlen($semua->getContent()));
    }

    public function test_cetak_dokumen_yang_belum_jadi_dialihkan_dengan_pesan(): void
    {
        $this->get(route('sbp.berkas.cetak', ['id' => $this->sbp->id, 'dokumen' => ['lhp']]))
            ->assertRedirect(route('sbp.berkas.index', $this->sbp->id))
            ->assertSessionHas('error');
    }

    public function test_kunci_dokumen_tidak_dikenal_ditolak(): void
    {
        $this->get(route('sbp.berkas.cetak', ['id' => $this->sbp->id, 'dokumen' => ['bukan-dokumen']]))
            ->assertSessionHasErrors('dokumen.0');
    }
}
