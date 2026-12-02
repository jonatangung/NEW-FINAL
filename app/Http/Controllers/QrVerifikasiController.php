<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\SesiAbsensi;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class QrVerifikasiController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(string $token): View
    {
        $sesi = $this->activeSession($token);

        return view('qr-verifikasi.show', [
            'sesi' => $sesi,
            'cekNisUrl' => route('qr-verifikasi.cek-nis', $sesi->token),
            'verificationUrl' => route('qr-verifikasi.store', $sesi->token),
            'faceApiUrl' => asset('face-api/face-api.js'),
            'faceModelsUrl' => asset('face-api/model'),
        ]);
    }

    // Langkah 1: siswa memasukkan NIS, divalidasi ke database sebelum kamera dipakai
    public function cekNis(Request $request, string $token): JsonResponse
    {
        $sesi = $this->activeSession($token);
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:20'],
        ]);

        $siswa = $this->siswaByNis($sesi, $validated['nis'], false);

        if (! $siswa) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'NIS tidak dikenali atau siswa tidak terdaftar pada sesi ini. Periksa kembali NIS Anda.',
            ], 422);
        }

        if (! $siswa->faceSamples->isNotEmpty()) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Wajah '.$siswa->name.' belum terdaftar. Minta admin mendaftarkan wajah terlebih dahulu.',
            ], 422);
        }

        return response()->json([
            'sukses' => true,
            'nama' => $siswa->name,
            'kelas' => $siswa->kelas?->name ?? '-',
        ]);
    }

    // Langkah 2: descriptor wajah dicocokkan hanya dengan sampel milik siswa pemilik NIS
    public function store(Request $request, string $token): JsonResponse
    {
        $sesi = $this->activeSession($token);
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:20'],
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['required', 'numeric'],
            'liveness_passed' => ['required', 'boolean'],
        ]);

        $nis = trim($validated['nis']);
        $siswa = $this->siswaByNis($sesi, $nis, false);

        if (! $siswa) {
            return $this->failedAttempt($sesi, $nis, 'NIS tidak dikenali atau siswa tidak terdaftar pada sesi ini.');
        }

        if ($siswa->faceSamples->isEmpty()) {
            return $this->failedAttempt($sesi, $nis, 'Wajah '.$siswa->name.' belum terdaftar. Minta admin mendaftarkan wajah terlebih dahulu.');
        }

        $attempts = $this->attempts($sesi, $nis);

        if ($attempts >= self::MAX_ATTEMPTS) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Batas percobaan verifikasi untuk NIS ini sudah tercapai.',
                'percobaan_tersisa' => 0,
            ], 429);
        }

        if (! $validated['liveness_passed']) {
            return $this->failedAttempt($sesi, $nis, 'Verifikasi kedipan dan gerakan kepala belum berhasil.');
        }

        $descriptor = $this->normalizeDescriptor($validated['descriptor']);
        if ($descriptor === null) {
            return $this->failedAttempt($sesi, $nis, 'Data wajah dari kamera tidak valid. Coba lagi.');
        }

        $threshold = $this->faceThreshold();
        $shortestDistance = INF;

        foreach ($siswa->faceSamples as $sample) {
            $distance = $this->descriptorDistance($descriptor, $sample->descriptor);

            if ($distance !== null && $distance < $shortestDistance) {
                $shortestDistance = $distance;
            }
        }

        if ($shortestDistance >= $threshold) {
            Log::info('QR face mismatch', [
                'sesi_id' => $sesi->id,
                'student_id' => $siswa->id,
                'nis' => $nis,
                'distance' => round($shortestDistance, 4),
                'threshold' => $threshold,
            ]);

            return $this->failedAttempt($sesi, $nis, 'Wajah tidak cocok dengan data '.$siswa->name.'. Jarak '.number_format($shortestDistance, 4).' > ambang '.number_format($threshold, 2).'.');
        }

        if (Attendance::query()
            ->where('student_id', $siswa->id)
            ->whereDate('date', $sesi->tanggal)
            ->where('status', '!=', 'alpha')
            ->exists()) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Siswa ini sudah tercatat hadir hari ini.',
            ], 409);
        }

        $attendanceStatus = $this->attendanceStatus();

        try {
            DB::transaction(function () use ($siswa, $sesi, $attendanceStatus, $shortestDistance): void {
                $existingAlpha = Attendance::query()
                    ->where('student_id', $siswa->id)
                    ->whereDate('date', $sesi->tanggal)
                    ->where('status', 'alpha')
                    ->first();

                $attributes = [
                    'check_in_at' => now(),
                    'status' => $attendanceStatus,
                    'method' => 'qr_face',
                    'face_score' => round($shortestDistance, 4),
                    'sesi_absensi_id' => $sesi->id,
                    'recorded_by' => $sesi->petugas_id,
                    'note' => null,
                ];

                if ($existingAlpha) {
                    $existingAlpha->update($attributes);
                } else {
                    Attendance::create(array_merge([
                        'student_id' => $siswa->id,
                        'date' => $sesi->tanggal->toDateString(),
                    ], $attributes));
                }

                AttendanceLog::create([
                    'student_id' => $siswa->id,
                    'scan_input' => $siswa->nis,
                    'result' => 'success',
                    'face_score' => round($shortestDistance, 4),
                    'device_info' => 'QR Verifikasi',
                ]);
            });
        } catch (QueryException $exception) {
            $alreadyRecorded = Attendance::query()
                ->where('student_id', $siswa->id)
                ->whereDate('date', $sesi->tanggal)
                ->where('status', '!=', 'alpha')
                ->exists();

            if (! $alreadyRecorded) {
                throw $exception;
            }

            return response()->json([
                'sukses' => false,
                'pesan' => 'Siswa ini sudah tercatat hadir hari ini.',
            ], 409);
        }

        return response()->json([
            'sukses' => true,
            'pesan' => 'Kehadiran berhasil diverifikasi.',
            'nama' => $siswa->name,
            'nis' => $siswa->nis,
            'kelas' => $siswa->kelas?->name ?? '-',
            'status' => $this->attendanceStatus(),
        ]);
    }

    private function activeSession(string $token): SesiAbsensi
    {
        $sesi = SesiAbsensi::query()->where('token', $token)->first();

        abort_if($sesi === null, 404);
        abort_if($sesi->status !== 'aktif' || $sesi->expired_at->isPast(), 410, 'Sesi verifikasi sudah ditutup atau kedaluwarsa.');

        return $sesi;
    }

    // Siswa yang boleh diverifikasi: aktif, NIS cocok, dan sesuai kelas sesi.
    // $wajibWajah=false dipakai cekNis agar bisa membedakan NIS salah vs wajah belum terdaftar.
    private function siswaByNis(SesiAbsensi $sesi, string $nis, bool $wajibWajah = true): ?Student
    {
        return Student::query()
            ->active()
            ->where('nis', $nis)
            ->when($sesi->kelas_id !== null, fn ($q) => $q->where('class_id', $sesi->kelas_id))
            ->when($wajibWajah, fn ($q) => $q->whereHas('faceSamples'))
            ->with(['faceSamples', 'kelas'])
            ->first();
    }

    private function attempts(SesiAbsensi $sesi, string $nis): int
    {
        $key = $this->attemptsKey($sesi, $nis);

        Cache::add($key, 0, $sesi->expired_at);

        return (int) Cache::get($key, 0);
    }

    private function failedAttempt(SesiAbsensi $sesi, string $nis, string $message): JsonResponse
    {
        $key = $this->attemptsKey($sesi, $nis);

        try {
            return Cache::lock($key.':lock', 10)->block(5, function () use ($key, $sesi, $nis, $message): JsonResponse {
                $attempts = $this->attempts($sesi, $nis);

                if ($attempts >= self::MAX_ATTEMPTS) {
                    return $this->attemptsExceeded();
                }

                $attempts = (int) Cache::increment($key);

                return response()->json([
                    'sukses' => false,
                    'pesan' => $message,
                    'percobaan_tersisa' => max(0, self::MAX_ATTEMPTS - $attempts),
                ]);
            });
        } catch (LockTimeoutException) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Verifikasi sedang diproses. Silakan coba kembali.',
            ], 429);
        }
    }

    private function attemptsExceeded(): JsonResponse
    {
        return response()->json([
            'sukses' => false,
            'pesan' => 'Batas percobaan verifikasi sudah tercapai.',
            'percobaan_tersisa' => 0,
        ], 429);
    }

    // Batas percobaan dihitung per NIS per sesi supaya satu siswa tidak mengunci siswa lain
    private function attemptsKey(SesiAbsensi $sesi, string $nis): string
    {
        return 'qr-verifikasi-attempts:'.$sesi->id.':'.$nis;
    }

    /**
     * @param  array<int, float>  $descriptor
     */
    private function descriptorDistance(array $descriptor, mixed $sample): ?float
    {
        $normalized = $this->normalizeDescriptor($sample);
        if ($normalized === null) {
            return null;
        }

        $sum = 0.0;
        foreach ($normalized as $index => $coordinate) {
            $difference = $descriptor[$index] - $coordinate;
            $sum += $difference * $difference;
        }

        return sqrt($sum);
    }

    /**
     * @return array<int, float>|null
     */
    private function normalizeDescriptor(mixed $raw): ?array
    {
        if (! is_array($raw) || count($raw) !== 128) {
            return null;
        }

        $normalized = [];
        foreach (array_values($raw) as $value) {
            if (! is_numeric($value)) {
                return null;
            }

            $float = (float) $value;
            if (! is_finite($float) || $float < -2.0 || $float > 2.0) {
                return null;
            }

            $normalized[] = $float;
        }

        return $normalized;
    }

    private function faceThreshold(): float
    {
        $threshold = (float) Setting::get('face_threshold', '0.55');

        return max(0.2, min(0.9, $threshold));
    }

    private function attendanceStatus(): string
    {
        $latestArrival = substr((string) Setting::get('batas_terlambat', '07:15'), 0, 5);

        return now()->format('H:i') <= $latestArrival ? 'hadir' : 'terlambat';
    }
}
