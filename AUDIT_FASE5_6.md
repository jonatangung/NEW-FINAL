# Audit Kelengkapan Fase 5 & Fase 6 (crazy)

## Fase 5 — QR Code/Kartu Barcode, Setting url_publik, Scan Station

| Item | Status | Catatan |
|---|---|---|
| Kartu Barcode (generate SVG CODE_128) | ✅ Lengkap | `KartuBarcodeController::index` + view `admin/kartu-barcode/index.blade.php` |
| Route kartu-barcode | ✅ | `admin.kartu-barcode.index` |
| Scan Station (barcode → wajah → manual) | ✅ Lengkap | `ScanStationController` (proses/wajah/manual) + view `scan.station` |
| Route scan-station & /scan* | ✅ | middleware role admin,petugas |
| Setting url_publik | ❌ Belum | Tidak ada di `Setting::DEFAULTS`, `SettingRequest`, view settings, dan tidak dipakai |
| Setting edit view (url_publik field) | ❌ Belum | Perlu tambah input |
| SettingRequest validation (url_publik) | ❌ Belum | Perlu rule |

## Fase 6 — Izin/Sakit

| Item | Status | Catatan |
|---|---|---|
| Migration leave_requests | ✅ Lengkap | tabel ada (student_id, date_from, date_to, type, reason, attachment, status, reviewed_by, reviewed_at) |
| Model LeaveRequest | ✅ | dipakai controller |
| Siswa ajukan izin/sakit | ✅ Lengkap | `Siswa\LeaveRequestController::index/store` + view `siswa/leave-requests/index.blade.php` |
| Route siswa leave-requests | ✅ | GET/POST |
| Admin daftar izin/sakit | ❌ Placeholder | route `admin.leave-requests.index` → placeholder Fase 6 |
| Guru daftar izin/sakit kelas | ❌ Placeholder | route `guru.leave-requests.index` → placeholder Fase 6 |
| Controller admin/guru leave-requests | ❌ Belum ada | belum dibuat |
| Approval (approve/reject) | ❌ Belum | reviewed_by/reviewed_at belum dipakai |
| View admin/guru leave-requests | ❌ Belum ada | |

## File yang perlu dibuat/diperbaiki

- `app/Models/Setting.php` — tambah default `url_publik`
- `app/Http/Requests/Admin/SettingRequest.php` — rule `url_publik`
- `resources/views/admin/settings/edit.blade.php` — input url_publik
- `app/Http/Controllers/Admin/LeaveRequestController.php` — baru (index + approve/reject)
- `app/Http/Controllers/Guru/LeaveRequestController.php` — baru (index kelas + approve/reject)
- `resources/views/admin/leave-requests/index.blade.php` — baru
- `resources/views/guru/leave-requests/index.blade.php` — baru
- `routes/web.php` — ganti placeholder admin & guru leave-requests dengan controller
- (opsional) view `siswa/leave-requests/index.blade.php` review form (sudah ada)