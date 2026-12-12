<?php

namespace App\Http\Controllers;

use App\Helpers\CetakF4Pdf;
use App\Models\Lp;
use App\Models\Lpp;
use App\Models\Petugas;
use App\Models\RefPenandatangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LppController extends Controller
{
    /**
     * Pesan error validasi berbahasa Indonesia untuk store() dan update().
     */
    private function validationMessages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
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
            'lp_id' => 'Dokumen LP',
            'tanggal_lpp' => 'Tanggal LPP',
            'asal_perkara' => 'Asal Perkara',
            'jenis_penindakan' => 'Jenis Penindakan',
            'status_pelanggaran' => 'Status Pelanggaran',
            'uraian_pelanggaran' => 'Uraian Pelanggaran',
            'dokumen_barang' => 'Dokumen Barang',
            'catatan_atasan' => 'Catatan Atasan Pembuat LPP',
            'konseptor_id' => 'Konseptor LPP',
            'pengampu_id' => 'Kepala Seksi Penindakan dan Penyidikan',
            'pemeriksa_id' => 'Pemeriksa Bea dan Cukai',
        ];
    }

    public function index()
    {
        $lpp = Lpp::with(['lp.lphp.sbp'])
            ->orderBy('tanggal_lpp', 'desc')
            ->orderBy('nomor_lpp', 'desc')
            ->paginate(10)
            ->appends(request()->query());

        return view('lpp.index', compact('lpp'));
    }

    /**
     * Daftar LP untuk modal pemilihan LP (dipakai dari halaman index sebelum
     * masuk ke form create), mengikuti pola pickSbp() di LphpController.
     */
    public function pickLp(Request $request)
    {
        $lpList = Lp::with('lpp')
            ->orderBy('tanggal_lp', 'desc')
            ->orderBy('nomor_lp', 'desc')
            ->paginate(10)
            ->appends($request->query());

        return view('lpp.partials.pilih-lp-table', ['lp' => $lpList]);
    }

    public function create(Request $request)
    {
        $lp = null;

        if ($request->filled('lp_id')) {
            $lp = Lp::with(['lphp.sbp', 'lpp'])->find($request->query('lp_id'));

            if ($lp && $lp->lpp) {
                return redirect()->route('lp.index')->with('error', 'LP ini sudah memiliki LPP.');
            }
        }

        if (!$lp) {
            return redirect()->route('lp.index')->with('error', 'Pilih LP dari halaman Data Laporan Pelanggaran untuk membuat LPP.');
        }

        $petugasData = Petugas::orderBy('nama')->get();
        $defaultPenandatangan = RefPenandatangan::defaultUntuk('lpp');

        return view('lpp.create', compact('lp', 'petugasData', 'defaultPenandatangan'));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'lp_id'               => ['required', 'exists:lp,id', Rule::unique('lpp', 'lp_id')->whereNull('deleted_at')],
            'tanggal_lpp'         => 'required|date',
            'asal_perkara'        => 'required|string|max:255',
            'jenis_penindakan'    => 'required|string|max:255',
            'status_pelanggaran'  => 'required|string|max:255',
            'uraian_pelanggaran'  => 'required|string',
            'dokumen_barang'      => 'nullable|string',
            'catatan_atasan'      => 'nullable|string',
            'konseptor_id'        => 'required|exists:petugas,id',
            'pengampu_id'         => 'required|exists:petugas,id',
            'pemeriksa_id'        => 'required|exists:petugas,id',
        ], $this->validationMessages(), $this->validationAttributes());

        try {
            DB::transaction(function () use ($validatedData) {
                $lp = Lp::with('lphp.sbp')->findOrFail($validatedData['lp_id']);

                $year = Carbon::parse($validatedData['tanggal_lpp'])->year;
                $validatedData['nomor_lpp'] = Lpp::formatNomorLpp($lp->lphp->sbp->nomor_sbp_int, $year);

                Lpp::create($validatedData);
            });

            return redirect()->route('lpp.index')->with('success', 'LPP berhasil dibuat.');
        } catch (\Exception $e) {
            logger()->error('Failed to create LPP: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal membuat LPP. Silakan coba lagi.')->withInput();
        }
    }

    public function edit(Lpp $lpp)
    {
        $lpp->load('lp.lphp.sbp');
        $petugasData = Petugas::orderBy('nama')->get();

        return view('lpp.edit', compact('lpp', 'petugasData'));
    }

    public function update(Request $request, Lpp $lpp)
    {
        $validatedData = $request->validate([
            'tanggal_lpp'         => 'required|date',
            'asal_perkara'        => 'required|string|max:255',
            'jenis_penindakan'    => 'required|string|max:255',
            'status_pelanggaran'  => 'required|string|max:255',
            'uraian_pelanggaran'  => 'required|string',
            'dokumen_barang'      => 'nullable|string',
            'catatan_atasan'      => 'nullable|string',
            'konseptor_id'        => 'required|exists:petugas,id',
            'pengampu_id'         => 'required|exists:petugas,id',
            'pemeriksa_id'        => 'required|exists:petugas,id',
        ], $this->validationMessages(), $this->validationAttributes());

        try {
            DB::transaction(function () use ($validatedData, $lpp) {
                $year = Carbon::parse($validatedData['tanggal_lpp'])->year;
                $validatedData['nomor_lpp'] = Lpp::formatNomorLpp($lpp->lp->lphp->sbp->nomor_sbp_int, $year);

                $lpp->update($validatedData);
            });

            return redirect()->route('lpp.index')->with('success', 'LPP berhasil diupdate.');
        } catch (\Exception $e) {
            logger()->error('LPP gagal diupdate: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal memperbarui LPP. Silakan coba lagi.')->withInput();
        }
    }

    public function destroy(Lpp $lpp)
    {
        $lpp->delete();

        return redirect()->route('lpp.index')->with('success', 'LPP berhasil dihapus.');
    }

    public function preview($id)
    {
        $lpp = Lpp::with(['lp.lphp.sbp.petugas1', 'lp.lphp.sbp.petugas2', 'lp.pejabatPenerbit', 'konseptor', 'pengampu', 'pemeriksa'])->findOrFail($id);

        $filename = str_replace('/', '-', $lpp->nomor_lpp) . '.pdf';

        return CetakF4Pdf::stream('templatecetak.template-lpp', compact('lpp'), $filename);
    }
}
