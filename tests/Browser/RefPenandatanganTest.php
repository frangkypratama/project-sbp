<?php

namespace Tests\Browser;

use App\Models\Petugas;
use App\Models\RefPenandatangan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Concerns\MenyiapkanDataUji;
use Tests\DuskTestCase;

/**
 * Test browser Referensi Penandatangan: default yang dipilih tersimpan, lalu form
 * create dokumen langsung terisi.
 */
class RefPenandatanganTest extends DuskTestCase
{
    use DatabaseTruncation;
    use MenyiapkanDataUji;

    public function test_simpan_default_lalu_form_create_terisi(): void
    {
        $role = Role::updateOrCreate(['name' => 'admin'], ['label' => 'Admin', 'is_admin' => true]);
        $admin = User::factory()->create(['role_id' => $role->id, 'nip' => '999999']);
        /** @var Petugas $pemeriksa */
        [, $pemeriksa] = $this->buatDuaPetugas();
        $sbp = $this->buatSbp();

        $this->browse(function (Browser $browser) use ($admin, $pemeriksa, $sbp) {
            $browser->loginAs($admin)->visit(route('ref-penandatangan.index', absolute: false))
                ->select('#lphp-pemeriksa', (string) $pemeriksa->id)
                ->click('#formPenandatangan button[type="submit"]')
                ->waitForText('Referensi penandatangan berhasil disimpan.')
                ->assertSelected('#lphp-pemeriksa', (string) $pemeriksa->id)
                ->visit(route('lphp.create', ['sbp_id' => $sbp->id], absolute: false))
                ->assertSelected('#pemeriksa_id', (string) $pemeriksa->id);
        });

        $this->assertSame($pemeriksa->id, RefPenandatangan::sole()->petugas_id);
    }
}
