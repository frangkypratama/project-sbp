@extends('layouts.app')

@section('title', 'Checklist Kelengkapan ' . $sbp->nomor_sbp)

@section('content')
<style>
    .baris-dokumen { cursor: pointer; }
    .baris-dokumen.terpilih > td { background-color: rgba(var(--cui-success-rgb), .12); }
    .pilih-dokumen { width: 1.25rem; height: 1.25rem; }
</style>

<div class="container-lg">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><strong>Checklist Kelengkapan {{ $sbp->nomor_sbp }}</strong></h5>
        </div>

        <form id="formBerkas" method="GET" action="{{ route('sbp.berkas.cetak', $sbp->id) }}" target="_blank">
            <div class="card-body">
                <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
                    <a href="{{ route('sbp.cetak.preview', $sbp->id) }}" class="btn btn-secondary">
                        <i class="cil-arrow-circle-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-success" id="btnCetak">
                        <i class="cil-print"></i> Cetak yang Dipilih
                    </button>

                    <div class="ms-auto d-flex align-items-center gap-3">
                        <span class="text-body-secondary"><strong id="jumlahDipilih">0</strong> dokumen dipilih</span>
                        <div class="form-check mb-0">
                            <input type="checkbox" class="form-check-input" id="pilihSemuaAtas">
                            <label class="form-check-label" for="pilihSemuaAtas"><strong>Pilih Semua</strong></label>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover align-middle mb-0">
                        <thead class="thead-dark">
                            <tr class="text-center">
                                <th style="width: 60px;">NO</th>
                                <th class="text-start">NAMA BERKAS</th>
                                <th style="width: 140px;">ADA/TIDAK ADA</th>
                                <th style="width: 90px;">CETAK</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Lembar checklist itu sendiri --}}
                            <tr class="baris-dokumen">
                                <td class="text-center">&mdash;</td>
                                <td colspan="2">
                                    <label for="dok-checklist" class="mb-0 fw-bold">Lembar Checklist Kelengkapan</label>
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input pilih-dokumen" name="dokumen[]" value="checklist" id="dok-checklist" checked>
                                </td>
                            </tr>
                            @foreach ($items as $item)
                                @php
                                    $kunci = $item['kunci'] ?? null;
                                    $d = $kunci ? $daftar[$kunci] : null;
                                @endphp
                                <tr class="{{ $d && $d['ada'] ? 'baris-dokumen' : '' }}">
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>
                                        {{ $item['nama'] }}
                                        @if ($d && ! $d['ada'])
                                            <span class="badge bg-warning text-dark ms-1">Belum dibuat</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($item['status'])
                                            <span class="badge bg-success">V</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($d)
                                            <input type="checkbox" class="form-check-input pilih-dokumen" name="dokumen[]"
                                                   value="{{ $kunci }}" id="dok-{{ $kunci }}"
                                                   {{ $d['ada'] ? 'checked' : 'disabled' }}>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var semua = document.getElementById('pilihSemuaAtas');
    var item = Array.prototype.slice.call(document.querySelectorAll('.pilih-dokumen:not(:disabled)'));
    var jumlah = document.getElementById('jumlahDipilih');
    var btnCetak = document.getElementById('btnCetak');

    function segarkan() {
        var n = item.filter(function (c) { return c.checked; }).length;
        jumlah.textContent = n;
        btnCetak.disabled = n === 0;
        semua.checked = n > 0 && n === item.length;
        semua.indeterminate = n > 0 && n < item.length;
        item.forEach(function (c) { c.closest('tr').classList.toggle('terpilih', c.checked); });
    }

    document.querySelectorAll('.baris-dokumen').forEach(function (tr) {
        tr.addEventListener('click', function (e) {
            if (e.target.closest('input, label, a, button')) return;
            var c = tr.querySelector('.pilih-dokumen');
            c.checked = !c.checked;
            segarkan();
        });
    });

    semua.addEventListener('change', function () {
        item.forEach(function (c) { c.checked = semua.checked; });
        segarkan();
    });
    item.forEach(function (c) { c.addEventListener('change', segarkan); });
    segarkan();
})();
</script>
@endpush
