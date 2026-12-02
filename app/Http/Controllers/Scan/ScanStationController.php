<?php

namespace App\Http\Controllers\Scan;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentFaceSample;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ScanStationController extends Controller
{
    private const FACE_ATTEMPT_LOCK_MINUTES = 5;

    // Menampilkan halaman stasiun scan beserta panel hari ini
    public function index()
    {
        $jumlahSiswa = Student::where('status', 'aktif')->count();
        $sudahScan = Attendance::whereDate('date', today())
            ->whereIn('status', ['hadir', 'terlambat'])
            ->count();
        $belumScan = max(0, $jumlahSiswa - $sudahScan);

        $scanTerakhir = Attendance::with('student.kelas')
            ->whereDate('date', today())
            ->whereIn('status', ['hadir', 'terlambat'])
            ->latest('id')
            ->first();

        $logTerakhir = AttendanceLog::with('student')->latest('id')->limit(10)->get();

        $jamMasuk = Setting::get('jam_masuk');
        $batasTerlambat = Setting::get('batas_terlambat');
        $batasScan = Setting::get('batas_scan');

        return view('scan.station', compact(
            'jumlahSiswa',
            'sudahScan',
            'belumScan',
            'scanTerakhir',
            'logTerakhir',
            'jamMasuk',
            'batasTerlambat',
            'batasScan'
        ));
    }

    // Endpoint polling real-time untuk memperbarui panel hadir/belum hadir dan log terbaru
    public function panelData()
    {
        return response()->json($this->panel());
    }

    // Langkah 1: cek NIS saja, absensi belum disimpan sampai wajah cocok
    public function proses(Request $request)
    {
        $request->validate([
            'nis' => 'required|string|max:20',
        ]);

        $nis = trim($request->nis);
        $request->session()->forget('scan_siswa');

        $siswa = Student::with('kelas')
            ->where('nis', $nis)
            ->where('status', 'aktif')
            ->first();

        if (! $siswa) {
            return $this->gagal('NIS tidak ditemukan atau siswa tidak aktif.');
        }

        if (! $this->hariSekolah(today())) {
            return $this->gagal('Hari ini bukan hari sekolah.');
        }

        $libur = Holiday::whereDate('date', today())->first();
        if ($libur) {
            return $this->gagal('Hari ini hari libur: '.$libur->description.'.');
        }

        if ($siswa->faceSamples()->count() < 3) {
            return $this->gagal('Data wajah '.$siswa->name.' belum terdaftar. Silakan daftar wajah terlebih dahulu.');
        }

        $maxPercobaan = max(1, (int) Setting::get('max_percobaan_wajah', '5'));
        if ($this->faceVerificationLocked($siswa->id, $maxPercobaan)) {
            return response()->json([
                'ok' => false,
                'sukses' => false,
                'locked' => true,
                'pesan' => 'Batas percobaan wajah tercapai. NIS ini dikunci sementara selama '.self::FACE_ATTEMPT_LOCK_MINUTES.' menit.',
                'panel' => $this->panel(),
            ]);
        }

        if ($this->hasRecordedAttendanceToday($siswa->id)) {
            return $this->gagal($siswa->name.' sudah tercatat hadir hari ini.');
        }

        if ($this->statusDariJam() === null) {
            return $this->gagal('Sudah lewat batas jam scan ('.Setting::get('batas_scan').'), absensi ditolak.');
        }

        // Reset percobaan wajah saat NIS divalidasi berhasil
        $this->clearFaceVerificationLock($siswa->id);

        $request->session()->put('scan_siswa', [
            'id' => $siswa->id,
            'waktu' => time(),
        ]);

        return response()->json([
            'ok' => true,
            'nama' => $siswa->name,
            'nis' => $siswa->nis,
            'kelas' => $siswa->kelas ? $siswa->kelas->name : '-',
            'perlu_wajah' => true,
            'panel' => $this->panel(),
        ]);
    }

    // Langkah 2: menghitung jarak descriptor di server lalu menyimpan absensi jika cocok
    public function wajah(Request $request)
    {
        $request->validate([
            'descriptors' => ['required', 'array', 'min:3', 'max:5'],
            'descriptors.*' => ['required', 'array', 'size:128'],
            'descriptors.*.*' => ['required', 'numeric', 'between:-2,2'],
        ]);

        $siswa = $this->siswaSession($request);
        if (! $siswa) {
            return $this->gagal('Sesi verifikasi tidak ada atau sudah kedaluwarsa. Silakan input NIS ulang.');
        }

        if ($siswa->faceSamples->count() < 3) {
            $request->session()->forget('scan_siswa');

            return $this->gagal('Data wajah '.$siswa->name.' belum terdaftar. Silakan daftar wajah terlebih dahulu.');
        }

        $jarakTerbesar = 0.0;
        foreach ($request->input('descriptors') as $descriptor) {
            foreach ($descriptor as $coordinate) {
                if (! is_finite((float) $coordinate)) {
                    return response()->json([
                        'sukses' => false,
                        'pesan' => 'Descriptor wajah berisi angka yang tidak valid.',
                    ], 422);
                }
            }

            $jarakSiswaIni = $this->jarakTerkecil($descriptor, $siswa->faceSamples->pluck('descriptor'));
            $jarakTerbesar = max($jarakTerbesar, $jarakSiswaIni);
        }

        $ambang = (float) Setting::get('face_threshold', '0.55');
        $wajahAmbiguDenganSiswaLain = false;

        if ($jarakTerbesar <= $ambang) {
            $sampelSiswaLain = StudentFaceSample::query()
                ->where('student_id', '!=', $siswa->id)
                ->get(['descriptor'])
                ->pluck('descriptor');

            foreach ($request->input('descriptors') as $descriptor) {
                $jarakSiswaLain = $this->jarakTerkecil($descriptor, $sampelSiswaLain);
                if ($jarakSiswaLain <= $ambang) {
                    $wajahAmbiguDenganSiswaLain = true;
                    break;
                }
            }
        }

        if ($jarakTerbesar > $ambang || $wajahAmbiguDenganSiswaLain) {
            $maxPercobaan = max(1, (int) Setting::get('max_percobaan_wajah', '5'));
            $hasilPercobaan = $this->catatPercobaanGagal($siswa, $maxPercobaan);

            if ($hasilPercobaan['busy']) {
                return response()->json([
                    'sukses' => false,
                    'pesan' => 'Verifikasi sedang diproses. Silakan coba kembali.',
                    'panel' => $this->panel(),
                ], 429);
            }

            AttendanceLog::create([
                'student_id' => $siswa->id,
                'scan_input' => $siswa->nis,
                'result' => 'face_mismatch',
                'face_score' => round($jarakTerbesar, 4),
                'device_info' => $hasilPercobaan['locked']
                    ? 'Dikunci sementara setelah '.$hasilPercobaan['attempts'].' percobaan gagal'
                    : 'Percobaan wajah '.$hasilPercobaan['attempts'].'/'.$maxPercobaan,
            ]);

            if ($hasilPercobaan['locked']) {
                $request->session()->forget('scan_siswa');
            }

            return response()->json([
                'sukses' => false,
                'pesan' => $hasilPercobaan['locked']
                    ? 'Batas percobaan wajah tercapai. NIS ini dikunci sementara selama '.self::FACE_ATTEMPT_LOCK_MINUTES.' menit.'
                    : ($wajahAmbiguDenganSiswaLain
                        ? 'Wajah cocok dengan lebih dari satu profil siswa. Pastikan NIS dan wajah yang dipindai berasal dari siswa yang sama.'
                        : 'Wajah tidak cocok dengan data '.$siswa->name.'. Silakan coba lagi.'),
                'percobaan' => $hasilPercobaan['attempts'],
                'percobaan_tersisa' => max(0, $maxPercobaan - $hasilPercobaan['attempts']),
                'locked' => $hasilPercobaan['locked'],
                'panel' => $this->panel(),
            ]);
        }

        if ($this->hasRecordedAttendanceToday($siswa->id)) {
            $request->session()->forget('scan_siswa');

            return $this->gagal($siswa->name.' sudah tercatat hadir hari ini.');
        }

        $status = $this->statusDariJam();
        if ($status === null) {
            $request->session()->forget('scan_siswa');

            return $this->gagal('Sudah lewat batas jam scan ('.Setting::get('batas_scan').'), absensi ditolak.');
        }

        try {
            DB::transaction(function () use ($siswa, $status, $jarakTerbesar) {
                $this->saveTodayAttendance($siswa, [
                    'check_in_at' => now(),
                    'status' => $status,
                    'method' => 'nis_face',
                    'face_score' => round($jarakTerbesar, 4),
                    'note' => null,
                    'recorded_by' => null,
                ]);

                AttendanceLog::create([
                    'student_id' => $siswa->id,
                    'scan_input' => $siswa->nis,
                    'result' => 'success',
                    'face_score' => round($jarakTerbesar, 4),
                ]);
            });
        } catch (QueryException $e) {
            $request->session()->forget('scan_siswa');
            if ($this->isDuplicateAttendance($e)) {
                return $this->gagal($siswa->name.' sudah tercatat hadir hari ini.');
            }
            throw $e;
        }

        $request->session()->forget('scan_siswa');
        $this->clearFaceVerificationLock($siswa->id);

        return response()->json([
            'sukses' => true,
            'pesan' => $siswa->name.' tercatat '.$status.'.',
            'nama' => $siswa->name,
            'kelas' => $siswa->kelas ? $siswa->kelas->name : '-',
            'status' => $status,
            'jam' => now()->format('H:i:s'),
            'jarak' => round($jarakTerbesar, 4),
            'panel' => $this->panel(),
        ]);
    }

    // Verifikasi manual oleh petugas, izinnya dicek di server bukan hanya di tombol
    public function manual(Request $request)
    {
        $request->validate([
            'alasan' => 'required|string|min:5|max:255',
        ]);

        $siswa = $this->siswaSession($request);
        if (! $siswa) {
            return $this->gagal('Sesi verifikasi tidak ada atau sudah kedaluwarsa. Silakan input NIS ulang.');
        }

        if ($siswa->status !== 'aktif') {
            $request->session()->forget('scan_siswa');

            return $this->gagal('Siswa tidak aktif. Absensi ditolak.');
        }

        if ($this->hasRecordedAttendanceToday($siswa->id)) {
            $request->session()->forget('scan_siswa');

            return $this->gagal($siswa->name.' sudah tercatat hadir hari ini.');
        }

        $status = $this->statusDariJam();
        if ($status === null) {
            $request->session()->forget('scan_siswa');

            return $this->gagal('Sudah lewat batas jam scan ('.Setting::get('batas_scan').'), absensi ditolak.');
        }

        try {
            DB::transaction(function () use ($siswa, $status, $request) {
                $this->saveTodayAttendance($siswa, [
                    'check_in_at' => now(),
                    'status' => $status,
                    'method' => 'manual',
                    'face_score' => null,
                    'note' => $request->alasan,
                    'recorded_by' => $request->user()->id,
                ]);

                AttendanceLog::create([
                    'student_id' => $siswa->id,
                    'scan_input' => $siswa->nis,
                    'result' => 'success',
                    'device_info' => 'Verifikasi manual',
                ]);
            });
        } catch (QueryException $e) {
            $request->session()->forget('scan_siswa');
            if ($this->isDuplicateAttendance($e)) {
                return $this->gagal($siswa->name.' sudah tercatat hadir hari ini.');
            }
            throw $e;
        }

        $request->session()->forget('scan_siswa');
        $this->clearFaceVerificationLock($siswa->id);

        return response()->json([
            'sukses' => true,
            'pesan' => $siswa->name.' tercatat '.$status.' (verifikasi manual).',
            'nama' => $siswa->name,
            'kelas' => $siswa->kelas ? $siswa->kelas->name : '-',
            'status' => $status,
            'jam' => now()->format('H:i:s'),
            'panel' => $this->panel(),
        ]);
    }

    // Menolak percobaan scan tanpa mencatat log gagal
    private function gagal(string $pesan)
    {
        return response()->json([
            'ok' => false,
            'sukses' => false,
            'pesan' => $pesan,
            'panel' => $this->panel(),
        ]);
    }

    private function isDuplicateAttendance(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' || $driverCode === 1062 || $driverCode === 19;
    }

    // Mengambil siswa yang sedang diverifikasi dari session, null jika kosong atau kedaluwarsa
    private function siswaSession(Request $request)
    {
        $sesi = $request->session()->get('scan_siswa');

        if (! $sesi) {
            return null;
        }

        if (time() - $sesi['waktu'] > 60) {
            $request->session()->forget('scan_siswa');

            return null;
        }

        return Student::with(['kelas', 'faceSamples'])
            ->where('status', 'aktif')
            ->find($sesi['id']);
    }

    // Jarak Euclidean terkecil antara descriptor kiriman dan semua sampel milik siswa
    private function jarakTerkecil($descriptor, $sampel)
    {
        $terkecil = null;

        foreach ($sampel as $s) {
            if (! is_array($s) || count($s) != 128) {
                continue;
            }

            $jumlah = 0;

            for ($i = 0; $i < 128; $i++) {
                $selisih = (float) $descriptor[$i] - (float) $s[$i];
                $jumlah += $selisih * $selisih;
            }

            $jarak = sqrt($jumlah);

            if ($terkecil === null || $jarak < $terkecil) {
                $terkecil = $jarak;
            }
        }

        // Sampel yang rusak dianggap tidak cocok supaya absensi tidak lolos
        return $terkecil === null ? 999.0 : $terkecil;
    }

    // Status absensi dari jam sekarang: hadir, terlambat, atau null jika sudah lewat batas scan
    private function statusDariJam(): ?string
    {
        $jam = now()->format('H:i');
        $jamMasuk = substr(Setting::get('jam_masuk', '07:00'), 0, 5);
        $batasScan = substr(Setting::get('batas_scan', '09:00'), 0, 5);

        if ($jam > $batasScan) {
            return null;
        }

        return $jam <= $jamMasuk ? 'hadir' : 'terlambat';
    }

    private function faceVerificationLocked(int $studentId, int $maxAttempts): bool
    {
        $lockedKey = 'scan-face-locked:'.$studentId;

        if (Cache::get($lockedKey, false)) {
            return true;
        }

        $attempts = (int) Cache::get('scan-face-attempts:'.$studentId, 0);
        if ($attempts < $maxAttempts) {
            return false;
        }

        Cache::put($lockedKey, true, now()->addMinutes(self::FACE_ATTEMPT_LOCK_MINUTES));

        return true;
    }

    /**
     * @return array{attempts: int, locked: bool, busy: bool}
     */
    private function catatPercobaanGagal(Student $student, int $maxAttempts): array
    {
        $attemptKey = 'scan-face-attempts:'.$student->id;
        $lockedKey = 'scan-face-locked:'.$student->id;

        try {
            return Cache::lock('scan-face-attempt-lock:'.$student->id, 10)
                ->block(5, function () use ($attemptKey, $lockedKey, $maxAttempts): array {
                    if (Cache::get($lockedKey, false)) {
                        return [
                            'attempts' => (int) Cache::get($attemptKey, $maxAttempts),
                            'locked' => true,
                            'busy' => false,
                        ];
                    }

                    Cache::add($attemptKey, 0, now()->addMinutes(self::FACE_ATTEMPT_LOCK_MINUTES));
                    $attempts = (int) Cache::increment($attemptKey);
                    $locked = $attempts >= $maxAttempts;

                    if ($locked) {
                        Cache::put($lockedKey, true, now()->addMinutes(self::FACE_ATTEMPT_LOCK_MINUTES));
                    }

                    return [
                        'attempts' => $attempts,
                        'locked' => $locked,
                        'busy' => false,
                    ];
                });
        } catch (LockTimeoutException) {
            return [
                'attempts' => 0,
                'locked' => false,
                'busy' => true,
            ];
        }
    }

    private function clearFaceVerificationLock(int $studentId): void
    {
        Cache::forget('scan-face-attempts:'.$studentId);
        Cache::forget('scan-face-locked:'.$studentId);
    }

    private function hasRecordedAttendanceToday(int $studentId): bool
    {
        return Attendance::where('student_id', $studentId)
            ->whereDate('date', today())
            ->where('status', '!=', 'alpha')
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function saveTodayAttendance(Student $siswa, array $attributes): void
    {
        $existingAlpha = Attendance::where('student_id', $siswa->id)
            ->whereDate('date', today())
            ->where('status', 'alpha')
            ->first();

        if ($existingAlpha) {
            $existingAlpha->update($attributes);

            return;
        }

        Attendance::create(array_merge([
            'student_id' => $siswa->id,
            'date' => today(),
        ], $attributes));
    }

    // Angka panel dan 10 log terbaru supaya halaman bisa diperbarui tanpa reload
    private function panel()
    {
        $jumlahSiswa = Student::where('status', 'aktif')->count();
        $sudahScan = Attendance::whereDate('date', today())
            ->whereIn('status', ['hadir', 'terlambat'])
            ->count();

        $scanTerakhir = Attendance::with('student.kelas')
            ->whereDate('date', today())
            ->whereIn('status', ['hadir', 'terlambat'])
            ->latest('id')
            ->first();

        $logs = AttendanceLog::with('student')->latest('id')->limit(10)->get()->map(function ($log) {
            return [
                'waktu' => $log->created_at ? $log->created_at->format('H:i:s') : '-',
                'nama' => $log->student ? $log->student->name : '—',
                'hasil' => $log->resultLabel(),
                'sukses' => $log->result == 'success',
            ];
        });

        return [
            'sudah' => $sudahScan,
            'belum' => max(0, $jumlahSiswa - $sudahScan),
            'terakhir' => $scanTerakhir ? [
                'nama' => $scanTerakhir->student->name ?? '—',
                'kelas' => ($scanTerakhir->student->kelas->name ?? '—').' · NIS '.($scanTerakhir->student->nis ?? '—'),
                'status' => $scanTerakhir->status,
                'jam' => $scanTerakhir->check_in_at ? $scanTerakhir->check_in_at->format('H:i:s') : '',
            ] : null,
            'logs' => $logs,
        ];
    }

    // Cek apakah tanggal ini termasuk hari sekolah sesuai pengaturan
    private function hariSekolah($tanggal)
    {
        $rentang = explode('-', Setting::get('hari_sekolah', '1-5'));
        $mulai = (int) $rentang[0];
        $selesai = isset($rentang[1]) ? (int) $rentang[1] : 5;
        $hari = (int) $tanggal->dayOfWeek; // 0 = Minggu, 1 = Senin

        return $hari >= $mulai && $hari <= $selesai;
    }
}
