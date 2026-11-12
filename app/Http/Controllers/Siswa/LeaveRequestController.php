<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LeaveRequestController extends Controller
{
    public function index()
    {
        $student = auth()->user()->student;

        abort_unless($student, 403, 'Akun Anda belum terhubung ke data siswa.');

        $pengajuan = LeaveRequest::where('student_id', $student->id)
            ->with('student.kelas')
            ->orderByDesc('date_from')
            ->paginate(15);

        return view('siswa.leave-requests.index', [
            'student' => $student,
            'pengajuan' => $pengajuan,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(LeaveRequest::TYPE)],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $tanggalMulai = Carbon::parse($validated['date_from'])->startOfDay();
        $tanggalSelesai = Carbon::parse($validated['date_to'])->startOfDay();

        if ($tanggalMulai && $tanggalSelesai && $tanggalSelesai->gt($tanggalMulai->copy()->addDays(13))) {
            return back()->with('error', 'Rentang tanggal maksimal 14 hari.');
        }

        if ($tanggalMulai && $tanggalMulai->lt(Carbon::now()->subDays(7))) {
            return back()->with('error', 'Tanggal mulai tidak boleh lebih dari 7 hari lalu.');
        }

        if ($tanggalMulai && $tanggalSelesai) {
            $overlap = LeaveRequest::where('student_id', $this->studentId())
                ->whereIn('status', ['pending', 'approved'])
                ->where('date_from', '<=', $tanggalSelesai->toDateString())
                ->where('date_to', '>=', $tanggalMulai->toDateString())
                ->where('id', '!=', $request->input('id'))
                ->first();

            if ($overlap) {
                return back()->with('error', 'Tanggal tumpang tindih dengan pengajuan aktif milik Anda.');
            }
        }

        $path = null;

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('izin-sakit', 'local');
        }

        LeaveRequest::create([
            'student_id' => $this->studentId(),
            'date_from' => $tanggalMulai->toDateString(),
            'date_to' => $tanggalSelesai->toDateString(),
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'attachment' => $path,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('siswa.dashboard')
            ->with('success', 'Pengajuan izin/sakit berhasil dikirim. Menunggu persetujuan wali kelas.');
    }

    public function batal($id)
    {
        $student = auth()->user()->student;

        abort_unless($student, 403, 'Akun Anda belum terhubung ke data siswa.');

        $pengajuan = LeaveRequest::where('id', $id)
            ->where('student_id', $student->id)
            ->first();

        abort_unless($pengajuan, 403);
        abort_unless($pengajuan->status == 'pending', 403, 'Hanya pengajuan pending yang bisa dibatalkan.');

        $pengajuan->delete();

        return redirect()
            ->route('siswa.leave-requests.index')
            ->with('success', 'Pengajuan izin/sakit berhasil dibatalkan.');
    }

    public function attachment($id)
    {
        $student = auth()->user()->student;

        abort_unless($student, 403, 'Akun Anda belum terhubung ke data siswa.');

        $pengajuan = LeaveRequest::where('id', $id)
            ->where('student_id', $student->id)
            ->first();

        abort_unless($pengajuan, 403);

        if (! $pengajuan->attachment) {
            abort(404);
        }

        return Storage::disk('local')->download($pengajuan->attachment);
    }

    private function studentId()
    {
        $student = auth()->user()->student;

        return $student ? $student->id : null;
    }
}
