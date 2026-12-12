@if (!empty($asButton))
<button type="button" class="btn btn-outline-primary w-100" id="openSaksiModalBtn">
    <i class="cil-plus me-2"></i><span id="openSaksiModalLabel">Tambah Saksi/Kuasa</span>
</button>
@else
<div class="form-check form-switch">
    <input class="form-check-input" type="checkbox" role="switch" id="flag_saksi">
    <label class="form-check-label" for="flag_saksi">Tambahkan Saksi/Kuasa?</label>
</div>
<div id="saksiPanel" class="d-none mt-2 ms-5">
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary" id="saksiSummary">0 saksi/kuasa</span>
        <button type="button" class="btn btn-outline-primary btn-sm" id="openSaksiModalBtn">
            <i class="cil-people me-1"></i>Kelola
        </button>
    </div>
</div>
@endif
@if ($errors->has('saksi') || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'saksi.')))
    <div class="text-danger small mt-2 {{ empty($asButton) ? 'ms-5' : '' }}">
        @foreach ($errors->get('saksi.*') as $messages)
            @foreach ($messages as $message)
                <div>{{ $message }}</div>
            @endforeach
        @endforeach
    </div>
@endif
<div id="saksiHiddenInputs"></div>
