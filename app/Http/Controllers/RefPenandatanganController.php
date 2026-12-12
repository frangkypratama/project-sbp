<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use App\Models\RefPenandatangan;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RefPenandatanganController extends Controller
{
    public function index()
    {
        $petugasData = Petugas::orderBy('nama')->get();

        $tersimpan = [];
        $petugasTerhapus = [];

        foreach (RefPenandatangan::with(['petugas' => fn ($q) => $q->withTrashed()])->get() as $baris) {
            if ($baris->petugas?->trashed()) {
                $petugasTerhapus[$baris->dokumen][$baris->peran] = $baris->petugas->nama;
            } else {
                $tersimpan[$baris->dokumen][$baris->peran] = $baris->petugas_id;
            }
        }

        return view('ref-penandatangan', [
            'dokumenList' => RefPenandatangan::DOKUMEN,
            'petugasData' => $petugasData,
            'tersimpan' => $tersimpan,
            'petugasTerhapus' => $petugasTerhapus,
        ]);
    }

    public function update(Request $request)
    {
        $rules = ['penandatangan' => 'required|array'];
        $attributes = [];

        foreach (RefPenandatangan::DOKUMEN as $dokumen => $info) {
            foreach ($info['peran'] as $peran => $labelPeran) {
                $key = "penandatangan.{$dokumen}.{$peran}";
                $rules[$key] = ['nullable', 'integer', Rule::exists('petugas', 'id')->whereNull('deleted_at')];
                $attributes[$key] = "{$info['label']} - {$labelPeran}";
            }
        }

        $rules['penandatangan.split.petugas2'][] = 'different:penandatangan.split.petugas1';

        $validated = $request->validate($rules, [
            'required' => 'Data penandatangan tidak terkirim.',
            'exists' => ':attribute yang dipilih tidak valid atau sudah dihapus.',
            'integer' => ':attribute yang dipilih tidak valid.',
            'different' => ':attribute tidak boleh sama dengan Petugas 1.',
        ], $attributes);

        DB::transaction(function () use ($validated) {
            foreach (RefPenandatangan::DOKUMEN as $dokumen => $info) {
                foreach (array_keys($info['peran']) as $peran) {
                    // Peran yang tidak dikirim form dibiarkan apa adanya.
                    if (! Arr::has($validated, "penandatangan.{$dokumen}.{$peran}")) {
                        continue;
                    }

                    $petugasId = $validated['penandatangan'][$dokumen][$peran];
                    $baris = RefPenandatangan::firstOrNew(['dokumen' => $dokumen, 'peran' => $peran]);

                    if (! $baris->exists && $petugasId === null) {
                        continue;
                    }

                    // Nilai form berupa string; di-cast supaya baris yang sama tidak dianggap berubah.
                    $baris->petugas_id = $petugasId === null ? null : (int) $petugasId;
                    $baris->save();
                }
            }
        });

        return redirect()->route('ref-penandatangan.index')->with('success', 'Referensi penandatangan berhasil disimpan.');
    }
}
