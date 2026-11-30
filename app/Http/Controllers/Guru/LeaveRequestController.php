<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\LeaveAttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function setujui(Request $request, $id, LeaveAttendanceService $service): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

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

        DB::transaction(function () use ($pengajuan, $validated, $request, $service): void {
            $pengajuan->status = 'approved';
            $pengajuan->review_note = $validated['review_note'];
            $pengajuan->reviewed_by = $request->user()->id;
            $pengajuan->reviewed_at = now();
            $pengajuan->save();

            $service->syncApprovedLeave($pengajuan, $request->user());
        });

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
}
