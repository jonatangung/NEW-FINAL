<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\Student;
use App\Services\LeaveAttendanceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateAlphaCommand extends Command
{
    protected $signature = 'attendance:generate-alpha {--date= : Tanggal tunggal YYYY-MM-DD} {--from= : Tanggal mulai YYYY-MM-DD} {--to= : Tanggal akhir YYYY-MM-DD}';

    protected $description = 'Mengisi alpha, izin, atau sakit untuk siswa aktif yang belum absen';

    public function handle(LeaveAttendanceService $service): int
    {
        $opsi = $this->option('date');
        $fromOpt = $this->option('from');
        $toOpt = $this->option('to');

        if ($opsi) {
            $tanggal = $this->bacaTanggal($opsi);
            if (! $tanggal) {
                $this->error('Format --date harus YYYY-MM-DD.');

                return 1;
            }
            $this->prosesTanggal($tanggal, $service);

            return 0;
        }

        if ($fromOpt || $toOpt) {
            $from = $this->bacaTanggal($fromOpt ?: $toOpt);
            $to = $this->bacaTanggal($toOpt ?: $fromOpt);
            if (! $from || ! $to) {
                $this->error('Format --from/--to harus YYYY-MM-DD.');

                return 1;
            }
            if ($to->lt($from)) {
                [$from, $to] = [$to, $from];
            }
            $jalan = $from->copy();
            while ($jalan->lte($to)) {
                $this->prosesTanggal($jalan->copy(), $service);
                $jalan->addDay();
            }

            return 0;
        }

        $daftar = $this->rentangOtomatis();
        if (count($daftar) == 0) {
            $this->info('Tidak ada tanggal yang perlu diproses.');

            return 0;
        }
        foreach ($daftar as $tanggal) {
            $this->prosesTanggal($tanggal, $service);
        }

        return 0;
    }

    // Tanpa --date: dari sehari setelah last_processed_date sampai kemarin, plus hari ini bila sudah lewat cutoff
    private function rentangOtomatis()
    {
        $cutoff = substr((string) Setting::get('alpha_cutoff_time', '15:00'), 0, 5);
        $batasScan = substr((string) Setting::get('batas_scan', $cutoff), 0, 5);
        $akhir = today()->copy()->subDay();

        if (now()->format('H:i') >= $batasScan) {
            $akhir = today()->copy();
        }

        $terakhir = Setting::get('last_processed_date');

        // Kosong: jangan mengisi masa lalu, mulai dari hari ini saja
        if ($terakhir === null || $terakhir === '') {
            $mulai = today()->copy();
        } else {
            $mulai = Carbon::parse($terakhir)->startOfDay()->addDay();
        }

        $daftar = [];

        if ($mulai->gt($akhir)) {
            return $daftar;
        }

        $jalan = $mulai->copy();

        while ($jalan->lte($akhir)) {
            $daftar[] = $jalan->copy();
            $jalan->addDay();
        }

        return $daftar;
    }

    // Mengisi satu tanggal. Akhir pekan dan hari libur dilewati, baris yang sudah ada tidak ditimpa
    private function prosesTanggal($tanggal, LeaveAttendanceService $service): void
    {
        $teks = $tanggal->toDateString();

        if (! $this->hariSekolah($tanggal)) {
            $this->line($teks.' dilewati (bukan hari sekolah).');

            return;
        }

        $libur = Holiday::whereDate('date', $teks)->first();

        if ($libur) {
            $this->line($teks.' dilewati (hari libur: '.$libur->description.').');

            return;
        }

        $alpha = 0;
        $izin = 0;
        $sakit = 0;

        $siswaAktif = Student::where('status', 'aktif')->orderBy('id')->get();

        foreach ($siswaAktif as $siswa) {
            // Siswa yang belum ada pada tanggal itu tidak boleh jadi alpha
            if ($siswa->created_at && $siswa->created_at->toDateString() > $teks) {
                continue;
            }

            $sudahAda = Attendance::where('student_id', $siswa->id)
                ->where('date', $teks)
                ->exists();

            if ($sudahAda) {
                continue;
            }

            $cuti = LeaveRequest::where('student_id', $siswa->id)
                ->where('status', 'approved')
                ->whereDate('date_from', '<=', $teks)
                ->whereDate('date_to', '>=', $teks)
                ->first();

            $status = 'alpha';
            $catatan = null;

            if ($cuti && ($cuti->type == 'izin' || $cuti->type == 'sakit')) {
                $status = $cuti->type;
                $catatan = $service->catatanAbsensi($cuti);
            }

            Attendance::create([
                'student_id' => $siswa->id,
                'date' => $teks,
                'status' => $status,
                'method' => 'system',
                'recorded_by' => null,
                'note' => $catatan,
            ]);

            if ($status == 'izin') {
                $izin++;
            } elseif ($status == 'sakit') {
                $sakit++;
            } else {
                $alpha++;
            }
        }

        $this->info($teks.': alpha '.$alpha.', izin '.$izin.', sakit '.$sakit.'.');

        $tersimpan = Setting::get('last_processed_date');

        if ($tersimpan === null || $tersimpan === '' || $teks > $tersimpan) {
            Setting::set('last_processed_date', $teks);
            $this->line('last_processed_date diperbarui menjadi '.$teks.'.');
        }
    }

    // Format hari_sekolah contoh 1-5 (0 = Minggu, 1 = Senin, ..., 6 = Sabtu)
    private function hariSekolah($tanggal)
    {
        $rentang = explode('-', (string) Setting::get('hari_sekolah', '1-5'));
        $mulai = (int) $rentang[0];
        $selesai = isset($rentang[1]) ? (int) $rentang[1] : $mulai;
        $hari = (int) $tanggal->dayOfWeek;

        return $hari >= $mulai && $hari <= $selesai;
    }

    // Menolak tanggal yang tidak tepat YYYY-MM-DD, termasuk 2026-02-31
    private function bacaTanggal($opsi)
    {
        $opsi = trim((string) $opsi);
        $tanggal = Carbon::createFromFormat('Y-m-d', $opsi);

        if (! $tanggal || $tanggal->format('Y-m-d') !== $opsi) {
            return null;
        }

        return $tanggal->startOfDay();
    }
}
