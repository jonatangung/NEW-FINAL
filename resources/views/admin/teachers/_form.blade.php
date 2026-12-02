@php
  $prefix = $idPrefix ?? ($teacher->exists ? 'edit_'.$teacher->id.'_' : 'add_');
  $active = old('_form') === $prefix;
  $jabatanError = $active && ($errors->has('jabatan_id') || $errors->has('jabatan_ids.*'));
  $jabatanTerpilih = $active ? old('jabatan_id') : $teacher->jabatanGuru->where('aktif', true)->pluck('id')->first();
@endphp
<form method="POST" action="{{ $teacher->exists ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}" class="row g-3">
  @csrf
  @if ($teacher->exists) @method('PUT') @endif
  <input type="hidden" name="_form" value="{{ $prefix }}">

  <div class="col-12">
    <label for="{{ $prefix }}user_id" class="form-label">Akun Pengguna (role guru)</label>
    <select name="user_id" id="{{ $prefix }}user_id" class="form-select {{ $active && $errors->has('user_id') ? 'is-invalid' : '' }}" required>
      <option value="">-- Pilih akun --</option>
      @foreach ($candidateUsers as $id => $name)
        <option value="{{ $id }}" @selected(($active ? old('user_id') : $teacher->user_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @if ($active && $errors->has('user_id')) <div class="invalid-feedback">{{ $errors->first('user_id') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}nip" class="form-label">NIP</label>
    <input type="text" name="nip" id="{{ $prefix }}nip" class="form-control {{ $active && $errors->has('nip') ? 'is-invalid' : '' }}" value="{{ $active ? old('nip') : $teacher->nip }}" required>
    @if ($active && $errors->has('nip')) <div class="invalid-feedback">{{ $errors->first('nip') }}</div> @endif
    <div class="form-text">Nama guru mengikuti nama pada akun pengguna terpilih.</div>
  </div>

  <div class="col-12">
    <label for="{{ $prefix }}jabatan_id" class="form-label">Jabatan Guru</label>
    <select name="jabatan_id" id="{{ $prefix }}jabatan_id" class="form-select {{ $jabatanError ? 'is-invalid' : '' }}">
      <option value="">-- Pilih jabatan --</option>
      @foreach ($jabatanAktif as $jabatan)
        <option value="{{ $jabatan->id }}" @selected($jabatanTerpilih == $jabatan->id)>{{ $jabatan->nama }}</option>
      @endforeach
    </select>
    <div class="form-text">Pilih salah satu jabatan guru.</div>
    @if ($jabatanError)
      <div class="invalid-feedback d-block">{{ $errors->first('jabatan_id') ?: $errors->first('jabatan_ids.*') }}</div>
    @endif
    @if ($jabatanNonaktifTerpilih->isNotEmpty())
      <div class="form-text text-warning">Jabatan nonaktif yang sudah ditetapkan tetap terhubung: {{ $jabatanNonaktifTerpilih->pluck('nama')->implode(', ') }}.</div>
    @endif
  </div>

  <div class="col-12 d-flex flex-wrap gap-2 pt-1">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
    @if ($inModal ?? false)
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    @else
      <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary">Batal</a>
    @endif
  </div>
</form>
