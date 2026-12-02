@extends('layouts.app')

@section('title', 'Scan Station')

@push('styles')
<style>
  .kotak-kamera {
    position: relative;
    aspect-ratio: 16 / 9;
    min-height: 240px;
    background: #000;
    border-radius: 8px;
    overflow: hidden;
  }

  .kotak-kamera video {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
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
  <h1>Scan Station</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('scan.station') }}">Home</a></li>
      <li class="breadcrumb-item active">Absensi NIS + Wajah</li>
    </ol>
  </nav>
</div>

<section class="section dashboard scan-station">
  <div class="row">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Input NIS Siswa</h5>

          <form id="scanForm">
            <label for="nis" class="form-label">NIS siswa</label>
            <div class="input-group input-group-lg mb-3">
              <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
              <input type="text" class="form-control" id="nis" name="nis" autocomplete="off"
                placeholder="Scan atau ketik NIS siswa lalu tekan Enter" autofocus>
              <button class="btn btn-primary" type="submit" id="tombolScan">
                <i class="bi bi-check2 me-1"></i> Cek NIS
              </button>
            </div>
          </form>

          <div id="hasilScan" class="alert alert-secondary d-none"></div>

          <div id="aksiManual" class="mb-3 d-none">
            <button type="button" class="btn btn-warning" id="tombolBukaManual">
              <i class="bi bi-person-check me-1"></i> Verifikasi Manual
            </button>
            <span class="small text-muted ms-2">Petugas dapat mencatat manual dengan alasan jika diperlukan.</span>
          </div>

          <div id="panelManual" class="border rounded p-3 mb-3 d-none">
            <label for="alasanManual" class="form-label">Alasan verifikasi manual (minimal 5 karakter)</label>
            <textarea class="form-control mb-2" id="alasanManual" rows="2" maxlength="255"
              placeholder="Contoh: wajah siswa terluka / kamera rusak / kacamata tebal"></textarea>
            <button type="button" class="btn btn-success" id="tombolManual">
              <i class="bi bi-check2-circle me-1"></i> Simpan Absensi Manual
            </button>
            <div class="small text-muted mt-2">Dicatat atas nama {{ auth()->user()->name }} sebagai metode manual.</div>
          </div>

          <div class="alert alert-info py-2 mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Jam masuk {{ $jamMasuk }} · batas terlambat {{ $batasTerlambat }} · batas scan {{ $batasScan }}.
            Alur: input NIS → verifikasi wajah → absensi tersimpan. Scanner USB bekerja seperti keyboard.
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Kamera Verifikasi Wajah</h5>

          <div class="kotak-kamera mb-2">
            <video id="video" autoplay muted playsinline></video>
            <canvas id="overlay"></canvas>
          </div>

          <button type="button" class="btn btn-outline-primary btn-sm mb-2" id="tombolKamera">
            <i class="bi bi-camera-video me-1"></i> Aktifkan / Coba Lagi Kamera
          </button>
          <div class="d-flex justify-content-between align-items-center">
            <div class="small text-muted" id="statusKamera" role="status" aria-live="polite">
              Menyiapkan model wajah dan kamera…
            </div>
            <span id="counterPercobaan" class="badge bg-primary d-none">Percobaan: 1/5</span>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Scan Terakhir</h5>

          <div id="scanKosong" class="text-center text-muted py-4 {{ $scanTerakhir ? 'd-none' : '' }}">
            <i class="bi bi-inbox display-6"></i>
            <p class="mb-0 mt-2">Belum ada scan hari ini.</p>
          </div>

          <div id="scanIsi" class="d-flex align-items-center gap-3 {{ $scanTerakhir ? '' : 'd-none' }}">
            <div class="rounded-circle bg-success-subtle d-flex align-items-center justify-content-center"
              style="width: 56px; height: 56px">
              <i class="bi bi-person-check-fill fs-3 text-success"></i>
            </div>
            <div>
              <h6 class="mb-0" id="namaTerakhir">{{ $scanTerakhir->student->name ?? '—' }}</h6>
              <div class="text-muted small" id="detailTerakhir">
                {{ $scanTerakhir->student->kelas->name ?? '—' }}
                @if ($scanTerakhir) · NIS {{ $scanTerakhir->student->nis ?? '—' }} @endif
              </div>
              <div class="mt-1">
                <span class="badge bg-success" id="statusTerakhir">{{ ucfirst($scanTerakhir->status ?? '') }}</span>
                <span class="small text-muted ms-1" id="jamTerakhir">{{ $scanTerakhir && $scanTerakhir->check_in_at ? $scanTerakhir->check_in_at->format('H:i:s') : '' }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-6">
          <div class="card info-card customers-card">
            <div class="card-body">
              <h5 class="card-title">Sudah Scan</h5>
              <div class="d-flex align-items-center">
                <div class="card-icon d-flex align-items-center justify-content-center">
                  <i class="bi bi-check2-circle"></i>
                </div>
                <div class="ps-3">
                  <h6 id="sudahScan">{{ $sudahScan }}</h6>
                  <span class="small text-muted">dari {{ $jumlahSiswa }} siswa aktif</span>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="card info-card revenue-card">
            <div class="card-body">
              <h5 class="card-title">Belum Scan</h5>
              <div class="d-flex align-items-center">
                <div class="card-icon d-flex align-items-center justify-content-center">
                  <i class="bi bi-hourglass-split"></i>
                </div>
                <div class="ps-3">
                  <h6 id="belumScan">{{ $belumScan }}</h6>
                  <span class="small text-muted">siswa belum tercatat</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card mt-3">
        <div class="card-body">
          <h5 class="card-title">10 Scan Terakhir</h5>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Siswa</th>
                  <th>Hasil</th>
                </tr>
              </thead>
              <tbody id="daftarLog">
                @forelse ($logTerakhir as $log)
                  <tr>
                    <td class="text-nowrap">{{ $log->created_at ? $log->created_at->format('H:i:s') : '-' }}</td>
                    <td>{{ $log->student->name ?? '—' }}</td>
                    <td>
                      <span class="badge bg-{{ $log->result == 'success' ? 'success' : 'danger' }}">{{ $log->resultLabel() }}</span>
                    </td>
                  </tr>
                @empty
                  <tr id="logKosong">
                    <td colspan="3" class="text-center text-muted">Belum ada aktivitas scan.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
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
    var input = document.getElementById('nis');
    var form = document.getElementById('scanForm');
    var hasil = document.getElementById('hasilScan');
    var tombolScan = document.getElementById('tombolScan');
    var video = document.getElementById('video');
    var overlay = document.getElementById('overlay');
    var statusKamera = document.getElementById('statusKamera');
    var tombolKamera = document.getElementById('tombolKamera');
    var aksiManual = document.getElementById('aksiManual');
    var panelManual = document.getElementById('panelManual');
    var alasanManual = document.getElementById('alasanManual');
    var counterPercobaan = document.getElementById('counterPercobaan');

    var token = document.querySelector('meta[name="csrf-token"]').content;
    var urlScan = '{{ route('scan.proses') }}';
    var urlWajah = '{{ route('scan.wajah') }}';
    var urlManual = '{{ route('scan.manual') }}';
    var urlPanel = '{{ route('scan.panel') }}';
    var urlModel = '{{ asset('face-api/model') }}';

    // Tahap alur: nis -> wajah -> manual, lalu kembali ke nis
    var tahap = 'nis';
    var siap = false;
    var kameraSiap = false;
    var prosesNyalakanKamera = null;
    var pesanErrorKamera = '';
    var pesanErrorModel = '';
    var sibuk = false;
    var batasWaktu = 0;
    var timerDeteksi = null;
    var urutanFrame = [];
    var kotakSebelumnya = null;
    var waktuMulaiFrame = 0;
    var jumlahFrameVerifikasi = 5;
    var intervalFrame = 250;
    var percobaan = 1;
    var maxPercobaan = 5;

    // Detektor yang sama dengan halaman pendaftaran wajah
    var opsiDetektor = { minConfidence: 0.5 };

    // Kolom NIS selalu fokus supaya scanner USB langsung terbaca
    function fokus() {
      if (tahap == 'nis' && !sibuk) {
        input.focus();
      }
    }

    // Mengatur tombol sesuai tahap dan kesiapan kamera
    function aturTombol() {
      tombolScan.disabled = tahap != 'nis' || sibuk;
      input.disabled = tahap == 'wajah' || tahap == 'hasil' || sibuk;
    }

    // Pesan informasi hangat selama proses berjalan
    function info(teks) {
      hasil.className = 'alert alert-info';
      hasil.textContent = teks;
    }

    // Menampilkan hasil scan: hijau jika berhasil, merah jika gagal
    function tampilkan(sukses, pesan, data) {
      hasil.className = 'alert ' + (sukses ? 'alert-success' : 'alert-danger');
      hasil.textContent = '';

      var ikon = document.createElement('i');
      ikon.className = 'bi ' + (sukses ? 'bi-check2-circle' : 'bi-x-octagon');
      hasil.appendChild(ikon);
      hasil.appendChild(document.createTextNode(' ' + pesan));

      if (sukses && data) {
        var detail = document.createElement('div');
        detail.className = 'mt-2 fw-semibold';
        detail.textContent = data.nama + ' · Kelas ' + data.kelas + ' · ' + data.status.toUpperCase() + ' · ' + data.jam;
        hasil.appendChild(detail);
      }
    }

    function updateCounter() {
      if (tahap == 'wajah') {
        counterPercobaan.textContent = 'Percobaan: ' + percobaan + '/' + maxPercobaan;
        counterPercobaan.classList.remove('d-none');
      } else {
        counterPercobaan.classList.add('d-none');
      }
    }

    // Memperbarui kartu scan terakhir tanpa reload
    function perbaruiTerakhir(data) {
      document.getElementById('scanKosong').classList.add('d-none');
      document.getElementById('scanIsi').classList.remove('d-none');
      document.getElementById('namaTerakhir').textContent = data.nama;
      document.getElementById('detailTerakhir').textContent = data.kelas;
      document.getElementById('jamTerakhir').textContent = data.jam;

      var lencana = document.getElementById('statusTerakhir');
      lencana.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
      lencana.className = 'badge bg-' + (data.status == 'hadir' ? 'success' : 'warning');
    }

    // Memperbarui angka panel, scan terakhir, dan tabel 10 scan terakhir
    function perbaruiPanel(panel) {
      if (!panel) {
        return;
      }

      document.getElementById('sudahScan').textContent = panel.sudah;
      document.getElementById('belumScan').textContent = panel.belum;

      if (panel.terakhir) {
        perbaruiTerakhir(panel.terakhir);
      } else {
        document.getElementById('scanKosong').classList.remove('d-none');
        document.getElementById('scanIsi').classList.add('d-none');
      }

      var tbody = document.getElementById('daftarLog');
      tbody.textContent = '';

      if (panel.logs.length == 0) {
        var kosong = document.createElement('tr');
        var td = document.createElement('td');
        td.colSpan = 3;
        td.className = 'text-center text-muted';
        td.textContent = 'Belum ada aktivitas scan.';
        kosong.appendChild(td);
        tbody.appendChild(kosong);
        return;
      }

      panel.logs.forEach(function (log) {
        var baris = document.createElement('tr');

        var waktu = document.createElement('td');
        waktu.className = 'text-nowrap';
        waktu.textContent = log.waktu;

        var nama = document.createElement('td');
        nama.textContent = log.nama;

        var hasilTd = document.createElement('td');
        var lencana = document.createElement('span');
        lencana.className = 'badge bg-' + (log.sukses ? 'success' : 'danger');
        lencana.textContent = log.hasil;
        hasilTd.appendChild(lencana);

        baris.appendChild(waktu);
        baris.appendChild(nama);
        baris.appendChild(hasilTd);
        tbody.appendChild(baris);
      });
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

    // Menyembunyikan tombol dan form verifikasi manual
    function sembunyikanManual() {
      aksiManual.classList.add('d-none');
      panelManual.classList.add('d-none');
      alasanManual.value = '';
    }

    // Menawarkan tombol verifikasi manual setelah gagal wajah atau wajah belum terdaftar
    function tawarkanManual() {
      clearTimeout(timerDeteksi);
      sibuk = false;
      tahap = 'manual';
      input.value = '';
      aksiManual.classList.remove('d-none');
      aturTombol();
      statusKamera.textContent = 'Menunggu verifikasi manual petugas.';
    }

    function aturStatusKamera() {
      var pesanError = [];
      if (pesanErrorModel) {
        pesanError.push('Model wajah gagal dimuat: ' + pesanErrorModel);
      }
      if (pesanErrorKamera) {
        pesanError.push(pesanErrorKamera);
      }
      if (pesanError.length > 0) {
        statusKamera.textContent = pesanError.join(' ');
        return;
      }

      if (kameraSiap && siap) {
        statusKamera.textContent = 'Kamera dan model siap. Input NIS siswa untuk memulai verifikasi wajah.';
      } else if (kameraSiap) {
        statusKamera.textContent = 'Kamera aktif. Model wajah sedang dimuat…';
      } else if (prosesNyalakanKamera) {
        statusKamera.textContent = 'Meminta izin kamera…';
      } else if (siap) {
        statusKamera.textContent = 'Model siap. Aktifkan kamera untuk memulai scan wajah.';
      } else {
        statusKamera.textContent = 'Memuat model wajah dan mengaktifkan kamera…';
      }
    }

    function aturTombolKamera() {
      tombolKamera.classList.toggle('d-none', kameraSiap);
      tombolKamera.disabled = prosesNyalakanKamera !== null;
    }

    function pesanKesalahanKamera(error) {
      if (!window.isSecureContext) {
        return 'Kamera memerlukan HTTPS atau localhost (127.0.0.1).';
      }

      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        return 'Browser ini tidak mendukung kamera. Gunakan Chrome atau Edge versi terbaru.';
      }

      if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
        return 'Izin kamera ditolak. Izinkan akses kamera untuk situs ini lalu tekan Coba Lagi.';
      }
      if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
        return 'Kamera tidak ditemukan. Periksa sambungan kamera lalu tekan Coba Lagi.';
      }
      if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
        return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu tekan Coba Lagi.';
      }

      return error.message || 'Kamera tidak dapat diakses.';
    }

    function tungguVideoSiap() {
      if (video.readyState >= 2 && video.videoWidth > 0 && video.videoHeight > 0) {
        return Promise.resolve();
      }

      return new Promise(function (resolve, reject) {
        var timer = setTimeout(function () {
          selesaiMenunggu(new Error('Kamera belum mengirimkan gambar video.'));
        }, 10000);

        function selesaiMenunggu(error) {
          clearTimeout(timer);
          video.removeEventListener('loadeddata', saatVideoSiap);
          video.removeEventListener('error', saatVideoGagal);
          if (error) {
            reject(error);
          } else {
            resolve();
          }
        }

        function saatVideoSiap() {
          selesaiMenunggu();
        }

        function saatVideoGagal() {
          selesaiMenunggu(new Error('Gagal menerima gambar dari kamera.'));
        }

        video.addEventListener('loadeddata', saatVideoSiap, { once: true });
        video.addEventListener('error', saatVideoGagal, { once: true });
      });
    }

    // Mengembalikan form ke input NIS, kamera tetap menyala
    function selesai() {
      clearTimeout(timerDeteksi);
      gambarKotak(null);
      sibuk = false;
      tahap = 'nis';
      input.value = '';
      urutanFrame = [];
      kotakSebelumnya = null;
      percobaan = 1;
      updateCounter();
      aturStatusKamera();
      aturTombol();
      fokus();
    }

    // Memuat tiga model wajah dari folder lokal public/face-api/model
    async function muatModel() {
      await faceapi.nets.ssdMobilenetv1.loadFromUri(urlModel);
      await faceapi.nets.faceLandmark68Net.loadFromUri(urlModel);
      await faceapi.nets.faceRecognitionNet.loadFromUri(urlModel);
    }

    // Kamera dinyalakan saat halaman dibuka dan tetap aktif antar-scan.
    async function nyalakanKamera() {
      if (kameraSiap && video.srcObject) {
        return;
      }

      if (prosesNyalakanKamera) {
        return prosesNyalakanKamera;
      }

      prosesNyalakanKamera = Promise.resolve().then(async function () {
        var stream = null;
        try {
          pesanErrorKamera = '';
          statusKamera.textContent = 'Meminta izin kamera…';
          aturTombolKamera();

          if (!window.isSecureContext) {
            throw new Error('Kamera memerlukan HTTPS atau localhost (127.0.0.1).');
          }
          if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Browser ini tidak mendukung kamera. Gunakan Chrome atau Edge versi terbaru.');
          }

          stream = await navigator.mediaDevices.getUserMedia({
            video: {
              width: { ideal: 640 },
              height: { ideal: 360 },
              facingMode: { ideal: 'user' }
            },
            audio: false
          });

          video.srcObject = stream;
          await video.play();
          await tungguVideoSiap();

          if (video.videoWidth === 0 || video.videoHeight === 0) {
            throw new Error('Kamera belum menghasilkan gambar. Periksa izin dan sambungan kamera.');
          }

          overlay.width = video.videoWidth;
          overlay.height = video.videoHeight;
          kameraSiap = true;
          pesanErrorKamera = '';

          var videoTrack = stream.getVideoTracks()[0];
          if (videoTrack) {
            videoTrack.addEventListener('ended', function () {
              if (video.srcObject !== stream) {
                return;
              }

              kameraSiap = false;
              video.srcObject = null;
              pesanErrorKamera = 'Koneksi kamera terputus. Tekan Coba Lagi untuk menyambungkan kembali.';
              aturTombolKamera();
              aturStatusKamera();
            }, { once: true });
          }

          aturStatusKamera();
        } catch (error) {
          if (stream) {
            stream.getTracks().forEach(function (track) { track.stop(); });
          }
          if (video.srcObject === stream) {
            video.srcObject = null;
          }

          kameraSiap = false;
          pesanErrorKamera = pesanKesalahanKamera(error);
          aturStatusKamera();
          throw new Error(pesanErrorKamera);
        }
      }).finally(function () {
        prosesNyalakanKamera = null;
        aturTombolKamera();
      });

      return prosesNyalakanKamera;
    }

    function bunyikanNotifikasi() {
      try {
        var AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
          return;
        }

        var audio = new AudioContextClass();
        var oscillator = audio.createOscillator();
        var gain = audio.createGain();
        oscillator.frequency.value = 880;
        gain.gain.value = 0.08;
        oscillator.connect(gain);
        gain.connect(audio.destination);
        oscillator.start();
        oscillator.stop(audio.currentTime + 0.15);
        oscillator.onended = function () { audio.close(); };
      } catch (e) {
        statusKamera.textContent = 'Absensi tersimpan. Notifikasi suara tidak tersedia.';
      }
    }

    // Langkah 2: ambil beberapa frame yang lolos pemeriksaan kualitas dan konsistensi.
    async function mulaiWajah(data) {
      tahap = 'wajah';
      sibuk = false;
      aturTombol();
      urutanFrame = [];
      kotakSebelumnya = null;
      percobaan = 1;
      updateCounter();
      info('Siswa: ' + data.nama + ' · NIS ' + data.nis + ' · Kelas ' + data.kelas + '. Hadapkan satu wajah ke kamera.');
      statusKamera.textContent = 'Menyalakan kamera untuk verifikasi...';

      try {
        if (!kameraSiap) {
          await nyalakanKamera();
        }
      } catch (e) {
        tampilkan(false, 'Kamera tidak dapat diakses: ' + e.message);
        selesai();
        return;
      }

      batasWaktu = Date.now() + 10000;
      waktuMulaiFrame = Date.now();
      deteksiWajah();
    }

    // Mengambil lima frame dalam sekitar satu detik sebelum meminta pencocokan server.
    async function deteksiWajah() {
      if (tahap != 'wajah' || sibuk) {
        return;
      }

      try {
        var deteksi = await faceapi.detectAllFaces(video, new faceapi.SsdMobilenetv1Options(opsiDetektor))
          .withFaceLandmarks()
          .withFaceDescriptors();

        if (tahap != 'wajah' || sibuk) {
          return;
        }

        var kualitas = window.AttendanceFaceQuality.inspect(video, deteksi);
        gambarKotak(kualitas.valid ? kualitas.detection : (deteksi.length === 1 ? deteksi[0] : null));

        if (!kualitas.valid) {
          urutanFrame = [];
          kotakSebelumnya = null;
          statusKamera.textContent = kualitas.message;
        } else if (!window.AttendanceFaceQuality.isStable(
          kotakSebelumnya,
          kualitas.box,
          video.videoWidth,
          video.videoHeight
        )) {
          urutanFrame = [];
          kotakSebelumnya = kualitas.box;
          statusKamera.textContent = 'Tahan posisi wajah agar stabil.';
        } else {
          kotakSebelumnya = kualitas.box;
          urutanFrame.push(Array.from(kualitas.detection.descriptor));
          if (urutanFrame.length > jumlahFrameVerifikasi) {
            urutanFrame.shift();
          }

          if (
            urutanFrame.length >= jumlahFrameVerifikasi
            && Date.now() - waktuMulaiFrame >= 1000
          ) {
            sibuk = true;
            aturTombol();
            statusKamera.textContent = 'Mencocokkan beberapa frame dengan data siswa...';
            kirimWajah(urutanFrame.slice());
            return;
          }

          statusKamera.textContent = 'Frame konsisten: ' + urutanFrame.length + '/' + jumlahFrameVerifikasi;
        }
      } catch (e) {
        tampilkan(false, 'Gagal mendeteksi wajah: ' + e.message);
        selesai();
        return;
      }

      if (Date.now() >= batasWaktu) {
        var pesanGagal = 'Verifikasi wajah tidak selesai dalam 10 detik. Pastikan wajah terdeteksi stabil lalu scan ulang.';
        tampilkan(false, pesanGagal);
        statusKamera.textContent = pesanGagal;
        selesai();
        return;
      }

      timerDeteksi = setTimeout(deteksiWajah, intervalFrame);
    }

    // Mengirim rangkaian descriptor; server mencocokkan setiap frame dengan sampel siswa.
    async function kirimWajah(descriptors) {
      sibuk = true;
      aturTombol();

      try {
        var res = await fetch(urlWajah, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': token,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ descriptors: descriptors })
        });

        var data = await res.json().catch(function () { return null; });

        if (!res.ok || !data) {
          var teks = 'Permintaan ditolak (kode ' + res.status + ').';

          if (data && data.message) {
            teks = data.message;
          }

          tampilkan(false, teks);

          if (data && data.panel) {
            perbaruiPanel(data.panel);
          }

          selesai();
          return;
        }

        perbaruiPanel(data.panel);

        if (data.sukses) {
          tampilkan(true, data.pesan + ' Jarak wajah ' + data.jarak + '.', data);
          perbaruiTerakhir(data);
          statusKamera.textContent = 'Berhasil: ' + data.nama;
          bunyikanNotifikasi();
          tahap = 'hasil';
          sibuk = true;
          aturTombol();
          timerDeteksi = setTimeout(selesai, 2500);
          return;
        }

        tampilkan(false, data.pesan);
        if (data.locked) {
          statusKamera.textContent = 'Sesi NIS dikunci sementara setelah batas percobaan gagal.';
          selesai();
          return;
        }

        statusKamera.textContent = 'Wajah tidak cocok. Sisa percobaan: ' + (data.percobaan_tersisa || 0) + '.';
        percobaan = maxPercobaan - (data.percobaan_tersisa || 0);
        updateCounter();
        urutanFrame = [];
        kotakSebelumnya = null;
        sibuk = false;
        aturTombol();
        batasWaktu = Date.now() + 10000;
        timerDeteksi = setTimeout(deteksiWajah, intervalFrame);
      } catch (e) {
        tampilkan(false, 'Gagal terhubung ke server. Periksa koneksi lalu coba lagi.');
        selesai();
      }
    }

    // Mengirim alasan verifikasi manual ke server
    async function kirimManual() {
      var alasan = alasanManual.value.trim();

      if (alasan.length < 5) {
        tampilkan(false, 'Alasan wajib diisi minimal 5 karakter.');
        alasanManual.focus();
        return;
      }

      sibuk = true;
      aturTombol();

      try {
        var res = await fetch(urlManual, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': token,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ alasan: alasan })
        });

        var data = await res.json().catch(function () { return null; });

        if (!res.ok || !data) {
          var teks = 'Permintaan ditolak (kode ' + res.status + ').';

          if (data && data.message) {
            teks = data.message;
          }

          tampilkan(false, teks);
        } else {
          perbaruiPanel(data.panel);

          if (data.sukses) {
            tampilkan(true, data.pesan, data);
            perbaruiTerakhir(data);
            statusKamera.textContent = 'Manual: ' + data.nama;
          } else {
            tampilkan(false, data.pesan);
          }
        }

        sembunyikanManual();
        selesai();
      } catch (e) {
        tampilkan(false, 'Gagal terhubung ke server. Periksa koneksi lalu coba lagi.');
        sembunyikanManual();
        selesai();
      }
    }

    document.getElementById('tombolBukaManual').addEventListener('click', function () {
      aksiManual.classList.add('d-none');
      panelManual.classList.remove('d-none');
      alasanManual.focus();
    });

    tombolKamera.addEventListener('click', function () {
      nyalakanKamera().catch(function (error) {
        statusKamera.textContent = error.message;
      });
    });

    document.getElementById('tombolManual').addEventListener('click', kirimManual);

    // Langkah 1: kirim NIS, server belum menyimpan absensi
    form.addEventListener('submit', function (e) {
      e.preventDefault();

      if (sibuk || tahap == 'wajah') {
        return;
      }

      var kode = input.value.trim();

      if (kode === '') {
        fokus();
        return;
      }

      sembunyikanManual();
      sibuk = true;
      aturTombol();
      info('Memeriksa NIS…');

      fetch(urlScan, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': token,
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ nis: kode })
      })
        .then(function (res) {
          return res.json().catch(function () { return null; }).then(function (data) {
            if (!res.ok || !data) {
              var teks = 'Permintaan ditolak (kode ' + res.status + ').';

              if (data && data.errors && data.errors.nis) {
                teks = data.errors.nis[0];
              } else if (data && data.message) {
                teks = data.message;
              }

              tampilkan(false, teks);
              selesai();
              return;
            }

            perbaruiPanel(data.panel);

            if (data.ok && data.perlu_wajah) {
              if (!siap) {
                tampilkan(false, 'Kamera atau model wajah belum siap, verifikasi wajah tidak bisa dijalankan.');
                selesai();
                return;
              }

              mulaiWajah(data);
              return;
            }

            tampilkan(false, data.pesan);
            selesai();
          });
        })
        .catch(function () {
          tampilkan(false, 'Gagal terhubung ke server. Periksa koneksi lalu coba lagi.');
          selesai();
        });
    });

    function muatPanelRealtime() {
      if (document.hidden) {
        return;
      }

      fetch(urlPanel, {
        headers: {
          'Accept': 'application/json'
        }
      })
        .then(function (res) {
          return res.ok ? res.json() : null;
        })
        .then(function (data) {
          if (data) {
            perbaruiPanel(data);
          }
        })
        .catch(function () {});
    }

    fokus();
    setInterval(fokus, 1500);
    setInterval(muatPanelRealtime, 5000);
    aturTombol();

    document.addEventListener('click', function (e) {
      if (!e.target.closest('a, button, input, select, textarea')) {
        fokus();
      }
    });

    // Menutup kamera saat halaman ditinggalkan
    window.addEventListener('beforeunload', function () {
      if (video.srcObject) {
        video.srcObject.getTracks().forEach(function (track) { track.stop(); });
      }
    });

    statusKamera.textContent = 'Memuat model wajah dan mengaktifkan kamera…';
    muatModel()
      .then(function () {
        siap = true;
        pesanErrorModel = '';
        aturStatusKamera();
      })
      .catch(function (error) {
        pesanErrorModel = error.message;
        aturStatusKamera();
      });

    nyalakanKamera().catch(function (error) {
      statusKamera.textContent = error.message;
    });
  });
</script>
@endpush
