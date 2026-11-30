<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;

class LeaveAttendanceService
{
    /**
     * Sinkronkan pengajuan yang disetujui ke absensi untuk setiap hari sekolah dalam rentang.
     */
    public function syncApprovedLeave(LeaveRequest $leave, ?User $reviewer = null): int
    {
        $tersimpan = 0;
        $tanggal = $leave->date_from->copy()->startOfDay();
        $tengah = $leave->date_to->copy()->startOfDay();
        $catatan = $this->catatanAbsensi($leave);

        while ($tanggal->lte($tengah)) {
            if ($this->hariSekolah($tanggal)) {
                $absen = Attendance::where('student_id', $leave->student_id)
                    ->whereDate('date', $tanggal->toDateString())
                    ->first();

                $data = [
                    'status' => $leave->type,
                    'method' => 'manual',
                    'recorded_by' => $reviewer?->id,
                    'note' => $catatan,
                ];

                if ($absen) {
                    $absen->update($data);
                } else {
                    Attendance::create($data + [
                        'student_id' => $leave->student_id,
                        'date' => $tanggal->toDateString(),
                    ]);
                }

                $tersimpan++;
            }

            $tanggal->addDay();
        }

        return $tersimpan;
    }

    public function catatanAbsensi(LeaveRequest $leave): ?string
    {
        return $leave->review_note;
    }

    private function hariSekolah(Carbon $tanggal): bool
    {
        $rentang = explode('-', (string) Setting::get('hari_sekolah', '1-5'));
        $mulai = (int) $rentang[0];
        $selesai = isset($rentang[1]) ? (int) $rentang[1] : $mulai;
        $hari = (int) $tanggal->dayOfWeek;

        if ($hari < $mulai || $hari > $selesai) {
            return false;
        }

        return ! Holiday::whereDate('date', $tanggal->toDateString())->exists();
    }
}
