<?php

namespace Tests\Feature;

use App\Models\Lpt;
use App\Models\Sbp;
use Tests\TestCase;

class LptTest extends TestCase
{
    private Sbp $sbp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loginSebagaiAdmin();
        [$petugas1, $petugas2] = $this->buatDuaPetugas();

        $this->sbp = $this->buatSbp();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nomor_lpt_int' => 1,
            'tanggal_lpt' => '2026-01-15',
            'jenis_lpt' => 'bandara',
            'sbp_id' => $this->sbp->id,
        ], $overrides);
    }

    public function test_index_lpt_render_ok(): void
    {
        $response = $this->get(route('lpt.index'));

        $response->assertOk();
    }

    /** Halaman create harus render tanpa error. */
    public function test_create_lpt_render_ok(): void
    {
        $response = $this->get(route('lpt.create'));

        $response->assertOk();
        $response->assertSee('Pilih SBP');
    }

    /** Halaman edit harus render tanpa error dengan data terisi dari record asli. */
    public function test_edit_lpt_render_ok(): void
    {
        $lpt = Lpt::create(array_merge($this->payload(), ['nomor_lpt' => 'LPT-1/KBC.0102/2026']));

        $response = $this->get(route('lpt.edit', $lpt->id));

        $response->assertOk();
    }

    /** Submit data valid harus berhasil tersimpan dengan nomor terformat otomatis. */
    public function test_store_lpt_dengan_data_valid_berhasil(): void
    {
        $response = $this->post(route('lpt.store'), $this->payload());

        $response->assertRedirect(route('lpt.index'));
        $this->assertDatabaseHas('lpt', ['nomor_lpt' => 'LPT-1/KBC.0102/2026']);
    }

    /**
     * PhotoUploadField harus tertanam di halaman, bukan dimuat dari file terpisah: di hosting dengan
     * folder web terpisah, public/js tidak ikut ter-deploy dan foto di halaman edit tidak tampil.
     */
    public function test_halaman_create_dan_edit_menyisipkan_photo_upload_field_langsung(): void
    {
        $lpt = Lpt::create(array_merge($this->payload(), ['nomor_lpt' => 'LPT-1/KBC.0102/2026']));

        foreach ([route('lpt.create'), route('lpt.edit', $lpt->id)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('class PhotoUploadField', $html, "PhotoUploadField tidak tertanam di {$url}");
            $this->assertStringNotContainsString('photo-upload.js', $html, "{$url} tidak boleh memuat photo-upload.js dari luar");
        }
    }
}
