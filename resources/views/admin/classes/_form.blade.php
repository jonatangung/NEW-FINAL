<form method="POST" action="{{ $kelas->exists ? route('admin.classes.update', $kelas) : route('admin.classes.store') }}" class="row g-3">
  @csrf
  @if ($kelas->exists) @method('PUT') @endif

  <div class="col-md-4">
    <label for="name" class="form-label">Nama Kelas</label>
    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $kelas->name) }}" required>
    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-4">
    <label for="grade" class="form-label">Tingkat</label>
    <input type="text" name="grade" id="grade" class="form-control @error('grade') is-invalid @enderror" value="{{ old('grade', $kelas->grade) }}" required>
    @error('grade') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-4">
    <label for="academic_year" class="form-label">Tahun Ajaran</label>
    <input type="text" name="academic_year" id="academic_year" class="form-control @error('academic_year') is-invalid @enderror" value="{{ old('academic_year', $kelas->academic_year) }}" placeholder="2026/2027" required>
    @error('academic_year') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12">
    <label for="homeroom_teacher_id" class="form-label">Wali Kelas</label>
    <select name="homeroom_teacher_id" id="homeroom_teacher_id" class="form-select @error('homeroom_teacher_id') is-invalid @enderror">
      <option value="">-- Belum ditentukan --</option>
      @foreach ($teachers as $id => $name)
        <option value="{{ $id }}" @selected(old('homeroom_teacher_id', $kelas->homeroom_teacher_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @error('homeroom_teacher_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
