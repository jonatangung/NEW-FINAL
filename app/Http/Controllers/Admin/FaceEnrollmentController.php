<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Student;
use Illuminate\Http\Request;

class FaceEnrollmentController extends Controller
{
    // Menampilkan siswa satu kelas beserta status data wajahnya
    public function index(Request $request)
    {
        $request->validate([
            'class_id' => 'nullable|integer|exists:classes,id',
        ]);

        $daftarKelas = Kelas::orderBy('name')->get();
        $kelas = null;
        $siswa = collect();

        if ($request->class_id) {
            $kelas = Kelas::find($request->class_id);
            $siswa = Student::where('class_id', $kelas->id)->orderBy('name')->get();
        }

        return view('admin.face-enrollment.index', compact('daftarKelas', 'kelas', 'siswa'));
    }

    // Halaman pendaftaran wajah untuk satu siswa
    public function edit(Student $student)
    {
        $jumlahSampel = is_array($student->face_descriptors) ? count($student->face_descriptors) : 0;

        return view('admin.face-enrollment.enroll', compact('student', 'jumlahSampel'));
    }

    // Menyimpan descriptor wajah dari browser, data lama ditimpa saat daftar ulang
    public function update(Request $request, Student $student)
    {
        $request->validate([
            'sampel' => 'required|array|min:3|max:5',
            'sampel.*' => 'array|size:128',
            'sampel.*.*' => 'numeric',
        ]);

        $student->face_descriptors = $request->sampel;
        $student->face_enrolled_at = now();
        $student->save();

        return response()->json([
            'sukses' => true,
            'pesan' => 'Data wajah '.$student->name.' tersimpan ('.count($request->sampel).' sampel).',
            'kembali' => route('admin.face-enrollment.index', ['class_id' => $student->class_id]),
        ]);
    }

    // Mengosongkan descriptor dan tanggal pendaftaran wajah siswa
    public function destroy(Student $student)
    {
        $student->face_descriptors = null;
        $student->face_enrolled_at = null;
        $student->save();

        return redirect()->route('admin.face-enrollment.index', ['class_id' => $student->class_id])
            ->with('success', 'Data wajah '.$student->name.' telah dihapus.');
    }
}
