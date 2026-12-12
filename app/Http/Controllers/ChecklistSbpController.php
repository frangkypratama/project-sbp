<?php

namespace App\Http\Controllers;

use App\Models\Sbp;
use App\Services\BerkasSbpService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChecklistSbpController extends Controller
{
    public function __construct(private BerkasSbpService $berkas)
    {
    }

    /**
     * Halaman daftar dokumen berkas SBP (Checklist, LPHP s.d. LHP) untuk dicentang lalu dicetak.
     */
    public function index($id)
    {
        $sbp = Sbp::findOrFail($id);
        $daftar = $this->berkas->daftar($sbp);

        $items = $this->berkas->itemChecklist($sbp);

        return view('checklist-berkas-sbp', compact('sbp', 'daftar', 'items'));
    }

    /**
     * Cetak gabungan satu PDF. Tanpa `dokumen` = semua dokumen yang sudah jadi;
     * dokumen yang belum jadi dilewati.
     */
    public function cetak(Request $request, $id)
    {
        $request->validate([
            'dokumen' => ['nullable', 'array'],
            'dokumen.*' => ['string', Rule::in(BerkasSbpService::kunci())],
        ]);

        $sbp = Sbp::findOrFail($id);
        $dipilih = $request->input('dokumen') ?: BerkasSbpService::kunci();

        $pdf = $this->berkas->gabung($sbp, $dipilih);

        if ($pdf === null) {
            return redirect()->route('sbp.berkas.index', $sbp->id)
                ->with('error', 'Tidak ada dokumen yang bisa dicetak.');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $this->berkas->namaFile($sbp, array_values($dipilih)) . '"',
        ]);
    }
}
