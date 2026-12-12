@extends('layouts.app')

@section('title', 'Edit SBP')

@section('content')
<div class="container-lg">
    <form method="POST" action="{{ route('sbp.update', $sbp->id) }}" id="editSbpForm">
        @csrf
        @method('PUT')

        <div class="card shadow-sm">
            <div class="card-header bg-warning text-dark">
                <h4 class="card-title mb-0 d-flex align-items-center">
                    <i class="cil-pencil me-2"></i>
                    <span><strong>Edit Surat Bukti Penindakan (SBP)</strong></span>
                </h4>
                <small class="text-muted">Perbarui informasi yang diperlukan di bawah ini.</small>
            </div>

            <div class="card-body p-4">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">
                        {{ session('success') }}
                    </div>
                @endif

                <div class="row g-4">
                    {{-- Penomoran & Referensi --}}
                    <div class="col-md-12">
                        <div class="card h-100 border-light shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0 d-flex align-items-center"><i class="cil-notes me-2"></i>Penomoran & Referensi</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="nomor_sbp" class="form-label">Nomor SBP</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-barcode"></i></span>
                                            <input id="nomor_sbp" type="number" class="form-control @error('nomor_sbp') is-invalid @enderror @error('nomor_sbp_final') is-invalid @enderror" name="nomor_sbp" value="{{ old('nomor_sbp', $sbp->nomor_sbp_int ?? '') }}" placeholder="Masukkan hanya angka" required>
                                            @error('nomor_sbp')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            @error('nomor_sbp_final')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="tanggal_sbp" class="form-label">Tanggal SBP</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-calendar"></i></span>
                                            <input id="tanggal_sbp" type="date" class="form-control @error('tanggal_sbp') is-invalid @enderror" name="tanggal_sbp" value="{{ old('tanggal_sbp', (isset($sbp) && $sbp->tanggal_sbp) ? $sbp->tanggal_sbp->format('Y-m-d') : '') }}" required>
                                            @error('tanggal_sbp')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nomor_surat_perintah" class="form-label">Nomor Surat Perintah</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-file"></i></span>
                                            <input class="form-control @error('nomor_surat_perintah') is-invalid @enderror" list="datalistOptions" id="nomor_surat_perintah" name="nomor_surat_perintah" placeholder="Ketik untuk mencari..." value="{{ old('nomor_surat_perintah', $sbp->nomor_surat_perintah ?? 'PRIN-') }}" required>
                                            <datalist id="datalistOptions">
                                                @foreach($suratPerintahData as $sp)
                                                    <option value="{{ $sp->nomor_prin }}">
                                                @endforeach
                                            </datalist>
                                            @error('nomor_surat_perintah')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="tanggal_surat_perintah" class="form-label">Tanggal Surat Perintah</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-calendar"></i></span>
                                            <input id="tanggal_surat_perintah" type="date" class="form-control @error('tanggal_surat_perintah') is-invalid @enderror" name="tanggal_surat_perintah" value="{{ old('tanggal_surat_perintah', (isset($sbp) && $sbp->tanggal_surat_perintah) ? $sbp->tanggal_surat_perintah->format('Y-m-d') : '') }}" required>
                                            @error('tanggal_surat_perintah')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Data Identitas Pelaku --}}
                    <div class="col-md-12">
                        <div class="card h-100 border-light shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0 d-flex align-items-center"><i class="cil-user me-2"></i>Data Identitas Pelaku</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                     <div class="col-12">
                                        <label for="nama_pelaku" class="form-label">Nama Pelaku</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-user"></i></span>
                                            <input id="nama_pelaku" type="text" class="form-control @error('nama_pelaku') is-invalid @enderror" name="nama_pelaku" value="{{ old('nama_pelaku', $sbp->nama_pelaku) }}" required>
                                            @error('nama_pelaku')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="jenis_identitas" class="form-label">Jenis Identitas</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-credit-card"></i></span>
                                            <select id="jenis_identitas" class="form-select @error('jenis_identitas') is-invalid @enderror" name="jenis_identitas" required>
                                                <option value="Paspor" {{ old('jenis_identitas', $sbp->jenis_identitas) == 'Paspor' ? 'selected' : '' }}>Paspor</option>
                                                <option value="KTP" {{ old('jenis_identitas', $sbp->jenis_identitas) == 'KTP' ? 'selected' : '' }}>KTP</option>
                                                <option value="SIM" {{ old('jenis_identitas', $sbp->jenis_identitas) == 'SIM' ? 'selected' : '' }}>SIM</option>
                                            </select>
                                            @error('jenis_identitas')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nomor_identitas" class="form-label">Nomor Identitas</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-info"></i></span>
                                            <input id="nomor_identitas" type="text" class="form-control @error('nomor_identitas') is-invalid @enderror" name="nomor_identitas" value="{{ old('nomor_identitas', $sbp->nomor_identitas) }}" required>
                                            @error('nomor_identitas')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="no_hp" class="form-label">Nomor Handphone</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-phone"></i></span>
                                            <input id="no_hp" type="tel" class="form-control @error('no_hp') is-invalid @enderror" name="no_hp" value="{{ old('no_hp', $sbp->no_hp) }}" placeholder="Contoh: 081234567890">
                                            @error('no_hp')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-wc"></i></span>
                                            <select id="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror" name="jenis_kelamin">
                                                <option value="">Pilih Jenis Kelamin...</option>
                                                <option value="Laki-laki" {{ old('jenis_kelamin', $sbp->jenis_kelamin) == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                                <option value="Perempuan" {{ old('jenis_kelamin', $sbp->jenis_kelamin) == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                                            </select>
                                            @error('jenis_kelamin')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label for="alamat_di_indonesia" class="form-label">Alamat di Indonesia</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-location-pin"></i></span>
                                            <textarea id="alamat_di_indonesia" class="form-control @error('alamat_di_indonesia') is-invalid @enderror" name="alamat_di_indonesia" rows="3" placeholder="Alamat lengkap pelaku di Indonesia">{{ old('alamat_di_indonesia', $sbp->alamat_di_indonesia) }}</textarea>
                                            @error('alamat_di_indonesia')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Detail Penindakan --}}
                    <div class="col-md-12">
                        <div class="card h-100 border-light shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0 d-flex align-items-center"><i class="cil-magnifying-glass me-2"></i>Detail Penindakan</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="lokasi_penindakan" class="form-label">Lokasi Penindakan</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-location-pin"></i></span>
                                            <input id="lokasi_penindakan" type="text" class="form-control @error('lokasi_penindakan') is-invalid @enderror" name="lokasi_penindakan" value="{{ old('lokasi_penindakan', $sbp->lokasi_penindakan) }}" required>
                                            @error('lokasi_penindakan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="waktu_penindakan" class="form-label">Waktu Penindakan</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-clock"></i></span>
                                            <input id="waktu_penindakan" type="time" class="form-control @error('waktu_penindakan') is-invalid @enderror" name="waktu_penindakan" value="{{ old('waktu_penindakan', $sbp->waktu_penindakan) }}" required>
                                            @error('waktu_penindakan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="kota" class="form-label">Kota/Kabupaten</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-building"></i></span>
                                            <select id="kota" class="form-select @error('kota') is-invalid @enderror" name="kota" required>
                                                @php
                                                    $kotaTerpilih = old('kota', $sbp->kota_penindakan);
                                                    $daftarKota = \App\Models\RefKota::cached()->pluck('nama');
                                                @endphp
                                                {{-- Kota lama yang sudah tidak ada di referensi tetap ditampilkan agar data tidak hilang saat disimpan --}}
                                                @if ($kotaTerpilih && ! $daftarKota->contains($kotaTerpilih))
                                                    <option value="{{ $kotaTerpilih }}" selected>{{ $kotaTerpilih }}</option>
                                                @endif
                                                @foreach ($daftarKota as $namaKota)
                                                    <option value="{{ $namaKota }}" {{ $kotaTerpilih == $namaKota ? 'selected' : '' }}>{{ $namaKota }}</option>
                                                @endforeach
                                            </select>
                                            @error('kota')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="kecamatan" class="form-label">Kecamatan</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-map"></i></span>
                                            <select id="kecamatan" class="form-select @error('kecamatan') is-invalid @enderror" name="kecamatan" required>
                                                {{-- Options will be populated by JS --}}
                                            </select>
                                            @error('kecamatan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label for="alasan_penindakan" class="form-label">Alasan Penindakan / Dugaan Pelanggaran</label>
                                        <div class="input-group has-validation">
                                            <button class="btn btn-outline-secondary" type="button" data-coreui-toggle="modal" data-coreui-target="#pelanggaranModal">
                                                <i class="cil-list"></i> Pilih dari Daftar
                                            </button>
                                            <textarea id="alasan_penindakan" class="form-control @error('alasan_penindakan') is-invalid @enderror" name="alasan_penindakan" rows="3" placeholder="Jelaskan secara singkat alasan penindakan atau dugaan pelanggaran." required>{{ old('alasan_penindakan', $sbp->alasan_penindakan) }}</textarea>
                                            @error('alasan_penindakan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Informasi Barang Bukti --}}
                     <div class="col-md-12">
                        <div class="card h-100 border-light shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0 d-flex align-items-center"><i class="cil-briefcase me-2"></i>Informasi Barang Bukti</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="jenis_barang" class="form-label">Jenis Barang</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-layers"></i></span>
                                            <select id="jenis_barang" class="form-select @error('jenis_barang') is-invalid @enderror" name="jenis_barang" required>
                                                <option selected disabled value="">Silahkan Pilih Jenis Barang...</option>
                                                @foreach($jenisBarang as $barang)
                                                    <option value="{{ $barang->nama_barang }}" {{ old('jenis_barang', $sbp->jenis_barang) == $barang->nama_barang ? 'selected' : '' }}>
                                                        {{ $barang->nomor_urut }}. {{ $barang->nama_barang }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('jenis_barang')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="kondisi_barang" class="form-label">Kondisi Barang</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-3d"></i></span>
                                            <select id="kondisi_barang" class="form-select @error('kondisi_barang') is-invalid @enderror" name="kondisi_barang">
                                                <option value="">Pilih Kondisi...</option>
                                                <option value="Baru" {{ old('kondisi_barang', $sbp->kondisi_barang) == 'Baru' ? 'selected' : '' }}>Baru</option>
                                                <option value="Bukan Baru" {{ old('kondisi_barang', $sbp->kondisi_barang) == 'Bukan Baru' ? 'selected' : '' }}>Bukan Baru</option>
                                            </select>
                                            @error('kondisi_barang')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="jumlah_barang" class="form-label">Jumlah Barang</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-calculator"></i></span>
                                            <input id="jumlah_barang" type="number" class="form-control @error('jumlah_barang') is-invalid @enderror" name="jumlah_barang" value="{{ old('jumlah_barang', $sbp->jumlah_barang) }}" required>
                                            @error('jumlah_barang')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="jenis_satuan" class="form-label">Jenis Satuan</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-puzzle"></i></span>
                                            <select id="jenis_satuan" class="form-select @error('jenis_satuan') is-invalid @enderror" name="jenis_satuan" required>
                                                <option selected disabled value="">Pilih Satuan...</option>
                                                @foreach($refSatuanData as $satuan)
                                                    <option value="{{ $satuan->nama_satuan }}" {{ old('jenis_satuan', $sbp->jenis_satuan) == $satuan->nama_satuan ? 'selected' : '' }}>{{ $satuan->nama_satuan }}</option>
                                                @endforeach
                                            </select>
                                            @error('jenis_satuan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label for="uraian_barang" class="form-label">Uraian Barang</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-description"></i></span>
                                            <textarea id="uraian_barang" class="form-control @error('uraian_barang') is-invalid @enderror" name="uraian_barang" rows="3" required>{{ old('uraian_barang', $sbp->uraian_barang) }}</textarea>
                                            @error('uraian_barang')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-3 bg-white h-100">
                                            <label class="form-label fw-bold">BAST (Berita Acara Serah Terima)</label>
                                            <div id="bast-control-container">
                                                {{-- This will be dynamically updated by JavaScript --}}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                         <div class="border rounded p-3 bg-white h-100">
                                            <label class="form-label fw-bold">BA Musnah (Berita Acara Pemusnahan)</label>
                                            <div id="ba-musnah-control-container">
                                                {{-- This will be dynamically updated by JavaScript --}}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-3 bg-white h-100">
                                            <label class="form-label fw-bold">Saksi / Kuasa</label>
                                            @include('input-sbp.partials._saksi_control', ['asButton' => true])
                                            <input type="hidden" name="sync_saksi" value="1">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Petugas yang melakukan Penindakan --}}
                    <div class="col-md-12">
                        <div class="card h-100 border-light shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0 d-flex align-items-center"><i class="cil-people me-2"></i>Petugas yang melakukan Penindakan</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="id_petugas_1" class="form-label">Petugas 1</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-user-follow"></i></span>
                                            <select id="id_petugas_1" class="form-select @error('id_petugas_1') is-invalid @enderror" name="id_petugas_1" required>
                                                @foreach($petugasData as $petugas)
                                                    <option value="{{ $petugas->id }}" {{ old('id_petugas_1', $sbp->id_petugas_1) == $petugas->id ? 'selected' : '' }}>{{ $petugas->nama }}</option>
                                                @endforeach
                                            </select>
                                            @error('id_petugas_1')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="id_petugas_2" class="form-label">Petugas 2</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="cil-user-follow"></i></span>
                                            <select id="id_petugas_2" class="form-select @error('id_petugas_2') is-invalid @enderror" name="id_petugas_2" required>
                                                @foreach($petugasData as $petugas)
                                                    <option value="{{ $petugas->id }}" {{ old('id_petugas_2', $sbp->id_petugas_2) == $petugas->id ? 'selected' : '' }}>{{ $petugas->nama }}</option>
                                                @endforeach
                                            </select>
                                            @error('id_petugas_2')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer text-end bg-light">
                 <a href="{{ route('sbp.index') }}" class="btn btn-secondary">
                    <i class="cil-x-circle me-2"></i>Batal
                </a>
                <button type="submit" class="btn btn-warning">
                    <i class="cil-save me-2"></i>Perbarui Data SBP
                </button>
            </div>
        </div>

        {{-- Hidden Fields --}}
        <input type="hidden" name="flag_bast" id="hidden_flag_bast" value="{{ old('flag_bast', $sbp->bast ? 1 : 0) }}">
        <input type="hidden" name="nomor_bast" id="hidden_nomor_bast" value="{{ old('nomor_bast', $sbp->bast?->nomor_bast ?? '') }}">
        <input type="hidden" name="tanggal_bast" id="hidden_tanggal_bast" value="{{ old('tanggal_bast', $sbp->bast?->tanggal_bast ? $sbp->bast?->tanggal_bast->format('Y-m-d') : '') }}">
        <input type="hidden" name="jenis_dokumen" id="hidden_jenis_dokumen" value="{{ old('jenis_dokumen', $sbp->bast?->jenis_dokumen ?? '') }}">
        <input type="hidden" name="tanggal_dokumen" id="hidden_tanggal_dokumen" value="{{ old('tanggal_dokumen', $sbp->bast?->tanggal_dokumen ? $sbp->bast?->tanggal_dokumen->format('Y-m-d') : '') }}">
        <input type="hidden" name="petugas_eksternal" id="hidden_petugas_eksternal" value="{{ old('petugas_eksternal', $sbp->bast?->petugas_eksternal ?? '') }}">
        <input type="hidden" name="nip_nrp_petugas_eksternal" id="hidden_nip_nrp_petugas_eksternal" value="{{ old('nip_nrp_petugas_eksternal', $sbp->bast?->nip_nrp_petugas_eksternal ?? '') }}">
        <input type="hidden" name="instansi_eksternal" id="hidden_instansi_eksternal" value="{{ old('instansi_eksternal', $sbp->bast?->instansi_eksternal ?? '') }}">
        <input type="hidden" name="dalam_rangka" id="hidden_dalam_rangka" value="{{ old('dalam_rangka', $sbp->bast?->dalam_rangka ?? '') }}">
        <input type="hidden" name="delete_bast" id="hidden_delete_bast" value="0">

        <input type="hidden" name="flag_ba_musnah" id="hidden_flag_ba_musnah" value="{{ old('flag_ba_musnah', $sbp->flag_ba_musnah ? 1 : 0) }}">
        <input type="hidden" name="nomor_ba_musnah" id="hidden_nomor_ba_musnah" value="{{ old('nomor_ba_musnah', $sbp->nomor_ba_musnah ?? '') }}">
        <input type="hidden" name="tanggal_ba_musnah" id="hidden_tanggal_ba_musnah" value="{{ old('tanggal_ba_musnah', $sbp->tanggal_ba_musnah ? \Carbon\Carbon::parse($sbp->tanggal_ba_musnah)->format('Y-m-d') : '') }}">
        <input type="hidden" name="delete_ba_musnah" id="hidden_delete_ba_musnah" value="0">

    </form>
</div>

{{-- Include Modals --}}
@include('input-sbp.partials._bast_modal')
@include('input-sbp.partials._ba_musnah_modal')
@include('input-sbp.partials._saksi_modal')
@include('input-sbp.partials._pelanggaran_modal')

@endsection

@push('styles')
<style>
/* Custom style for white text on primary background */
.text-medium-emphasis-white {
    color: rgba(255, 255, 255, 0.7) !important;
}
/* Ensure partial card headers are consistent */
.card .card-header h5 {
    font-size: 1.1rem;
    font-weight: 600;
}
</style>
@endpush


@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // --- BAST Elements ---
        const bastModalElement = document.getElementById('bastModal');
        const saveBastButton = document.getElementById('saveBastButton');
        const modalDeleteBastBtn = document.getElementById('modalDeleteBastBtn');
        const bastControlContainer = document.getElementById('bast-control-container');
        const flagBastHidden = document.getElementById('hidden_flag_bast');

        // --- BA Musnah Elements ---\
        const baMusnahModalElement = document.getElementById('baMusnahModal');
        const saveBaMusnahButton = document.getElementById('saveBaMusnahButton');
        const modalDeleteBaMusnahBtn = document.getElementById('modalDeleteBaMusnahBtn');
        const baMusnahControlContainer = document.getElementById('ba-musnah-control-container');
        const flagBaMusnahHidden = document.getElementById('hidden_flag_ba_musnah');

        const form = document.getElementById('editSbpForm');

        // --- BAST Logic ---
        if (bastModalElement && saveBastButton && bastControlContainer) {
            const bastModal = new coreui.Modal(bastModalElement);

            const errors = @json($errors->keys());
            const bastErrorKeys = [
                'nomor_bast', 'tanggal_bast', 'jenis_dokumen', 'tanggal_dokumen',
                'petugas_eksternal', 'nip_nrp_petugas_eksternal', 'instansi_eksternal', 'dalam_rangka'
            ];
            const hasBastErrors = bastErrorKeys.some(key => errors.includes(key));

            updateBastButtons();

            if (hasBastErrors) {
                bastModal.show();
            }
            
            bastControlContainer.addEventListener('click', function(event) {
                const target = event.target.closest('button');
                if (!target) return;

                if (target.id === 'createBastBtn' || target.id === 'viewBastBtn') {
                    document.getElementById('modal_nomor_bast').value = document.getElementById('hidden_nomor_bast').value;
                    document.getElementById('modal_tanggal_bast').value = document.getElementById('hidden_tanggal_bast').value;
                    document.getElementById('modal_jenis_dokumen').value = document.getElementById('hidden_jenis_dokumen').value;
                    document.getElementById('modal_tanggal_dokumen').value = document.getElementById('hidden_tanggal_dokumen').value;
                    document.getElementById('modal_petugas_eksternal').value = document.getElementById('hidden_petugas_eksternal').value;
                    document.getElementById('modal_nip_nrp_petugas_eksternal').value = document.getElementById('hidden_nip_nrp_petugas_eksternal').value;
                    document.getElementById('modal_instansi_eksternal').value = document.getElementById('hidden_instansi_eksternal').value;
                    document.getElementById('modal_dalam_rangka').value = document.getElementById('hidden_dalam_rangka').value;
                    bastModal.show();
                }
            });

            saveBastButton.addEventListener('click', function () {
                document.getElementById('hidden_nomor_bast').value = document.getElementById('modal_nomor_bast').value;
                document.getElementById('hidden_tanggal_bast').value = document.getElementById('modal_tanggal_bast').value;
                document.getElementById('hidden_jenis_dokumen').value = document.getElementById('modal_jenis_dokumen').value;
                document.getElementById('hidden_tanggal_dokumen').value = document.getElementById('modal_tanggal_dokumen').value;
                document.getElementById('hidden_petugas_eksternal').value = document.getElementById('modal_petugas_eksternal').value;
                document.getElementById('hidden_nip_nrp_petugas_eksternal').value = document.getElementById('modal_nip_nrp_petugas_eksternal').value;
                document.getElementById('hidden_instansi_eksternal').value = document.getElementById('modal_instansi_eksternal').value;
                document.getElementById('hidden_dalam_rangka').value = document.getElementById('modal_dalam_rangka').value;
                
                flagBastHidden.value = '1';
                document.getElementById('hidden_delete_bast').value = '0'; 

                updateBastButtons();
                bastModal.hide();
            });

            if(modalDeleteBastBtn) {
                modalDeleteBastBtn.addEventListener('click', function() {
                    if (confirm('Apakah Anda yakin ingin menghapus data BAST? Tindakan ini tidak dapat diurungkan.')) {
                        document.getElementById('hidden_delete_bast').value = '1';
                        flagBastHidden.value = '0';
                        clearHiddenBastFields();
                        updateBastButtons();
                        bastModal.hide();
                    }
                });
            }
            
            function clearHiddenBastFields() {
                document.getElementById('hidden_nomor_bast').value = '';
                document.getElementById('hidden_tanggal_bast').value = '';
                document.getElementById('hidden_jenis_dokumen').value = '';
                document.getElementById('hidden_tanggal_dokumen').value = '';
                document.getElementById('hidden_petugas_eksternal').value = '';
                document.getElementById('hidden_nip_nrp_petugas_eksternal').value = '';
                document.getElementById('hidden_instansi_eksternal').value = '';
                document.getElementById('hidden_dalam_rangka').value = '';
            }
            
            function updateBastButtons() {
                let hasBast = flagBastHidden.value === '1' && document.getElementById('hidden_delete_bast').value !== '1';
                
                if(hasBast) {
                    bastControlContainer.innerHTML = `
                        <button type="button" class="btn btn-primary w-100" id="viewBastBtn">
                            <i class="cil-share-boxed me-2"></i>Lihat/Edit BAST
                        </button>
                    `;
                } else {
                    bastControlContainer.innerHTML = `
                        <button type="button" class="btn btn-outline-primary w-100" id="createBastBtn">
                            <i class="cil-plus me-2"></i>Buat BAST
                        </button>
                    `;
                }
            }
        }

        // --- BA Musnah Logic ---
        if (baMusnahModalElement && saveBaMusnahButton && baMusnahControlContainer) {
            const baMusnahModal = new coreui.Modal(baMusnahModalElement);

            const errors = @json($errors->keys());
            const baMusnahErrorKeys = ['nomor_ba_musnah'];
            const hasBaMusnahErrors = baMusnahErrorKeys.some(key => errors.includes(key));

            updateBaMusnahButtons();

            if (hasBaMusnahErrors) {
                baMusnahModal.show();
            }
            
            baMusnahControlContainer.addEventListener('click', function(event) {
                const target = event.target.closest('button');
                if (!target) return;

                if (target.id === 'createBaMusnahBtn' || target.id === 'viewBaMusnahBtn') {
                    document.getElementById('modal_nomor_ba_musnah').value = document.getElementById('hidden_nomor_ba_musnah').value;
                    baMusnahModal.show();
                }
            });

            saveBaMusnahButton.addEventListener('click', function () {
                document.getElementById('hidden_nomor_ba_musnah').value = document.getElementById('modal_nomor_ba_musnah').value;                
                flagBaMusnahHidden.value = '1';
                document.getElementById('hidden_delete_ba_musnah').value = '0'; 

                updateBaMusnahButtons();
                baMusnahModal.hide();
            });

            if(modalDeleteBaMusnahBtn) {
                modalDeleteBaMusnahBtn.addEventListener('click', function() {
                    if (confirm('Apakah Anda yakin ingin menghapus data BA Musnah? Tindakan ini tidak dapat diurungkan.')) {
                        document.getElementById('hidden_delete_ba_musnah').value = '1';
                        flagBaMusnahHidden.value = '0';
                        clearHiddenBaMusnahFields();
                        updateBaMusnahButtons();
                        baMusnahModal.hide();
                    }
                });
            }
            
            function clearHiddenBaMusnahFields() {
                document.getElementById('hidden_nomor_ba_musnah').value = '';
            }
            
            function updateBaMusnahButtons() {
                let hasBaMusnah = flagBaMusnahHidden.value === '1' && document.getElementById('hidden_delete_ba_musnah').value !== '1';
                
                if(hasBaMusnah) {
                    baMusnahControlContainer.innerHTML = `
                        <button type="button" class="btn btn-success w-100" id="viewBaMusnahBtn">
                            <i class="cil-trash me-2"></i>Lihat/Edit BA Musnah
                        </button>
                    `;
                } else {
                    baMusnahControlContainer.innerHTML = `
                        <button type="button" class="btn btn-outline-success w-100" id="createBaMusnahBtn">
                            <i class="cil-plus me-2"></i>Buat BA Musnah
                        </button>
                    `;
                }
            }
        }

        // --- Pelanggaran Modal Logic ---
        const pelanggaranModalElement = document.getElementById('pelanggaranModal');
        if (pelanggaranModalElement) {
            const alasanTextarea = document.getElementById('alasan_penindakan');
            const pelanggaranModal = new coreui.Modal(pelanggaranModalElement);

            pelanggaranModalElement.addEventListener('click', function(event) {
                const button = event.target.closest('.btn-pilih-pelanggaran');
                if (button) {
                    const selectedPelanggaran = button.getAttribute('data-pelanggaran');
                    alasanTextarea.value = 'Diduga melanggar ' + selectedPelanggaran + '.';
                    pelanggaranModal.hide();
                }
            });
        }

        // --- Script untuk autofill tanggal surat perintah ---
        const suratPerintahData = @json($suratPerintahData);
        const nomorSuratInput = document.getElementById('nomor_surat_perintah');
        const tanggalSuratInput = document.getElementById('tanggal_surat_perintah');

        nomorSuratInput.addEventListener('input', function() {
            const nomorDipilih = this.value;
            const dataCocok = suratPerintahData.find(surat => surat.nomor_prin === nomorDipilih);
            if (dataCocok) {
                tanggalSuratInput.value = dataCocok.tanggal_prin;
            }
        });
    });
</script>

<script>
    $(document).ready(function() {
        // Initialize Select2
        $('#kecamatan').select2({
            theme: "bootstrap-5",
            placeholder: 'Pilih Kecamatan'
        });

        const kotaSelect = $('#kota');
        const kecamatanSelect = $('#kecamatan');
        const initialKecamatan = @json(old('kecamatan', $sbp->kecamatan_penindakan));

        function loadKecamatan(selectedKota, selectedKecamatan) {
            kecamatanSelect.empty().prop('disabled', true);

            if (selectedKota) {
                fetch('{{ route("lokasi.kecamatan") }}?kota=' + encodeURIComponent(selectedKota))
                    .then(response => response.json())
                    .then(data => {
                        kecamatanSelect.prop('disabled', false);
                        kecamatanSelect.append(new Option('Pilih Kecamatan...', ''));
                        
                        let isInitialKecamatanPresent = false;
                        data.forEach(function(kecamatan) {
                            if (kecamatan === selectedKecamatan) {
                                isInitialKecamatanPresent = true;
                            }
                            const option = new Option(kecamatan, kecamatan, false, false);
                            kecamatanSelect.append(option);
                        });

                        // Kecamatan lama yang tidak ada di referensi tetap dipertahankan
                        if (selectedKecamatan && !isInitialKecamatanPresent) {
                            kecamatanSelect.append(new Option(selectedKecamatan, selectedKecamatan, false, false));
                            isInitialKecamatanPresent = true;
                        }

                        if (selectedKecamatan && isInitialKecamatanPresent) {
                        kecamatanSelect.val(selectedKecamatan).trigger('change');
                        } else {
                        kecamatanSelect.trigger('change');
                        }
                    })
                    .catch(error => console.error('Error fetching kecamatan:', error));
            }
        }

        kotaSelect.on('change', function() {
            loadKecamatan($(this).val(), null);
        });

        const initialKota = kotaSelect.val();
        if (initialKota) {
            loadKecamatan(initialKota, initialKecamatan);
        }
    });
</script>
@endpush
