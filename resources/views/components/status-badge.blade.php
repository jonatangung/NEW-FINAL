@props(['status'])

@php
  $map = [
    'hadir' => 'success',
    'terlambat' => 'warning',
    'izin' => 'primary',
    'sakit' => 'info',
    'alpha' => 'danger',
    'pending' => 'secondary',
    'approved' => 'success',
    'rejected' => 'danger',
  ];
  $label = [
    'hadir' => 'Hadir',
    'terlambat' => 'Terlambat',
    'izin' => 'Izin',
    'sakit' => 'Sakit',
    'alpha' => 'Alpha',
    'pending' => 'Menunggu',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
  ];
@endphp

<span class="badge bg-{{ $map[$status] ?? 'secondary' }}">{{ $label[$status] ?? ucfirst((string) $status) }}</span>
