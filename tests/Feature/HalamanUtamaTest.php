<?php

namespace Tests\Feature;

use Tests\TestCase;

class HalamanUtamaTest extends TestCase
{
    public function test_user_login_bisa_membuka_dashboard(): void
    {
        $this->loginSebagaiAdmin();

        $this->get('/')->assertOk();
    }

    public function test_grafik_bulanan_dikelompokkan_per_bulan_berurutan(): void
    {
        $this->loginSebagaiAdmin();
        $sbp = $this->buatSbp(1); // 2026-01-10

        foreach ([[2, '2025-12-31'], [3, '2026-01-25'], [4, '2026-10-02']] as [$no, $tanggal]) {
            $salinan = $sbp->replicate();
            $salinan->fill([
                'nomor_sbp' => "SBP-{$no}/X/2026", 'nomor_ba_riksa' => "BA-{$no}/RIKSA/X/2026",
                'nomor_ba_tegah' => "BA-{$no}/TEGAH/X/2026", 'nomor_ba_segel' => "BA-{$no}/SEGEL/X/2026",
                'nomor_sbp_int' => $no, 'tanggal_sbp' => $tanggal,
            ])->save();
        }

        $response = $this->get('/')->assertOk();

        // Bulan 10 harus setelah bulan 1 (urutan angka, bukan teks).
        $this->assertSame(['December 2025', 'January 2026', 'October 2026'], $response->viewData('monthlyLabels')->all());
        $this->assertSame([1, 2, 1], $response->viewData('monthlyCounts')->map(fn ($n) => (int) $n)->all());
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect();
    }
}
