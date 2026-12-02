@php
  $prefix = $idPrefix ?? ($student->exists ? 'edit_'.$student->id.'_' : 'add_');
  $active = old('_form') === $prefix;
@endphp
<form method="POST" action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}" class="row g-3">
  @csrf
  @if ($student->exists) @method('PUT') @endif
  <input type="hidden" name="_form" value="{{ $prefix }}">

  <div class="col-md-4">
    <label for="{{ $prefix }}nis" class="form-label">NIS</label>
    <input type="text" name="nis" id="{{ $prefix }}nis" class="form-control {{ $active && $errors->has('nis') ? 'is-invalid' : '' }}" value="{{ $active ? old('nis') : $student->nis }}" required>
    @if ($active && $errors->has('nis')) <div class="invalid-feedback">{{ $errors->first('nis') }}</div> @endif
  </div>

  <div class="col-md-8">
    <label for="{{ $prefix }}name" class="form-label">Nama</label>
    <input type="text" name="name" id="{{ $prefix }}name" class="form-control {{ $active && $errors->has('name') ? 'is-invalid' : '' }}" value="{{ $active ? old('name') : $student->name }}" required>
    @if ($active && $errors->has('name')) <div class="invalid-feedback">{{ $errors->first('name') }}</div> @endif
  </div>

  <div class="col-md-4">
    <label for="{{ $prefix }}class_id" class="form-label">Kelas</label>
    <select name="class_id" id="{{ $prefix }}class_id" class="form-select {{ $active && $errors->has('class_id') ? 'is-invalid' : '' }}" required>
      <option value="">-- Pilih kelas --</option>
      @foreach ($classes as $id => $name)
        <option value="{{ $id }}" @selected(($active ? old('class_id') : $student->class_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @if ($active && $errors->has('class_id')) <div class="invalid-feedback">{{ $errors->first('class_id') }}</div> @endif
  </div>

  <div class="col-md-4">
    <label for="{{ $prefix }}status" class="form-label">Status</label>
    <select name="status" id="{{ $prefix }}status" class="form-select {{ $active && $errors->has('status') ? 'is-invalid' : '' }}" required>
      <option value="aktif" @selected(($active ? old('status') : ($student->status ?? 'aktif')) === 'aktif')>Aktif</option>
      <option value="nonaktif" @selected(($active ? old('status') : $student->status) === 'nonaktif')>Nonaktif</option>
    </select>
    @if ($active && $errors->has('status')) <div class="invalid-feedback">{{ $errors->first('status') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}user_id" class="form-label">Akun Siswa (opsional)</label>
    <select name="user_id" id="{{ $prefix }}user_id" class="form-select {{ $active && $errors->has('user_id') ? 'is-invalid' : '' }}">
      <option value="">-- Tanpa akun --</option>
      @foreach ($candidateUsers as $id => $name)
        <option value="{{ $id }}" @selected(($active ? old('user_id') : $student->user_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @if ($active && $errors->has('user_id')) <div class="invalid-feedback">{{ $errors->first('user_id') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}tanggal_masuk" class="form-label">Tanggal Masuk</label>
    <input type="datetime-local" name="tanggal_masuk" id="{{ $prefix }}tanggal_masuk" class="form-control {{ $active && $errors->has('tanggal_masuk') ? 'is-invalid' : '' }}" value="{{ $active ? old('tanggal_masuk') : $student->tanggal_masuk?->format('Y-m-d\TH:i') }}">
    @if ($active && $errors->has('tanggal_masuk')) <div class="invalid-feedback">{{ $errors->first('tanggal_masuk') }}</div> @endif
    <div class="form-text">Tanggal &amp; jam siswa masuk/terdaftar.</div>
  </div>

  <div class="col-12 d-flex flex-wrap gap-2 pt-1">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
    @if ($inModal ?? false)
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    @else
      <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary">Batal</a>
    @endif
  </div>
</form>
