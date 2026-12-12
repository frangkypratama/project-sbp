@extends('layouts.app')

@section('content')
    <div class="container-lg">
        <form action="{{ route('lpt.store') }}" method="POST" enctype="multipart/form-data" id="lptForm">
            @csrf

            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="card-title mb-0 d-flex align-items-center">
                        <i class="cil-plus me-2"></i>
                        <span><strong>Buat Laporan Pelaksanaan Tugas (LPT)</strong></span>
                    </h4>
                    <small class="text-medium-emphasis-white">Lengkapi semua informasi yang diperlukan di bawah ini.</small>
                </div>
                <div class="card-body p-4">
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
                                            <label for="jenis_lpt" class="form-label">Jenis LPT</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="cil-tag"></i></span>
                                                <select class="form-select @error('jenis_lpt') is-invalid @enderror"
                                                        id="jenis_lpt" name="jenis_lpt" required {{ $jenis ? 'disabled' : '' }}>
                                                    <option value="" disabled {{ !$jenis ? 'selected' : '' }}>Pilih Jenis LPT...</option>
                                                    @foreach($jenis_lpt_options as $pilihan_jenis_lpt => $options)
                                                        <option value="{{ $pilihan_jenis_lpt }}"
                                                                {{ old('jenis_lpt', $jenis) == $pilihan_jenis_lpt ? 'selected' : '' }}>
                                                            {{ $options['name'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @if($jenis)
                                                    <input type="hidden" name="jenis_lpt" value="{{ $jenis }}" />
                                                @endif
                                                @error('jenis_lpt')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="nomor_lpt_int" class="form-label">Nomor LPT</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="cil-barcode"></i></span>
                                                <input type="number"
                                                       class="form-control @error('nomor_lpt_int') is-invalid @enderror"
                                                       id="nomor_lpt_int" name="nomor_lpt_int"
                                                       value="{{ old('nomor_lpt_int') }}"
                                                       placeholder="Masukkan hanya angka" required>
                                                @error('nomor_lpt_int')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="tanggal_lpt" class="form-label">Tanggal LPT</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="cil-calendar"></i></span>
                                                <input type="date"
                                                       class="form-control @error('tanggal_lpt') is-invalid @enderror"
                                                       id="tanggal_lpt" name="tanggal_lpt"
                                                       value="{{ old('tanggal_lpt', date('Y-m-d')) }}" required>
                                                @error('tanggal_lpt')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="nomor_sbp_display" class="form-label">Nomor SBP</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="cil-file"></i></span>
                                                <input type="text"
                                                       class="form-control @error('sbp_id') is-invalid @enderror"
                                                       id="nomor_sbp_display" placeholder="Pilih SBP..." readonly>
                                                <button class="btn btn-outline-primary" type="button" data-coreui-toggle="modal" data-coreui-target="#sbpModal">
                                                    <i class="cil-search me-1"></i>Pilih SBP
                                                </button>
                                                <input type="hidden" name="sbp_id" id="sbp_id">
                                                @error('sbp_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Upload Foto --}}
                        <div class="col-md-12">
                            <div class="card h-100 border-light shadow-sm">
                                <div class="card-header bg-light">
                                    <h5 class="card-title mb-0 d-flex align-items-center"><i class="cil-image me-2"></i>Upload Foto</h5>
                                </div>
                                <div class="card-body">
                                    <div class="upload-dropzone" id="uploadDropzone">
                                        <input type="file"
                                               class="upload-dropzone-input @error('photos.*') is-invalid @enderror"
                                               id="photos" name="photos[]"
                                               multiple accept="image/*">
                                        <div class="upload-dropzone-body">
                                            <div class="upload-dropzone-icon">
                                                <i class="cil-cloud-upload"></i>
                                            </div>
                                            <div class="upload-dropzone-title">Klik atau seret foto ke sini</div>
                                            <div class="upload-dropzone-sub">JPG, PNG — otomatis dikompres maks. 300 KB per file</div>
                                        </div>
                                    </div>
                                    @error('photos.*')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror

                                    {{-- Compression Progress --}}
                                    <div class="upload-progress" id="uploadProgress">
                                        <div class="upload-progress-info">
                                            <div class="upload-spinner"></div>
                                            <span class="upload-progress-text" id="progressText">Memproses...</span>
                                        </div>
                                        <div class="upload-progress-track">
                                            <div class="upload-progress-fill" id="progressFill"></div>
                                        </div>
                                    </div>

                                    {{-- Photo Preview --}}
                                    <div class="upload-preview" id="uploadPreview">
                                        <div class="upload-preview-header">
                                            <div class="upload-preview-title">
                                                <i class="cil-image1 me-1"></i>
                                                Preview foto
                                                <span class="upload-preview-count" id="photoCount">0</span>
                                            </div>
                                            <button type="button" class="upload-preview-clear" id="clearAllBtn">
                                                <i class="cil-trash me-1"></i>Hapus semua
                                            </button>
                                        </div>
                                        <div class="upload-grid" id="photoGrid"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="card-footer text-end bg-light">
                    <a href="{{ route('lpt.index') }}" class="btn btn-secondary">
                        <i class="cil-x-circle me-2"></i>Batal
                    </a>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="cil-save me-2"></i>Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Modal SBP -->
    <div class="modal fade" id="sbpModal" tabindex="-1" aria-labelledby="sbpModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="sbpModalLabel">Pilih SBP</h5>
                    <button type="button" class="btn-close" data-coreui-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="sbpModalBody">
                    @include('lpt.partials.sbp-table')
                </div>
            </div>
        </div>
    </div>


    {{-- Lightbox --}}
    <div class="upload-lightbox" id="lightbox">
        <button class="upload-lightbox-close" id="lightboxClose">&times;</button>
        <img src="" alt="preview" id="lightboxImg">
    </div>
@endsection

@push('styles')
<style>
    .text-medium-emphasis-white {
        color: rgba(255, 255, 255, 0.7) !important;
    }
    .card .card-header h5 {
        font-size: 1.1rem;
        font-weight: 600;
    }
</style>
@endpush

@push('scripts')
<style>
    /* ===== Dropzone ===== */
    .upload-dropzone {
        position: relative;
        border: 2px dashed #c4c9d0;
        border-radius: 8px;
        padding: 28px 16px;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.2s, background-color 0.2s;
        background: transparent;
    }
    .upload-dropzone:hover,
    .upload-dropzone.dragover {
        border-color: var(--cui-primary, #321fdb);
        background-color: rgba(50, 31, 219, 0.03);
    }
    .upload-dropzone-input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }
    .upload-dropzone-icon {
        width: 48px;
        height: 48px;
        margin: 0 auto 10px;
        border-radius: 50%;
        background: rgba(50, 31, 219, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        color: var(--cui-primary, #321fdb);
    }
    .upload-dropzone-title {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--cui-body-color, #4f5d73);
        margin-bottom: 2px;
    }
    .upload-dropzone-sub {
        font-size: 0.78rem;
        color: var(--cui-text-medium-emphasis, #9da5b1);
    }

    /* ===== Progress ===== */
    .upload-progress {
        display: none;
        margin-top: 12px;
    }
    .upload-progress.active {
        display: block;
    }
    .upload-progress-info {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
    }
    .upload-spinner {
        width: 14px;
        height: 14px;
        border: 2px solid #d8dbe0;
        border-top-color: var(--cui-primary, #321fdb);
        border-radius: 50%;
        animation: upload-spin 0.6s linear infinite;
    }
    @keyframes upload-spin {
        to { transform: rotate(360deg); }
    }
    .upload-progress-text {
        font-size: 0.78rem;
        color: var(--cui-text-medium-emphasis, #9da5b1);
    }
    .upload-progress-track {
        height: 4px;
        background: #ebedef;
        border-radius: 2px;
        overflow: hidden;
    }
    .upload-progress-fill {
        height: 100%;
        width: 0%;
        background: var(--cui-primary, #321fdb);
        border-radius: 2px;
        transition: width 0.2s;
    }

    /* ===== Preview Section ===== */
    .upload-preview {
        display: none;
        margin-top: 16px;
    }
    .upload-preview.active {
        display: block;
    }
    .upload-preview-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 8px;
        margin-bottom: 12px;
        border-bottom: 1px solid #d8dbe0;
    }
    .upload-preview-title {
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--cui-body-color, #4f5d73);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .upload-preview-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 22px;
        height: 22px;
        padding: 0 7px;
        border-radius: 11px;
        background: var(--cui-primary, #321fdb);
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
    }
    .upload-preview-clear {
        font-size: 0.75rem;
        color: #e55353;
        background: transparent;
        border: 1px solid #e55353;
        padding: 3px 12px;
        border-radius: 6px;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }
    .upload-preview-clear:hover {
        background: #e55353;
        color: #fff;
    }

    /* ===== Photo Grid ===== */
    .upload-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
        gap: 10px;
    }

    /* ===== Photo Tile ===== */
    .upload-tile {
        position: relative;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #d8dbe0;
        background: #f8f9fa;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .upload-tile:hover {
        border-color: var(--cui-primary, #321fdb);
        box-shadow: 0 0 0 1px var(--cui-primary, #321fdb);
    }
    .upload-tile-img {
        width: 100%;
        aspect-ratio: 1;
        object-fit: cover;
        display: block;
        cursor: pointer;
    }
    .upload-tile-meta {
        padding: 5px 8px 6px;
        border-top: 1px solid #ebedef;
        background: #fff;
    }
    .upload-tile-name {
        display: block;
        font-size: 0.68rem;
        font-weight: 600;
        color: var(--cui-body-color, #4f5d73);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.4;
    }
    .upload-tile-size {
        font-size: 0.68rem;
        color: var(--cui-text-medium-emphasis, #9da5b1);
        line-height: 1.4;
    }

    /* Badge & Delete */
    .upload-tile-badge {
        position: absolute;
        top: 5px;
        left: 5px;
        font-size: 0.62rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 4px;
        background: rgba(46, 184, 92, 0.9);
        color: #fff;
        letter-spacing: 0.02em;
    }
    .upload-tile-del {
        position: absolute;
        top: 5px;
        right: 5px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        border: none;
        background: rgba(0, 0, 0, 0.5);
        color: #fff;
        font-size: 14px;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        opacity: 0;
        transition: opacity 0.15s, background 0.15s;
    }
    .upload-tile:hover .upload-tile-del {
        opacity: 1;
    }
    .upload-tile-del:hover {
        background: rgba(229, 83, 83, 0.9);
    }

    /* ===== Lightbox ===== */
    .upload-lightbox {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: rgba(0, 0, 0, 0.85);
        justify-content: center;
        align-items: center;
    }
    .upload-lightbox.active {
        display: flex;
    }
    .upload-lightbox img {
        max-width: 90vw;
        max-height: 90vh;
        border-radius: 8px;
        box-shadow: 0 8px 40px rgba(0, 0, 0, 0.4);
    }
    .upload-lightbox-close {
        position: absolute;
        top: 16px;
        right: 24px;
        background: none;
        border: none;
        color: #fff;
        font-size: 2rem;
        cursor: pointer;
        line-height: 1;
        opacity: 0.8;
        transition: opacity 0.15s;
    }
    .upload-lightbox-close:hover {
        opacity: 1;
    }
</style>

@include('partials.photo-upload-script')

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Dokumen SBP wajib dipilih (mencerminkan rule sbp_id di server).
    document.getElementById('lptForm').addEventListener('submit', function (e) {
        const sbpIdInput = document.getElementById('sbp_id');
        if (!sbpIdInput.value) {
            e.preventDefault();
            const display = document.getElementById('nomor_sbp_display');
            display.classList.add('is-invalid');
            display.scrollIntoView({ behavior: 'smooth', block: 'center' });
            let warning = document.getElementById('sbp-id-client-warning');
            if (!warning) {
                warning = document.createElement('div');
                warning.id = 'sbp-id-client-warning';
                warning.className = 'invalid-feedback d-block';
                warning.textContent = 'Dokumen SBP wajib dipilih.';
                display.closest('.input-group').insertAdjacentElement('afterend', warning);
            }
        }
    });

    const sbpModalBody = document.getElementById('sbpModalBody');

    // AJAX pagination for SBP modal
    sbpModalBody.addEventListener('click', function(e) {
        // Handle SBP selection
        const selectBtn = e.target.closest('.pilih-sbp-btn');
        if (selectBtn) {
            document.getElementById('sbp_id').value = selectBtn.dataset.id;
            document.getElementById('nomor_sbp_display').value = selectBtn.dataset.nomorSbp;
            // No need to prevent default or stop propagation, modal dismissal is handled by data attributes
            return;
        }

        // Handle pagination link click
        const pageLink = e.target.closest('.pagination a');
        if (pageLink) {
            e.preventDefault(); // Prevent full page reload
            const url = pageLink.getAttribute('href');

            // Add a loading indicator
            sbpModalBody.innerHTML = `<div class="d-flex justify-content-center align-items-center" style="height: 200px;"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>`;

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                sbpModalBody.innerHTML = html;
            })
            .catch(error => {
                console.error('Error fetching SBP page:', error);
                sbpModalBody.innerHTML = '<p class="text-center text-danger">Gagal memuat data. Silakan coba lagi.</p>';
            });
        }
    });

    // =========================================================
    // Photo Upload & Compression (PhotoUploadField)
    // =========================================================
    const progressWrap   = document.getElementById('uploadProgress');
    const progressFill   = document.getElementById('progressFill');
    const progressText   = document.getElementById('progressText');
    const previewSection = document.getElementById('uploadPreview');
    const photoCount     = document.getElementById('photoCount');
    const submitBtn      = document.getElementById('submitBtn');

    new PhotoUploadField({
        input: '#photos',
        dropzone: '#uploadDropzone',
        previewContainer: '#photoGrid',
        clearAllButton: '#clearAllBtn',
        lightbox: '#lightbox',
        multiple: true,
        compress: { maxWidth: 1200, maxHeight: 1200, quality: 0.7, thresholdKB: 300 },
        onCompressStart: function () {
            progressWrap.classList.add('active');
            progressFill.style.width = '0%';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengompres...';
        },
        onProgress: function ({ index, total, file }) {
            progressFill.style.width = Math.round((index / total) * 100) + '%';
            progressText.textContent = 'Memproses ' + (index + 1) + ' dari ' + total + ': ' + file.name;
        },
        onCompressEnd: function () {
            progressFill.style.width = '100%';
            setTimeout(() => progressWrap.classList.remove('active'), 300);
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="cil-save me-1"></i>Simpan';
        },
        onChange: function (state) {
            const total = state.newFiles.length;
            photoCount.textContent = total;
            previewSection.classList.toggle('active', total > 0);
        },
    });
});
</script>
@endpush
