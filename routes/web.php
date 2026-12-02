<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AttendanceLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FaceEnrollmentController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\JabatanGuruController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\LeaveRequestController as AdminLeaveRequestController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentImportController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Guru\AttendanceController as GuruAttendanceController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\LeaveRequestController as GuruLeaveRequestController;
use App\Http\Controllers\Guru\ReportController as GuruReportController;
use App\Http\Controllers\Guru\StudentController as GuruStudentController;
use App\Http\Controllers\Petugas\SesiAbsensiController;
use App\Http\Controllers\QrVerifikasiController;
use App\Http\Controllers\Scan\ScanStationController;
use App\Http\Controllers\Siswa\AttendanceController as SiswaAttendanceController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\LeaveRequestController as SiswaLeaveRequestController;
use App\Http\Controllers\Siswa\ReportController as SiswaReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->to(auth()->user()->dashboardRoute())
        : redirect()->route('login');
});

// Admin & Kepala Sekolah
Route::middleware(['auth', 'role:admin,kepsek'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Read-only untuk admin & kepsek
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('classes', [KelasController::class, 'index'])->name('classes.index');
        Route::get('holidays', [HolidayController::class, 'index'])->name('holidays.index');

        Route::get('absensi', [AdminAttendanceController::class, 'index'])->name('attendances.index');
        Route::post('absensi/koreksi', [AdminAttendanceController::class, 'koreksi'])->name('attendances.koreksi');
        Route::get('izin-sakit', [AdminLeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::post('izin-sakit/{id}/setujui', [AdminLeaveRequestController::class, 'setujui'])->middleware('role:admin')->name('leave-requests.setujui');
        Route::post('izin-sakit/{id}/tolak', [AdminLeaveRequestController::class, 'tolak'])->middleware('role:admin')->name('leave-requests.tolak');
        Route::get('izin-sakit/attachment/{id}', [AdminLeaveRequestController::class, 'attachment'])->name('izin-sakit.attachment');
    });

    Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export', [AdminReportController::class, 'export'])->name('reports.export');
    Route::get('/laporan/export-pdf', [AdminReportController::class, 'exportPdf'])->name('reports.export-pdf');
});

// Tulis (create/update/delete) hanya admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->parameters(['users' => 'user'])->except(['show']);

    // Pendaftaran wajah siswa (hanya angka descriptor yang disimpan, bukan foto)
    Route::get('face-enrollment', [FaceEnrollmentController::class, 'index'])->name('face-enrollment.index');
    Route::get('face-enrollment/{student}', [FaceEnrollmentController::class, 'edit'])->name('face-enrollment.edit');
    Route::post('face-enrollment/{student}', [FaceEnrollmentController::class, 'update'])->name('face-enrollment.update');
    Route::delete('face-enrollment/{student}', [FaceEnrollmentController::class, 'destroy'])->name('face-enrollment.destroy');

    Route::get('students-import', [StudentImportController::class, 'create'])->name('students.import');
    Route::post('students-import', [StudentImportController::class, 'store'])->name('students.import.store');
    Route::get('students-import/template', [StudentImportController::class, 'template'])->name('students.import.template');

    Route::resource('students', StudentController::class)->parameters(['students' => 'student'])->except(['index', 'show']);
    Route::resource('teachers', TeacherController::class)->parameters(['teachers' => 'teacher'])->except(['index', 'show']);
    Route::resource('jabatan-guru', JabatanGuruController::class)
        ->parameters(['jabatan-guru' => 'jabatanGuru'])
        ->except(['show']);
    Route::patch('jabatan-guru/{jabatanGuru}/status', [JabatanGuruController::class, 'toggle'])
        ->name('jabatan-guru.toggle');
    Route::resource('classes', KelasController::class)->parameters(['classes' => 'class'])->except(['index', 'show']);
    Route::resource('holidays', HolidayController::class)->parameters(['holidays' => 'holiday'])->except(['index', 'show']);

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('log-scan', [AttendanceLogController::class, 'index'])->name('attendance-logs.index');
});

// Guru / Wali Kelas
Route::middleware(['auth', 'role:guru'])->group(function () {
    Route::get('/guru/dashboard', [GuruDashboardController::class, 'index'])->name('guru.dashboard');
    Route::get('/guru/siswa', [GuruStudentController::class, 'index'])->name('guru.students.index');
    Route::get('/guru/absensi', [GuruAttendanceController::class, 'index'])->name('guru.attendances.index');
    Route::post('/guru/absensi/koreksi', [GuruAttendanceController::class, 'koreksi'])->name('guru.attendances.koreksi');
    Route::get('/guru/izin-sakit', [GuruLeaveRequestController::class, 'index'])->name('guru.leave-requests.index');
    Route::post('/guru/izin-sakit/{id}/setujui', [GuruLeaveRequestController::class, 'setujui'])->name('guru.leave-requests.setujui');
    Route::post('/guru/izin-sakit/{id}/tolak', [GuruLeaveRequestController::class, 'tolak'])->name('guru.leave-requests.tolak');
    Route::get('/guru/izin-sakit/attachment/{id}', [GuruLeaveRequestController::class, 'attachment'])->name('guru.izin-sakit.attachment');
    Route::get('/guru/laporan', [GuruReportController::class, 'index'])->name('guru.reports.index');
    Route::get('/guru/laporan/export', [GuruReportController::class, 'export'])->name('guru.reports.export');
    Route::get('/guru/laporan/export-pdf', [GuruReportController::class, 'exportPdf'])->name('guru.reports.export-pdf');
});

// Petugas Absensi (admin boleh memantau stasiun scan)
Route::middleware(['auth', 'role:admin,petugas'])->group(function () {
    Route::get('/scan-station', [ScanStationController::class, 'index'])->name('scan.station');
    Route::get('/scan-station/panel', [ScanStationController::class, 'panelData'])->name('scan.panel');
    Route::get('/pengaturan', [SettingController::class, 'index'])->name('staff.settings.index');

    // Tiga titik scan: cek NIS, verifikasi wajah, dan verifikasi manual
    Route::post('/scan', [ScanStationController::class, 'proses'])
        ->middleware('throttle:120,1')
        ->name('scan.proses');

    Route::post('/scan/wajah', [ScanStationController::class, 'wajah'])
        ->middleware('throttle:120,1')
        ->name('scan.wajah');

    Route::post('/scan/manual', [ScanStationController::class, 'manual'])
        ->middleware('throttle:30,1')
        ->name('scan.manual');

    Route::get('/pengaturan/batas-scan', [SettingController::class, 'editScanLimit'])
        ->name('staff.settings.scan-limit.edit');
    Route::put('/pengaturan/batas-scan', [SettingController::class, 'updateScanLimit'])
        ->name('staff.settings.scan-limit.update');
});

// QR verifikasi kehadiran hanya dapat dikelola oleh petugas.
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/qr-verifikasi', [SesiAbsensiController::class, 'index'])->name('qr-verifikasi.index');
    Route::post('/qr-verifikasi/sesi', [SesiAbsensiController::class, 'store'])->name('qr-verifikasi.store');
    Route::get('/qr-verifikasi/notifikasi', [SesiAbsensiController::class, 'notifikasi'])->name('qr-verifikasi.notifikasi');
    Route::post('/qr-verifikasi/sesi/{sesiAbsensi}/tutup', [SesiAbsensiController::class, 'close'])->name('qr-verifikasi.close');
});

Route::get('/verifikasi/{token}', [QrVerifikasiController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('qr-verifikasi.show');
Route::post('/verifikasi/{token}', [QrVerifikasiController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('qr-verifikasi.store');
Route::post('/verifikasi/{token}/cek-nis', [QrVerifikasiController::class, 'cekNis'])
    ->middleware('throttle:30,1')
    ->name('qr-verifikasi.cek-nis');

// Siswa
Route::middleware(['auth', 'role:siswa'])->group(function () {
    Route::get('/siswa/dashboard', [SiswaDashboardController::class, 'index'])->name('siswa.dashboard');
    Route::get('/siswa/absensi', [SiswaAttendanceController::class, 'index'])->name('siswa.attendances.index');
    Route::get('/siswa/laporan', [SiswaReportController::class, 'index'])->name('siswa.reports.index');
    Route::get('/siswa/laporan/export', [SiswaReportController::class, 'export'])->name('siswa.reports.export');
    Route::get('/siswa/laporan/export-pdf', [SiswaReportController::class, 'exportPdf'])->name('siswa.reports.export-pdf');
    Route::get('/siswa/izin-sakit', [SiswaLeaveRequestController::class, 'index'])->name('siswa.leave-requests.index');
    Route::post('/siswa/izin-sakit', [SiswaLeaveRequestController::class, 'store'])->name('siswa.leave-requests.store');
    Route::delete('/siswa/izin-sakit/{id}', [SiswaLeaveRequestController::class, 'batal'])->name('siswa.leave-requests.destroy');
    Route::get('/siswa/izin-sakit/attachment/{id}', [SiswaLeaveRequestController::class, 'attachment'])->name('siswa.leave-requests.attachment');
});

require __DIR__.'/auth.php';
