<?php

namespace App\Http\Controllers;

use App\Helpers\CetakF4Pdf;
use App\Models\Lp;
use App\Models\Lphp;
use App\Models\Petugas;
use App\Models\RefPenandatangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LpController extends Controller
{
    /**
     * Pesan error validasi berbahasa Indonesia untuk store() dan update().
     */
    private function validationMessages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'unique' => ':attribute sudah pernah dibuat sebelumnya.',
            'exists' => ':attribute yang dipilih tidak valid atau tidak ditemukan.',
        ];
    }

    /**
     * Nama atribut berbahasa Indonesia untuk pesan error validasi.
     */
    private function validationAttributes(): array
    {
        return [
            'lphp_id' => 'Dokumen LPHP',
            'tanggal_lp' => 'Tanggal LP',
            'pejabat_penerbit_id' => 'Pejabat Penerbit LP',
        ];
    }

    public function index()
    {
        $lp = Lp::with(['lphp.sbp'])
            ->join('lphp', 'lphp.id', '=', 'lp.lphp_id')
            ->join('sbp', 'sbp.id', '=', 'lphp.sbp_id')
            ->select('lp.*')
            ->orderBy('lp.tanggal_lp', 'desc')
            ->orderBy('sbp.nomor_sbp_int', 'desc')
            ->paginate(10)
            ->appends(request()->query());

        return view('lp.index', compact('lp'));
    }

    /**
     * Daftar LPHP untuk modal pemilihan LPHP (dipakai dari halaman index sebelum
     * masuk ke form create).
     */
    public function pickLphp(Request $request)
    {
        $lphpList = Lphp::with(['sbp', 'lp'])
            ->join('sbp', 'sbp.id', '=', 'lphp.sbp_id')
            ->select('lphp.*')
            ->orderBy('lphp.tanggal_lphp', 'desc')
            ->orderBy('sbp.nomor_sbp_int', 'desc')
            ->paginate(10)
            ->appends($request->query());

        return view('lp.partials.pilih-lphp-table', ['lphp' => $lphpList]);
    }

    public function create(Request $request)
    {
        $lphp = null;

        if ($request->filled('lphp_id')) {
            $lphp = Lphp::with(['sbp', 'lp'])->find($request->query('lphp_id'));

            if ($lphp && $lphp->lp) {
                return redirect()->route('lp.index')->with('error', 'LPHP ini sudah memiliki Laporan Pelanggaran.');
            }
        }

        if (!$lphp) {
            return redirect()->route('lp.index')->with('error', 'Pilih LPHP terlebih dahulu untuk membuat Laporan Pelanggaran.');
        }

        $petugasData = Petugas::orderBy('nama')->get();
        $defaultPenandatangan = RefPenandatangan::defaultUntuk('lp');
        $defaultTanggalLp = Lp::defaultTanggalLp($lphp->sbp);

        return view('lp.create', compact('lphp', 'petugasData', 'defaultPenandatangan', 'defaultTanggalLp'));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'lphp_id'             => ['required', 'exists:lphp,id', Rule::unique('lp', 'lphp_id')->whereNull('deleted_at')],
            'tanggal_lp'           => 'required|date',
            'pejabat_penerbit_id'  => 'required|exists:petugas,id',
        ], $this->validationMessages(), $this->validationAttributes());

        try {
            DB::transaction(function () use ($validatedData) {
                $lphp = Lphp::findOrFail($validatedData['lphp_id']);

                $year = Carbon::parse($validatedData['tanggal_lp'])->year;
                $validatedData['nomor_lp'] = Lp::formatNomorLp($lphp->sbp->nomor_sbp_int, $year);

                Lp::create($validatedData);
            });

            return redirect()->route('lp.index')->with('success', 'Laporan Pelanggaran berhasil dibuat.');
        } catch (\Exception $e) {
            logger()->error('Failed to create LP: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat Laporan Pelanggaran. Silakan coba lagi.')->withInput();
        }
    }

    public function edit(Lp $lp)
    {
        $lp->load('lphp.sbp');
        $petugasData = Petugas::orderBy('nama')->get();

        return view('lp.edit', compact('lp', 'petugasData'));
    }

    public function update(Request $request, Lp $lp)
    {
        $validatedData = $request->validate([
            'tanggal_lp'           => 'required|date',
            'pejabat_penerbit_id'  => 'required|exists:petugas,id',
        ], $this->validationMessages(), $this->validationAttributes());

        try {
            DB::transaction(function () use ($validatedData, $lp) {
                $year = Carbon::parse($validatedData['tanggal_lp'])->year;
                $validatedData['nomor_lp'] = Lp::formatNomorLp($lp->lphp->sbp->nomor_sbp_int, $year);

                $lp->update($validatedData);
            });

            return redirect()->route('lp.index')->with('success', 'Laporan Pelanggaran berhasil diupdate.');
        } catch (\Exception $e) {
            logger()->error('LP gagal diupdate: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memperbarui Laporan Pelanggaran. Silakan coba lagi.')->withInput();
        }
    }

    public function destroy(Lp $lp)
    {
        $lp->delete();

        return redirect()->route('lp.index')->with('success', 'Laporan Pelanggaran berhasil dihapus.');
    }

    public function preview($id)
    {
        $lp = Lp::with(['lphp.sbp.petugas1', 'lphp.sbp.petugas2', 'lphp.konseptor', 'pejabatPenerbit'])->findOrFail($id);

        $filename = str_replace('/', '-', $lp->nomor_lp) . '.pdf';

        return CetakF4Pdf::stream('templatecetak.template-lp', compact('lp'), $filename);
    }
}
