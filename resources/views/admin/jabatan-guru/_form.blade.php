<form method="POST"
  action="{{ $jabatanGuru->exists ? route('admin.jabatan-guru.update', $jabatanGuru) : route('admin.jabatan-guru.store') }}"
  class="row g-3">
  @csrf
  @if ($jabatanGuru->exists) @method('PUT') @endif

  <div class="col-md-6">
    <label for="nama" class="form-label">Nama Jabatan</label>
    <input type="text" name="nama" id="nama" maxlength="100" required
      class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $jabatanGuru->nama) }}">
    @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="kode" class="form-label">Kode Unik</label>
    <input type="text" name="kode" id="kode" maxlength="50" required
      class="form-control @error('kode') is-invalid @enderror" value="{{ old('kode', $jabatanGuru->kode) }}">
    @error('kode') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="level_akses" class="form-label">Level Akses</label>
    <select name="level_akses" id="level_akses" class="form-select @error('level_akses') is-invalid @enderror" required>
      <option value="">-- Pilih level akses --</option>
      @foreach ($levels as $value => $label)
        <option value="{{ $value }}" @selected(old('level_akses', $jabatanGuru->level_akses) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    @error('level_akses') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12 d-flex flex-wrap gap-2 pt-1">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
    @if ($inModal ?? false)
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    @else
      <a href="{{ route('admin.jabatan-guru.index') }}" class="btn btn-outline-secondary">Batal</a>
    @endif
  </div>
</form>
