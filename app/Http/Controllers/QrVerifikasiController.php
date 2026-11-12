<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\SesiAbsensi;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class QrVerifikasiController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(string $token): View
    {
        $sesi = $this->activeSession($token);

        return view('qr-verifikasi.show', [
            'sesi' => $sesi,
            'verificationUrl' => route('qr-verifikasi.store', $sesi->token),
            'faceApiUrl' => asset('face-api/face-api.js'),
            'faceModelsUrl' => asset('face-api/model'),
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $sesi = $this->activeSession($token);
        $validated = $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['required', 'numeric', 'between:-1,1'],
            'liveness_passed' => ['required', 'boolean'],
        ]);

        $attempts = $this->attempts($sesi);

        if ($attempts >= self::MAX_ATTEMPTS) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Batas percobaan verifikasi sesi ini sudah tercapai.',
                'percobaan_tersisa' => 0,
            ], 429);
        }

        if (! $validated['liveness_passed']) {
            return $this->failedAttempt($sesi, 'Verifikasi kedipan dan gerakan kepala belum berhasil.');
        }

        $query = Student::query()
            ->active()
            ->whereNotNull('face_descriptors')
            ->whereNotNull('face_enrolled_at');

        if ($sesi->kelas_id !== null) {
            $query->where('class_id', $sesi->kelas_id);
        }

        $descriptor = array_map('floatval', array_values($validated['descriptor']));
        $studentMatch = null;
        $shortestDistance = INF;
        $threshold = (float) Setting::get('face_threshold', '0.5');

        foreach ($query->get(['id', 'name', 'class_id', 'face_descriptors']) as $student) {
            $samples = is_array($student->face_descriptors) ? $student->face_descriptors : [];

            foreach ($samples as $sample) {
                $distance = $this->descriptorDistance($descriptor, $sample);

                if ($distance !== null && $distance < $shortestDistance) {
                    $shortestDistance = $distance;
                    $studentMatch = $student;
                }
            }
        }

        if ($studentMatch === null || $shortestDistance >= $threshold) {
            return $this->failedAttempt($sesi, 'Wajah tidak cocok dengan data siswa pada sesi ini.');
        }

        if (Kehadiran::query()
            ->where('sesi_id', $sesi->id)
            ->where('siswa_id', $studentMatch->id)
            ->exists()) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Siswa ini sudah tercatat hadir pada sesi tersebut.',
            ], 409);
        }

        try {
            Kehadiran::create([
                'siswa_id' => $studentMatch->id,
                'sesi_id' => $sesi->id,
                'kelas_id' => $studentMatch->class_id,
                'waktu' => now(),
                'status' => $this->attendanceStatus(),
            ]);
        } catch (QueryException $exception) {
            $alreadyRecorded = Kehadiran::query()
                ->where('sesi_id', $sesi->id)
                ->where('siswa_id', $studentMatch->id)
                ->exists();

            if (! $alreadyRecorded) {
                throw $exception;
            }

            return response()->json([
                'sukses' => false,
                'pesan' => 'Siswa ini sudah tercatat hadir pada sesi tersebut.',
            ], 409);
        }

        return response()->json([
            'sukses' => true,
            'pesan' => 'Kehadiran berhasil diverifikasi.',
            'nama' => $studentMatch->name,
        ]);
    }

    private function activeSession(string $token): SesiAbsensi
    {
        $sesi = SesiAbsensi::query()->where('token', $token)->first();

        abort_if($sesi === null, 404);
        abort_if($sesi->status !== 'aktif' || $sesi->expired_at->isPast(), 410, 'Sesi verifikasi sudah ditutup atau kedaluwarsa.');

        return $sesi;
    }

    private function attempts(SesiAbsensi $sesi): int
    {
        $key = $this->attemptsKey($sesi);

        Cache::add($key, 0, $sesi->expired_at);

        return (int) Cache::get($key, 0);
    }

    private function failedAttempt(SesiAbsensi $sesi, string $message): JsonResponse
    {
        $key = $this->attemptsKey($sesi);

        try {
            return Cache::lock($key.':lock', 10)->block(5, function () use ($key, $sesi, $message): JsonResponse {
                $attempts = $this->attempts($sesi);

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
            'pesan' => 'Batas percobaan verifikasi sesi ini sudah tercapai.',
            'percobaan_tersisa' => 0,
        ], 429);
    }

    private function attemptsKey(SesiAbsensi $sesi): string
    {
        return 'qr-verifikasi-attempts:'.$sesi->id;
    }

    /**
     * @param  array<int, float>  $descriptor
     */
    private function descriptorDistance(array $descriptor, mixed $sample): ?float
    {
        if (! is_array($sample) || count($sample) !== 128) {
            return null;
        }

        $sum = 0.0;

        foreach (array_values($sample) as $index => $coordinate) {
            if (! is_numeric($coordinate) || ! is_finite((float) $coordinate)) {
                return null;
            }

            $difference = $descriptor[$index] - (float) $coordinate;
            $sum += $difference * $difference;
        }

        return sqrt($sum);
    }

    private function attendanceStatus(): string
    {
        $latestArrival = substr((string) Setting::get('batas_terlambat', '07:15'), 0, 5);

        return now()->format('H:i') <= $latestArrival ? 'hadir' : 'terlambat';
    }
}
