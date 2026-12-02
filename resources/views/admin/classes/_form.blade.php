@php
  $prefix = $idPrefix ?? ($kelas->exists ? 'edit_'.$kelas->id.'_' : 'add_');
  $active = old('_form') === $prefix;
@endphp
<form method="POST" action="{{ $kelas->exists ? route('admin.classes.update', $kelas) : route('admin.classes.store') }}" class="row g-3">
  @csrf
  @if ($kelas->exists) @method('PUT') @endif
  <input type="hidden" name="_form" value="{{ $prefix }}">

  <div class="col-md-4">
    <label for="{{ $prefix }}name" class="form-label">Nama Kelas</label>
    <input type="text" name="name" id="{{ $prefix }}name" class="form-control {{ $active && $errors->has('name') ? 'is-invalid' : '' }}" value="{{ $active ? old('name') : $kelas->name }}" required>
    @if ($active && $errors->has('name')) <div class="invalid-feedback">{{ $errors->first('name') }}</div> @endif
  </div>

  <div class="col-md-4">
    <label for="{{ $prefix }}grade" class="form-label">Tingkat</label>
    <input type="text" name="grade" id="{{ $prefix }}grade" class="form-control {{ $active && $errors->has('grade') ? 'is-invalid' : '' }}" value="{{ $active ? old('grade') : $kelas->grade }}" required>
    @if ($active && $errors->has('grade')) <div class="invalid-feedback">{{ $errors->first('grade') }}</div> @endif
  </div>

  <div class="col-md-4">
    <label for="{{ $prefix }}academic_year" class="form-label">Tahun Ajaran</label>
    <input type="text" name="academic_year" id="{{ $prefix }}academic_year" class="form-control {{ $active && $errors->has('academic_year') ? 'is-invalid' : '' }}" value="{{ $active ? old('academic_year') : $kelas->academic_year }}" placeholder="2026/2027" required>
    @if ($active && $errors->has('academic_year')) <div class="invalid-feedback">{{ $errors->first('academic_year') }}</div> @endif
  </div>

  <div class="col-12">
    <label for="{{ $prefix }}homeroom_teacher_id" class="form-label">Wali Kelas</label>
    <select name="homeroom_teacher_id" id="{{ $prefix }}homeroom_teacher_id" class="form-select {{ $active && $errors->has('homeroom_teacher_id') ? 'is-invalid' : '' }}">
      <option value="">-- Belum ditentukan --</option>
      @foreach ($teachers as $id => $name)
        <option value="{{ $id }}" @selected(($active ? old('homeroom_teacher_id') : $kelas->homeroom_teacher_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @if ($active && $errors->has('homeroom_teacher_id')) <div class="invalid-feedback">{{ $errors->first('homeroom_teacher_id') }}</div> @endif
  </div>

  <div class="col-12 d-flex flex-wrap gap-2 pt-1">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
    @if ($inModal ?? false)
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    @else
      <a href="{{ route('admin.classes.index') }}" class="btn btn-outline-secondary">Batal</a>
    @endif
  </div>
</form>
