<?php

namespace App\Http\Controllers;

use App\Models\RefKota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Referensi Kota/Kabupaten & Kecamatan untuk dropdown lokasi penindakan SBP.
 */
class RefKotaController extends Controller
{
    public function index(): View
    {
        return view('ref-kota', ['kota' => RefKota::cached()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['urutan'] = (int) RefKota::max('urutan') + 1;

        RefKota::create($data);

        return redirect()->route('ref-kota.index')->with('success', 'Kota/kabupaten berhasil ditambahkan.');
    }

    public function update(Request $request, RefKota $refKota): RedirectResponse
    {
        $refKota->update($this->validasi($request, $refKota));

        return redirect()->route('ref-kota.index')->with('success', 'Kota/kabupaten berhasil diperbarui.');
    }

    public function destroy(RefKota $refKota): RedirectResponse
    {
        // SBP lama menyimpan nama kota & kecamatan sebagai teks, jadi menghapus
        // referensi tidak mengubah dokumen yang sudah ada.
        $refKota->delete();

        return redirect()->route('ref-kota.index')->with('success', 'Kota/kabupaten berhasil dihapus.');
    }

    private function validasi(Request $request, ?RefKota $kota = null): array
    {
        $request->merge(['kecamatan_list' => RefKota::parseKecamatan($request->input('kecamatan'))]);

        $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('ref_kota', 'nama')->ignore($kota?->id)],
            'kecamatan_list' => ['required', 'array', 'min:1'],
            'kecamatan_list.*' => ['string', 'max:255'],
        ], [
            'kecamatan_list.required' => 'Isi minimal satu kecamatan.',
            'kecamatan_list.min' => 'Isi minimal satu kecamatan.',
        ], [
            'nama' => 'Nama Kota/Kabupaten',
            'kecamatan_list' => 'Kecamatan',
        ]);

        return [
            'nama' => trim($request->input('nama')),
            'kecamatan' => $request->input('kecamatan_list'),
        ];
    }
}
