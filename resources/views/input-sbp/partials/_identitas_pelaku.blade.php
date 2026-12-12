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
                        <input id="nama_pelaku" type="text" class="form-control @error('nama_pelaku') is-invalid @enderror" name="nama_pelaku" value="{{ old('nama_pelaku') }}" placeholder="Nama lengkap pelaku" required>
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
                            <option selected disabled value="">Pilih Jenis Identitas...</option>
                            <option value="Paspor" {{ old('jenis_identitas') == 'Paspor' ? 'selected' : '' }}>Paspor</option>
                            <option value="KTP" {{ old('jenis_identitas') == 'KTP' ? 'selected' : '' }}>KTP</option>
                            <option value="SIM" {{ old('jenis_identitas') == 'SIM' ? 'selected' : '' }}>SIM</option>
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
                        <input id="nomor_identitas" type="text" class="form-control @error('nomor_identitas') is-invalid @enderror" name="nomor_identitas" value="{{ old('nomor_identitas') }}" placeholder="Nomor identitas pelaku" required>
                        @error('nomor_identitas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="no_hp" class="form-label">Nomor Handphone</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="cil-phone"></i></span>
                        <input id="no_hp" type="tel" class="form-control @error('no_hp') is-invalid @enderror" name="no_hp" value="{{ old('no_hp') }}" placeholder="Contoh: 081234567890">
                        @error('no_hp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="cil-wc"></i></span>
                        <select id="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror" name="jenis_kelamin" required>
                            <option selected disabled value="">Pilih Jenis Kelamin...</option>
                            <option value="Laki-laki" {{ old('jenis_kelamin') == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="Perempuan" {{ old('jenis_kelamin') == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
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
                        <textarea id="alamat_di_indonesia" class="form-control @error('alamat_di_indonesia') is-invalid @enderror" name="alamat_di_indonesia" rows="3" placeholder="Alamat lengkap pelaku di Indonesia">{{ old('alamat_di_indonesia') }}</textarea>
                        @error('alamat_di_indonesia')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
