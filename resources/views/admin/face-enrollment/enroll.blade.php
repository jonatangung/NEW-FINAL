@extends('layouts.app')

@section('title', 'Daftarkan Wajah')

@push('styles')
<style>
  .kotak-kamera {
    position: relative;
    background: #000;
    border-radius: 8px;
    overflow: hidden;
    max-width: 480px;
  }

  .kotak-kamera video {
    display: block;
    width: 100%;
    height: auto;
  }

  .kotak-kamera canvas {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
  }
</style>
@endpush

@section('content')
<div class="pagetitle">
  <h1>Daftarkan Wajah</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.face-enrollment.index', ['class_id' => $student->class_id]) }}">Daftar Wajah</a></li>
      <li class="breadcrumb-item active">{{ $student->name }}</li>
    </ol>
  </nav>
</div>

<section class="section">
  <div class="row">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Kamera Pendaftaran</h5>

          <div class="kotak-kamera mb-3">
            <video id="video" autoplay muted playsinline></video>
            <canvas id="overlay"></canvas>
          </div>

          <div id="pesanWajah" class="alert alert-secondary">Menyiapkan model wajah dan kamera…</div>

          <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" id="tombolSampel" disabled>
              <i class="bi bi-camera me-1"></i> Ambil Sampel
            </button>
            <button type="button" class="btn btn-success" id="tombolSimpan" disabled>
              <i class="bi bi-check2-circle me-1"></i> Simpan
            </button>
            <a href="{{ route('admin.face-enrollment.index', ['class_id' => $student->class_id]) }}" class="btn btn-outline-secondary ms-auto">
              <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
          </div>

          <p class="text-muted small mt-3 mb-0">
            Ambil 3–5 sampel dari sudut berbeda (lurus, sedikit menoleh, sedikit menunduk).
            Tombol Simpan aktif setelah minimal 3 sampel. Kamera hanya bisa dipakai di localhost atau HTTPS.
          </p>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Data Siswa</h5>
          <table class="table table-sm mb-0">
            <tr><th class="text-muted">Nama</th><td>{{ $student->name }}</td></tr>
            <tr><th class="text-muted">NIS</th><td>{{ $student->nis }}</td></tr>
            <tr><th class="text-muted">Kelas</th><td>{{ $student->kelas?->name ?? '—' }}</td></tr>
            <tr>
              <th class="text-muted">Wajah saat ini</th>
              <td>
                @if ($jumlahSampel > 0)
                  <span class="badge bg-success">{{ $jumlahSampel }} sampel</span>
                  <div class="small text-muted mt-1">
                    Terdaftar {{ $student->face_enrolled_at?->translatedFormat('d M Y H:i') }}.
                    Menyimpan baru akan menimpa data lama.
                  </div>
                @else
                  <span class="badge bg-secondary">Belum terdaftar</span>
                @endif
              </td>
            </tr>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Sampel Diambil</h5>
          <h6 class="mb-2"><span id="jumlahSampel">0</span> / 5 sampel</h6>
          <div id="daftarSampel" class="d-flex flex-wrap gap-2">
            <span class="text-muted small" id="sampelKosong">Belum ada sampel.</span>
          </div>
          <p class="text-muted small mt-3 mb-0">
            Setiap sampel berisi 128 angka descriptor. Foto tidak dikirim dan tidak disimpan.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('face-api/face-api.js') }}"></script>
<script src="{{ asset('face-api/face-quality.js') }}"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var video = document.getElementById('video');
    var overlay = document.getElementById('overlay');
    var pesan = document.getElementById('pesanWajah');
    var tombolSampel = document.getElementById('tombolSampel');
    var tombolSimpan = document.getElementById('tombolSimpan');
    var urlModel = '{{ asset('face-api/model') }}';
    var urlSimpan = '{{ route('admin.face-enrollment.update', $student) }}';
    var token = document.querySelector('meta[name="csrf-token"]').content;

    var sampel = [];
    var siap = false;
    var sibuk = false;
    var kualitasSaatIni = false;
    var timerPantau = null;

    // Detektor yang sama dipakai di pendaftaran dan scan station
    var opsiDetektor = { minConfidence: 0.5 };

    // Menulis pesan status: hijau sukses, merah gagal, abu-abu informasi
    function tulis(teks, jenis) {
      pesan.className = 'alert alert-' + (jenis || 'secondary');
      pesan.textContent = teks;
    }

    // Mengatur tombol sesuai jumlah sampel dan kesiapan model
    function aturTombol() {
      tombolSampel.disabled = !siap || sibuk || !kualitasSaatIni || sampel.length >= 5;
      tombolSimpan.disabled = !siap || sibuk || sampel.length < 3;
      document.getElementById('jumlahSampel').textContent = sampel.length;
    }

    // Menampilkan daftar sampel yang sudah diambil
    function gambarSampel() {
      var wadah = document.getElementById('daftarSampel');
      wadah.textContent = '';

      if (sampel.length == 0) {
        var kosong = document.createElement('span');
        kosong.className = 'text-muted small';
        kosong.textContent = 'Belum ada sampel.';
        wadah.appendChild(kosong);
        return;
      }

      sampel.forEach(function (s, i) {
        var lencana = document.createElement('span');
        lencana.className = 'badge bg-primary';
        lencana.textContent = 'Sampel ' + (i + 1) + ' · ' + s.length + ' angka';
        wadah.appendChild(lencana);
      });
    }

    // Memuat tiga model wajah dari folder lokal public/face-api/model
    async function muatModel() {
      await faceapi.nets.ssdMobilenetv1.loadFromUri(urlModel);
      await faceapi.nets.faceLandmark68Net.loadFromUri(urlModel);
      await faceapi.nets.faceRecognitionNet.loadFromUri(urlModel);
    }

    // Menyalakan kamera sekali dan membiarkannya tetap hidup
    async function nyalakanKamera() {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        throw new Error('Kamera hanya bisa diakses lewat http://127.0.0.1 atau HTTPS.');
      }

      var stream = await navigator.mediaDevices.getUserMedia({
        video: { width: 480, height: 360, facingMode: 'user' },
        audio: false
      });

      video.srcObject = stream;
      await video.play();

      overlay.width = video.videoWidth;
      overlay.height = video.videoHeight;
    }

    // Menggambar kotak wajah pada lapisan canvas di atas video
    function gambarKotak(deteksi) {
      var ctx = overlay.getContext('2d');
      ctx.clearRect(0, 0, overlay.width, overlay.height);

      if (!deteksi) {
        return;
      }

      var kotak = deteksi.detection.box;
      ctx.lineWidth = 3;
      ctx.strokeStyle = '#28a745';
      ctx.strokeRect(kotak.x, kotak.y, kotak.width, kotak.height);
    }

    async function pantauWajah() {
      if (!siap || sibuk) {
        return;
      }

      try {
        var deteksi = await faceapi.detectAllFaces(video, new faceapi.SsdMobilenetv1Options(opsiDetektor))
          .withFaceLandmarks()
          .withFaceDescriptors();
        var kualitas = window.AttendanceFaceQuality.inspect(video, deteksi);

        kualitasSaatIni = kualitas.valid;
        gambarKotak(kualitas.valid ? kualitas.detection : (deteksi.length === 1 ? deteksi[0] : null));
        tulis(kualitas.message, kualitas.valid ? 'info' : 'warning');
      } catch (e) {
        kualitasSaatIni = false;
        gambarKotak(null);
        tulis('Gagal memeriksa kualitas kamera: ' + e.message, 'danger');
      } finally {
        aturTombol();
        timerPantau = setTimeout(pantauWajah, 300);
      }
    }

    // Mengambil satu descriptor wajah lalu menambahkannya ke daftar sampel
    async function ambilSampel() {
      if (sampel.length >= 5) {
        tulis('Maksimal 5 sampel. Silakan langsung Simpan.', 'warning');
        return;
      }

      sibuk = true;
      kualitasSaatIni = false;
      clearTimeout(timerPantau);
      aturTombol();
      tulis('Memeriksa wajah dan kualitas gambar…', 'secondary');

      try {
        var deteksi = await faceapi.detectAllFaces(video, new faceapi.SsdMobilenetv1Options(opsiDetektor))
          .withFaceLandmarks()
          .withFaceDescriptors();
        var kualitas = window.AttendanceFaceQuality.inspect(video, deteksi);
        gambarKotak(kualitas.valid ? kualitas.detection : (deteksi.length === 1 ? deteksi[0] : null));

        if (!kualitas.valid) {
          tulis(kualitas.message, 'danger');
          return;
        }

        var angka = Array.from(kualitas.detection.descriptor);

        if (angka.length != 128) {
          tulis('Descriptor tidak valid (' + angka.length + ' angka). Coba ambil ulang.', 'danger');
          return;
        }

        sampel.push(angka);
        gambarSampel();
        tulis('Sampel ' + sampel.length + ' diambil.' + (sampel.length < 3 ? ' Minimal 3 sampel, ambil lagi.' : ' Sudah bisa disimpan.'), 'success');
      } catch (e) {
        tulis('Gagal mengambil sampel: ' + e.message, 'danger');
      } finally {
        sibuk = false;
        aturTombol();
        timerPantau = setTimeout(pantauWajah, 300);
      }
    }

    // Mengirim semua sampel ke server untuk divalidasi dan disimpan
    async function simpan() {
      if (sampel.length < 3) {
        tulis('Minimal 3 sampel sebelum menyimpan.', 'warning');
        return;
      }

      sibuk = true;
      aturTombol();
      tulis('Menyimpan data wajah…', 'secondary');

      try {
        var res = await fetch(urlSimpan, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': token,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ sampel: sampel })
        });

        var data = await res.json().catch(function () { return null; });

        if (!res.ok || !data || !data.sukses) {
          var teks = 'Gagal menyimpan (kode ' + res.status + ').';

          if (data && data.message) {
            teks = data.message;
          }

          tulis(teks, 'danger');
          return;
        }

        tulis(data.pesan, 'success');

        // Kembali ke daftar supaya status wajah siswa terlihat diperbarui
        setTimeout(function () {
          window.location = data.kembali;
        }, 900);
      } catch (e) {
        tulis('Gagal terhubung ke server. Periksa koneksi lalu coba lagi.', 'danger');
      } finally {
        sibuk = false;
        aturTombol();
      }
    }

    tombolSampel.addEventListener('click', ambilSampel);
    tombolSimpan.addEventListener('click', simpan);

    // Menutup kamera saat halaman ditinggalkan
    window.addEventListener('beforeunload', function () {
      if (video.srcObject) {
        video.srcObject.getTracks().forEach(function (track) { track.stop(); });
      }
    });

    // Urutan persiapan: model dulu, lalu kamera, baru tombol aktif
    (async function () {
      try {
        tulis('Memuat model wajah…', 'secondary');
        await muatModel();
        tulis('Menyalakan kamera…', 'secondary');
        await nyalakanKamera();
        siap = true;
        aturTombol();
        tulis('Kamera aktif. Posisikan wajah hingga terdeteksi jelas, lalu ambil 3–5 sampel dengan sudut sedikit berbeda.', 'info');
        pantauWajah();
      } catch (e) {
        tulis('Tidak bisa menyiapkan wajah: ' + e.message, 'danger');
        aturTombol();
      }
    })();
  });
</script>
@endpush