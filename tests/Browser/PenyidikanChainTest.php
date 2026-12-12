<?php

namespace Tests\Browser;

use App\Models\Lhp;
use App\Models\Lp;
use App\Models\Lpf;
use App\Models\Lphp;
use App\Models\Lpp;
use App\Models\Petugas;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\Split;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Concerns\MembuatRantaiPenyidikan;
use Tests\Concerns\MengisiFormBrowser;
use Tests\Concerns\MenyiapkanDataUji;
use Tests\DuskTestCase;

/**
 * Test browser rangkaian dokumen penyidikan: LPHP → LP → LPP → LPF → SPLIT → LHP.
 * Setiap modul punya dua alur: input (index → modal pilih dokumen induk → form → simpan)
 * dan edit (ubah satu field → simpan).
 */
class PenyidikanChainTest extends DuskTestCase
{
    use DatabaseTruncation;
    use MembuatRantaiPenyidikan;
    use MengisiFormBrowser;
    use MenyiapkanDataUji;

    private User $admin;

    private Petugas $petugas1;

    private Petugas $petugas2;

    private Sbp $sbp;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::updateOrCreate(['name' => 'admin'], ['label' => 'Admin', 'is_admin' => true]);
        $this->admin = User::factory()->create(['role_id' => $role->id, 'nip' => '999999']);
        [$this->petugas1, $this->petugas2] = $this->buatDuaPetugas();
        $this->sbp = $this->buatSbp();
    }

    /**
     * Dari halaman index, buka modal pilih dokumen induk, klik "Pilih" pada induk tertentu,
     * lalu pastikan sampai di halaman create modul tersebut.
     */
    private function bukaFormInput(Browser $browser, string $modul, string $modalId, string $parentParam, int $parentId): void
    {
        $browser->loginAs($this->admin)->visit(route("{$modul}.index", absolute: false))
            ->click('[data-coreui-target="#'.$modalId.'"]')
            ->waitFor("#{$modalId}.show")
            ->waitFor("#{$modalId} a[href*=\"{$parentParam}={$parentId}\"]")
            ->pause(400)
            ->click("#{$modalId} a[href*=\"{$parentParam}={$parentId}\"]")
            ->waitForRoute("{$modul}.create");
    }

    /** Isi field wajib yang kosong, lalu kirim form dan tunggu kembali ke index. */
    private function simpanForm(Browser $browser, string $modul): void
    {
        $form = 'form[action*="/'.$modul.'"]';
        $this->isiFieldWajibKosong($browser, $form);
        $browser->click($form.' button[type="submit"]')
            ->waitForRoute("{$modul}.index")
            ->assertRouteIs("{$modul}.index");
    }

    // ─────────────────────────── LPHP ───────────────────────────

    public function test_input_lphp(): void
    {
        $this->browse(function (Browser $browser) {
            $this->bukaFormInput($browser, 'lphp', 'sbpPickerModal', 'sbp_id', $this->sbp->id);
            $browser->type('#pasal', 'Pasal Uji Browser');
            $this->simpanForm($browser, 'lphp');
        });

        $lphp = Lphp::firstWhere('sbp_id', $this->sbp->id);
        $this->assertNotNull($lphp, 'LPHP harus tersimpan setelah submit.');
        $this->assertSame('Pasal Uji Browser', $lphp->pasal);
    }

    public function test_edit_lphp(): void
    {
        $lphp = $this->buatLphp();

        $this->browse(function (Browser $browser) use ($lphp) {
            $browser->loginAs($this->admin)->visit(route('lphp.edit', $lphp->id, absolute: false))
                ->type('#pasal', 'Pasal Hasil Edit');
            $this->simpanForm($browser, 'lphp');
        });

        $this->assertSame('Pasal Hasil Edit', $lphp->fresh()->pasal);
    }

    // ─────────────────────────── LP ───────────────────────────

    public function test_input_lp(): void
    {
        $lphp = $this->buatLphp();

        $this->browse(function (Browser $browser) use ($lphp) {
            $this->bukaFormInput($browser, 'lp', 'lphpPickerModal', 'lphp_id', $lphp->id);
            $browser->select('#pejabat_penerbit_id', (string) $this->petugas2->id);
            $this->simpanForm($browser, 'lp');
        });

        $lp = Lp::firstWhere('lphp_id', $lphp->id);
        $this->assertNotNull($lp, 'LP harus tersimpan setelah submit.');
        $this->assertSame($this->petugas2->id, $lp->pejabat_penerbit_id);
    }

    public function test_edit_lp(): void
    {
        $lp = $this->buatLp($this->buatLphp());

        $this->browse(function (Browser $browser) use ($lp) {
            $browser->loginAs($this->admin)->visit(route('lp.edit', $lp->id, absolute: false))
                ->select('#pejabat_penerbit_id', (string) $this->petugas2->id);
            $this->simpanForm($browser, 'lp');
        });

        $this->assertSame($this->petugas2->id, $lp->fresh()->pejabat_penerbit_id);
    }

    // ─────────────────────────── LPP ───────────────────────────

    public function test_input_lpp(): void
    {
        $lp = $this->buatLp($this->buatLphp());

        $this->browse(function (Browser $browser) use ($lp) {
            $this->bukaFormInput($browser, 'lpp', 'lpPickerModal', 'lp_id', $lp->id);
            $browser->type('#asal_perkara', 'Asal Perkara Browser');
            $this->simpanForm($browser, 'lpp');
        });

        $lpp = Lpp::firstWhere('lp_id', $lp->id);
        $this->assertNotNull($lpp, 'LPP harus tersimpan setelah submit.');
        $this->assertSame('Asal Perkara Browser', $lpp->asal_perkara);
    }

    public function test_edit_lpp(): void
    {
        $lpp = $this->buatLpp($this->buatLp($this->buatLphp()));

        $this->browse(function (Browser $browser) use ($lpp) {
            $browser->loginAs($this->admin)->visit(route('lpp.edit', $lpp->id, absolute: false))
                ->type('#asal_perkara', 'Asal Perkara Hasil Edit');
            $this->simpanForm($browser, 'lpp');
        });

        $this->assertSame('Asal Perkara Hasil Edit', $lpp->fresh()->asal_perkara);
    }

    // ─────────────────────────── LPF ───────────────────────────

    public function test_input_lpf(): void
    {
        $lpp = $this->buatLpp($this->buatLp($this->buatLphp()));

        $this->browse(function (Browser $browser) use ($lpp) {
            $this->bukaFormInput($browser, 'lpf', 'lppPickerModal', 'lpp_id', $lpp->id);
            $browser->type('#status_penangkapan', 'Status Browser');
            $this->simpanForm($browser, 'lpf');
        });

        $lpf = Lpf::firstWhere('lpp_id', $lpp->id);
        $this->assertNotNull($lpf, 'LPF harus tersimpan setelah submit.');
        $this->assertSame('Status Browser', $lpf->status_penangkapan);
    }

    public function test_edit_lpf(): void
    {
        $lpf = $this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())));

        $this->browse(function (Browser $browser) use ($lpf) {
            $browser->loginAs($this->admin)->visit(route('lpf.edit', $lpf->id, absolute: false))
                ->type('#status_penangkapan', 'Status Hasil Edit');
            $this->simpanForm($browser, 'lpf');
        });

        $this->assertSame('Status Hasil Edit', $lpf->fresh()->status_penangkapan);
    }

    // ─────────────────────────── SPLIT ───────────────────────────

    public function test_input_split(): void
    {
        $lpf = $this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())));

        $this->browse(function (Browser $browser) use ($lpf) {
            $this->bukaFormInput($browser, 'split', 'lpfPickerModal', 'lpf_id', $lpf->id);
            // Petugas 1 dan 2 wajib berbeda, sedangkan pengisi otomatis memilih opsi pertama.
            $browser->type('#dasar', 'Dasar Browser')
                ->select('#petugas1_id', (string) $this->petugas1->id)
                ->select('#petugas2_id', (string) $this->petugas2->id);
            $this->simpanForm($browser, 'split');
        });

        $split = Split::firstWhere('lpf_id', $lpf->id);
        $this->assertNotNull($split, 'SPLIT harus tersimpan setelah submit.');
        $this->assertSame('Dasar Browser', $split->dasar);
    }

    public function test_edit_split(): void
    {
        $split = $this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp()))));

        $this->browse(function (Browser $browser) use ($split) {
            $browser->loginAs($this->admin)->visit(route('split.edit', $split->id, absolute: false))
                ->type('#dasar', 'Dasar Hasil Edit');
            $this->simpanForm($browser, 'split');
        });

        $this->assertSame('Dasar Hasil Edit', $split->fresh()->dasar);
    }

    // ─────────────────────────── LHP ───────────────────────────

    public function test_input_lhp(): void
    {
        $split = $this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp()))));

        $this->browse(function (Browser $browser) use ($split) {
            $this->bukaFormInput($browser, 'lhp', 'splitPickerModal', 'split_id', $split->id);
            $browser->type('#modus_pelanggaran', 'Modus Browser');
            $this->simpanForm($browser, 'lhp');
        });

        $lhp = Lhp::firstWhere('split_id', $split->id);
        $this->assertNotNull($lhp, 'LHP harus tersimpan setelah submit.');
        $this->assertSame('Modus Browser', $lhp->modus_pelanggaran);
    }

    public function test_edit_lhp(): void
    {
        $lhp = $this->buatLhp($this->buatSplit($this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())))));

        $this->browse(function (Browser $browser) use ($lhp) {
            $browser->loginAs($this->admin)->visit(route('lhp.edit', $lhp->id, absolute: false))
                ->type('#modus_pelanggaran', 'Modus Hasil Edit');
            $this->simpanForm($browser, 'lhp');
        });

        $this->assertSame('Modus Hasil Edit', $lhp->fresh()->modus_pelanggaran);
    }
}
