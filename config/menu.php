<?php

/*
|--------------------------------------------------------------------------
| Menu Sidebar per Role
|--------------------------------------------------------------------------
| Item hanya dirender jika role pengguna cocok DAN route sudah terdaftar
| (Route::has), sehingga menu fase berikutnya muncul otomatis saat
| route-nya ditambahkan.
*/

return [
    'items' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid', 'route' => 'dashboard', 'roles' => ['admin', 'kepsek']],
        ['label' => 'Dashboard', 'icon' => 'bi-grid', 'route' => 'guru.dashboard', 'roles' => ['guru']],
        ['label' => 'Rekap Saya', 'icon' => 'bi-card-checklist', 'route' => 'siswa.dashboard', 'roles' => ['siswa']],
        ['label' => 'Scan Station', 'icon' => 'bi-upc-scan', 'route' => 'scan.station', 'roles' => ['admin', 'petugas']],

        ['label' => 'Data Siswa', 'icon' => 'bi-people', 'route' => 'admin.students.index', 'roles' => ['admin', 'kepsek']],
        ['label' => 'QR Verifikasi Kehadiran', 'icon' => 'bi-qr-code-scan', 'route' => 'petugas.qr-verifikasi.index', 'roles' => ['petugas']],
        ['label' => 'Daftar Wajah', 'icon' => 'bi-person-bounding-box', 'route' => 'admin.face-enrollment.index', 'roles' => ['admin']],
        [
            'label' => 'Data Guru',
            'icon' => 'bi-person-badge',
            'route' => 'admin.teachers.index',
            'roles' => ['admin', 'kepsek'],
            'children' => [
                ['label' => 'Kelola Jabatan', 'icon' => 'bi-list-check', 'route' => 'admin.jabatan-guru.index', 'roles' => ['admin']],
            ],
        ],
        ['label' => 'Data Kelas', 'icon' => 'bi-door-classroom', 'route' => 'admin.classes.index', 'roles' => ['admin', 'kepsek']],
        ['label' => 'Pengguna', 'icon' => 'bi-person-gear', 'route' => 'admin.users.index', 'roles' => ['admin']],
        ['label' => 'Hari Libur', 'icon' => 'bi-calendar-event', 'route' => 'admin.holidays.index', 'roles' => ['admin', 'kepsek']],
        ['label' => 'Pengaturan', 'icon' => 'bi-gear', 'route' => 'admin.settings.edit', 'roles' => ['admin']],

        ['label' => 'Absensi', 'icon' => 'bi-calendar-check', 'route' => 'admin.attendances.index', 'roles' => ['admin', 'kepsek']],
        ['label' => 'Log Scan', 'icon' => 'bi-journal-text', 'route' => 'admin.attendance-logs.index', 'roles' => ['admin']],
        ['label' => 'Izin / Sakit', 'icon' => 'bi-envelope-exclamation', 'route' => 'admin.leave-requests.index', 'roles' => ['admin', 'kepsek']],

        ['label' => 'Siswa Kelas Saya', 'icon' => 'bi-people', 'route' => 'guru.students.index', 'roles' => ['guru']],
        ['label' => 'Absensi Kelas', 'icon' => 'bi-calendar-check', 'route' => 'guru.attendances.index', 'roles' => ['guru']],
        ['label' => 'Izin / Sakit Kelas', 'icon' => 'bi-envelope-exclamation', 'route' => 'guru.leave-requests.index', 'roles' => ['guru']],

        ['label' => 'Absensi Saya', 'icon' => 'bi-calendar-check', 'route' => 'siswa.attendances.index', 'roles' => ['siswa']],
        ['label' => 'Laporan Saya', 'icon' => 'bi-bar-chart', 'route' => 'siswa.reports.index', 'roles' => ['siswa']],
        ['label' => 'Izin / Sakit Saya', 'icon' => 'bi-envelope-exclamation', 'route' => 'siswa.leave-requests.index', 'roles' => ['siswa']],

        ['label' => 'Laporan', 'icon' => 'bi-bar-chart', 'route' => 'reports.index', 'roles' => ['admin', 'kepsek']],
        ['label' => 'Laporan Kelas', 'icon' => 'bi-bar-chart', 'route' => 'guru.reports.index', 'roles' => ['guru']],
    ],
];
