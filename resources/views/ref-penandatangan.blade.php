@extends('layouts.app')

@section('title', 'Referensi Penandatangan')

@php
    // Pengelompokan dan ikon mengikuti menu sidebar.
    $grupList = [
        'Penelitian Penindakan' => ['lphp' => 'cil-description', 'lp' => 'cil-newspaper'],
        'Penelitian Perkara' => ['lpp' => 'cil-folder', 'lpf' => 'cil-task', 'split' => 'cil-clipboard', 'lhp' => 'cil-check-circle'],
    ];
@endphp

@section('content')
<div class="container-lg">
    <form action="{{ route('ref-penandatangan.update') }}" method="POST" id="formPenandatangan">
        @csrf
        @method('PUT')

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><strong>Referensi Penandatangan</strong></h5>
            </div>
            <div class="card-body">
                @if (!empty($petugasTerhapus))
                    <div class="alert alert-warning" id="peringatanPetugasTerhapus">
                        <strong>Petugas berikut sudah dihapus dari Data Petugas, pilih penggantinya:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach ($petugasTerhapus as $dokumen => $daftarPeran)
                                @foreach ($daftarPeran as $peran => $nama)
                                    <li>{{ $dokumenList[$dokumen]['label'] ?? $dokumen }} - {{ $dokumenList[$dokumen]['peran'][$peran] ?? $peran }}: {{ $nama }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                @foreach ($grupList as $namaGrup => $dokumenGrup)
                    <h6 class="text-uppercase text-muted fw-semibold mb-3 {{ $loop->first ? '' : 'mt-4' }}">{{ $namaGrup }}</h6>

                    <div class="row g-3">
                        @foreach ($dokumenGrup as $dokumen => $ikon)
                            @php
                                $info = $dokumenList[$dokumen];
                                $jumlahPeran = count($info['peran']);
                                $jumlahTerisi = count(array_filter($tersimpan[$dokumen] ?? []));
                            @endphp
                            <div class="col-12 col-xl-6">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 d-flex align-items-center fw-semibold">
                                            <i class="{{ $ikon }} me-2"></i>{{ $info['label'] }}
                                        </h6>
                                        <span class="badge {{ $jumlahTerisi === $jumlahPeran ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $jumlahTerisi }}/{{ $jumlahPeran }} terisi
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            @foreach ($info['peran'] as $peran => $labelPeran)
                                                @php
                                                    $key = "penandatangan.{$dokumen}.{$peran}";
                                                    $fieldId = "{$dokumen}-{$peran}";
                                                    $terpilih = old($key, $tersimpan[$dokumen][$peran] ?? null);
                                                    $terhapus = isset($petugasTerhapus[$dokumen][$peran]);
                                                    // Isian terakhir yang tidak punya pasangan memakai satu baris penuh.
                                                    $satuBaris = $loop->last && $loop->odd;
                                                @endphp
                                                <div class="col-12 {{ $satuBaris ? '' : 'col-sm-6' }} d-flex flex-column justify-content-end">
                                                    <label for="{{ $fieldId }}" class="form-label">{{ $labelPeran }}</label>
                                                    <select class="form-select {{ $terhapus ? 'border-warning' : '' }} @error($key) is-invalid @enderror"
                                                            id="{{ $fieldId }}" name="penandatangan[{{ $dokumen }}][{{ $peran }}]">
                                                        <option value="">Pilih Petugas...</option>
                                                        @foreach ($petugasData as $petugas)
                                                            <option value="{{ $petugas->id }}" {{ $terpilih == $petugas->id ? 'selected' : '' }}>{{ $petugas->nama }}</option>
                                                        @endforeach
                                                    </select>
                                                    @error($key)
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div class="card-footer text-end bg-light sticky-bottom">
                <button type="submit" class="btn btn-primary">
                    <i class="cil-save me-2"></i>Simpan
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
