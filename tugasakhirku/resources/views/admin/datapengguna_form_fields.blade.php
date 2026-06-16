<div class="row">
  <div class="col-md-6">
    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Nama Lengkap</label>
        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" value="{{ old('nama') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('nama')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>

    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="example@mail.com" value="{{ old('email') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('email')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>

    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Jenis Kelamin</label>
        <select name="jenis_kelamin" class="form-control" required>
          <option value="" disabled selected>Pilih Jenis Kelamin</option>
          <option value="Laki-laki" {{ old('jenis_kelamin') == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
          <option value="Perempuan" {{ old('jenis_kelamin') == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
        </select>
        <div class="input-accent"></div>
      </div>
      @error('jenis_kelamin')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>
  </div>

  <div class="col-md-6">
    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Golongan Darah</label>
        <select name="golongan_darah" class="form-control" required>
          <option value="" disabled selected>Pilih Golongan Darah</option>
          <option value="A" {{ old('golongan_darah') == 'A' ? 'selected' : '' }}>A</option>
          <option value="B" {{ old('golongan_darah') == 'B' ? 'selected' : '' }}>B</option>
          <option value="AB" {{ old('golongan_darah') == 'AB' ? 'selected' : '' }}>AB</option>
          <option value="O" {{ old('golongan_darah') == 'O' ? 'selected' : '' }}>O</option>
        </select>
        <div class="input-accent"></div>
      </div>
      @error('golongan_darah')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>

    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Tanggal Lahir</label>
        <input type="date" name="tanggal_lahir" class="form-control" value="{{ old('tanggal_lahir') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('tanggal_lahir')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>

    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Telepon</label>
        <input type="tel" name="telepon" class="form-control" placeholder="Contoh: 0812..." value="{{ old('telepon') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('telepon')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Alamat Lengkap</label>
        <textarea name="alamat" class="form-control" rows="3" placeholder="Masukkan alamat lengkap" required>{{ old('alamat') }}</textarea>
        <div class="input-accent"></div>
      </div>
      @error('alamat')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-3">
    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Kelurahan</label>
        <input type="text" name="kelurahan" class="form-control" placeholder="Nama kelurahan" value="{{ old('kelurahan') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('kelurahan')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>
  </div>

  <div class="col-md-3">
    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Kecamatan</label>
        <input type="text" name="kecamatan" class="form-control" placeholder="Nama kecamatan" value="{{ old('kecamatan') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('kecamatan')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>
  </div>

  <div class="col-md-3">
    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Kota/Kabupaten</label>
        <input type="text" name="kota_kab" class="form-control" placeholder="Contoh: Kendari" value="{{ old('kota_kab') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('kota_kab')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>
  </div>

  <div class="col-md-3">
    <div class="form-group">
      <div class="field-container">
        <label class="field-label">Provinsi</label>
        <input type="text" name="provinsi" class="form-control" placeholder="Contoh: Sulawesi Tenggara" value="{{ old('provinsi') }}" required>
        <div class="input-accent"></div>
      </div>
      @error('provinsi')
        <small class="text-danger">{{ $message }}</small>
      @enderror
    </div>
  </div>
</div>