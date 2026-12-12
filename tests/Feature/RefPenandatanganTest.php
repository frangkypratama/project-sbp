<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Petugas;
use App\Models\RefPenandatangan;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MembuatRantaiPenyidikan;
use Tests\TestCase;

/**
 * Referensi Penandatangan: halaman pengaturan, hak akses, dan pengisian awal
 * petugas di form create LPHP s.d. LHP.
 */
class RefPenandatanganTest extends TestCase
{
    use MembuatRantaiPenyidikan;

    private User $admin;

    private Petugas $petugas1;

    private Petugas $petugas2;

    private Sbp $sbp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->loginSebagaiAdmin();
        [$this->petugas1, $this->petugas2] = $this->buatDuaPetugas();
        $this->sbp = $this->buatSbp();
    }

    /** Buka form create dokumen, lengkap dengan seluruh rantai induknya. */
    private function bukaFormCreate(string $dokumen): TestResponse
    {
        if ($dokumen === 'lphp') {
            return $this->get(route('lphp.create', ['sbp_id' => $this->sbp->id]));
        }

        $induk = $this->buatLphp();
        foreach (['lp' => 'buatLp', 'lpp' => 'buatLpp', 'lpf' => 'buatLpf', 'split' => 'buatSplit', 'lhp' => null] as $tahap => $pembuat) {
            if ($tahap === $dokumen) {
                break;
            }
            $induk = $this->{$pembuat}($induk);
        }

        return $this->get(route("{$dokumen}.create", [$induk->getTable().'_id' => $induk->id]));
    }

    /** Id petugas yang terpilih pada sebuah select; null bila hanya placeholder. */
    private function nilaiTerpilih(TestResponse $response, string $field): ?int
    {
        $response->assertOk();
        $this->assertSame(
            1,
            preg_match('/<select[^>]*id="'.preg_quote($field, '/').'".*?<\/select>/s', $response->getContent(), $select),
            "Select {$field} harus ada di form."
        );

        return preg_match('/<option value="(\d+)" selected>/', $select[0], $opsi) ? (int) $opsi[1] : null;
    }

    private function simpanDefault(string $dokumen, string $peran, Petugas $petugas): RefPenandatangan
    {
        return RefPenandatangan::create(['dokumen' => $dokumen, 'peran' => $peran, 'petugas_id' => $petugas->id]);
    }

    /** @return iterable<string, array{0: string}> */
    public static function daftarDokumen(): iterable
    {
        foreach (array_keys(RefPenandatangan::DOKUMEN) as $dokumen) {
            yield $dokumen => [$dokumen];
        }
    }

    // ─────────────────────────── Halaman pengaturan ───────────────────────────

    public function test_index_menampilkan_semua_peran(): void
    {
        $response = $this->get(route('ref-penandatangan.index'))->assertOk();

        foreach (RefPenandatangan::DOKUMEN as $dokumen => $info) {
            foreach (array_keys($info['peran']) as $peran) {
                $response->assertSee("name=\"penandatangan[{$dokumen}][{$peran}]\"", false);
            }
        }
    }

    public function test_sidebar_menampilkan_menu(): void
    {
        $this->get(route('dashboard'))->assertSee('Referensi Penandatangan');
    }

    public function test_simpan_ubah_dan_kosongkan_default(): void
    {
        $simpan = fn ($id) => $this->put(route('ref-penandatangan.update'), ['penandatangan' => ['lpp' => ['pengampu' => $id]]])
            ->assertRedirect(route('ref-penandatangan.index'))
            ->assertSessionHasNoErrors();
        $tersimpan = fn () => RefPenandatangan::where(['dokumen' => 'lpp', 'peran' => 'pengampu'])->sole()->petugas_id;

        $simpan($this->petugas1->id);
        $this->assertSame($this->petugas1->id, $tersimpan());

        $simpan($this->petugas2->id);
        $this->assertSame($this->petugas2->id, $tersimpan());

        $simpan('');
        $this->assertNull($tersimpan());
    }

    public function test_peran_yang_tidak_dikirim_tidak_berubah(): void
    {
        $this->simpanDefault('lp', 'pejabat_penerbit', $this->petugas1);

        $this->put(route('ref-penandatangan.update'), ['penandatangan' => ['lpp' => ['pengampu' => $this->petugas2->id]]]);

        $this->assertDatabaseHas('ref_penandatangan', ['dokumen' => 'lp', 'petugas_id' => $this->petugas1->id]);
    }

    public function test_hanya_perubahan_nyata_yang_tercatat_di_log_aktivitas(): void
    {
        $data = ['penandatangan' => ['lp' => ['pejabat_penerbit' => $this->petugas1->id]]];
        $jumlahLog = fn () => ActivityLog::where('subject_type', 'RefPenandatangan')->count();

        $this->put(route('ref-penandatangan.update'), $data);
        $this->assertSame(1, $jumlahLog());

        $this->put(route('ref-penandatangan.update'), $data);
        $this->assertSame(1, $jumlahLog());
    }

    public function test_petugas_terhapus_ditolak_saat_simpan(): void
    {
        $this->petugas2->delete();

        $this->put(route('ref-penandatangan.update'), ['penandatangan' => ['lp' => ['pejabat_penerbit' => $this->petugas2->id]]])
            ->assertSessionHasErrors('penandatangan.lp.pejabat_penerbit');
        $this->assertDatabaseCount('ref_penandatangan', 0);
    }

    public function test_petugas_1_dan_2_split_tidak_boleh_sama(): void
    {
        $this->put(route('ref-penandatangan.update'), ['penandatangan' => ['split' => [
            'petugas1' => $this->petugas1->id,
            'petugas2' => $this->petugas1->id,
        ]]])->assertSessionHasErrors('penandatangan.split.petugas2');

        $this->assertDatabaseCount('ref_penandatangan', 0);
    }

    public function test_petugas_split_boleh_sama_sama_kosong(): void
    {
        $this->put(route('ref-penandatangan.update'), ['penandatangan' => ['split' => ['petugas1' => '', 'petugas2' => '']]])
            ->assertSessionHasNoErrors();
    }

    public function test_index_memperingatkan_petugas_terhapus(): void
    {
        $this->simpanDefault('lp', 'pejabat_penerbit', $this->petugas2);
        $this->get(route('ref-penandatangan.index'))->assertDontSee('peringatanPetugasTerhapus');

        $this->petugas2->delete();

        $this->get(route('ref-penandatangan.index'))
            ->assertSee('peringatanPetugasTerhapus')
            ->assertSee('Pejabat Penerbit LP: Petugas Dua');
    }

    // ─────────────────────────── Hak akses ───────────────────────────

    public function test_akses_mengikuti_permission(): void
    {
        $role = Role::create(['name' => 'role-uji', 'label' => 'Role Uji', 'is_admin' => false]);
        $this->actingAs(User::factory()->create(['role_id' => $role->id, 'nip' => '777771']));

        $this->get(route('ref-penandatangan.index'))->assertForbidden();
        $this->put(route('ref-penandatangan.update'), ['penandatangan' => []])->assertForbidden();

        // Permission dibuat oleh migration, tanpa seeder.
        $role->permissions()->attach(Permission::firstWhere('key', 'ref-penandatangan'));
        Role::forgetCache($role->id);

        $this->get(route('ref-penandatangan.index'))->assertOk()->assertSee('Referensi Penandatangan');
    }

    // ─────────────────────────── Pengisian form create ───────────────────────────

    #[DataProvider('daftarDokumen')]
    public function test_form_create_terisi_default(string $dokumen): void
    {
        // Akun yang terhubung ke petugas tidak boleh menggeser pilihan di referensi.
        $this->admin->update(['petugas_id' => $this->buatPetugas('Petugas Login', '333333')->id]);

        // Peran bergantian dua petugas supaya default yang tertukar antarperan ketahuan.
        $harapan = [];
        foreach (array_keys(RefPenandatangan::DOKUMEN[$dokumen]['peran']) as $i => $peran) {
            $petugas = $i % 2 ? $this->petugas1 : $this->petugas2;
            $this->simpanDefault($dokumen, $peran, $petugas);
            $harapan[$peran.'_id'] = $petugas->id;
        }

        $response = $this->bukaFormCreate($dokumen);

        foreach ($harapan as $field => $id) {
            $this->assertSame($id, $this->nilaiTerpilih($response, $field), $field);
        }
    }

    #[DataProvider('daftarDokumen')]
    public function test_form_create_kosong_tanpa_default(string $dokumen): void
    {
        $response = $this->bukaFormCreate($dokumen);

        foreach (array_keys(RefPenandatangan::DOKUMEN[$dokumen]['peran']) as $peran) {
            $this->assertNull($this->nilaiTerpilih($response, $peran.'_id'), $peran);
        }
    }

    public function test_default_petugas_terhapus_diabaikan(): void
    {
        $this->simpanDefault('lp', 'pejabat_penerbit', $this->petugas2);
        $this->petugas2->delete();

        $this->assertNull($this->nilaiTerpilih($this->bukaFormCreate('lp'), 'pejabat_penerbit_id'));
    }

    public function test_input_lama_lebih_diutamakan_daripada_default(): void
    {
        $this->simpanDefault('lp', 'pejabat_penerbit', $this->petugas1);
        $this->withSession(['_old_input' => ['pejabat_penerbit_id' => $this->petugas2->id]]);

        $this->assertSame($this->petugas2->id, $this->nilaiTerpilih($this->bukaFormCreate('lp'), 'pejabat_penerbit_id'));
    }

    public function test_form_edit_tidak_terpengaruh_default(): void
    {
        $lp = $this->buatLp($this->buatLphp());
        $this->simpanDefault('lp', 'pejabat_penerbit', $this->petugas2);

        $this->assertSame($this->petugas1->id, $this->nilaiTerpilih($this->get(route('lp.edit', $lp->id)), 'pejabat_penerbit_id'));
    }

    public function test_store_split_dengan_petugas_sama_ditolak(): void
    {
        $lpf = $this->buatLpf($this->buatLpp($this->buatLp($this->buatLphp())));

        $this->post(route('split.store'), [
            'lpf_id' => $lpf->id,
            'tanggal_split' => '2026-01-20',
            'dasar' => 'Dasar uji',
            'pertimbangan' => 'Pertimbangan uji',
            'petugas1_id' => $this->petugas1->id,
            'petugas2_id' => $this->petugas1->id,
            'penerbit_id' => $this->petugas1->id,
        ])->assertSessionHasErrors('petugas2_id');

        $this->assertDatabaseCount('split', 0);
    }
}
