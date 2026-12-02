@php
  $prefix = $idPrefix ?? ($jabatanGuru->exists ? 'edit_'.$jabatanGuru->id.'_' : 'add_');
  $active = old('_form') === $prefix;
@endphp
<form method="POST" action="{{ $jabatanGuru->exists ? route('admin.jabatan-guru.update', $jabatanGuru) : route('admin.jabatan-guru.store') }}" class="row g-3">
  @csrf
  @if ($jabatanGuru->exists) @method('PUT') @endif
  <input type="hidden" name="_form" value="{{ $prefix }}">

  <div class="col-md-6">
    <label for="{{ $prefix }}nama" class="form-label">Nama Jabatan</label>
    <input type="text" name="nama" id="{{ $prefix }}nama" maxlength="100" required class="form-control {{ $active && $errors->has('nama') ? 'is-invalid' : '' }}" value="{{ $active ? old('nama') : $jabatanGuru->nama }}">
    @if ($active && $errors->has('nama')) <div class="invalid-feedback">{{ $errors->first('nama') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}kode" class="form-label">Kode Unik</label>
    <input type="text" name="kode" id="{{ $prefix }}kode" maxlength="50" required class="form-control {{ $active && $errors->has('kode') ? 'is-invalid' : '' }}" value="{{ $active ? old('kode') : $jabatanGuru->kode }}">
    @if ($active && $errors->has('kode')) <div class="invalid-feedback">{{ $errors->first('kode') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}level_akses" class="form-label">Level Akses</label>
    <select name="level_akses" id="{{ $prefix }}level_akses" class="form-select {{ $active && $errors->has('level_akses') ? 'is-invalid' : '' }}" required>
      <option value="">-- Pilih level akses --</option>
      @foreach ($levels as $value => $label)
        <option value="{{ $value }}" @selected(($active ? old('level_akses') : $jabatanGuru->level_akses) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    @if ($active && $errors->has('level_akses')) <div class="invalid-feedback">{{ $errors->first('level_akses') }}</div> @endif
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
