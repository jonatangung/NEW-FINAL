<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Student;
use Illuminate\Http\Request;
use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorSVG;

class KartuBarcodeController extends Controller
{
    // Menampilkan kartu barcode siswa sesuai kelas yang dipilih
    public function index(Request $request)
    {
        $request->validate([
            'class_id' => 'nullable|integer|exists:classes,id',
        ]);

        $daftarKelas = Kelas::orderBy('name')->get();
        $kelas = null;
        $kartu = [];

        if ($request->class_id) {
            $kelas = Kelas::find($request->class_id);

            $siswa = Student::where('class_id', $kelas->id)
                ->where('status', 'aktif')
                ->orderBy('name')
                ->get();

            $generator = new BarcodeGeneratorSVG;

            foreach ($siswa as $s) {
                // Siswa yang barcode_value-nya kosong pakai NIS
                $kode = $s->barcode_value != '' ? $s->barcode_value : $s->nis;

                // Kode barcode hanya boleh huruf, angka, dan tanda sederhana
                $kode = preg_replace('/[^A-Za-z0-9\-_.]/', '', (string) $kode);

                $kartu[] = [
                    'nama' => $s->name,
                    'nis' => $s->nis,
                    'kelas' => $kelas->name,
                    'kode' => $kode,
                    'barcode' => $kode == '' ? null : $generator->getBarcode($kode, BarcodeGenerator::TYPE_CODE_128, 2, 45),
                ];
            }
        }

        return view('admin.kartu-barcode.index', compact('daftarKelas', 'kelas', 'kartu'));
    }
}
