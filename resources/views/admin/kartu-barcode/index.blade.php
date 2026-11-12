@extends('layouts.app')

@section('title', 'Kartu Barcode')

@push('styles')
<style>
  /* Tampilan kartu di layar */
  .kartu {
    background: #fff;
    border: 1px solid #dfe3e8;
    border-radius: 10px;
    padding: 14px;
    height: 100%;
  }

  .kartu-nama {
    font-weight: 600;
    font-size: 1.05rem;
  }

  .kartu-info {
    color: #6c757d;
    font-size: .85rem;
  }

  .kartu-barcode {
    text-align: center;
    margin: 8px 0;
  }

  .kartu-barcode svg {
    width: 100%;
    height: 70px;
  }

  .kartu-kode {
    font-family: monospace;
    text-align: center;
    font-size: .8rem;
    color: #6c757d;
  }

  /* Susunan kartu saat dicetak di kertas A4 */
  @media print {
    @page {
      size: A4 portrait;
      margin: 10mm;
    }

    #header,
    #sidebar,
    #footer,
    .back-to-top,
    .no-print {
      display: none !important;
    }

    main.main {
      margin: 0 !important;
      padding: 0 !important;
      width: 100% !important;
      max-width: 100% !important;
    }

    section.section {
      padding: 0 !important;
    }

    body {
      background: #fff !important;
    }

    .kartu-grid {
      display: block !important;
      margin: 0 !important;
    }

    .kartu-kolom {
      float: left !important;
      flex: none !important;
      width: 90mm !important;
      max-width: 90mm !important;
      padding: 0 !important;
      margin: 0 !important;
    }

    .kartu {
      width: 86mm;
      height: 52mm;
      margin: 0 2mm 4mm 2mm;
      padding: 3mm;
      border: 1px solid #000 !important;
      border-radius: 3mm;
      box-shadow: none !important;
      break-inside: avoid;
      page-break-inside: avoid;
    }

    .kartu-barcode svg {
      width: 100% !important;
      height: 20mm !important;
    }
  }
</style>
@endpush

@section('content')
<div class="pagetitle no-print">
  <h1>Kartu Barcode</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item active">Kartu Barcode Siswa</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="card no-print">
    <div class="card-body">
      <h5 class="card-title">Pilih Kelas</h5>

      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label for="class_id" class="form-label">Kelas</label>
          <select name="class_id" id="class_id" class="form-select">
            <option value="">— Pilih kelas —</option>
            @foreach ($daftarKelas as $k)
              <option value="{{ $k->id }}" @selected(request('class_id') == $k->id)>{{ $k->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Tampilkan Kartu</button>
        </div>
        <div class="col-auto">
          <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak
          </button>
        </div>
      </form>

      <p class="text-muted small mb-0 mt-3">
        Kartu memakai barcode Code128 dari kolom <code>barcode_value</code>. Siswa yang kodenya kosong otomatis memakai NIS.
      </p>
    </div>
  </div>

  @if (! $kelas)
    <div class="card no-print">
      <div class="card-body text-center py-5">
        <i class="bi bi-upc display-3 text-muted"></i>
        <h5 class="card-title mt-3">Pilih kelas terlebih dahulu</h5>
        <p class="text-muted mb-0">Kartu barcode siswa akan muncul di sini.</p>
      </div>
    </div>
  @elseif (count($kartu) == 0)
    <div class="card no-print">
      <div class="card-body text-center py-5">
        <i class="bi bi-inbox display-3 text-muted"></i>
        <h5 class="card-title mt-3">Tidak ada siswa aktif di kelas {{ $kelas->name }}</h5>
        <p class="text-muted mb-0">Tambahkan siswa atau periksa status aktifnya pada menu Data Siswa.</p>
      </div>
    </div>
  @else
    <div class="row kartu-grid">
      @foreach ($kartu as $k)
        <div class="col-6 col-md-4 col-lg-3 kartu-kolom mb-3">
          <div class="kartu">
            <div class="kartu-nama">{{ $k['nama'] }}</div>
            <div class="kartu-info">NIS {{ $k['nis'] }} · Kelas {{ $k['kelas'] }}</div>
            <div class="kartu-barcode">
              @if ($k['barcode'])
                {!! $k['barcode'] !!}
              @else
                <span class="text-danger small">Kode barcode kosong</span>
              @endif
            </div>
            <div class="kartu-kode">{{ $k['kode'] }}</div>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</section>
@endsection
