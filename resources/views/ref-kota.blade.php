@extends('layouts.app')

@section('title', 'Referensi Kota/Kecamatan')

@section('content')
<div class="container-lg">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><strong>Referensi Kota/Kabupaten &amp; Kecamatan</strong></h5>
            <button type="button" class="btn btn-primary" data-coreui-toggle="modal" data-coreui-target="#kotaModal" data-url="{{ route('ref-kota.store') }}">
                <i class="cil-plus"></i> Tambah Data
            </button>
        </div>
        <div class="card-body">
            <p class="text-body-secondary">
                Daftar ini mengisi pilihan <strong>Kota/Kabupaten</strong> dan <strong>Kecamatan</strong> di form SBP
                SBP yang sudah tersimpan tidak berubah bila daftar ini diubah.
            </p>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col" class="text-center" style="width: 5%;">#</th>
                            <th scope="col" style="width: 22%;">Kota/Kabupaten</th>
                            <th scope="col">Kecamatan</th>
                            <th scope="col" class="text-center" style="width: 12%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kota as $item)
                            <tr>
                                <th scope="row" class="text-center">{{ $loop->iteration }}</th>
                                <td>{{ $item->nama }}<br><small class="text-body-secondary">{{ count($item->kecamatan) }} kecamatan</small></td>
                                <td><small>{{ implode(', ', $item->kecamatan) }}</small></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-warning text-white" title="Edit Data"
                                            data-coreui-toggle="modal" data-coreui-target="#kotaModal"
                                            data-id="{{ $item->id }}" data-nama="{{ $item->nama }}"
                                            data-kecamatan="{{ implode("\n", $item->kecamatan) }}"
                                            data-url="{{ route('ref-kota.update', $item->id) }}">
                                        <i class="cil-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger text-white" title="Hapus Data"
                                            data-coreui-toggle="modal" data-coreui-target="#deleteConfirmationModal"
                                            data-url="{{ route('ref-kota.destroy', $item->id) }}">
                                        <i class="cil-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">Belum ada data. Tambahkan kota/kabupaten wilayah kerja kantor Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="kotaModal" tabindex="-1" aria-labelledby="kotaModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="kotaModalLabel">Tambah Kota/Kabupaten</h5>
                <button type="button" class="btn-close" data-coreui-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="kotaForm" method="POST" action="">
                @csrf
                <div id="method-field"></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Kota/Kabupaten</label>
                        <input type="text" class="form-control" id="nama" name="nama" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label for="kecamatan" class="form-label">Kecamatan</label>
                        <textarea class="form-control" id="kecamatan" name="kecamatan" rows="10" required></textarea>
                        <div class="form-text">Satu kecamatan per baris. Baris kosong dan nama ganda diabaikan.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-coreui-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('kotaModal');
        modal.addEventListener('show.coreui.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');

            modal.querySelector('#kotaForm').setAttribute('action', button.getAttribute('data-url'));
            modal.querySelector('.modal-title').textContent = id ? 'Edit Kota/Kabupaten' : 'Tambah Kota/Kabupaten';
            modal.querySelector('#method-field').innerHTML = id ? '@method("PUT")' : '';
            modal.querySelector('#nama').value = id ? button.getAttribute('data-nama') : '';
            modal.querySelector('#kecamatan').value = id ? button.getAttribute('data-kecamatan') : '';
        });
    });
</script>
@endpush
