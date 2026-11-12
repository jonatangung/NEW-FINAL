# Audit Kelengkapan Fase 5 & Fase 6 (crazy)

> Dokumen ini diperbarui per 12 November 2026. Fitur izin/sakit dan menu Guru sudah aktif;
> barcode sudah dihapus seluruhnya — scan station sekarang memakai NIS.

## Fase 5 — QR Verifikasi, Scan Station, Setting

| Item | Status | Catatan |
|---|---|---|
| Kartu Barcode | ❌ Dihapus | `KartuBarcodeController`, route `admin.kartu-barcode.index`, view `admin/kartu-barcode`, dan kolom `students.barcode_value` sudah dihapus. Paket `picqer/php-barcode-generator` masih terinstall tapi tidak dipakai. |
| QR Verifikasi Kehadiran (khusus petugas) | ✅ Lengkap | `Petugas\SesiAbsensiController` (index/store/close) + view `petugas/qr-verifikasi/index`. Route di bawah `role:petugas`. |
| Halaman verifikasi wajah publik | ✅ Lengkap | `QrVerifikasiController@show/store` di `/verifikasi/{token}` — scan QR → kamera → liveness + face descriptor → tabel `kehadiran`. |
| Scan Station | ✅ Lengkap | `ScanStationController` (proses/wajah/manual). Alur: **input NIS → cek database → verifikasi wajah otomatis → absensi tersimpan** (method `nis_face`). |
| Route scan-station & /scan* | ✅ | middleware `role:admin,petugas` |
| Log scan (`attendance_logs.scan_input`) | ✅ | Kolom `barcode_input` diganti `scan_input`, kini menyimpan NIS. |
| Setting url_publik | ❌ Belum | Tidak ada di `Setting::DEFAULTS`, `SettingRequest`, view settings. QR memakai `url('/verifikasi/{token}')` sesuai request, jadi tidak wajib — tapi tetap tercatat sebagai gap. |

## Fase 6 — Izin/Sakit & Menu Guru

| Item | Status | Catatan |
|---|---|---|
| Migration leave_requests | ✅ Lengkap | tabel ada (student_id, date_from, date_to, type, reason, attachment, status, reviewed_by, reviewed_at, review_note) |
| Model LeaveRequest | ✅ | dipakai controller |
| Siswa ajukan/batalkan izin-sakit | ✅ Lengkap | `Siswa\LeaveRequestController` + view `siswa/leave-requests/index.blade.php` |
| Admin daftar & approval izin/sakit | ✅ Lengkap | `Admin\LeaveRequestController` (index/setujui/tolak/attachment) + view `admin/leave-requests/index.blade.php` |
| Guru daftar & approval izin/sakit kelas | ✅ Lengkap | `Guru\LeaveRequestController` + view `guru/leave-requests/index.blade.php` (terkunci ke kelas binaan) |
| Route siswa/admin/guru leave-requests | ✅ | bukan placeholder lagi |
| Guru "Siswa Kelas Saya" | ✅ Lengkap | `Guru\StudentController@index` + view `guru/students/index.blade.php` — daftar siswa kelas binaan, filter nama/NIS & status, status absensi hari ini |
| Approval (approve/reject) | ✅ | `reviewed_by`/`reviewed_at`/`review_note` dipakai; approval membuat record absensi `izin`/`sakit` per hari |

## Catatan migrasi data

- `students.barcode_value` di-drop; scan station mencari siswa via `students.nis` (unik).
- `attendance_logs.barcode_input` → `scan_input`.
- `attendances.method`: `barcode_face` → `nis_face`, `barcode` → `qr_face` (data lama dikonversi oleh migrasi `ubah_method_attendance_ke_nis`, khusus MySQL).
