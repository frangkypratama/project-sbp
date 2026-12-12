<?php

namespace App\Http\Controllers;

use App\Models\RefKota;
use Illuminate\Http\Request;

class LokasiController extends Controller
{
    /**
     * Daftar kecamatan untuk kota terpilih (AJAX dropdown di form SBP).
     * Sumber data: Referensi Kota/Kecamatan (tabel ref_kota).
     */
    public function getKecamatan(Request $request)
    {
        return response()->json(RefKota::kecamatanUntuk($request->query('kota')));
    }
}
