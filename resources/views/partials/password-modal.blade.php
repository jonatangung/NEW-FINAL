<div class="modal fade" id="modalResetPassword" tabindex="-1" aria-labelledby="modalResetPasswordLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="modalResetPasswordLabel"><i class="bi bi-key text-primary me-2"></i>Reset Password</h5>
          <p class="modal-subtitle">Masukkan password lama, lalu password baru dan ulanginya.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <form method="POST" action="{{ route('profile.password.update') }}" class="row g-3">
          @csrf
          <div class="col-12">
            <label for="current_password" class="form-label">Password Lama</label>
            <input type="password" name="current_password" id="current_password" class="form-control @error('current_password', 'resetPassword') is-invalid @enderror" autocomplete="current-password" required>
            @error('current_password', 'resetPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-12">
            <label for="reset_password" class="form-label">Password Baru</label>
            <input type="password" name="password" id="reset_password" class="form-control @error('password', 'resetPassword') is-invalid @enderror" minlength="8" autocomplete="new-password" required>
            @error('password', 'resetPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-12">
            <label for="reset_password_confirmation" class="form-label">Ulangi Password Baru</label>
            <input type="password" name="password_confirmation" id="reset_password_confirmation" class="form-control @error('password_confirmation', 'resetPassword') is-invalid @enderror" minlength="8" autocomplete="new-password" required>
            @error('password_confirmation', 'resetPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
          <div class="col-12 d-flex flex-wrap gap-2 pt-1">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Password</button>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@if ($errors->resetPassword->any())
<script>
  document.addEventListener('DOMContentLoaded', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalResetPassword')).show();
  });
</script>
@endif
