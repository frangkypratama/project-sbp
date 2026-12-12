<?php

namespace Tests\Browser;

use App\Models\Petugas;
use App\Models\RefJenisBarang;
use App\Models\RefSatuan;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Concerns\MenyiapkanDataUji;
use Tests\DuskTestCase;

/**
 * Test browser sungguhan untuk halaman input/edit SBP. Test Feature tidak menjalankan HTML5
 * validation maupun JavaScript, jadi masalah seperti field `required` tersembunyi di modal
 * yang memblokir submit hanya bisa ketahuan di sini.
 */
class InputSbpTest extends DuskTestCase
{
    use DatabaseTruncation;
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
        RefSatuan::create(['nama_satuan' => 'KG']);
        RefJenisBarang::create(['nomor_urut' => 1, 'nama_barang' => 'Elektronik']);
    }

    /** Isi seluruh field wajib di halaman input SBP (tanpa BAST, BA Musnah, dan saksi). */
    private function isiFormUtama(Browser $browser, string $namaPelaku = 'Pelaku Browser'): void
    {
        // Input date/time diisi lewat JS agar tidak bergantung pada locale browser.
        $setValue = fn (string $id, string $value) => $browser->script(
            "document.getElementById('{$id}').value = '{$value}';"
        );

        $browser->type('#nomor_sbp', '900');
        $setValue('tanggal_sbp', '2026-01-10');
        $browser->type('#nomor_surat_perintah', 'PRIN-BROWSER');
        $setValue('tanggal_surat_perintah', '2026-01-10');
        $browser->type('#nama_pelaku', $namaPelaku)
            ->select('#jenis_identitas', 'KTP')
            ->type('#nomor_identitas', '1234567890')
            ->select('#jenis_kelamin', 'Laki-laki')
            ->type('#lokasi_penindakan', 'Lokasi Browser');
        $setValue('waktu_penindakan', '10:00');

        // Kecamatan diisi lewat fetch setelah kota dipilih, dan memakai select2.
        $browser->select('#kota', 'Banda Aceh')
            ->waitUsing(5, 100, fn () => $browser->script("return document.querySelectorAll('#kecamatan option').length > 1;")[0]);
        $browser->script("$('#kecamatan').val('Kuta Alam').trigger('change');");

        $browser->type('#alasan_penindakan', 'Alasan Browser')
            ->select('#jenis_barang', 'Elektronik')
            ->select('#kondisi_barang', 'Baru')
            ->type('#jumlah_barang', '2')
            ->select('#jenis_satuan', 'KG')
            ->type('#uraian_barang', 'Uraian Browser')
            ->select('#id_petugas_1', (string) $this->petugas1->id)
            ->select('#id_petugas_2', (string) $this->petugas2->id);
    }

    /** Tunggu modal terbuka (class `show`) dan animasinya selesai. */
    private function tungguModalTerbuka(Browser $browser, string $id): void
    {
        $browser->waitFor("#{$id}.show");
        $browser->pause(400);
    }

    /** Tunggu modal tertutup total, termasuk backdrop-nya. */
    private function tungguModalTertutup(Browser $browser, string $id): void
    {
        $browser->waitUntilMissing("#{$id}.show");
        $browser->waitUntilMissing('.modal-backdrop');
    }

    private function isiModalSaksi(Browser $browser, string $nama, string $status = 'Saksi'): void
    {
        $browser->type('#modal_saksi_nama', $nama)
            ->select('#modal_saksi_status', $status)
            ->select('#modal_saksi_jenis_identitas', 'KTP')
            ->type('#modal_saksi_nomor_identitas', '3201000000000001')
            ->select('#modal_saksi_jenis_kelamin', 'Laki-laki')
            ->click('#saveSaksiButton');
    }

    /** Form tanpa BAST, BA Musnah, dan saksi harus bisa disubmit (tidak ada field tersembunyi yang memblokir). */
    public function test_input_sbp_bisa_disubmit_tanpa_bast_ba_musnah_dan_saksi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('sbp.create', absolute: false));
            $this->isiFormUtama($browser);

            $browser->press('Simpan Data SBP')
                ->waitForRoute('sbp.index')
                ->assertRouteIs('sbp.index');
        });

        $sbp = Sbp::firstWhere('nama_pelaku', 'Pelaku Browser');
        $this->assertNotNull($sbp, 'SBP harus tersimpan setelah submit.');
        $this->assertCount(0, $sbp->saksi);
        $this->assertNull($sbp->bast);
    }

    /** Tambah dua saksi/kuasa lewat modal, lalu submit: keduanya tersimpan dengan sbp_id yang sama. */
    public function test_input_sbp_dengan_banyak_saksi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('sbp.create', absolute: false));
            $this->isiFormUtama($browser, 'Pelaku Dengan Saksi');

            $browser->click('#flag_saksi');
            $this->tungguModalTerbuka($browser, 'saksiModal');
            $this->isiModalSaksi($browser, 'Saksi Satu');

            // Setelah simpan, modal pindah ke daftar; tambah saksi kedua dari sana.
            $browser->waitFor('#saksiTableBody tr')
                ->assertSeeIn('#saksiTableBody', 'Saksi Satu')
                ->click('#addSaksiButton')
                ->waitFor('#modal_saksi_nama');
            $this->isiModalSaksi($browser, 'Kuasa Dua', 'Kuasa');

            $browser->waitForTextIn('#saksiTableBody', 'Kuasa Dua')
                ->press('Selesai');
            $this->tungguModalTertutup($browser, 'saksiModal');

            $browser->assertSeeIn('#saksiSummary', '2 saksi/kuasa')
                ->press('Simpan Data SBP')
                ->waitForRoute('sbp.index');
        });

        $sbp = Sbp::firstWhere('nama_pelaku', 'Pelaku Dengan Saksi');
        $this->assertNotNull($sbp);
        $this->assertSame(['Saksi Satu', 'Kuasa Dua'], $sbp->saksi->pluck('nama')->all());
        $this->assertSame(['Saksi', 'Kuasa'], $sbp->saksi->pluck('status')->all());
    }

    /** Modal saksi ditutup tanpa menambah apa pun: switch kembali mati dan form tetap bisa disubmit. */
    public function test_switch_saksi_kembali_mati_saat_modal_dibatalkan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('sbp.create', absolute: false));
            $this->isiFormUtama($browser, 'Pelaku Batal Saksi');

            $browser->click('#flag_saksi');
            $this->tungguModalTerbuka($browser, 'saksiModal');
            $browser->click('#cancelSaksiFormButton');
            $this->tungguModalTertutup($browser, 'saksiModal');

            $browser->assertNotChecked('#flag_saksi')
                ->press('Simpan Data SBP')
                ->waitForRoute('sbp.index');
        });

        $this->assertCount(0, Sbp::firstWhere('nama_pelaku', 'Pelaku Batal Saksi')->saksi);
    }

    /** Field wajib saksi yang kosong menahan penambahan di modal, tanpa mengunci form utama. */
    public function test_modal_saksi_menolak_field_wajib_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('sbp.create', absolute: false));

            $browser->click('#flag_saksi');
            $this->tungguModalTerbuka($browser, 'saksiModal');
            $browser->click('#saveSaksiButton')
                ->assertPresent('#modal_saksi_nama.is-invalid')
                ->assertVisible('#saksiFormPane');
        });
    }

    /** Edit SBP: tombol saksi menampilkan jumlah, dan modal menampilkan daftar dari database. */
    public function test_edit_sbp_menampilkan_saksi_tersimpan(): void
    {
        $sbp = $this->buatSbp(1, 'Pelaku Edit');
        $sbp->saksi()->create([
            'nama' => 'Saksi Tersimpan', 'jenis_identitas' => 'KTP', 'nomor_identitas' => '123',
            'jenis_kelamin' => 'Laki-laki', 'status' => 'Saksi',
        ]);

        $this->browse(function (Browser $browser) use ($sbp) {
            $browser->loginAs($this->admin)->visit(route('sbp.edit', $sbp->id, absolute: false))
                ->assertSeeIn('#openSaksiModalBtn', 'Lihat/Edit Saksi/Kuasa (1)')
                ->click('#openSaksiModalBtn');
            $this->tungguModalTerbuka($browser, 'saksiModal');
            $browser->assertSeeIn('#saksiTableBody', 'Saksi Tersimpan');
        });
    }
}
