<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    // Riwayat absensi milik siswa sendiri per bulan (read-only)
    public function index(Request $request)
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            abort(403, 'Akun Anda belum terhubung ke data siswa.');
        }

        $bulan = $request->input('bulan', date('Y-m'));
        $parts = explode('-', $bulan);
        $tahun = isset($parts[0]) ? (int) $parts[0] : (int) date('Y');
        $bln = isset($parts[1]) ? (int) $parts[1] : (int) date('m');

        $awal = sprintf('%04d-%02d-01', $tahun, $bln);
        $akhir = date('Y-m-t', strtotime($awal));

        $data = Attendance::where('student_id', $student->id)
            ->whereBetween('date', [$awal, $akhir])
            ->orderBy('date', 'desc')
            ->get();

        return view('siswa.attendances.index', compact('student', 'bulan', 'data'));
    }
}
