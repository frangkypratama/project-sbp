<?php

namespace Tests\Feature;

use App\Models\DetailPencacahan;
use App\Models\Pencacahan;
use App\Models\PencacahanSbp;
use App\Models\Petugas;
use App\Models\RefJenisBarang;
use App\Models\RefSatuan;
use Tests\TestCase;

class PencacahanTest extends TestCase
{
    private Petugas $petugas1;

    private Petugas $petugas2;

    private RefJenisBarang $jenisBarang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loginSebagaiAdmin();
        [$this->petugas1, $this->petugas2] = $this->buatDuaPetugas();

        $this->jenisBarang = RefJenisBarang::create([
            'nomor_urut' => 1,
            'nama_barang' => 'Barang Uji',
        ]);

        RefSatuan::create(['nama_satuan' => 'KG']);
    }

    private function detailItem(array $overrides = []): array
    {
        return array_merge([
            'id_jenis_barang' => $this->jenisBarang->id,
            'urutan' => 1,
            'uraian' => 'Barang Uji',
            'jumlah' => 1,
        ], $overrides);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'no_ba_cacah' => 'BA-CACAH-1',
            'tanggal_ba_cacah' => '2026-02-01',
            'id_petugas_1' => $this->petugas1->id,
            'id_petugas_2' => $this->petugas2->id,
            'id_sbp' => [],
            'detail_barang_json' => [],
        ], $overrides);
    }

    /** Halaman index harus render tanpa error. */
    public function test_index_pencacahan_render_ok(): void
    {
        $response = $this->get(route('pencacahan.index'));

        $response->assertOk();
    }

    /** Halaman create harus render tanpa error (form utama + modal pemilihan SBP + modal detail). */
    public function test_create_pencacahan_render_ok(): void
    {
        $response = $this->get(route('pencacahan.create'));

        $response->assertOk();
        $response->assertSee('Pilih Dokumen SBP');
    }

    /** Halaman edit harus render tanpa error dengan data terisi dari record asli. */
    public function test_edit_pencacahan_render_ok(): void
    {
        $sbp = $this->buatSbp(600, 'Pelaku Edit');
        $this->post(route('pencacahan.store'), $this->payload([
            'no_ba_cacah' => 'BA-CACAH-EDIT',
            'id_sbp' => [$sbp->id],
        ]));
        $pencacahan = Pencacahan::firstOrFail();

        $response = $this->get(route('pencacahan.edit', $pencacahan->id));

        $response->assertOk();
        $response->assertSee('BA-CACAH-EDIT');
    }

    /** 1) Create Pencacahan dengan 1 SBP + beberapa detail → tersimpan benar di 3 level. */
    public function test_store_pencacahan_dengan_satu_sbp_dan_beberapa_detail_tersimpan_benar(): void
    {
        $sbp = $this->buatSbp(500, 'Pelaku Uji');

        $response = $this->post(route('pencacahan.store'), $this->payload([
            'id_sbp' => [$sbp->id],
            'detail_barang_json' => [
                $sbp->id => json_encode([
                    $this->detailItem(['urutan' => 1, 'uraian' => 'Barang A']),
                    $this->detailItem(['urutan' => 2, 'uraian' => 'Barang B']),
                ]),
            ],
        ]));

        $response->assertRedirect(route('pencacahan.index'));

        $this->assertDatabaseCount('pencacahan', 1);
        $this->assertDatabaseCount('pencacahan_sbp', 1);
        $this->assertDatabaseCount('detail_pencacahan', 2);

        $pencacahan = Pencacahan::first();
        $this->assertSame('BA-CACAH-1', $pencacahan->no_ba_cacah);

        $pivot = PencacahanSbp::where('pencacahan_id', $pencacahan->id)
            ->where('sbp_id', $sbp->id)
            ->first();
        $this->assertNotNull($pivot, 'Baris pivot pencacahan_sbp harus terbentuk untuk SBP yang dipilih.');

        $this->assertSame(2, DetailPencacahan::where('pencacahan_sbp_id', $pivot->id)->count());
        $this->assertDatabaseHas('detail_pencacahan', ['pencacahan_sbp_id' => $pivot->id, 'uraian' => 'Barang A']);
        $this->assertDatabaseHas('detail_pencacahan', ['pencacahan_sbp_id' => $pivot->id, 'uraian' => 'Barang B']);
    }

    /** 2) SBP yang sudah dicacah di satu dokumen ditandai disabled saat dipilih di dokumen lain. */
    public function test_sbp_yang_sudah_dicacah_ditandai_disabled_di_search_sbp(): void
    {
        $sbpDipakai = $this->buatSbp(501, 'Pelaku Dipakai');
        $sbpBebas = $this->buatSbp(502, 'Pelaku Bebas');

        $storeResponse = $this->post(route('pencacahan.store'), $this->payload([
            'no_ba_cacah' => 'BA-CACAH-2',
            'id_sbp' => [$sbpDipakai->id],
        ]));
        $storeResponse->assertRedirect(route('pencacahan.index'));

        $pencacahan = Pencacahan::first();

        // Mode create (tanpa pencacahan_id): SBP yang sudah dicacah di dokumen manapun harus disabled.
        $searchCreate = $this->get(
            route('pencacahan.searchSbp'),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $searchCreate->assertOk();
        $itemsCreate = collect($searchCreate->json('data'))->keyBy('id');
        $this->assertTrue((bool) $itemsCreate[$sbpDipakai->id]['is_disabled']);
        $this->assertFalse((bool) $itemsCreate[$sbpBebas->id]['is_disabled']);

        // Mode edit dokumen ITU SENDIRI: SBP yang sudah dipakai dokumen ini sendiri TIDAK disabled.
        $searchEditSelf = $this->get(
            route('pencacahan.searchSbp', ['pencacahan_id' => $pencacahan->id]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $itemsEditSelf = collect($searchEditSelf->json('data'))->keyBy('id');
        $this->assertFalse((bool) $itemsEditSelf[$sbpDipakai->id]['is_disabled']);

        // Mode edit dokumen LAIN: SBP yang dipakai dokumen pertama tetap disabled.
        $searchEditLain = $this->get(
            route('pencacahan.searchSbp', ['pencacahan_id' => $pencacahan->id + 999]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $itemsEditLain = collect($searchEditLain->json('data'))->keyBy('id');
        $this->assertTrue((bool) $itemsEditLain[$sbpDipakai->id]['is_disabled']);
    }

    /** 3) Update: detail lama dihapus lalu diganti baris baru — tidak ada baris nyasar/duplikat. */
    public function test_update_pencacahan_mengganti_detail_lama_dengan_baru_tanpa_baris_nyasar(): void
    {
        $sbp = $this->buatSbp(504, 'Pelaku Update');

        $storeResponse = $this->post(route('pencacahan.store'), $this->payload([
            'no_ba_cacah' => 'BA-CACAH-3',
            'id_sbp' => [$sbp->id],
            'detail_barang_json' => [
                $sbp->id => json_encode([
                    $this->detailItem(['urutan' => 1, 'uraian' => 'Detail Lama 1']),
                    $this->detailItem(['urutan' => 2, 'uraian' => 'Detail Lama 2']),
                ]),
            ],
        ]));
        $storeResponse->assertRedirect(route('pencacahan.index'));

        $pencacahan = Pencacahan::first();
        $pivot = PencacahanSbp::where('pencacahan_id', $pencacahan->id)->where('sbp_id', $sbp->id)->first();
        $this->assertSame(2, DetailPencacahan::where('pencacahan_sbp_id', $pivot->id)->count());

        $updateResponse = $this->put(route('pencacahan.update', $pencacahan->id), $this->payload([
            'no_ba_cacah' => 'BA-CACAH-3',
            'id_sbp' => [$sbp->id],
            'detail_barang_json' => [
                $sbp->id => json_encode([
                    $this->detailItem(['urutan' => 1, 'uraian' => 'Detail Baru']),
                ]),
            ],
        ]));
        $updateResponse->assertRedirect(route('pencacahan.index'));

        $this->assertDatabaseCount('detail_pencacahan', 1);
        $this->assertSame(1, DetailPencacahan::where('pencacahan_sbp_id', $pivot->id)->count());
        $this->assertDatabaseHas('detail_pencacahan', ['pencacahan_sbp_id' => $pivot->id, 'uraian' => 'Detail Baru']);
        $this->assertDatabaseMissing('detail_pencacahan', ['uraian' => 'Detail Lama 1']);
        $this->assertDatabaseMissing('detail_pencacahan', ['uraian' => 'Detail Lama 2']);
    }

    /** 4) Petugas 1 dan Petugas 2 wajib berbeda kalau keduanya diisi. */
    public function test_petugas_1_dan_petugas_2_harus_berbeda(): void
    {
        $sbp = $this->buatSbp(505, 'Pelaku Petugas Sama');

        $response = $this->post(route('pencacahan.store'), $this->payload([
            'no_ba_cacah' => 'BA-CACAH-4',
            'id_petugas_1' => $this->petugas1->id,
            'id_petugas_2' => $this->petugas1->id,
            'id_sbp' => [$sbp->id],
        ]));

        $response->assertSessionHasErrors(['id_petugas_2']);
        $this->assertDatabaseCount('pencacahan', 0);
    }

    /** 5) Delete Pencacahan: pivot pencacahan_sbp (+ detail turunannya) hilang lebih dulu, tanpa FK error. */
    public function test_delete_pencacahan_menghapus_pivot_sebelum_dokumen_induk(): void
    {
        $sbp = $this->buatSbp(506, 'Pelaku Hapus');

        $storeResponse = $this->post(route('pencacahan.store'), $this->payload([
            'no_ba_cacah' => 'BA-CACAH-5',
            'id_sbp' => [$sbp->id],
            'detail_barang_json' => [
                $sbp->id => json_encode([$this->detailItem()]),
            ],
        ]));
        $storeResponse->assertRedirect(route('pencacahan.index'));

        $pencacahan = Pencacahan::first();
        $this->assertNotNull(PencacahanSbp::where('pencacahan_id', $pencacahan->id)->first());
        $this->assertDatabaseCount('detail_pencacahan', 1);

        $deleteResponse = $this->delete(route('pencacahan.destroy', $pencacahan->id));

        $deleteResponse->assertRedirect(route('pencacahan.index'));
        $deleteResponse->assertSessionHas('success');
        $deleteResponse->assertSessionDoesntHaveErrors();

        $this->assertDatabaseCount('pencacahan', 0);
        $this->assertDatabaseCount('pencacahan_sbp', 0);
        $this->assertDatabaseCount('detail_pencacahan', 0);
    }
}
