<?php

namespace Tests\Browser;

use App\Models\PemeriksaanBadan;
use App\Models\Petugas;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Concerns\MengisiFormBrowser;
use Tests\Concerns\MenyiapkanDataUji;
use Tests\DuskTestCase;

/** Test browser BA Riksa Badan (pemeriksaan badan): input dan edit. */
class PemeriksaanBadanTest extends DuskTestCase
{
    use DatabaseTruncation;
    use MengisiFormBrowser;
    use MenyiapkanDataUji;

    private User $admin;

    private Petugas $petugas1;

    private Petugas $petugas2;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::updateOrCreate(['name' => 'admin'], ['label' => 'Admin', 'is_admin' => true]);
        $this->admin = User::factory()->create(['role_id' => $role->id, 'nip' => '999999']);
        [$this->petugas1, $this->petugas2] = $this->buatDuaPetugas();
    }

    private function buatPemeriksaanBadan(): PemeriksaanBadan
    {
        return PemeriksaanBadan::create([
            'no_ba_riksa' => 'BA-3/Badan/KBC.010202/2026',
            'tgl_ba_riksa' => '2026-01-10',
            'nama' => 'Pelaku Uji',
            'jenis_identitas' => 'KTP',
            'no_identitas' => '12345',
            'tempat_lahir' => 'Banda Aceh',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'kewarganegaraan' => 'Indonesia',
            'alamat_pada_identitas' => 'Alamat Uji',
            'alamat_tinggal' => 'Alamat Tinggal Uji',
            'datang_dari' => 'Jakarta',
            'tujuan_ke' => 'Banda Aceh',
            'lokasi_pemeriksaan' => 'Bandara',
            'jenis_pemeriksaan' => 'Tidak Membuka Pakaian',
            'hasil_pemeriksaan' => 'Tidak ditemukan barang terlarang',
            'id_petugas_1' => $this->petugas1->id,
            'id_petugas_2' => $this->petugas2->id,
        ]);
    }

    /** Input lewat tombol di index: nomor BA dirakit JS (BA-{nomor}/Badan/...) dan form tersimpan. */
    public function test_input_pemeriksaan_badan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('pemeriksaan-badan.index', absolute: false))
                ->click('a[href$="/pemeriksaan-badan/create"]')
                ->waitForRoute('pemeriksaan-badan.create')
                ->type('#no_ba_riksa_nomor', '77')
                ->type('#nama', 'Pelaku Browser');

            $this->isiFieldWajibKosong($browser, '#createPemeriksaanForm');

            $browser->click('#createPemeriksaanForm button[type="submit"]')
                ->waitForRoute('pemeriksaan-badan.index')
                ->assertRouteIs('pemeriksaan-badan.index');
        });

        $data = PemeriksaanBadan::firstWhere('nama', 'Pelaku Browser');
        $this->assertNotNull($data, 'BA Riksa Badan harus tersimpan setelah submit.');
        $this->assertStringStartsWith('BA-77/Badan/', $data->no_ba_riksa);
        $this->assertSame($this->petugas1->id, $data->id_petugas_1);
    }

    /** Nomor BA wajib: form tidak terkirim kalau nomor kosong. */
    public function test_input_pemeriksaan_badan_tanpa_nomor_ditahan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('pemeriksaan-badan.create', absolute: false))
                ->type('#nama', 'Pelaku Tanpa Nomor');

            $this->isiFieldWajibKosong($browser, '#createPemeriksaanForm');
            // Nomor sengaja dikosongkan lagi setelah pengisi otomatis (field ini bertipe teks).
            $browser->script("document.getElementById('no_ba_riksa_nomor').value = '';");

            $browser->click('#createPemeriksaanForm button[type="submit"]')
                ->pause(500)
                ->assertRouteIs('pemeriksaan-badan.create');
        });

        $this->assertDatabaseCount('pemeriksaan_badan', 0);
    }

    /** Edit: form terisi dari data lama, ubah hasil pemeriksaan lalu simpan. */
    public function test_edit_pemeriksaan_badan(): void
    {
        $data = $this->buatPemeriksaanBadan();

        $this->browse(function (Browser $browser) use ($data) {
            $browser->loginAs($this->admin)->visit(route('pemeriksaan-badan.edit', $data->id, absolute: false))
                ->assertValue('#no_ba_riksa_nomor', '3')
                ->assertValue('#nama', 'Pelaku Uji')
                ->type('#hasil_pemeriksaan', 'Hasil pemeriksaan hasil edit');

            $this->isiFieldWajibKosong($browser, '#editPemeriksaanForm');

            $browser->click('#editPemeriksaanForm button[type="submit"]')
                ->waitForRoute('pemeriksaan-badan.index')
                ->assertRouteIs('pemeriksaan-badan.index');
        });

        $this->assertSame('Hasil pemeriksaan hasil edit', $data->fresh()->hasil_pemeriksaan);
    }
}
