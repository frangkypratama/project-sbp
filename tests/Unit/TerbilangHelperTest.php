<?php

namespace Tests\Unit;

use App\Helpers\TerbilangHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TerbilangHelperTest extends TestCase
{
    /** @return array<string, array{0: int, 1: string}> */
    public static function angkaProvider(): array
    {
        return [
            'nol' => [0, ''],
            'satuan' => [7, 'tujuh'],
            'sebelas' => [11, 'sebelas'],
            'belasan' => [15, 'lima belas'],
            'puluhan' => [42, 'empat puluh dua'],
            'seratus' => [100, 'seratus'],
            'ratusan' => [345, 'tiga ratus empat puluh lima'],
            'seribu' => [1000, 'seribu'],
            'ribuan' => [2026, 'dua ribu dua puluh enam'],
            'jutaan' => [1500000, 'satu juta lima ratus ribu'],
        ];
    }

    #[DataProvider('angkaProvider')]
    public function test_terbilang_mengubah_angka_menjadi_kata(int $angka, string $kata): void
    {
        $this->assertSame($kata, TerbilangHelper::terbilang($angka));
    }

    public function test_ucfirst_mengkapitalkan_huruf_pertama_dan_aman_untuk_kosong(): void
    {
        $this->assertSame('Sepuluh', TerbilangHelper::ucfirst('sepuluh'));
        $this->assertSame('', TerbilangHelper::ucfirst(''));
        $this->assertSame('', TerbilangHelper::ucfirst(null));
    }

    /** Nama bulan bergantung locale Carbon, jadi hanya hari dan tahun yang dipastikan di sini. */
    public function test_tanggal_menuliskan_hari_dan_tahun_dalam_kata(): void
    {
        $hasil = TerbilangHelper::tanggal('2026-01-10');

        $this->assertStringStartsWith('Sepuluh ', $hasil);
        $this->assertStringEndsWith(' Dua ribu dua puluh enam', $hasil);
    }
}
