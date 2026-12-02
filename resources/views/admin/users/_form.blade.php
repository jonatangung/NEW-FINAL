@php
  $prefix = $idPrefix ?? ($user->exists ? 'edit_'.$user->id.'_' : 'add_');
  $active = old('_form') === $prefix;
@endphp
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="row g-3">
  @csrf
  @if ($user->exists) @method('PUT') @endif
  <input type="hidden" name="_form" value="{{ $prefix }}">

  <div class="col-12">
    <label for="{{ $prefix }}name" class="form-label">Nama</label>
    <input type="text" name="name" id="{{ $prefix }}name" class="form-control {{ $active && $errors->has('name') ? 'is-invalid' : '' }}" value="{{ $active ? old('name') : $user->name }}" required>
    @if ($active && $errors->has('name')) <div class="invalid-feedback">{{ $errors->first('name') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}username" class="form-label">Username</label>
    <input type="text" name="username" id="{{ $prefix }}username" class="form-control {{ $active && $errors->has('username') ? 'is-invalid' : '' }}" value="{{ $active ? old('username') : $user->username }}" required>
    @if ($active && $errors->has('username')) <div class="invalid-feedback">{{ $errors->first('username') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}password" class="form-label">Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label>
    <input type="password" name="password" id="{{ $prefix }}password" class="form-control {{ $active && $errors->has('password') ? 'is-invalid' : '' }}" {{ $user->exists ? '' : 'required' }}>
    @if ($active && $errors->has('password')) <div class="invalid-feedback">{{ $errors->first('password') }}</div> @endif
  </div>

  <div class="col-md-6">
    <label for="{{ $prefix }}role" class="form-label">Role</label>
    <select name="role" id="{{ $prefix }}role" class="form-select {{ $active && $errors->has('role') ? 'is-invalid' : '' }}" required>
      @foreach (\App\Models\User::ROLE_LABELS as $value => $label)
        <option value="{{ $value }}" @selected(($active ? old('role') : $user->role) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    @if ($active && $errors->has('role')) <div class="invalid-feedback">{{ $errors->first('role') }}</div> @endif
  </div>

  <div class="col-md-6 d-flex align-items-end">
    <div class="form-check">
      <input class="form-check-input" type="checkbox" name="is_active" value="1" id="{{ $prefix }}is_active" @checked($active ? old('is_active') : ($user->exists ? $user->is_active : true))>
      <label class="form-check-label" for="{{ $prefix }}is_active">Akun aktif</label>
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
