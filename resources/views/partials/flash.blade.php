@if (session('success'))
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
@endif

@if (session('error'))
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
@endif

@if (session('import_failed') && count(session('import_failed')) > 0)
  <div class="alert alert-warning alert-dismissible fade show" role="alert">
    <strong>{{ count(session('import_failed')) }} baris gagal diimport:</strong>
    <ul class="mb-0 mt-1">
      @foreach (session('import_failed') as $fail)
        <li>Baris {{ $fail['row'] }}: {{ $fail['message'] }}</li>
      @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
@endif
