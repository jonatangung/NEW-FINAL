<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Student;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    // Halaman absensi harian untuk guru (hanya kelasnya)
    public function index(Request $request)
    {
        $user = $request->user();
        $kelas = $user->teacher ? $user->teacher->homeroomClasses()->first() : null;

        if (! $kelas) {
            abort(403, 'Anda belum menjadi wali kelas.');
        }

        $tanggal = $request->input('tanggal', date('Y-m-d'));
        $statusFilter = $request->input('status', 'semua');
        $cari = $request->input('cari');

        $query = Student::with('kelas')->where('status', 'aktif')->where('class_id', $kelas->id);
        if ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('name', 'like', '%'.$cari.'%')
                    ->orWhere('nis', 'like', '%'.$cari.'%');
            });
        }
        $siswa = $query->orderBy('name')->get();

        $absen = Attendance::whereDate('date', $tanggal)->get()->keyBy('student_id');

        $baris = [];
        foreach ($siswa as $s) {
            $a = $absen->get($s->id);
            $status = $a ? $a->status : 'belum_scan';
            if ($statusFilter != 'semua' && $statusFilter != $status) {
                continue;
            }
            $baris[] = [
                'student' => $s,
                'attendance' => $a,
                'status' => $status,
            ];
        }

        $ringkasan = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'belum_scan' => 0];
        foreach ($siswa as $s) {
            $a = $absen->get($s->id);
            $st = $a ? $a->status : 'belum_scan';
            if (isset($ringkasan[$st])) {
                $ringkasan[$st]++;
            }
        }

        $bukanHariSekolah = false;
        $service = new ReportService;
        $tgl = Carbon::parse($tanggal);
        $libur = Holiday::whereDate('date', $tanggal)->first();
        if (! $service->isSchoolDay($tgl) || $libur) {
            $bukanHariSekolah = true;
        }

        $bisaKoreksi = true;

        return view('guru.attendances.index', compact(
            'kelas', 'tanggal', 'statusFilter', 'cari',
            'baris', 'ringkasan', 'bukanHariSekolah', 'bisaKoreksi'
        ));
    }

    // Simpan koreksi absensi manual (guru hanya kelasnya)
    public function koreksi(Request $request)
    {
        $user = $request->user();
        $kelas = $user->teacher ? $user->teacher->homeroomClasses()->first() : null;
        if (! $kelas) {
            abort(403);
        }

        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'tanggal' => 'required|date',
            'status_baru' => 'required|in:hadir,terlambat,izin,sakit,alpha',
            'alasan' => 'required|string|min:5',
        ]);

        $tanggal = $request->input('tanggal');
        if ($tanggal > date('Y-m-d')) {
            return back()->with('error', 'Tanggal masa depan tidak boleh dikoreksi.');
        }

        $siswa = Student::find($request->input('student_id'));

        // Cek di server: guru hanya boleh siswa di kelasnya
        if ($siswa->class_id != $kelas->id) {
            abort(403);
        }

        $statusBaru = $request->input('status_baru');
        $alasan = $request->input('alasan');

        $absen = Attendance::where('student_id', $siswa->id)->whereDate('date', $tanggal)->first();
        $statusLama = $absen ? $absen->status : 'belum ada';
        $catatan = 'Dikoreksi dari '.$statusLama.' ke '.$statusBaru.': '.$alasan;

        if ($absen) {
            $absen->status = $statusBaru;
            $absen->method = 'manual';
            $absen->recorded_by = $user->id;
            $absen->note = $catatan;
            $absen->save();
        } else {
            Attendance::create([
                'student_id' => $siswa->id,
                'date' => $tanggal,
                'status' => $statusBaru,
                'method' => 'manual',
                'recorded_by' => $user->id,
                'note' => $catatan,
            ]);
        }

        return back()->with('success', 'Koreksi absensi berhasil disimpan.');
    }
}
