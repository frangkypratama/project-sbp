<?php

namespace App\Services;

use App\Models\DetailPencacahan;
use App\Models\Pencacahan;
use App\Models\PencacahanSbp;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logic transaksi Pencacahan: simpan, ubah, hapus beserta detail barang dan foto.
 * Validasi tetap di controller.
 */
class PencacahanService
{
    public function __construct(private PhotoUploadService $photoUploadService)
    {
    }

    public function store(array $validatedData, Request $request): Pencacahan
    {
        return DB::transaction(function () use ($validatedData, $request) {
            $pencacahan = Pencacahan::create($validatedData);
            $pencacahan->sbp()->sync($validatedData['id_sbp']);

            $pencacahanSbps = PencacahanSbp::where('pencacahan_id', $pencacahan->id)->get()->keyBy('sbp_id');

            foreach ($validatedData['id_sbp'] as $sbpId) {
                $pencacahanSbp = $pencacahanSbps->get($sbpId);
                if (!$pencacahanSbp) continue;

                if (isset($request->detail_barang_json[$sbpId])) {
                    $this->syncDetailBarang($pencacahanSbp, json_decode($request->detail_barang_json[$sbpId], true));
                }

                if ($request->hasFile("foto_barang.$sbpId")) {
                    $this->addPhotoToPencacahanSbp($pencacahanSbp, $request->file("foto_barang.$sbpId"));
                }
            }

            return $pencacahan;
        });
    }

    public function update(Pencacahan $pencacahan, array $validatedData, Request $request): Pencacahan
    {
        return DB::transaction(function () use ($pencacahan, $validatedData, $request) {
            $pencacahan->update($validatedData);
            $pencacahan->sbp()->sync($validatedData['id_sbp']);

            $pencacahanSbps = PencacahanSbp::where('pencacahan_id', $pencacahan->id)->get()->keyBy('sbp_id');

            foreach ($pencacahanSbps as $sbpId => $pencacahanSbp) {
                // ── Detail Barang: hapus lama, insert baru ──
                $pencacahanSbp->details()->delete();

                if (isset($request->detail_barang_json[$sbpId])) {
                    $this->syncDetailBarang($pencacahanSbp, json_decode($request->detail_barang_json[$sbpId], true));
                }

                // ── Foto: 3 kemungkinan ──
                $hasNewUpload = $request->hasFile("foto_barang.$sbpId");
                $wantRemove = $request->input("remove_foto.$sbpId") == '1';

                if ($hasNewUpload) {
                    // Kasus 1: Ada upload baru → collection 'foto' singleFile() otomatis
                    // menghapus foto lama saat foto baru ditambahkan.
                    $this->addPhotoToPencacahanSbp($pencacahanSbp, $request->file("foto_barang.$sbpId"));
                } elseif ($wantRemove) {
                    // Kasus 2: User eksplisit hapus foto (tanpa upload pengganti)
                    $pencacahanSbp->clearMediaCollection('foto');
                }
                // Kasus 3: Tidak ada upload baru, tidak minta hapus → foto lama tetap ada
            }

            return $pencacahan;
        });
    }

    public function destroy(Pencacahan $pencacahan): void
    {
        DB::transaction(function () use ($pencacahan) {
            PencacahanSbp::where('pencacahan_id', $pencacahan->id)->delete();
            $pencacahan->delete();
        });
    }

    /**
     * Simpan detail barang satu SBP dari hasil json_decode (kolom di luar $fillable dibuang).
     */
    private function syncDetailBarang(PencacahanSbp $pivot, mixed $detailBarangArray): void
    {
        if (!is_array($detailBarangArray)) {
            return;
        }

        $fillableAttributes = array_flip((new DetailPencacahan())->getFillable());

        $detailsToCreate = array_map(function ($item) use ($pivot, $fillableAttributes) {
            $filteredItem = array_intersect_key($item, $fillableAttributes);
            $filteredItem['pencacahan_sbp_id'] = $pivot->id;
            return $filteredItem;
        }, $detailBarangArray);

        foreach (array_filter($detailsToCreate) as $detail) {
            DetailPencacahan::create($detail);
        }
    }

    private function addPhotoToPencacahanSbp(PencacahanSbp $pencacahanSbp, UploadedFile $file): void
    {
        $wasCompressed = $this->photoUploadService->compressInPlace($file, [
            'compress_threshold_kb' => 300,
        ]);

        $extension = $wasCompressed ? 'jpg' : $file->getClientOriginalExtension();
        $randomName = Str::random(40) . '.' . $extension;

        // Collection 'foto' didaftarkan sebagai singleFile() - upload baru otomatis
        // menggantikan (menghapus) foto lama di collection yang sama.
        $pencacahanSbp->addMedia($file)
            ->usingFileName($randomName)
            ->toMediaCollection('foto');
    }
}
