<!-- Modal Kelola Saksi/Kuasa -->
<div class="modal fade" id="saksiModal" tabindex="-1" aria-labelledby="saksiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="saksiModalLabel">
                    <i class="cil-user-follow me-2"></i> <span id="saksiModalTitle">Saksi/Kuasa</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-coreui-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- Tampilan 1: daftar saksi/kuasa --}}
            <div id="saksiListPane">
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 3rem;">No</th>
                                    <th>Nama</th>
                                    <th>Identitas</th>
                                    <th>Status</th>
                                    <th class="text-end" style="width: 7rem;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="saksiTableBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary me-auto" id="addSaksiButton">
                        <i class="cil-plus me-1"></i> Tambah Saksi/Kuasa
                    </button>
                    <button type="button" class="btn btn-primary" data-coreui-dismiss="modal">
                        <i class="cil-check me-1"></i> Selesai
                    </button>
                </div>
            </div>

            {{-- Tampilan 2: form tambah/edit satu saksi/kuasa --}}
            <div id="saksiFormPane" class="d-none">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_nama" class="form-label">Nama</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-user"></i></span>
                                <input type="text" class="form-control" id="modal_saksi_nama" placeholder="Nama lengkap" data-required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_status" class="form-label">Status</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-tag"></i></span>
                                <select class="form-select" id="modal_saksi_status" data-required>
                                    @foreach (\App\Models\Saksi::STATUS_OPTIONS as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_jenis_identitas" class="form-label">Identitas</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-credit-card"></i></span>
                                <select class="form-select" id="modal_saksi_jenis_identitas" data-required>
                                    <option selected disabled value="">Pilih Identitas...</option>
                                    <option value="Paspor">Paspor</option>
                                    <option value="KTP">KTP</option>
                                    <option value="SIM">SIM</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_nomor_identitas" class="form-label">No Identitas</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-info"></i></span>
                                <input type="text" class="form-control" id="modal_saksi_nomor_identitas" placeholder="Nomor identitas" data-required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_jenis_kelamin" class="form-label">Jenis Kelamin</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-wc"></i></span>
                                <select class="form-select" id="modal_saksi_jenis_kelamin" data-required>
                                    <option selected disabled value="">Pilih Jenis Kelamin...</option>
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_pekerjaan" class="form-label">Pekerjaan</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-briefcase"></i></span>
                                <input type="text" class="form-control" id="modal_saksi_pekerjaan" placeholder="Pekerjaan">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_tempat_lahir" class="form-label">Tempat Lahir</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-location-pin"></i></span>
                                <input type="text" class="form-control" id="modal_saksi_tempat_lahir" placeholder="Tempat lahir">
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="modal_saksi_tanggal_lahir" class="form-label">Tanggal Lahir</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="cil-calendar"></i></span>
                                <input type="date" class="form-control" id="modal_saksi_tanggal_lahir">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" id="cancelSaksiFormButton">
                        <i class="cil-x"></i> Batal
                    </button>
                    <button type="button" class="btn btn-primary" id="saveSaksiButton">
                        <i class="cil-save"></i> <span id="saveSaksiLabel">Tambah</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $saksiAwal = old('saksi', isset($sbp) ? $sbp->saksi->map(function ($s) {
        return [
            'id' => $s->id,
            'nama' => $s->nama,
            'jenis_identitas' => $s->jenis_identitas,
            'nomor_identitas' => $s->nomor_identitas,
            'jenis_kelamin' => $s->jenis_kelamin,
            'pekerjaan' => $s->pekerjaan,
            'tempat_lahir' => $s->tempat_lahir,
            'tanggal_lahir' => $s->tanggal_lahir?->format('Y-m-d'),
            'status' => $s->status,
        ];
    })->all() : []);
@endphp

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('saksiModal');
        const openBtn = document.getElementById('openSaksiModalBtn');
        // Mode switch (input-sbp) punya flagSaksi/panel/ringkasan; mode tombol (edit-sbp) punya label tombol saja.
        const flagSaksi = document.getElementById('flag_saksi');
        const panelEl = document.getElementById('saksiPanel');
        const summaryEl = document.getElementById('saksiSummary');
        const openLabelEl = document.getElementById('openSaksiModalLabel');
        const hiddenEl = document.getElementById('saksiHiddenInputs');
        const listPane = document.getElementById('saksiListPane');
        const formPane = document.getElementById('saksiFormPane');
        const tableBody = document.getElementById('saksiTableBody');
        const titleEl = document.getElementById('saksiModalTitle');
        const saveLabel = document.getElementById('saveSaksiLabel');
        const addBtn = document.getElementById('addSaksiButton');
        const saveBtn = document.getElementById('saveSaksiButton');
        const cancelFormBtn = document.getElementById('cancelSaksiFormButton');
        if (!modalEl || !openBtn || !hiddenEl || !listPane || !formPane) return;

        const modal = new coreui.Modal(modalEl);
        const fields = ['id', 'nama', 'jenis_identitas', 'nomor_identitas', 'jenis_kelamin', 'pekerjaan', 'tempat_lahir', 'tanggal_lahir', 'status'];
        const formFields = fields.filter(key => key !== 'id');
        const requiredFields = ['nama', 'jenis_identitas', 'nomor_identitas', 'jenis_kelamin', 'status'];
        let saksiItems = @json($saksiAwal);
        saksiItems = Array.isArray(saksiItems) ? saksiItems : Object.values(saksiItems);
        let editIndex = null; // null = tambah baru, angka = edit saksi pada indeks itu

        const modalField = key => document.getElementById('modal_saksi_' + key);

        function cell(text) {
            const td = document.createElement('td');
            td.textContent = text;
            return td;
        }

        function iconButton(iconClass, btnClass, onClick) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm ' + btnClass;
            btn.innerHTML = `<i class="${iconClass}"></i>`;
            btn.addEventListener('click', onClick);
            return btn;
        }

        // Sinkronkan ringkasan di form utama, tabel di modal, dan hidden input yang ikut submit.
        function render() {
            const count = saksiItems.length;
            if (flagSaksi) flagSaksi.checked = count > 0;
            if (panelEl) panelEl.classList.toggle('d-none', count === 0);
            if (summaryEl) summaryEl.textContent = `${count} saksi/kuasa`;
            if (openLabelEl) {
                // Seperti tombol BAST di edit-sbp: "Buat" saat kosong, "Lihat/Edit" saat sudah ada.
                openLabelEl.textContent = count > 0 ? `Lihat/Edit Saksi/Kuasa (${count})` : 'Tambah Saksi/Kuasa';
                openBtn.className = `btn w-100 ${count > 0 ? 'btn-primary' : 'btn-outline-primary'}`;
                openBtn.firstElementChild.className = `${count > 0 ? 'cil-people' : 'cil-plus'} me-2`;
            }

            tableBody.replaceChildren();
            hiddenEl.replaceChildren();

            if (count === 0) {
                const tr = document.createElement('tr');
                const td = cell('Belum ada saksi/kuasa.');
                td.colSpan = 5;
                td.className = 'text-center text-medium-emphasis py-3';
                tr.appendChild(td);
                tableBody.appendChild(tr);
            }

            saksiItems.forEach((item, index) => {
                const tr = document.createElement('tr');
                tr.append(cell(index + 1), cell(item.nama), cell(`${item.jenis_identitas} ${item.nomor_identitas}`));

                const statusTd = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'badge bg-secondary';
                badge.textContent = item.status;
                statusTd.appendChild(badge);

                const actionTd = document.createElement('td');
                actionTd.className = 'text-end text-nowrap';
                actionTd.append(
                    iconButton('cil-pencil', 'btn-outline-primary me-1', () => showForm(index)),
                    iconButton('cil-trash', 'btn-outline-danger', () => {
                        saksiItems.splice(index, 1);
                        render();
                    })
                );

                tr.append(statusTd, actionTd);
                tableBody.appendChild(tr);

                fields.forEach(key => {
                    if (key === 'id' && !item.id) return;
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `saksi[${index}][${key}]`;
                    input.value = item[key] ?? '';
                    hiddenEl.appendChild(input);
                });
            });
        }

        function showList() {
            titleEl.textContent = 'Kelola Saksi/Kuasa';
            formPane.classList.add('d-none');
            listPane.classList.remove('d-none');
        }

        function showForm(index = null) {
            editIndex = index;
            formFields.forEach(key => {
                const el = modalField(key);
                el.classList.remove('is-invalid');
                el.value = index !== null ? (saksiItems[index][key] ?? '') : '';
                if (index === null && el.tagName === 'SELECT') el.selectedIndex = 0;
            });
            titleEl.textContent = index === null ? 'Tambah Saksi/Kuasa' : 'Edit Saksi/Kuasa';
            saveLabel.textContent = index === null ? 'Tambah' : 'Simpan';
            listPane.classList.add('d-none');
            formPane.classList.remove('d-none');
        }

        // Buka modal: langsung ke form kalau belum ada saksi, selain itu ke daftar.
        function openModal() {
            if (saksiItems.length === 0) {
                showForm();
            } else {
                showList();
            }
            modal.show();
        }

        if (flagSaksi) {
            flagSaksi.addEventListener('change', function () {
                if (this.checked) {
                    openModal();
                } else if (saksiItems.length > 0 && !confirm('Hapus semua saksi/kuasa dari form ini?')) {
                    this.checked = true;
                } else {
                    saksiItems = [];
                    render();
                }
            });
        }

        // Modal ditutup tanpa ada saksi: switch kembali mati.
        modalEl.addEventListener('hidden.coreui.modal', render);

        openBtn.addEventListener('click', openModal);
        addBtn.addEventListener('click', () => showForm());

        cancelFormBtn.addEventListener('click', function () {
            if (saksiItems.length === 0) {
                modal.hide();
            } else {
                showList();
            }
        });

        saveBtn.addEventListener('click', function () {
            // Tanpa atribut `required` agar field kosong di modal tidak menghalangi submit form SBP.
            const firstInvalid = requiredFields
                .map(modalField)
                .find(el => !el.value.trim());
            if (firstInvalid) {
                firstInvalid.classList.add('is-invalid');
                firstInvalid.focus();
                return;
            }

            const item = {};
            formFields.forEach(key => item[key] = modalField(key).value);
            if (editIndex === null) {
                saksiItems.push(item);
            } else {
                // Pertahankan id supaya saat update record yang sama diperbarui, bukan dibuat ulang.
                saksiItems[editIndex] = { ...saksiItems[editIndex], ...item };
            }
            render();
            showList();
        });

        render();
    });
</script>
@endpush
