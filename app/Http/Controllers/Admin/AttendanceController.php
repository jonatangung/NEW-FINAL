<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\Student;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    // Halaman absensi harian untuk admin/kepsek
    public function index(Request $request)
    {
        $user = $request->user();
        $tanggal = $request->input('tanggal', date('Y-m-d'));
        $classId = $request->input('class_id');
        $statusFilter = $request->input('status', 'semua');
        $cari = $request->input('cari');

        // Petugas tidak boleh akses
        if ($user->hasRole('petugas')) {
            abort(403);
        }

        $daftarKelas = Kelas::orderBy('name')->get();

        // Ambil siswa aktif sesuai filter
        $query = Student::with('kelas')->where('status', 'aktif');
        if ($classId) {
            $query->where('class_id', $classId);
        }
        if ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('name', 'like', '%'.$cari.'%')
                    ->orWhere('nis', 'like', '%'.$cari.'%');
            });
        }
        $siswa = $query->orderBy('name')->get();

        // Absensi pada tanggal terpilih, di-key per student_id
        $absen = Attendance::whereDate('date', $tanggal)->get()->keyBy('student_id');

        // Gabungkan: siswa + status absensi atau "belum_scan"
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

        // Hitung ringkasan
        $ringkasan = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'belum_scan' => 0];
        foreach ($siswa as $s) {
            $a = $absen->get($s->id);
            $st = $a ? $a->status : 'belum_scan';
            if (isset($ringkasan[$st])) {
                $ringkasan[$st]++;
            }
        }

        // Cek apakah tanggal ini hari sekolah dan bukan libur
        $bukanHariSekolah = false;
        $service = new ReportService;
        $tgl = Carbon::parse($tanggal);
        $libur = Holiday::whereDate('date', $tanggal)->first();
        if (! $service->isSchoolDay($tgl) || $libur) {
            $bukanHariSekolah = true;
        }

        $bisaKoreksi = $user->hasRole('admin');

        return view('admin.attendances.index', compact(
            'tanggal', 'classId', 'statusFilter', 'cari',
            'daftarKelas', 'baris', 'ringkasan', 'bukanHariSekolah', 'bisaKoreksi'
        ));
    }

    // Simpan koreksi absensi manual (admin semua kelas)
    public function koreksi(Request $request)
    {
        $user = $request->user();
        if (! $user->hasRole('admin')) {
            abort(403);
        }

        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'tanggal' => 'required|date',
            'status_baru' => 'required|in:hadir,terlambat,izin,sakit,alpha',
            'alasan' => 'required|string|min:5',
        ]);

        $tanggal = $request->input('tanggal');

        // Tolak tanggal masa depan
        if ($tanggal > date('Y-m-d')) {
            return back()->with('error', 'Tanggal masa depan tidak boleh dikoreksi.');
        }

        $siswa = Student::find($request->input('student_id'));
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
