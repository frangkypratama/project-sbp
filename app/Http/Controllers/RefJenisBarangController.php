<?php

namespace App\Http\Controllers;

use App\Models\RefJenisBarang;
use App\Models\RefSatuan;
use Illuminate\Http\Request;

class RefJenisBarangController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Eager load the 'satuan' relationship and get all data
        $jenisBarang = RefJenisBarang::with('satuan')->orderBy('id', 'asc')->get();
        
        // Get all 'satuan' for the modal form
        $satuans = RefSatuan::cached();

        // Pass both datasets to the view
        return view('ref-jenis-barang', compact('jenisBarang', 'satuans'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'id_satuan_default' => 'required|exists:ref_satuan,id'
        ]);

        // nomor_urut wajib diisi di DB (NOT NULL) tapi tidak diinput manual lewat form —
        // otomatis dilanjutkan dari nomor urut tertinggi yang sudah ada.
        $nomorUrut = (int) RefJenisBarang::max('nomor_urut') + 1;

        RefJenisBarang::create(array_merge($request->all(), ['nomor_urut' => $nomorUrut]));

        return redirect()->route('ref-jenis-barang.index')
                         ->with('success', 'Jenis barang baru berhasil ditambahkan.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, RefJenisBarang $refJenisBarang)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'id_satuan_default' => 'required|exists:ref_satuan,id'
        ]);

        $refJenisBarang->update($request->all());

        return redirect()->route('ref-jenis-barang.index')
                         ->with('success', 'Data jenis barang berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RefJenisBarang $refJenisBarang)
    {
        $refJenisBarang->delete();

        return redirect()->route('ref-jenis-barang.index')
                         ->with('success', 'Data jenis barang berhasil dihapus.');
    }
}
