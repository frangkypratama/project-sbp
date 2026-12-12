<?php

namespace App\Http\Requests;

use App\Models\Saksi;
use App\Models\Sbp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class BaseSbpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pesan error validasi berbahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa angka.',
            'max' => ':attribute maksimal :max karakter.',
            'date' => ':attribute harus berupa tanggal yang valid.',
            'boolean' => ':attribute tidak valid.',
            'unique' => ':attribute sudah digunakan, silakan gunakan nomor lain.',
            'exists' => ':attribute yang dipilih tidak valid atau tidak ditemukan.',
            'different' => ':attribute tidak boleh sama dengan Petugas 1.',
        ];
    }

    /**
     * Nama atribut berbahasa Indonesia untuk pesan error validasi.
     */
    public function attributes(): array
    {
        return [
            'nomor_sbp' => 'Nomor SBP',
            'tanggal_sbp' => 'Tanggal SBP',
            'nomor_surat_perintah' => 'Nomor Surat Perintah',
            'tanggal_surat_perintah' => 'Tanggal Surat Perintah',
            'nama_pelaku' => 'Nama Pelaku',
            'jenis_identitas' => 'Jenis Identitas',
            'nomor_identitas' => 'Nomor Identitas',
            'no_hp' => 'Nomor Handphone',
            'jenis_kelamin' => 'Jenis Kelamin',
            'alamat_di_indonesia' => 'Alamat di Indonesia',
            'lokasi_penindakan' => 'Lokasi Penindakan',
            'waktu_penindakan' => 'Waktu Penindakan',
            'alasan_penindakan' => 'Alasan Penindakan',
            'jenis_barang' => 'Jenis Barang',
            'jumlah_barang' => 'Jumlah Barang',
            'jenis_satuan' => 'Jenis Satuan',
            'uraian_barang' => 'Uraian Barang',
            'kondisi_barang' => 'Kondisi Barang',
            'id_petugas_1' => 'Petugas 1',
            'id_petugas_2' => 'Petugas 2',
            'kota' => 'Kota/Kabupaten',
            'kecamatan' => 'Kecamatan',
            'flag_bast' => 'Serah Terima ke Instansi Terkait',
            'flag_ba_musnah' => 'Status Pemusnahan Barang',
            'nomor_ba_musnah' => 'Nomor BA Musnah',
            'delete_bast' => 'Hapus BAST',
            'nomor_bast' => 'Nomor BAST',
            'tanggal_bast' => 'Tanggal BAST',
            'jenis_dokumen' => 'Jenis Dokumen',
            'tanggal_dokumen' => 'Tanggal Dokumen',
            'petugas_eksternal' => 'Nama Petugas Eksternal',
            'nip_nrp_petugas_eksternal' => 'NIP/NRP Petugas Eksternal',
            'instansi_eksternal' => 'Instansi Eksternal',
            'dalam_rangka' => 'Dalam Rangka',
            'saksi.*.nama' => 'Nama Saksi/Kuasa',
            'saksi.*.jenis_identitas' => 'Identitas Saksi/Kuasa',
            'saksi.*.nomor_identitas' => 'No Identitas Saksi/Kuasa',
            'saksi.*.jenis_kelamin' => 'Jenis Kelamin Saksi/Kuasa',
            'saksi.*.pekerjaan' => 'Pekerjaan Saksi/Kuasa',
            'saksi.*.tempat_lahir' => 'Tempat Lahir Saksi/Kuasa',
            'saksi.*.tanggal_lahir' => 'Tanggal Lahir Saksi/Kuasa',
            'saksi.*.status' => 'Status Saksi/Kuasa',
        ];
    }

    /**
     * Rule yang sama persis antara form input dan edit SBP.
     */
    protected function baseRules(): array
    {
        return [
            'nomor_sbp' => 'required|integer',
            'tanggal_sbp' => 'required|date',
            'nomor_surat_perintah' => 'required|string|max:255',
            'tanggal_surat_perintah' => 'required|date',
            'nama_pelaku' => 'required|string|max:255',
            'jenis_identitas' => 'required|string|max:255',
            'nomor_identitas' => 'required|string|max:255',
            'no_hp' => 'nullable|string|max:255',
            'jenis_kelamin' => 'nullable|string|max:255',
            'alamat_di_indonesia' => 'nullable|string',
            'lokasi_penindakan' => 'required|string|max:255',
            'waktu_penindakan' => 'required',
            'alasan_penindakan' => 'required|string',
            'jenis_barang' => 'required|string|max:255',
            'jumlah_barang' => 'required|integer',
            'jenis_satuan' => 'required|string|exists:ref_satuan,nama_satuan',
            'uraian_barang' => 'required|string',
            'kondisi_barang' => 'nullable|string|max:255',
            'id_petugas_1' => 'required|integer|exists:petugas,id',
            'id_petugas_2' => 'required|integer|exists:petugas,id|different:id_petugas_1',
            'kota' => 'required|string|max:255',
            'kecamatan' => 'required|string|max:255',
            'flag_bast' => 'nullable|boolean',
            'flag_ba_musnah' => 'nullable|boolean',
            'nomor_ba_musnah' => 'nullable|string|max:255',
        ];
    }

    /**
     * Rule dokumen BAST, hanya berlaku jika flag_bast dicentang.
     */
    protected function bastRules(?int $ignoreBastId = null): array
    {
        if (!$this->boolean('flag_bast')) {
            return [];
        }

        return [
            'nomor_bast' => [
                'required',
                'string',
                'max:255',
                Rule::unique('bast', 'nomor_bast')->ignore($ignoreBastId)->whereNull('deleted_at'),
            ],
            'tanggal_bast' => 'required|date',
            'jenis_dokumen' => 'nullable|string|max:255',
            'tanggal_dokumen' => 'nullable|date',
            'petugas_eksternal' => 'required|string|max:255',
            'nip_nrp_petugas_eksternal' => 'required|string|max:255',
            'instansi_eksternal' => 'required|string|max:255',
            'dalam_rangka' => 'required|string',
        ];
    }

    /**
     * Rule daftar saksi/kuasa (opsional, boleh banyak per SBP).
     */
    protected function saksiRules(): array
    {
        return [
            'saksi' => 'nullable|array',
            'saksi.*.nama' => 'required|string|max:255',
            'saksi.*.jenis_identitas' => 'required|string|max:255',
            'saksi.*.nomor_identitas' => 'required|string|max:255',
            'saksi.*.jenis_kelamin' => 'required|string|max:255',
            'saksi.*.pekerjaan' => 'nullable|string|max:255',
            'saksi.*.tempat_lahir' => 'nullable|string|max:255',
            'saksi.*.tanggal_lahir' => 'nullable|date',
            'saksi.*.status' => ['required', Rule::in(Saksi::STATUS_OPTIONS)],
        ];
    }

    /**
     * ID Sbp yang harus diabaikan saat cek keunikan nomor_sbp (null saat store).
     */
    protected function ignoreSbpId(): ?int
    {
        return null;
    }

    /**
     * Cek keunikan nomor SBP hasil format (nomor urut + tahun).
     * Error sengaja dilekatkan ke key 'nomor_sbp_final' agar cocok dengan
     * @error('nomor_sbp_final') di view input-sbp/edit-sbp.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (!$this->filled('nomor_sbp') || !$this->filled('tanggal_sbp')) {
                return;
            }

            try {
                $tahun = Carbon::parse($this->input('tanggal_sbp'))->year;
            } catch (\Exception $e) {
                return;
            }

            $formatted = Sbp::formatNomorSbp((int) $this->input('nomor_sbp'), $tahun);

            $exists = Sbp::where('nomor_sbp', $formatted)
                ->whereNull('deleted_at')
                ->when($this->ignoreSbpId(), fn ($q) => $q->where('id', '!=', $this->ignoreSbpId()))
                ->exists();

            if ($exists) {
                $validator->errors()->add('nomor_sbp_final', 'Nomor SBP dengan tahun tersebut sudah ada.');
            }
        });
    }
}
