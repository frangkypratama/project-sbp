<?php

namespace App\Http\Controllers;

use App\Models\DetailPencacahan;
use App\Models\Pencacahan;
use App\Models\PencacahanSbp;
use App\Models\Petugas;
use App\Models\RefJenisBarang;
use App\Models\RefSatuan;
use App\Models\RefTarifCukai;
use App\Models\Sbp;
use App\Services\PencacahanCetakService;
use App\Services\PencacahanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Http\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PencacahanController extends Controller
{
    public function __construct(
        private PencacahanService $pencacahanService,
        private PencacahanCetakService $pencacahanCetakService,
    ) {
    }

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
            'unique' => ':attribute sudah digunakan, silakan gunakan nomor lain.',
            'exists' => ':attribute yang dipilih tidak valid atau tidak ditemukan.',
            'different' => ':attribute tidak boleh sama dengan Petugas 1.',
            'array' => ':attribute tidak valid.',
            'id_sbp.required' => 'Pilih minimal satu dokumen SBP.',
            'id_sbp.min' => 'Pilih minimal satu dokumen SBP.',
            'id_sbp.*.exists' => 'Salah satu dokumen SBP yang dipilih tidak valid atau tidak ditemukan.',
            'foto_barang.*.image' => 'File yang diunggah harus berupa gambar.',
            'foto_barang.*.mimes' => 'Format gambar harus jpeg, png, jpg, gif, atau webp.',
            'foto_barang.*.max' => 'Ukuran gambar maksimal 5MB.',
        ];
    }

    /**
     * Nama atribut berbahasa Indonesia untuk pesan error validasi.
     */
    private function validationAttributes(): array
    {
        return [
            'no_ba_cacah' => 'Nomor BA Cacah',
            'tanggal_ba_cacah' => 'Tanggal BA Cacah',
            'no_surat_tugas_pencacahan' => 'Nomor Surat Tugas Pencacahan',
            'tanggal_surat_tugas_pencacahan' => 'Tanggal Surat Tugas Pencacahan',
            'lokasi_cacah' => 'Lokasi Cacah',
            'id_petugas_1' => 'Petugas 1',
            'id_petugas_2' => 'Petugas 2',
            'giat' => 'Giat',
            'id_sbp' => 'Dokumen SBP',
        ];
    }

    /**
     * Menampilkan foto Pencacahan dari penyimpanan privat.
     */
    public function showPhoto(Media $photo)
    {
        $disk = Storage::disk($photo->disk);
        $path = $photo->getPathRelativeToRoot();

        if (!$disk->exists($path)) {
            abort(404, 'File tidak ditemukan.');
        }

        return new Response($disk->get($path), 200, ['Content-Type' => $photo->mime_type]);
    }

    public function index()
    {
        $pencacahan = Pencacahan::with('petugas1', 'petugas2', 'sbp')->latest()->paginate(10);
        return view('pencacahan.index', compact('pencacahan'));
    }

    public function create()
    {
        $petugasData = Petugas::all();
        $satuanData = RefSatuan::cached();
        $jenisBarangData = RefJenisBarang::cached();
        $tarifCukaiData = RefTarifCukai::cached();
        $oldSbpData = [];

        if (old('id_sbp')) {
            $oldSbpData = Sbp::whereIn('id', old('id_sbp'))->get();
        }

        return view('pencacahan.create', compact('petugasData', 'oldSbpData', 'satuanData', 'jenisBarangData', 'tarifCukaiData'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'no_ba_cacah' => 'required|string|max:255|unique:pencacahan,no_ba_cacah',
            'tanggal_ba_cacah' => 'required|date',
            'no_surat_tugas_pencacahan' => 'nullable|string|max:255',
            'tanggal_surat_tugas_pencacahan' => 'nullable|date',
            'lokasi_cacah' => 'nullable|string|max:255',
            'id_petugas_1' => 'required|exists:petugas,id',
            'id_petugas_2' => 'nullable|exists:petugas,id|different:id_petugas_1',
            'giat' => 'nullable|string|max:255',
            'id_sbp' => 'required|array|min:1',
            'id_sbp.*' => 'required|exists:sbp,id',
            'detail_barang_json' => 'nullable|array',
            'detail_barang_json.*' => 'nullable|json',
            'foto_barang' => 'nullable|array',
            'foto_barang.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], $this->validationMessages(), $this->validationAttributes());

        if ($validator->fails()) {
            return redirect()->route('pencacahan.create')->withErrors($validator)->withInput();
        }

        $validatedData = $validator->validated();

        try {
            $this->pencacahanService->store($validatedData, $request);
            return redirect()->route('pencacahan.index')->with('success', 'Data Pencacahan berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->route('pencacahan.create')->with('error', 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage())->withInput();
        }
    }

    public function show(string $id)
    {
        $pencacahan = Pencacahan::with([
            'petugas1',
            'petugas2',
            'sbp' => function ($query) {
                $query->withPivot('id');
            },
            'details' => function ($query) {
                $query->with(['jenisBarang', 'satuan']);
            },
        ])->findOrFail($id);

        // Eager load media pivot sekali agar getMedia('foto') di Blade tidak query per SBP.
        $pencacahan->loadMediaPivotSbp();

        return view('pencacahan.show', compact('pencacahan'));
    }

    public function edit(string $id)
    {
        $pencacahan = Pencacahan::with('sbp')->findOrFail($id);
        $petugasData = Petugas::all();
        $satuanData = RefSatuan::cached();
        $jenisBarangData = RefJenisBarang::cached();
        $tarifCukaiData = RefTarifCukai::cached();
        
        $sbpDataForView = $pencacahan->sbp()->withPivot('id')->get();
        
        if (old('id_sbp')) {
            $sbpDataForView = Sbp::whereIn('id', old('id_sbp'))->get();
        } else {
            $pencacahanSbpIds = $sbpDataForView->pluck('pivot.id');
            $existingDetails = DetailPencacahan::whereIn('pencacahan_sbp_id', $pencacahanSbpIds)->get()->groupBy('pencacahan_sbp_id');
            $pencacahanSbpsWithMedia = PencacahanSbp::with('media')->whereIn('id', $pencacahanSbpIds)->get()->keyBy('id');

            $sbpDataForView->each(function ($sbp) use ($existingDetails, $pencacahanSbpsWithMedia) {
                $pivotId = $sbp->pivot->id;
                $sbp->details_json = $existingDetails->get($pivotId) ? $existingDetails->get($pivotId)->toJson() : '[]';

                $photo = $pencacahanSbpsWithMedia->get($pivotId)?->getFirstMedia('foto');
                $sbp->has_file = $photo ? '1' : '0';
                $sbp->photo_url = $photo ? route('pencacahan.showPhoto', $photo->id) : null;
            });
        }

        return view('pencacahan.edit', compact('pencacahan', 'petugasData', 'sbpDataForView', 'satuanData', 'jenisBarangData', 'tarifCukaiData'));
    }

    public function update(Request $request, string $id)
    {
        $pencacahan = Pencacahan::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'no_ba_cacah' => ['required', 'string', 'max:255', Rule::unique('pencacahan')->ignore($pencacahan->id)],
            'tanggal_ba_cacah' => 'required|date',
            'no_surat_tugas_pencacahan' => 'nullable|string|max:255',
            'tanggal_surat_tugas_pencacahan' => 'nullable|date',
            'lokasi_cacah' => 'nullable|string|max:255',
            'id_petugas_1' => 'required|exists:petugas,id',
            'id_petugas_2' => 'nullable|exists:petugas,id|different:id_petugas_1',
            'giat' => 'nullable|string|max:255',
            'id_sbp' => 'required|array|min:1',
            'id_sbp.*' => 'required|exists:sbp,id',
            'detail_barang_json' => 'nullable|array',
            'detail_barang_json.*' => 'nullable|json',
            'foto_barang' => 'nullable|array',
            'foto_barang.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'remove_foto' => 'nullable|array',
            'remove_foto.*' => 'in:0,1',
        ], $this->validationMessages(), $this->validationAttributes());

        if ($validator->fails()) {
            return redirect()->route('pencacahan.edit', $id)->withErrors($validator)->withInput();
        }

        $validatedData = $validator->validated();

        try {
            $this->pencacahanService->update($pencacahan, $validatedData, $request);
            return redirect()->route('pencacahan.index')->with('success', 'Data Pencacahan berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->route('pencacahan.edit', $id)->with('error', 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(string $id)
    {
        try {
            $this->pencacahanService->destroy(Pencacahan::findOrFail($id));
            return redirect()->route('pencacahan.index')->with('success', 'Data Pencacahan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('pencacahan.index')->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }

    /**
     * Unified SBP search untuk create dan edit.
     * - Tanpa pencacahan_id: mode create, semua SBP yang sudah dicacah di-disable.
     * - Dengan pencacahan_id: mode edit, hanya SBP yang dicacah oleh pencacahan LAIN yang di-disable.
     */
    public function searchSbp(Request $request)
    {
        $search = $request->input('search', '');
        $pencacahanId = $request->input('pencacahan_id');

        $query = Sbp::latest();

        if ($pencacahanId) {
            $query->withExists(['pencacahan as is_disabled' => function ($q) use ($pencacahanId) {
                $q->where('pencacahan.id', '!=', $pencacahanId);
            }]);
        } else {
            $query->withExists(['pencacahan as is_disabled']);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_sbp', 'like', "%{$search}%")
                  ->orWhere('nama_pelaku', 'like', "%{$search}%");
            });
        }

        $sbp = $query->paginate(10)->appends($request->only(['search', 'pencacahan_id']));

        if ($request->ajax()) {
            return response()->json([
                'data' => $sbp->items(),
                'pagination' => $sbp->links()->toHtml(),
            ]);
        }

        return response()->json($sbp);
    }

    public function getBarangFields(Request $request)
    {
        $jenisBarang = RefJenisBarang::find($request->input('id_jenis_barang'));
        if (!$jenisBarang) {
            return response('<div class="text-center text-muted p-3">Pilih jenis barang yang valid.</div>', 400);
        }

        $conditionalViews = array_merge(
            DetailPencacahan::JENIS_BARANG_CUKAI,
            DetailPencacahan::JENIS_BARANG_KONDISIONAL_LAIN,
        );

        $viewName = in_array($jenisBarang->nama_barang, $conditionalViews)
            ? 'pencacahan.partials.fields._conditional'
            : 'pencacahan.partials.fields._default';

        $satuanData = RefSatuan::cached();
        $tarifCukaiData = RefTarifCukai::cached();
        $data = json_decode($request->input('data', '{}'), true);
        $nama_barang = $jenisBarang->nama_barang;

        return view($viewName, compact('satuanData', 'tarifCukaiData', 'data', 'nama_barang'))->render();
    }

    public function cetak(string $id)
    {
        $pencacahan = Pencacahan::with([
            'petugas1',
            'petugas2',
            'sbp' => function ($query) {
                $query->withPivot('id');
            },
            'details' => function ($query) {
                $query->with(['jenisBarang', 'satuan']);
            },
        ])->findOrFail($id);

        // Eager load media pivot sekali agar getMedia('foto') di template tidak query per SBP.
        $pencacahan->loadMediaPivotSbp();

        $output = $this->pencacahanCetakService->generate($pencacahan);
        $filename = str_replace('/', '-', $pencacahan->no_ba_cacah) . '.pdf';

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
