<form method="POST" action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}" class="row g-3">
  @csrf
  @if ($student->exists) @method('PUT') @endif

  <div class="col-md-4">
    <label for="nis" class="form-label">NIS</label>
    <input type="text" name="nis" id="nis" class="form-control @error('nis') is-invalid @enderror" value="{{ old('nis', $student->nis) }}" required>
    @error('nis') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-8">
    <label for="name" class="form-label">Nama</label>
    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $student->name) }}" required>
    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-4">
    <label for="class_id" class="form-label">Kelas</label>
    <select name="class_id" id="class_id" class="form-select @error('class_id') is-invalid @enderror" required>
      <option value="">-- Pilih kelas --</option>
      @foreach ($classes as $id => $name)
        <option value="{{ $id }}" @selected(old('class_id', $student->class_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @error('class_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-4">
    <label for="status" class="form-label">Status</label>
    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
      <option value="aktif" @selected(old('status', $student->status ?? 'aktif') === 'aktif')>Aktif</option>
      <option value="nonaktif" @selected(old('status', $student->status) === 'nonaktif')>Nonaktif</option>
    </select>
    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="user_id" class="form-label">Akun Siswa (opsional)</label>
    <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror">
      <option value="">-- Tanpa akun --</option>
      @foreach ($candidateUsers as $id => $name)
        <option value="{{ $id }}" @selected(old('user_id', $student->user_id) == $id)>{{ $name }}</option>
      @endforeach
    </select>
    @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="tanggal_masuk" class="form-label">Tanggal Masuk</label>
    <input type="datetime-local" name="tanggal_masuk" id="tanggal_masuk" class="form-control @error('tanggal_masuk') is-invalid @enderror" value="{{ old('tanggal_masuk', $student->tanggal_masuk?->format('Y-m-d\TH:i')) }}">
    @error('tanggal_masuk') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
