<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="row g-3">
  @csrf
  @if ($user->exists) @method('PUT') @endif

  <div class="col-12">
    <label for="name" class="form-label">Nama</label>
    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="username" class="form-label">Username</label>
    <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $user->username) }}" required>
    @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="password" class="form-label">Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label>
    <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" {{ $user->exists ? '' : 'required' }}>
    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6">
    <label for="role" class="form-label">Role</label>
    <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
      @foreach (\App\Models\User::ROLE_LABELS as $value => $label)
        <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-6 d-flex align-items-end">
    <div class="form-check">
      <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->exists ? $user->is_active : true))>
      <label class="form-check-label" for="is_active">Akun aktif</label>
    </div>
  </div>

  <div class="col-12 d-flex flex-wrap gap-2 pt-1">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
    @if ($inModal ?? false)
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
    @else
      <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
    @endif
  </div>
</form>
