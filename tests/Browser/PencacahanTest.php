<?php

namespace Tests\Browser;

use App\Models\DetailPencacahan;
use App\Models\Pencacahan;
use App\Models\PencacahanSbp;
use App\Models\Petugas;
use App\Models\RefJenisBarang;
use App\Models\RefSatuan;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Concerns\MengisiFormBrowser;
use Tests\Concerns\MenyiapkanDataUji;
use Tests\DuskTestCase;

/** Test browser BA Cacah (pencacahan): pemilihan SBP lewat modal pencarian, input, dan edit. */
class PencacahanTest extends DuskTestCase
{
    use DatabaseTruncation;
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
        $this->sbp = $this->buatSbp(1, 'Pelaku Cacah');
    }

    /** @var list<string> File gambar sementara yang dibuat test dan harus dihapus lagi. */
    private array $fileSementara = [];

    protected function tearDown(): void
    {
        // Hapus file media dari disk (baris database dibersihkan oleh DatabaseTruncation).
        PencacahanSbp::all()->each->clearMediaCollection('foto');
        foreach ($this->fileSementara as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    private function buatGambar(): string
    {
        $path = sys_get_temp_dir().'/dusk-cacah-'.uniqid().'.png';
        $gambar = imagecreatetruecolor(40, 40);
        imagepng($gambar, $path);
        $this->fileSementara[] = $path;

        return $path;
    }

    /** Pencacahan dengan satu SBP dan satu foto di koleksi `foto` (pivot pencacahan_sbp). */
    private function buatPencacahanDenganFoto(): array
    {
        $pencacahan = Pencacahan::create([
            'no_ba_cacah' => 'BA-9/KBC.010202/Cacah/2026',
            'tanggal_ba_cacah' => '2026-02-01',
            'id_petugas_1' => $this->petugas1->id,
        ]);
        $pencacahan->sbp()->attach($this->sbp->id);
        $pivot = PencacahanSbp::firstWhere(['pencacahan_id' => $pencacahan->id, 'sbp_id' => $this->sbp->id]);
        $pivot->addMedia($this->buatGambar())->preservingOriginal()->toMediaCollection('foto');

        return [$pencacahan, $pivot];
    }

    /** Buka modal detail barang untuk SBP tertentu dari tabel SBP terpilih. */
    private function bukaModalDetail(Browser $browser, Sbp $sbp): void
    {
        $browser->click('.btn-detail-sbp[data-sbp-id="'.$sbp->id.'"]')
            ->waitFor('#detailSbpModal.show')
            ->pause(400);
    }

    /** Simpan modal detail dan tunggu modal serta backdrop-nya hilang. */
    private function tutupModalDetail(Browser $browser): void
    {
        $browser->click('#saveSbpDetailButton')
            ->waitUntilMissing('#detailSbpModal.show')
            ->waitUntilMissing('.modal-backdrop');
    }

    /**
     * Pilih file foto di input file tersembunyi milik SBP. Input-nya `d-none` (hanya dipicu lewat klik
     * area foto), jadi ditampilkan dulu agar WebDriver bisa mengisinya; handler `change` dan kompresi
     * tetap jalan seperti biasa.
     */
    private function pilihFoto(Browser $browser, Sbp $sbp, string $path): void
    {
        $id = 'hidden-file-input-'.$sbp->id;
        $browser->script("document.getElementById('{$id}').classList.remove('d-none');");
        $browser->attach('#'.$id, $path);
    }

    /** Foto pratinjau di modal harus benar-benar termuat (bukan sekadar elemennya ada). */
    private function tungguPratinjauTermuat(Browser $browser): void
    {
        $browser->waitUsing(5, 100, fn () => $browser->script(
            "const img = document.getElementById('foto_preview_modal'); return !img.classList.contains('d-none') && img.complete && img.naturalWidth > 0;"
        )[0], 'Pratinjau foto tidak termuat di modal detail.');
    }

    /** Buka modal pilih SBP, cari berdasarkan nomor, centang hasilnya, lalu konfirmasi. */
    private function pilihSbpLewatModal(Browser $browser, Sbp $sbp): void
    {
        $browser->click('[data-coreui-target="#sbpModal"]')
            ->waitFor('#sbpModal.show')
            ->pause(400)
            ->type('#sbpSearchInput', $sbp->nomor_sbp)
            ->waitFor('#sbpTableBody .sbp-checkbox[value="'.$sbp->id.'"]')
            ->click('#sbpTableBody .sbp-checkbox[value="'.$sbp->id.'"]')
            ->click('#selectSbpButton')
            ->waitUntilMissing('#sbpModal.show')
            ->waitUntilMissing('.modal-backdrop')
            ->waitFor('#selected-row-'.$sbp->id);
    }

    /** Input lewat tombol di index: SBP dipilih lewat modal, nomor BA dirakit JS, lalu tersimpan. */
    public function test_input_pencacahan_dengan_sbp(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.index', absolute: false))
                ->click('a[href$="/pencacahan/create"]')
                ->waitForRoute('pencacahan.create')
                ->type('#no_ba_cacah_nomor', '5');
            $this->pilihSbpLewatModal($browser, $this->sbp);

            $this->isiFieldWajibKosong($browser, '#createPencacahanForm');
            $browser->click('#createPencacahanForm button[type="submit"]')
                ->waitForRoute('pencacahan.index')
                ->assertRouteIs('pencacahan.index');
        });

        $pencacahan = Pencacahan::first();
        $this->assertNotNull($pencacahan, 'BA Cacah harus tersimpan setelah submit.');
        $this->assertSame('BA-5/KBC.010202/Cacah/'.date('Y'), $pencacahan->no_ba_cacah);
        $this->assertSame([$this->sbp->id], $pencacahan->sbp()->pluck('sbp.id')->all());
    }

    /** Tanpa SBP: JS menahan submit dan menampilkan peringatan, tidak ada yang tersimpan. */
    public function test_input_pencacahan_tanpa_sbp_ditahan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.create', absolute: false))
                ->type('#no_ba_cacah_nomor', '6');

            $this->isiFieldWajibKosong($browser, '#createPencacahanForm');
            $browser->click('#createPencacahanForm button[type="submit"]')
                ->waitFor('#id-sbp-client-warning')
                ->assertSee('Pilih minimal satu dokumen SBP.')
                ->assertRouteIs('pencacahan.create');
        });

        $this->assertDatabaseCount('pencacahan', 0);
    }

    /** Edit: data lama tampil (nomor dan SBP terpilih), ubah lokasi cacah lalu simpan. */
    public function test_edit_pencacahan(): void
    {
        $pencacahan = Pencacahan::create([
            'no_ba_cacah' => 'BA-9/KBC.010202/Cacah/2026',
            'tanggal_ba_cacah' => '2026-02-01',
            'id_petugas_1' => $this->petugas1->id,
        ]);
        $pencacahan->sbp()->attach($this->sbp->id);

        $this->browse(function (Browser $browser) use ($pencacahan) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.edit', $pencacahan->id, absolute: false))
                ->assertValue('#no_ba_cacah_nomor', '9')
                ->assertPresent('#selected-row-'.$this->sbp->id)
                ->type('#lokasi_cacah', 'Gudang Hasil Edit');

            $this->isiFieldWajibKosong($browser, '#editPencacahanForm');
            $browser->click('#editPencacahanForm button[type="submit"]')
                ->waitForRoute('pencacahan.index')
                ->assertRouteIs('pencacahan.index');
        });

        $this->assertSame('Gudang Hasil Edit', $pencacahan->fresh()->lokasi_cacah);
        $this->assertSame([$this->sbp->id], $pencacahan->fresh()->sbp()->pluck('sbp.id')->all());
    }

    /** Input dengan foto: foto dipilih di modal detail, status berubah, lalu tersimpan di koleksi `foto`. */
    public function test_input_pencacahan_dengan_foto(): void
    {
        $gambar = $this->buatGambar();

        $this->browse(function (Browser $browser) use ($gambar) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.create', absolute: false))
                ->type('#no_ba_cacah_nomor', '11');
            $this->pilihSbpLewatModal($browser, $this->sbp);

            $this->bukaModalDetail($browser, $this->sbp);
            $this->pilihFoto($browser, $this->sbp, $gambar);
            $this->tungguPratinjauTermuat($browser);
            $this->tutupModalDetail($browser);

            $browser->assertSeeIn('#status-foto-'.$this->sbp->id, 'Siap Diunggah');

            $this->isiFieldWajibKosong($browser, '#createPencacahanForm');
            $browser->click('#createPencacahanForm button[type="submit"]')
                ->waitForRoute('pencacahan.index');
        });

        $pivot = PencacahanSbp::firstWhere('sbp_id', $this->sbp->id);
        $this->assertNotNull($pivot, 'Baris pivot pencacahan_sbp harus terbentuk.');
        $foto = $pivot->getFirstMedia('foto');
        $this->assertNotNull($foto, 'Foto harus tersimpan di koleksi foto.');
        $this->assertFileExists($foto->getPath());
        $this->assertCount(1, $pivot->getMedia('foto'));
    }

    /** Edit: foto lama tampil di modal detail (dimuat dari route showPhoto) dan statusnya "Ada". */
    public function test_edit_pencacahan_menampilkan_foto_lama(): void
    {
        [$pencacahan] = $this->buatPencacahanDenganFoto();

        $this->browse(function (Browser $browser) use ($pencacahan) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.edit', $pencacahan->id, absolute: false))
                ->assertSeeIn('#status-foto-'.$this->sbp->id, 'Ada');

            $this->bukaModalDetail($browser, $this->sbp);
            $this->tungguPratinjauTermuat($browser);
            $browser->assertPresent('#btn-remove-foto-modal:not(.d-none)');
        });
    }

    /** Edit: foto lama diganti foto baru; koleksi singleFile hanya menyisakan satu foto (yang baru). */
    public function test_edit_pencacahan_mengganti_foto(): void
    {
        [$pencacahan, $pivot] = $this->buatPencacahanDenganFoto();
        $fotoLamaId = $pivot->getFirstMedia('foto')->id;
        $gambarBaru = $this->buatGambar();

        $this->browse(function (Browser $browser) use ($pencacahan, $gambarBaru) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.edit', $pencacahan->id, absolute: false));

            $this->bukaModalDetail($browser, $this->sbp);
            $this->pilihFoto($browser, $this->sbp, $gambarBaru);
            $this->tungguPratinjauTermuat($browser);
            $this->tutupModalDetail($browser);

            $browser->assertSeeIn('#status-foto-'.$this->sbp->id, 'Diganti');

            $this->isiFieldWajibKosong($browser, '#editPencacahanForm');
            $browser->click('#editPencacahanForm button[type="submit"]')
                ->waitForRoute('pencacahan.index');
        });

        $pivot = $pivot->fresh();
        $this->assertCount(1, $pivot->getMedia('foto'));
        $this->assertNotSame($fotoLamaId, $pivot->getFirstMedia('foto')->id);
        $this->assertDatabaseMissing('media', ['id' => $fotoLamaId]);
    }

    /** Edit: foto lama dihapus lewat tombol hapus di modal, tanpa foto pengganti. */
    public function test_edit_pencacahan_menghapus_foto(): void
    {
        [$pencacahan, $pivot] = $this->buatPencacahanDenganFoto();

        $this->browse(function (Browser $browser) use ($pencacahan) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.edit', $pencacahan->id, absolute: false));

            $this->bukaModalDetail($browser, $this->sbp);
            $this->tungguPratinjauTermuat($browser);
            $browser->click('#btn-remove-foto-modal');
            $this->tutupModalDetail($browser);

            $browser->assertSeeIn('#status-foto-'.$this->sbp->id, 'Akan Dihapus');

            $this->isiFieldWajibKosong($browser, '#editPencacahanForm');
            $browser->click('#editPencacahanForm button[type="submit"]')
                ->waitForRoute('pencacahan.index');
        });

        $this->assertCount(0, $pivot->fresh()->getMedia('foto'));
    }

    /** 30 jenis barang berbeda: 4 cukai, 24 kondisional lain, 2 barang biasa. @return list<int> */
    private function buatTigaPuluhJenisBarang(): array
    {
        $satuan = RefSatuan::create(['nama_satuan' => 'KG']);
        $nama = array_merge(
            DetailPencacahan::JENIS_BARANG_CUKAI,
            DetailPencacahan::JENIS_BARANG_KONDISIONAL_LAIN,
            ['Barang Biasa A', 'Barang Biasa B'],
        );
        $this->assertCount(30, $nama);

        $jenisIds = [];
        foreach ($nama as $i => $namaBarang) {
            $jenisIds[] = RefJenisBarang::create([
                'nomor_urut' => $i + 1,
                'nama_barang' => $namaBarang,
                'id_satuan_default' => $satuan->id,
            ])->id;
        }

        return $jenisIds;
    }

    /**
     * Regresi N+1 fetch: 30 baris barang dengan 30 jenis berbeda semuanya selesai memuat field-nya
     * (tidak ada yang macet di "Memuat..."), lalu 30 baris lagi dengan jenis yang sama tidak memicu
     * fetch baru ke getBarangFields karena dilayani dari cache.
     */
    public function test_tiga_puluh_barang_berbeda_memuat_field_dan_memakai_cache(): void
    {
        $jenisIds = $this->buatTigaPuluhJenisBarang();

        $this->browse(function (Browser $browser) use ($jenisIds) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.create', absolute: false))
                ->type('#no_ba_cacah_nomor', '30');
            $this->pilihSbpLewatModal($browser, $this->sbp);
            $this->bukaModalDetail($browser, $this->sbp);

            // Hitung setiap fetch ke endpoint field barang.
            $browser->script("window.__fetchFields = 0; const asli = window.fetch;
                window.fetch = (url, ...args) => { if (String(url).includes('get-barang-fields')) window.__fetchFields++; return asli(url, ...args); };");

            $tambahDanPilih = function (int $posisi, int $jenisId) use ($browser) {
                $browser->click('#btnTambahBarang');
                $browser->select(".barang-item:nth-child({$posisi}) .input-jenis-barang", (string) $jenisId);
            };

            foreach ($jenisIds as $i => $jenisId) {
                $tambahDanPilih($i + 1, $jenisId);
            }

            $browser->waitUsing(30, 200, fn () => $browser->script(
                "return document.querySelectorAll('#barangItemsContainer .spinner-border').length === 0
                    && document.querySelectorAll('#barangItemsContainer .alert-danger').length === 0;"
            )[0], 'Ada baris yang masih "Memuat..." atau gagal memuat field.');

            $this->assertSame(30, $browser->script("return document.querySelectorAll('#barangItemsContainer .barang-item').length;")[0]);
            $this->assertSame(30, $browser->script('return window.__fetchFields;')[0], '30 jenis berbeda = 30 fetch.');

            // 30 baris tambahan dengan jenis yang sama: harus dari cache, tanpa fetch baru.
            foreach ($jenisIds as $i => $jenisId) {
                $tambahDanPilih(31 + $i, $jenisId);
            }

            $browser->waitUsing(10, 200, fn () => $browser->script(
                "return document.querySelectorAll('#barangItemsContainer .barang-item').length === 60
                    && document.querySelectorAll('#barangItemsContainer .spinner-border').length === 0;"
            )[0], 'Baris tambahan tidak selesai dimuat.');

            $this->assertSame(30, $browser->script('return window.__fetchFields;')[0], 'Baris dengan jenis sama tidak boleh fetch lagi.');
        });
    }

    /**
     * Edit dengan 30 barang tersimpan: baris bertanda data (tersimpan) selalu fetch fresh dan tidak
     * mengisi cache (30 fetch). Baris baru jenis yang sama baru fetch sekali per jenis (30 fetch),
     * lalu 30 baris baru berikutnya dilayani cache tanpa fetch.
     */
    public function test_edit_tiga_puluh_barang_tersimpan_fetch_fresh_lalu_baris_baru_memakai_cache(): void
    {
        $jenisIds = $this->buatTigaPuluhJenisBarang();

        $pencacahan = Pencacahan::create([
            'no_ba_cacah' => 'BA-9/KBC.010202/Cacah/2026',
            'tanggal_ba_cacah' => '2026-02-01',
            'id_petugas_1' => $this->petugas1->id,
        ]);
        $pencacahan->sbp()->attach($this->sbp->id);
        $pivot = PencacahanSbp::firstWhere(['pencacahan_id' => $pencacahan->id, 'sbp_id' => $this->sbp->id]);
        foreach ($jenisIds as $i => $jenisId) {
            DetailPencacahan::create([
                'pencacahan_sbp_id' => $pivot->id,
                'id_jenis_barang' => $jenisId,
                'urutan' => $i + 1,
            ]);
        }

        $this->browse(function (Browser $browser) use ($pencacahan, $jenisIds) {
            $browser->loginAs($this->admin)->visit(route('pencacahan.edit', $pencacahan->id, absolute: false))
                ->assertPresent('#selected-row-'.$this->sbp->id);

            // Pasang penghitung fetch sebelum modal dibuka (field baris tersimpan dimuat saat modal dibuka).
            $browser->script("window.__fetchFields = 0; const asli = window.fetch;
                window.fetch = (url, ...args) => { if (String(url).includes('get-barang-fields')) window.__fetchFields++; return asli(url, ...args); };");

            $this->bukaModalDetail($browser, $this->sbp);

            $tunggu = fn (int $jumlahBaris) => $browser->waitUsing(30, 200, fn () => $browser->script(
                "return document.querySelectorAll('#barangItemsContainer .barang-item').length === {$jumlahBaris}
                    && document.querySelectorAll('#barangItemsContainer .spinner-border').length === 0
                    && document.querySelectorAll('#barangItemsContainer .alert-danger').length === 0;"
            )[0], "Ada baris yang tidak selesai dimuat ({$jumlahBaris} baris).");

            $tunggu(30);
            $this->assertSame(30, $browser->script('return window.__fetchFields;')[0], 'Baris tersimpan selalu fetch fresh.');

            $tambahDanPilih = function (int $posisi, int $jenisId) use ($browser) {
                $browser->click('#btnTambahBarang');
                $browser->select(".barang-item:nth-child({$posisi}) .input-jenis-barang", (string) $jenisId);
            };

            // 30 baris baru, jenis berbeda: cache belum terisi oleh baris tersimpan, jadi tiap jenis fetch sekali.
            foreach ($jenisIds as $i => $jenisId) {
                $tambahDanPilih(31 + $i, $jenisId);
            }
            $tunggu(60);
            $this->assertSame(60, $browser->script('return window.__fetchFields;')[0], 'Baris tersimpan tidak boleh mengisi cache.');

            // 30 baris baru lagi, jenis yang sama: dari cache.
            foreach ($jenisIds as $i => $jenisId) {
                $tambahDanPilih(61 + $i, $jenisId);
            }
            $tunggu(90);
            $this->assertSame(60, $browser->script('return window.__fetchFields;')[0], 'Baris baru berjenis sama tidak boleh fetch lagi.');
        });
    }
}
