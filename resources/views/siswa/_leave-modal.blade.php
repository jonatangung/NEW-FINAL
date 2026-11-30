<div class="modal fade" id="modalIzinSakit" tabindex="-1" aria-labelledby="modalIzinSakitLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="modalIzinSakitLabel"><i class="bi bi-calendar2-x text-primary me-2"></i>Ajukan Izin / Sakit</h5>
          <p class="modal-subtitle">Lengkapi formulir di bawah ini untuk mengajukan izin atau sakit.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        @include('siswa._leave-form')
      </div>
    </div>
  </div>
</div>

@if ($errors->any() && session()->hasOldInput())
<script>
  document.addEventListener('DOMContentLoaded', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalIzinSakit')).show();
  });
</script>
@endif
