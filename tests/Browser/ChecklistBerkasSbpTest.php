<?php

namespace Tests\Browser;

use App\Models\Petugas;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Concerns\MembuatRantaiPenyidikan;
use Tests\Concerns\MenyiapkanDataUji;
use Tests\DuskTestCase;

/**
 * Halaman daftar berkas SBP (Checklist Kelengkapan): centang dokumen lalu cetak gabungan.
 */
class ChecklistBerkasSbpTest extends DuskTestCase
{
    use DatabaseTruncation;
    use MembuatRantaiPenyidikan;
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

    /** Gulir elemen ke tengah layar dulu supaya tidak tertutup header sticky, lalu klik. */
    private function klikTengah(Browser $browser, string $selector): void
    {
        $browser->script("document.querySelector('{$selector}').scrollIntoView({block: 'center'});");
        $browser->pause(150)->click($selector);
    }

    public function test_menu_checklist_kelengkapan_membuka_halaman_daftar(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('sbp.cetak.preview', $this->sbp->id, absolute: false))
                ->click('button.dropdown-toggle')
                ->clickLink('Checklist Kelengkapan')
                ->waitForRoute('sbp.berkas.index', [$this->sbp->id])
                ->assertSee('NAMA BERKAS');
        });
    }

    public function test_pilih_semua_dan_klik_baris_mengatur_dokumen_yang_dicetak(): void
    {
        $lphp = $this->buatLphp();
        $this->buatLp($lphp);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('sbp.berkas.index', $this->sbp->id, absolute: false))
                // Awal: checklist + LPHP + LP tercentang, sisanya belum jadi (disabled).
                ->assertChecked('#dok-checklist')
                ->assertChecked('#dok-lphp')
                ->assertChecked('#dok-lp')
                ->assertDisabled('#dok-lpp')
                ->assertSeeIn('#jumlahDipilih', '3')
                // Pilih Semua dimatikan -> tidak ada yang dicetak, tombol nonaktif.
                ->tap(fn ($b) => $this->klikTengah($b, '#pilihSemuaAtas'))
                ->assertNotChecked('#dok-lphp')
                ->assertSeeIn('#jumlahDipilih', '0')
                ->assertDisabled('#btnCetak')
                // Klik baris LPHP mencentang dokumennya.
                ->tap(fn ($b) => $this->klikTengah($b, '#dok-lphp'))
                ->assertChecked('#dok-lphp')
                ->assertSeeIn('#jumlahDipilih', '1')
                ->assertEnabled('#btnCetak')
                // Pilih Semua dinyalakan lagi.
                ->tap(fn ($b) => $this->klikTengah($b, '#pilihSemuaAtas'))
                ->assertSeeIn('#jumlahDipilih', '3');
        });
    }
}
