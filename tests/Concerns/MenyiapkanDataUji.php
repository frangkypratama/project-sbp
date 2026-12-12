<?php

namespace Tests\Concerns;

use App\Models\Petugas;
use App\Models\Role;
use App\Models\Sbp;
use App\Models\User;

/**
 * Helper data uji bersama untuk feature test, supaya setUp() tiap file
 * tidak mengulang pembuatan admin, petugas, dan SBP dari nol.
 */
trait MenyiapkanDataUji
{
    /** Buat user admin lalu login sebagai user tersebut. */
    protected function loginSebagaiAdmin(array $overrides = []): User
    {
        $role = Role::updateOrCreate(['name' => 'admin'], ['label' => 'Admin', 'is_admin' => true]);
        $user = User::factory()->create(array_merge(['role_id' => $role->id, 'nip' => '999999'], $overrides));
        $this->actingAs($user);

        return $user;
    }

    protected function buatPetugas(string $nama = 'Petugas Satu', string $nip = '111111'): Petugas
    {
        return Petugas::firstOrCreate(['nip' => $nip], [
            'nama' => $nama,
            'pangkat' => 'Pangkat',
            'golongan' => 'III/a',
            'jabatan' => 'Jabatan',
        ]);
    }

    /** @return array{0: Petugas, 1: Petugas} */
    protected function buatDuaPetugas(): array
    {
        return [$this->buatPetugas('Petugas Satu', '111111'), $this->buatPetugas('Petugas Dua', '222222')];
    }

    /** Bikin satu baris SBP lengkap siap pakai sebagai dokumen induk (memakai dua petugas baku). */
    protected function buatSbp(int $nomorInt = 1, string $namaPelaku = 'Pelaku Uji'): Sbp
    {
        [$petugas1, $petugas2] = $this->buatDuaPetugas();

        return Sbp::create([
            'nomor_sbp' => "SBP-{$nomorInt}/KBC.0102/2026",
            'nomor_ba_riksa' => "BA-{$nomorInt}/RIKSA/KBC.010202/2026",
            'nomor_ba_tegah' => "BA-{$nomorInt}/TEGAH/KBC.010202/2026",
            'nomor_ba_segel' => "BA-{$nomorInt}/SEGEL/KBC.010202/2026",
            'tanggal_sbp' => '2026-01-10',
            'nomor_surat_perintah' => "PRIN-{$nomorInt}",
            'tanggal_surat_perintah' => '2026-01-10',
            'nama_pelaku' => $namaPelaku,
            'jenis_identitas' => 'KTP',
            'nomor_identitas' => '99999',
            'lokasi_penindakan' => 'Lokasi',
            'waktu_penindakan' => '11:00',
            'alasan_penindakan' => 'Alasan',
            'jenis_barang' => 'Barang',
            'jumlah_barang' => 1,
            'jenis_satuan' => 'KG',
            'uraian_barang' => 'Uraian',
            'nama_petugas_1' => $petugas1->nama,
            'nama_petugas_2' => $petugas2->nama,
            'id_petugas_1' => $petugas1->id,
            'id_petugas_2' => $petugas2->id,
            'nomor_sbp_int' => $nomorInt,
            'kota_penindakan' => 'Kota',
            'kecamatan_penindakan' => 'Kecamatan',
        ]);
    }
}
