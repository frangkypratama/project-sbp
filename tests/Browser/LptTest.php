<?php

namespace Tests\Browser;

use App\Models\Lpt;
use App\Models\RefSatuan;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Concerns\MenyiapkanDataUji;
use Tests\DuskTestCase;

/**
 * Test browser untuk halaman input dan edit LPT: pemilihan SBP lewat modal, validasi JS
 * "SBP wajib dipilih", serta upload dan penghapusan foto yang dikelola PhotoUploadField.
 */
class LptTest extends DuskTestCase
{
    use DatabaseTruncation;
    use MenyiapkanDataUji;

    private User $admin;

    private Sbp $sbp1;

    private Sbp $sbp2;

    /** @var list<string> File gambar sementara yang dibuat test dan harus dihapus lagi. */
    private array $fileSementara = [];

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::updateOrCreate(['name' => 'admin'], ['label' => 'Admin', 'is_admin' => true]);
        $this->admin = User::factory()->create(['role_id' => $role->id, 'nip' => '999999']);

        RefSatuan::create(['nama_satuan' => 'KG']);
        $this->sbp1 = $this->buatSbp(1, 'Pelaku Satu');
        $this->sbp2 = $this->buatSbp(2, 'Pelaku Dua');
    }

    protected function tearDown(): void
    {
        // Hapus file media dari disk (baris database dibersihkan oleh DatabaseTruncation).
        Lpt::withTrashed()->get()->each->clearMediaCollection('photos');
        foreach ($this->fileSementara as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    private function buatGambar(): string
    {
        $path = sys_get_temp_dir().'/dusk-lpt-'.uniqid().'.png';
        $gambar = imagecreatetruecolor(20, 20);
        imagepng($gambar, $path);
        $this->fileSementara[] = $path;

        return $path;
    }

    private function buatLpt(array $overrides = []): Lpt
    {
        return Lpt::create(array_merge([
            'nomor_lpt' => 'LPT-7/KBC.0102/2026',
            'nomor_lpt_int' => 7,
            'tanggal_lpt' => '2026-01-15',
            'jenis_lpt' => 'bandara',
            'sbp_id' => $this->sbp1->id,
        ], $overrides));
    }

    /** Pilih SBP lewat modal "Pilih SBP" dan pastikan nomornya tampil di form. */
    private function pilihSbp(Browser $browser, Sbp $sbp): void
    {
        $browser->click('[data-coreui-target="#sbpModal"]')
            ->waitFor('#sbpModal.show')
            ->pause(400)
            ->click('.pilih-sbp-btn[data-id="'.$sbp->id.'"]')
            ->waitUntilMissing('#sbpModal.show')
            ->waitUntilMissing('.modal-backdrop')
            ->assertValue('#nomor_sbp_display', $sbp->nomor_sbp);
    }

    /** Input LPT tanpa foto: nomor terformat otomatis dari nomor urut dan tahun tanggal LPT. */
    public function test_input_lpt_tanpa_foto_bisa_disubmit(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('lpt.create', absolute: false))
                ->select('#jenis_lpt', 'bandara')
                ->type('#nomor_lpt_int', '5');
            $this->pilihSbp($browser, $this->sbp1);

            $browser->press('Simpan')
                ->waitForRoute('lpt.index')
                ->assertRouteIs('lpt.index');
        });

        $lpt = Lpt::firstWhere('nomor_lpt_int', 5);
        $this->assertNotNull($lpt, 'LPT harus tersimpan setelah submit.');
        $this->assertSame('LPT-5/KBC.0102/'.date('Y'), $lpt->nomor_lpt);
        $this->assertSame($this->sbp1->id, $lpt->sbp_id);
    }

    /** SBP belum dipilih: JS menahan submit dan menampilkan pesan, tidak ada yang tersimpan. */
    public function test_input_lpt_tanpa_memilih_sbp_ditahan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('lpt.create', absolute: false))
                ->select('#jenis_lpt', 'bandara')
                ->type('#nomor_lpt_int', '6')
                ->press('Simpan')
                ->waitFor('#sbp-id-client-warning')
                ->assertSee('Dokumen SBP wajib dipilih.')
                ->assertRouteIs('lpt.create');
        });

        $this->assertDatabaseCount('lpt', 0);
    }

    /** Input LPT dengan foto: foto terlampir lewat PhotoUploadField dan tersimpan sebagai media. */
    public function test_input_lpt_dengan_foto(): void
    {
        $gambar = $this->buatGambar();

        $this->browse(function (Browser $browser) use ($gambar) {
            $browser->loginAs($this->admin)->visit(route('lpt.create', absolute: false))
                ->select('#jenis_lpt', 'bandara')
                ->type('#nomor_lpt_int', '8');
            $this->pilihSbp($browser, $this->sbp1);

            $browser->attach('#photos', $gambar)
                ->waitFor('#photoGrid .upload-tile')
                ->assertSeeIn('#photoCount', '1')
                ->press('Simpan')
                ->waitForRoute('lpt.index');
        });

        $lpt = Lpt::firstWhere('nomor_lpt_int', 8);
        $this->assertNotNull($lpt);
        $this->assertCount(1, $lpt->getMedia('photos'));
    }

    /** Edit LPT: form terisi dari data lama, lalu nomor dan SBP diganti dan tersimpan. */
    public function test_edit_lpt_mengubah_nomor_dan_sbp(): void
    {
        $lpt = $this->buatLpt();

        $this->browse(function (Browser $browser) use ($lpt) {
            $browser->loginAs($this->admin)->visit(route('lpt.edit', $lpt->id, absolute: false))
                ->assertValue('#nomor_lpt_int', '7')
                ->assertValue('#nomor_sbp_display', $this->sbp1->nomor_sbp)
                ->type('#nomor_lpt_int', '9');
            $this->pilihSbp($browser, $this->sbp2);

            $browser->press('Simpan Perubahan')
                ->waitForRoute('lpt.index')
                ->assertRouteIs('lpt.index');
        });

        $lpt->refresh();
        $this->assertSame(9, $lpt->nomor_lpt_int);
        $this->assertSame('LPT-9/KBC.0102/2026', $lpt->nomor_lpt);
        $this->assertSame($this->sbp2->id, $lpt->sbp_id);
    }

    /** Edit LPT: foto lama bisa dihapus dan foto baru ditambahkan dalam satu kali simpan. */
    public function test_edit_lpt_menghapus_foto_lama_dan_menambah_foto_baru(): void
    {
        $lpt = $this->buatLpt();
        $lpt->addMedia($this->buatGambar())->preservingOriginal()->toMediaCollection('photos');
        $fotoLamaId = $lpt->getFirstMedia('photos')->id;

        $gambarBaru = $this->buatGambar();

        $this->browse(function (Browser $browser) use ($lpt, $gambarBaru) {
            $browser->loginAs($this->admin)->visit(route('lpt.edit', $lpt->id, absolute: false))
                ->waitFor('#photoGrid .upload-tile.existing-photo')
                ->assertSeeIn('#photoCount', '1');

            // Gambar foto lama harus benar-benar termuat dari route showPhoto (bukan sekadar tile-nya ada).
            $browser->waitUsing(5, 100, fn () => $browser->script(
                "const img = document.querySelector('#photoGrid .upload-tile.existing-photo img'); return img && img.complete && img.naturalWidth > 0;"
            )[0], 'Foto lama tidak termuat di halaman edit LPT.');

            // Tombol hapus baru terlihat saat tile di-hover, jadi diklik lewat JS.
            $browser->script("document.querySelector('#photoGrid .upload-tile.existing-photo .upload-tile-del').click();");
            $browser->waitUntilMissing('#photoGrid .upload-tile.existing-photo')
                ->attach('#photos', $gambarBaru)
                ->waitFor('#photoGrid .upload-tile')
                ->press('Simpan Perubahan')
                ->waitForRoute('lpt.index');
        });

        $lpt->refresh();
        $this->assertDatabaseMissing('media', ['id' => $fotoLamaId]);
        $this->assertCount(1, $lpt->getMedia('photos'));
        $this->assertNotSame($fotoLamaId, $lpt->getFirstMedia('photos')->id);
    }
}
