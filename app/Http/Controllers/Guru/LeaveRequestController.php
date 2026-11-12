<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LeaveRequestController extends Controller
{
    public function index()
    {
        $guru = auth()->user()->teacher;

        if (! $guru) {
            abort(403, 'Anda belum terhubung sebagai guru.');
        }

        $kelas = $guru->homeroomClasses()->first();

        if (! $kelas) {
            abort(403, 'Anda belum menjadi wali kelas.');
        }

        $pengajuan = LeaveRequest::whereHas('student', function ($q) use ($kelas) {
            $q->where('class_id', $kelas->id);
        })
            ->with('student.kelas')
            ->where('status', 'pending')
            ->orderByDesc('date_from')
            ->get();

        return view('guru.leave-requests.index', [
            'kelas' => $kelas,
            'pengajuan' => $pengajuan,
        ]);
    }

    public function setujui(Request $request, $id)
    {
        $pengajuan = LeaveRequest::with('student.kelas')->find($id);

        if (! $pengajuan) {
            abort(404);
        }

        $guru = auth()->user()->teacher;

        if (! $guru) {
            abort(403);
        }

        $kelas = $guru->homeroomClasses()->first();

        if (! $kelas || $pengajuan->student->class_id != $kelas->id) {
            abort(403);
        }

        if ($pengajuan->status != 'pending') {
            return back()->with('error', 'Pengajuan ini sudah tidak bisa diproses.');
        }

        $pengajuan->status = 'approved';
        $pengajuan->reviewed_by = $request->user()->id;
        $pengajuan->reviewed_at = now();
        $pengajuan->save();

        $tanggal = Carbon::parse($pengajuan->date_from);
        $tengah = Carbon::parse($pengajuan->date_to);

        while ($tanggal->lte($tengah)) {
            $teks = $tanggal->toDateString();

            if ($this->hariSekolah($tanggal) && $tanggal->lte(Carbon::today())) {
                $absen = Attendance::where('student_id', $pengajuan->student_id)
                    ->whereDate('date', $teks)
                    ->first();

                if (! $absen) {
                    Attendance::create([
                        'student_id' => $pengajuan->student_id,
                        'date' => $teks,
                        'status' => $pengajuan->type,
                        'method' => 'manual',
                        'recorded_by' => $request->user()->id,
                        'note' => 'Izin/Sakit disetujui',
                    ]);
                } elseif ($absen->status == 'alpha') {
                    $absen->status = $pengajuan->type;
                    $absen->save();
                }
            }

            $tanggal->addDay();
        }

        return back()->with('success', 'Pengajuan disetujui.');
    }

    public function tolak(Request $request, $id)
    {
        $request->validate([
            'review_note' => 'required|string|min:5',
        ]);

        $pengajuan = LeaveRequest::find($id);

        if (! $pengajuan) {
            abort(404);
        }

        $guru = auth()->user()->teacher;

        if (! $guru) {
            abort(403);
        }

        $kelas = $guru->homeroomClasses()->first();

        if (! $kelas || $pengajuan->student->class_id != $kelas->id) {
            abort(403);
        }

        if ($pengajuan->status != 'pending') {
            return back()->with('error', 'Pengajuan ini sudah tidak bisa diproses.');
        }

        $pengajuan->status = 'rejected';
        $pengajuan->review_note = $request->input('review_note');
        $pengajuan->save();

        return back()->with('success', 'Pengajuan ditolak.');
    }

    public function attachment($id)
    {
        $guru = auth()->user()->teacher;

        if (! $guru) {
            abort(403);
        }

        $kelas = $guru->homeroomClasses()->first();

        if (! $kelas) {
            abort(403);
        }

        $pengajuan = LeaveRequest::with('student.kelas')->find($id);

        if (! $pengajuan) {
            abort(404);
        }

        if ($pengajuan->student->class_id != $kelas->id) {
            abort(403);
        }

        if (! $pengajuan->attachment) {
            abort(404);
        }

        return Storage::disk('local')->download($pengajuan->attachment);
    }

    private function hariSekolah($tanggal)
    {
        $rentang = explode('-', Setting::get('hari_sekolah', '1-5'));
        $mulai = (int) $rentang[0];
        $selesai = isset($rentang[1]) ? (int) $rentang[1] : 5;
        $hari = (int) $tanggal->dayOfWeek;

        if ($hari < $mulai || $hari > $selesai) {
            return false;
        }

        $libur = Holiday::whereDate('date', $tanggal->toDateString())->first();

        return ! $libur;
    }
}
