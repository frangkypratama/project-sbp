@extends('layouts.app')

@section('title', 'Profil Kantor')

@php
    $kelompok = [
        'Identitas Kantor' => [
            'icon' => 'cil-building',
            'fields' => ['nama_kanwil', 'nama_kantor', 'nama_kantor_sedang', 'nama_kantor_singkat'],
            'bantuan' => [
                'nama_kantor' => 'Dipakai di kop surat (otomatis huruf kapital) dan di badan surat.',
                'nama_kantor_sedang' => 'Mis. "KPPBC Tipe Madya Pabean C Banda Aceh", dipakai di kalimat dasar surat perintah.',
                'nama_kantor_singkat' => 'Mis. "KPPBC TMP C Banda Aceh", dipakai di label barang dan kalimat tindak lanjut.',
            ],
        ],
        'Alamat & Kontak (kop surat)' => [
            'icon' => 'cil-location-pin',
            'fields' => ['alamat', 'telepon', 'faksimile', 'laman', 'kontak_layanan', 'surel'],
            'bantuan' => [
                'alamat' => 'Satu baris, termasuk kode pos.',
            ],
        ],
        'Penomoran & Penandatanganan' => [
            'icon' => 'cil-pen',
            'fields' => ['kode_nomor_kantor', 'kode_nomor_seksi', 'kota', 'jabatan_kepala_seksi'],
            'bantuan' => [
                'kode_nomor_kantor' => 'Dipakai nomor SBP & LPT, mis. KBC.0102.',
                'kode_nomor_seksi' => 'Dipakai BA, BA Cacah, Pemeriksaan Badan, dan LPHP s.d. LHP, mis. KBC.010202.',
                'kota' => 'Tempat penandatanganan dokumen, mis. "Banda Aceh, 12 Januari 2026".',
            ],
        ],
        'Aplikasi & Lokasi Tugas' => [
            'icon' => 'cil-airplane-mode',
            'fields' => ['nama_aplikasi', 'lokasi_tugas', 'lokasi_tugas_singkat'],
            'bantuan' => [
                'nama_aplikasi' => 'Tampil di judul tab, sidebar, dan halaman login.',
                'lokasi_tugas' => 'Saran isian Lokasi Penindakan di form SBP.',
                'lokasi_tugas_singkat' => 'Dipakai di judul Laporan WhatsApp, mis. "Bandara SIM".',
            ],
        ],
    ];
@endphp

@section('content')
<div class="container-lg">
    <form method="POST" action="{{ route('profil-kantor.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><strong>Profil Kantor</strong></h5>
            </div>
            <div class="card-body">
                <p class="text-body-secondary mb-0">
                    Identitas kantor yang dipakai di kop surat, nomor dokumen, tempat tanda tangan, dan nama aplikasi.
                    Perubahan langsung berlaku untuk dokumen yang <strong>dicetak sesudahnya</strong>. Nomor dokumen yang sudah
                    tersimpan tidak ikut berubah.
                </p>
                <p class="mb-0 mt-2"><small class="text-body-secondary">Contoh nomor dengan pengaturan sekarang:</small>
                    <code>{{ $contohNomor }}</code></p>
            </div>
        </div>

        <div class="row g-4">
            @foreach ($kelompok as $judul => $grup)
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><i class="{{ $grup['icon'] }} me-1"></i> <strong>{{ $judul }}</strong></div>
                        <div class="card-body">
                            @foreach ($grup['fields'] as $field)
                                <div class="mb-3">
                                    <label for="{{ $field }}" class="form-label">
                                        {{ $label[$field] }} @if (in_array($field, $wajib, true))<span class="text-danger">*</span>@endif
                                    </label>
                                    <input type="{{ $field === 'surel' ? 'email' : 'text' }}"
                                           class="form-control @error($field) is-invalid @enderror"
                                           id="{{ $field }}" name="{{ $field }}"
                                           value="{{ old($field, $profil->{$field}) }}"
                                           @if (in_array($field, $wajib, true)) required @endif>
                                    @error($field)
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    @isset($grup['bantuan'][$field])
                                        <div class="form-text">{{ $grup['bantuan'][$field] }}</div>
                                    @endisset
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><i class="cil-image me-1"></i> <strong>Logo Kantor</strong></div>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="{{ $profil->logoUrl() }}" alt="Logo kantor" height="64" class="border rounded p-1 bg-white">
                            <div class="text-body-secondary small">
                                {{ $profil->punyaLogoUnggahan() ? 'Logo unggahan kantor.' : 'Logo bawaan aplikasi.' }}<br>
                                Dipakai di halaman login, ikon tab, dan label barang.
                            </div>
                        </div>
                        <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" accept="image/png,image/jpeg">
                        @error('logo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">PNG atau JPG, maksimal 2 MB, sebaiknya persegi.</div>
                        @if ($profil->punyaLogoUnggahan())
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" value="1" id="hapus_logo" name="hapus_logo">
                                <label class="form-check-label" for="hapus_logo">Hapus logo unggahan (kembali ke logo bawaan)</label>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4 mb-4">
            <button type="submit" class="btn btn-primary"><i class="cil-save"></i> Simpan Profil Kantor</button>
        </div>
    </form>
</div>
@endsection
