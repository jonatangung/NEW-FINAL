<?php

namespace App\Http\Controllers\Scan;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Holiday;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\Request;

class ScanStationController extends Controller
{
    // Menampilkan halaman stasiun scan beserta panel hari ini
    public function index()
    {
        $jumlahSiswa = Student::where('status', 'aktif')->count();
        $sudahScan = Attendance::whereDate('date', today())->count();
        $belumScan = max(0, $jumlahSiswa - $sudahScan);

        $scanTerakhir = Attendance::with('student.kelas')
            ->whereDate('date', today())
            ->latest('id')
            ->first();

        $logTerakhir = AttendanceLog::with('student')->latest('id')->limit(10)->get();

        $jamMasuk = Setting::get('jam_masuk');
        $batasTerlambat = Setting::get('batas_terlambat');
        $batasScan = Setting::get('batas_scan');

        return view('scan.station', compact(
            'jumlahSiswa',
            'sudahScan',
            'belumScan',
            'scanTerakhir',
            'logTerakhir',
            'jamMasuk',
            'batasTerlambat',
            'batasScan'
        ));
    }

    // Langkah 1: cek barcode saja, absensi belum disimpan sampai wajah cocok
    public function proses(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string|max:100',
        ]);

        $kode = trim($request->barcode);

        // Sesi verifikasi sebelumnya dibuang supaya tidak ada siswa yang tersangkut
        $request->session()->forget('scan_siswa');

        $siswa = Student::with('kelas')
            ->where('barcode_value', $kode)
            ->where('status', 'aktif')
            ->first();

        if (! $siswa) {
            return $this->gagal(null, $kode, 'not_found', 'Barcode tidak ditemukan atau siswa tidak aktif.');
        }

        if (! $this->hariSekolah(today())) {
            return $this->gagal($siswa->id, $kode, 'out_of_time', 'Hari ini bukan hari sekolah.');
        }

        $libur = Holiday::whereDate('date', today())->first();

        if ($libur) {
            return $this->gagal($siswa->id, $kode, 'out_of_time', 'Hari ini hari libur: '.$libur->description.'.');
        }

        if (Attendance::where('student_id', $siswa->id)->whereDate('date', today())->exists()) {
            return $this->gagal($siswa->id, $kode, 'duplicate', $siswa->name.' sudah absen hari ini.');
        }

        if ($this->statusDariJam() === null) {
            return $this->gagal($siswa->id, $kode, 'out_of_time', 'Sudah lewat batas jam scan ('.Setting::get('batas_scan').'), absensi ditolak.');
        }

        // Siswa yang sedang diverifikasi disimpan di session, berlaku 60 detik
        $request->session()->put('scan_siswa', [
            'id' => $siswa->id,
            'waktu' => time(),
            'percobaan' => 0,
        ]);

        $jumlahSampel = is_array($siswa->face_descriptors) ? count($siswa->face_descriptors) : 0;

        if ($jumlahSampel == 0) {
            AttendanceLog::create([
                'student_id' => $siswa->id,
                'barcode_input' => $kode,
                'result' => 'error',
                'device_info' => 'Data wajah belum terdaftar',
            ]);

            return response()->json([
                'ok' => false,
                'sukses' => false,
                'pesan' => 'Data wajah '.$siswa->name.' belum terdaftar. Daftarkan wajahnya di menu Daftar Wajah, atau pakai Verifikasi Manual.',
                'boleh_manual' => true,
                'panel' => $this->panel(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'nama' => $siswa->name,
            'kelas' => $siswa->kelas ? $siswa->kelas->name : '-',
            'perlu_wajah' => true,
            'panel' => $this->panel(),
        ]);
    }

    // Langkah 2: menghitung jarak descriptor di server lalu menyimpan absensi jika cocok
    public function wajah(Request $request)
    {
        // Angka dibatasi supaya jarak yang tersimpan tidak melebihi kolom decimal(8,4)
        $request->validate([
            'descriptor' => 'required|array|size:128',
            'descriptor.*' => 'numeric|between:-10,10',
        ]);

        $siswa = $this->siswaSession($request);

        if (! $siswa) {
            return $this->gagal(null, null, 'error', 'Sesi verifikasi tidak ada atau sudah kedaluwarsa (60 detik). Silakan scan barcode ulang.');
        }

        $sampel = is_array($siswa->face_descriptors) ? $siswa->face_descriptors : [];
        $jarak = $this->jarakTerkecil($request->descriptor, $sampel);
        $ambang = (float) Setting::get('face_threshold', '0.5');

        if ($jarak >= $ambang) {
            AttendanceLog::create([
                'student_id' => $siswa->id,
                'barcode_input' => $siswa->barcode_value,
                'result' => 'face_mismatch',
                'face_score' => round($jarak, 4),
            ]);

            $sesi = $request->session()->get('scan_siswa');
            $sesi['percobaan'] = $sesi['percobaan'] + 1;
            $request->session()->put('scan_siswa', $sesi);

            $maksimal = (int) Setting::get('max_percobaan_wajah', '3');

            return response()->json([
                'sukses' => false,
                'pesan' => 'Wajah tidak cocok dengan data '.$siswa->name.' (jarak '.number_format($jarak, 3).'). Percobaan '.$sesi['percobaan'].' dari '.$maksimal.'.',
                'percobaan' => $sesi['percobaan'],
                'boleh_manual' => $sesi['percobaan'] >= $maksimal,
                'panel' => $this->panel(),
            ]);
        }

        // Cocok: cek duplikat lagi lalu hitung status dari jam sekarang
        if (Attendance::where('student_id', $siswa->id)->whereDate('date', today())->exists()) {
            $request->session()->forget('scan_siswa');

            return $this->gagal($siswa->id, $siswa->barcode_value, 'duplicate', $siswa->name.' sudah absen hari ini.');
        }

        $status = $this->statusDariJam();

        if ($status === null) {
            $request->session()->forget('scan_siswa');

            return $this->gagal($siswa->id, $siswa->barcode_value, 'out_of_time', 'Sudah lewat batas jam scan ('.Setting::get('batas_scan').'), absensi ditolak.');
        }

        Attendance::create([
            'student_id' => $siswa->id,
            'date' => today(),
            'check_in_at' => now(),
            'status' => $status,
            'method' => 'barcode_face',
            'face_score' => round($jarak, 4),
        ]);

        AttendanceLog::create([
            'student_id' => $siswa->id,
            'barcode_input' => $siswa->barcode_value,
            'result' => 'success',
            'face_score' => round($jarak, 4),
        ]);

        $request->session()->forget('scan_siswa');

        return response()->json([
            'sukses' => true,
            'pesan' => $siswa->name.' tercatat '.$status.' (wajah cocok).',
            'nama' => $siswa->name,
            'kelas' => $siswa->kelas ? $siswa->kelas->name : '-',
            'status' => $status,
            'jam' => now()->format('H:i:s'),
            'jarak' => round($jarak, 4),
            'panel' => $this->panel(),
        ]);
    }

    // Verifikasi manual oleh petugas, izinnya dicek di server bukan hanya di tombol
    public function manual(Request $request)
    {
        $request->validate([
            'alasan' => 'required|string|min:5|max:255',
        ]);

        $siswa = $this->siswaSession($request);

        if (! $siswa) {
            return $this->gagal(null, null, 'error', 'Sesi verifikasi tidak ada atau sudah kedaluwarsa (60 detik). Silakan scan barcode ulang.');
        }

        $sesi = $request->session()->get('scan_siswa');
        $maksimal = (int) Setting::get('max_percobaan_wajah', '3');
        $jumlahSampel = is_array($siswa->face_descriptors) ? count($siswa->face_descriptors) : 0;

        if ($jumlahSampel > 0 && $sesi['percobaan'] < $maksimal) {
            return $this->gagal($siswa->id, $siswa->barcode_value, 'error', 'Verifikasi manual hanya boleh setelah '.$maksimal.' kali gagal wajah, atau jika data wajah siswa belum terdaftar.');
        }

        if (Attendance::where('student_id', $siswa->id)->whereDate('date', today())->exists()) {
            $request->session()->forget('scan_siswa');

            return $this->gagal($siswa->id, $siswa->barcode_value, 'duplicate', $siswa->name.' sudah absen hari ini.');
        }

        $status = $this->statusDariJam();

        if ($status === null) {
            $request->session()->forget('scan_siswa');

            return $this->gagal($siswa->id, $siswa->barcode_value, 'out_of_time', 'Sudah lewat batas jam scan ('.Setting::get('batas_scan').'), absensi ditolak.');
        }

        Attendance::create([
            'student_id' => $siswa->id,
            'date' => today(),
            'check_in_at' => now(),
            'status' => $status,
            'method' => 'manual',
            'note' => $request->alasan,
            'recorded_by' => $request->user()->id,
        ]);

        AttendanceLog::create([
            'student_id' => $siswa->id,
            'barcode_input' => $siswa->barcode_value,
            'result' => 'success',
            'device_info' => 'Verifikasi manual',
        ]);

        $request->session()->forget('scan_siswa');

        return response()->json([
            'sukses' => true,
            'pesan' => $siswa->name.' tercatat '.$status.' (verifikasi manual).',
            'nama' => $siswa->name,
            'kelas' => $siswa->kelas ? $siswa->kelas->name : '-',
            'status' => $status,
            'jam' => now()->format('H:i:s'),
            'panel' => $this->panel(),
        ]);
    }

    // Mencatat percobaan gagal ke attendance_logs dan membalas JSON merah
    private function gagal($studentId, $kode, $result, $pesan)
    {
        AttendanceLog::create([
            'student_id' => $studentId,
            'barcode_input' => $kode === null ? '-' : $kode,
            'result' => $result,
        ]);

        return response()->json([
            'ok' => false,
            'sukses' => false,
            'pesan' => $pesan,
            'panel' => $this->panel(),
        ]);
    }

    // Mengambil siswa yang sedang diverifikasi dari session, null jika kosong atau kedaluwarsa
    private function siswaSession(Request $request)
    {
        $sesi = $request->session()->get('scan_siswa');

        if (! $sesi) {
            return null;
        }

        if (time() - $sesi['waktu'] > 60) {
            $request->session()->forget('scan_siswa');

            return null;
        }

        return Student::with('kelas')->find($sesi['id']);
    }

    // Jarak Euclidean terkecil antara descriptor kiriman dan semua sampel milik siswa
    private function jarakTerkecil($descriptor, $sampel)
    {
        $terkecil = null;

        foreach ($sampel as $s) {
            if (! is_array($s) || count($s) != 128) {
                continue;
            }

            $jumlah = 0;

            for ($i = 0; $i < 128; $i++) {
                $selisih = (float) $descriptor[$i] - (float) $s[$i];
                $jumlah += $selisih * $selisih;
            }

            $jarak = sqrt($jumlah);

            if ($terkecil === null || $jarak < $terkecil) {
                $terkecil = $jarak;
            }
        }

        // Sampel yang rusak dianggap tidak cocok supaya absensi tidak lolos
        return $terkecil === null ? 999.0 : $terkecil;
    }

    // Status absensi dari jam sekarang: hadir, terlambat, atau null jika sudah lewat batas scan
    private function statusDariJam()
    {
        $jam = now()->format('H:i');

        if ($jam <= substr(Setting::get('batas_terlambat'), 0, 5)) {
            return 'hadir';
        }

        if ($jam <= substr(Setting::get('batas_scan'), 0, 5)) {
            return 'terlambat';
        }

        return null;
    }

    // Angka panel dan 10 log terbaru supaya halaman bisa diperbarui tanpa reload
    private function panel()
    {
        $jumlahSiswa = Student::where('status', 'aktif')->count();
        $sudahScan = Attendance::whereDate('date', today())->count();

        $logs = AttendanceLog::with('student')->latest('id')->limit(10)->get()->map(function ($log) {
            return [
                'waktu' => $log->created_at ? $log->created_at->format('H:i:s') : '-',
                'nama' => $log->student ? $log->student->name : '—',
                'hasil' => $log->resultLabel(),
                'sukses' => $log->result == 'success',
            ];
        });

        return [
            'sudah' => $sudahScan,
            'belum' => max(0, $jumlahSiswa - $sudahScan),
            'logs' => $logs,
        ];
    }

    // Cek apakah tanggal ini termasuk hari sekolah sesuai pengaturan
    private function hariSekolah($tanggal)
    {
        $rentang = explode('-', Setting::get('hari_sekolah', '1-5'));
        $mulai = (int) $rentang[0];
        $selesai = isset($rentang[1]) ? (int) $rentang[1] : 5;
        $hari = (int) $tanggal->dayOfWeek; // 0 = Minggu, 1 = Senin

        return $hari >= $mulai && $hari <= $selesai;
    }
}
