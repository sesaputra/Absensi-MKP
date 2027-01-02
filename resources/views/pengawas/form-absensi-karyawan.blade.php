@extends('layouts.mobile')

@section('title', 'Formulir Absensi ' . ucfirst($sesi))

@section('content')
@php
$isPengawas = auth()->user()?->isPengawas() ?? false;

$judulSesi = $sesi === 'pagi' ? 'Absensi Pagi' : 'Absensi Sore';

$deskripsiSesi = $sesi === 'pagi'
? 'Catat kehadiran sebelum memulai aktivitas pekerjaan.'
: 'Catat kehadiran setelah menyelesaikan aktivitas pekerjaan.';

$namaHari = [
'Sunday' => 'Minggu',
'Monday' => 'Senin',
'Tuesday' => 'Selasa',
'Wednesday' => 'Rabu',
'Thursday' => 'Kamis',
'Friday' => 'Jumat',
'Saturday' => 'Sabtu',
];

$namaBulan = [
1 => 'Januari',
2 => 'Februari',
3 => 'Maret',
4 => 'April',
5 => 'Mei',
6 => 'Juni',
7 => 'Juli',
8 => 'Agustus',
9 => 'September',
10 => 'Oktober',
11 => 'November',
12 => 'Desember',
];

$sekarang = now('Asia/Makassar');

$tanggalFormat = ($namaHari[$sekarang->format('l')] ?? '')
. ', '
. $sekarang->format('d')
. ' '
. ($namaBulan[(int) $sekarang->format('n')] ?? '')
. ' '
. $sekarang->format('Y');
@endphp

<div class="min-h-screen bg-slate-50 pb-10">
    <div class="mx-auto max-w-md px-4 py-5 md:max-w-3xl md:px-6">

        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ route('pengawas.absensi-karyawan') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-[#0c2340]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Absensi
            </a>

            <div class="mt-5">
                <p class="text-sm font-medium text-slate-500">
                    {{ $tanggalFormat }}
                </p>

                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                    {{ $judulSesi }}
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    {{ $deskripsiSesi }}
                </p>
            </div>
        </div>

        {{-- Jadwal Kalender Kerja --}}
        <section class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0c2340]/[0.07] text-[#0c2340]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <rect x="3" y="5" width="18" height="16" rx="2"
                                stroke-width="1.8" />
                            <path stroke-width="1.8" stroke-linecap="round"
                                d="M16 3v4M8 3v4M3 10h18" />
                        </svg>
                    </div>

                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Jadwal Kerja MKP
                        </h2>
                        <p class="text-xs text-slate-500">
                            Jadwal {{ ucfirst($sesi) }}
                        </p>
                    </div>
                </div>

                @if (!$jadwalHariIni)
                <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">
                    Belum Tersedia
                </span>
                @elseif ($jadwalHariIni->jenis_hari === 'libur')
                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-semibold text-blue-700">
                    Hari Libur
                </span>
                @else
                <span class="rounded-full border border-green-200 bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700">
                    Hari Kerja
                </span>
                @endif
            </div>

            <div class="mt-3 border-t border-slate-100 pt-3">
                @if (!$jadwalHariIni)
                <p class="text-xs leading-relaxed text-slate-500">
                    Kalender Kerja bulan ini belum dipublikasikan.
                    Anda tetap dapat mengajukan absensi.
                </p>
                @elseif ($jadwalHariIni->jenis_hari === 'libur')
                <p class="text-sm font-medium text-slate-700">
                    {{ $jadwalHariIni->keterangan ?: 'Hari libur sesuai Kalender Kerja MKP.' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Pengajuan absensi tetap diperbolehkan jika terdapat aktivitas pekerjaan.
                </p>
                @else
                <p class="text-sm text-slate-700">
                    {{ $jadwalHariIni->keterangan ?: 'Hari kerja sesuai Kalender Kerja MKP.' }}
                </p>
                @endif
            </div>
        </section>

        {{-- Identitas Pegawai --}}
        <section class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#0c2340]/[0.07] text-[#0c2340]">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="1.7"
                            d="M20 21a8 8 0 00-16 0m8-10a4 4 0 100-8 4 4 0 000 8z" />
                    </svg>
                </div>

                <div class="min-w-0">
                    <p class="truncate font-bold text-slate-900">
                        {{ $pegawai->nama }}
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $pegawai->jabatan?->nama_jabatan ?? 'Pegawai' }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Error Validasi --}}
        @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4">
            <div class="flex items-center gap-2 text-sm font-semibold text-red-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                Periksa kembali formulir
            </div>

            <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-red-600">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form id="formAbsensi"
            action="{{ route('absensi-karyawan.store', $sesi) }}"
            method="POST"
            enctype="multipart/form-data"
            class="space-y-5">

            @csrf

            {{-- 1. FOTO KEHADIRAN --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 p-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0c2340]/[0.07] text-[#0c2340]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M3 7h3l2-3h8l2 3h3v13H3z" />
                                <circle cx="12" cy="13" r="4" />
                            </svg>
                        </div>

                        <div>
                            <h2 class="font-bold text-slate-900">
                                Foto Kehadiran
                            </h2>
                            <p class="text-xs text-slate-500">
                                Ambil foto secara langsung melalui kamera.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="p-4">
                    <div id="cameraContainer"
                        class="relative overflow-hidden rounded-xl bg-slate-950"
                        style="aspect-ratio: 4 / 3;">

                        <video id="cameraPreview"
                            class="hidden h-full w-full object-cover"
                            autoplay
                            playsinline
                            muted></video>

                        <img id="photoPreview"
                            class="hidden h-full w-full object-cover"
                            alt="Pratinjau foto absensi">

                        <div id="cameraPlaceholder"
                            class="absolute inset-0 flex flex-col items-center justify-center gap-3 px-5 text-center text-white">
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white/10">
                                <svg class="h-8 w-8" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="1.5"
                                        d="M3 7h3l2-3h8l2 3h3v13H3z" />
                                    <circle cx="12" cy="13" r="4" />
                                </svg>
                            </div>

                            <div>
                                <p class="text-sm font-semibold">
                                    Kamera belum diaktifkan
                                </p>
                                <p class="mt-1 text-xs text-slate-300">
                                    Aktifkan kamera untuk mengambil foto kehadiran.
                                </p>
                            </div>
                        </div>
                    </div>

                    <input type="file"
                        id="foto"
                        name="foto"
                        accept="image/jpeg,image/png"
                        class="hidden">

                    <p id="cameraMessage"
                        class="mt-3 text-xs text-slate-500">
                        Foto harus diambil langsung melalui kamera. Pemilihan foto dari galeri tidak disediakan.
                    </p>

                    <p id="cameraError"
                        class="mt-2 hidden text-xs font-medium text-red-600"></p>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <button type="button"
                            id="startCamera"
                            class="col-span-2 inline-flex items-center justify-center gap-2 rounded-xl bg-[#0c2340] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#17385f]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M3 7h3l2-3h8l2 3h3v13H3z" />
                                <circle cx="12" cy="13" r="4" />
                            </svg>
                            Aktifkan Kamera
                        </button>

                        <button type="button"
                            id="capturePhoto"
                            class="hidden rounded-xl bg-[#0c2340] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#17385f]">
                            Ambil Foto
                        </button>

                        <button type="button"
                            id="retakePhoto"
                            class="hidden rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Ambil Ulang
                        </button>
                    </div>

                    <p id="photoSuccess"
                        class="mt-3 hidden text-xs font-medium text-green-700">
                        Foto berhasil diambil dan siap dikirim.
                    </p>
                </div>
            </section>

            {{-- 2. GPS --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M12 21s7-5.2 7-12a7 7 0 10-14 0c0 6.8 7 12 7 12z" />
                            <circle cx="12" cy="9" r="2.5" />
                        </svg>
                    </div>

                    <div>
                        <h2 class="font-bold text-slate-900">Lokasi GPS</h2>
                        <p class="text-xs text-slate-500">
                            Deteksi lokasi perangkat secara otomatis.
                        </p>
                    </div>
                </div>

                <input type="hidden" name="status_gps" id="statusGps"
                    value="tersedia">

                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">
                <input type="hidden" name="akurasi_gps" id="akurasiGps">

                <div id="gpsStatus"
                    class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3">
                    <div class="flex items-center gap-2">
                        <span id="gpsIndicator"
                            class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                        <p id="gpsStatusText"
                            class="text-sm font-semibold text-amber-800">
                            Sedang mendeteksi lokasi...
                        </p>
                    </div>

                    <p id="gpsDetail"
                        class="mt-1 text-xs text-amber-700">
                        Pastikan GPS perangkat aktif dan izinkan akses lokasi.
                    </p>
                </div>

                <button type="button"
                    id="retryGps"
                    class="mt-3 text-xs font-semibold text-[#0c2340] hover:underline">
                    Deteksi ulang lokasi
                </button>

                <div id="gpsUnavailableOption" class="mt-4 hidden">
                    <button type="button"
                        id="markGpsUnavailable"
                        class="w-full rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                        Tandai GPS Tidak Tersedia
                    </button>
                </div>

                <div id="gpsReasonContainer" class="mt-4 hidden">
                    <label for="alasanGps"
                        class="mb-2 block text-sm font-semibold text-slate-700">
                        Alasan GPS Tidak Tersedia
                        <span class="text-red-500">*</span>
                    </label>

                    <textarea id="alasanGps"
                        name="alasan_gps_gagal"
                        rows="3"
                        maxlength="2000"
                        placeholder="Jelaskan mengapa lokasi GPS tidak tersedia..."
                        class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10"></textarea>
                </div>
            </section>

            {{-- 3. PROYEK PENGAWAS --}}
            @if ($isPengawas)
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <label for="proyek_id"
                    class="mb-2 block text-sm font-bold text-slate-900">
                    Proyek
                    <span class="text-red-500">*</span>
                </label>

                <p class="mb-3 text-xs text-slate-500">
                    Pilih proyek yang menjadi lokasi tugas Anda pada sesi ini.
                </p>

                <select name="proyek_id"
                    id="proyek_id"
                    required
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm text-slate-700 outline-none transition focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">
                    <option value="">Pilih proyek aktif</option>

                    @foreach ($proyeks as $proyek)
                    <option value="{{ $proyek->id }}"
                        {{ old('proyek_id') == $proyek->id ? 'selected' : '' }}>
                        {{ $proyek->nama_proyek }}
                    </option>
                    @endforeach
                </select>

                @error('proyek_id')
                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </section>
            @endif

            {{-- 4. KETERANGAN TUGAS --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <label for="keterangan_tugas"
                    class="mb-2 block text-sm font-bold text-slate-900">
                    Keterangan Tugas
                    <span class="text-xs font-normal text-slate-400">(Opsional)</span>
                </label>

                <textarea id="keterangan_tugas"
                    name="keterangan_tugas"
                    rows="3"
                    maxlength="2000"
                    placeholder="Tuliskan aktivitas atau pekerjaan yang akan dilakukan..."
                    class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">{{ old('keterangan_tugas') }}</textarea>

                @error('keterangan_tugas')
                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </section>

            {{-- 5. KETERANGAN LEMBUR KHUSUS SORE --}}
            @if ($sesi === 'sore')
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M12 3v3m0 12v3m9-9h-3M6 12H3m15.36-6.36l-2.12 2.12M7.76 16.24l-2.12 2.12m12.72 0l-2.12-2.12M7.76 7.76L5.64 5.64" />
                            <circle cx="12" cy="12" r="4" />
                        </svg>
                    </div>

                    <div>
                        <h2 class="font-bold text-slate-900">
                            Informasi Lembur
                        </h2>
                        <p class="text-xs text-slate-500">
                            Berlaku apabila absensi dilakukan setelah 18.00 WITA.
                        </p>
                    </div>
                </div>

                <label for="keterangan_lembur"
                    class="mb-2 block text-sm font-semibold text-slate-700">
                    Pekerjaan Selama Lembur
                </label>

                <textarea id="keterangan_lembur"
                    name="keterangan_lembur"
                    rows="3"
                    maxlength="2000"
                    placeholder="Jelaskan pekerjaan yang dilakukan selama lembur..."
                    class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">{{ old('keterangan_lembur') }}</textarea>

                @error('keterangan_lembur')
                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror

                <p class="mt-2 text-xs text-slate-400">
                    Keterangan wajib diisi jika absensi sore dilakukan melewati pukul 18.00 WITA.
                </p>
            </section>
            @endif

            {{-- INFORMASI --}}
            <div class="rounded-xl border border-[#0c2340]/10 bg-[#0c2340]/[0.035] p-4">
                <div class="flex items-start gap-2.5">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#0c2340]"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8h.01M11 12h1v4h1m9-4a10 10 0 11-20 0 10 10 0 0120 0z" />
                    </svg>

                    <div>
                        <p class="text-sm font-semibold text-[#0c2340]">
                            Informasi Pengajuan
                        </p>
                        <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-600">
                            <li>• Waktu absensi dicatat berdasarkan waktu server.</li>
                            <li>• Foto diambil langsung melalui kamera.</li>
                            <li>• Lokasi GPS direkam jika tersedia.</li>
                            <li>• Absensi akan menunggu validasi Admin.</li>
                            <li>• Absensi yang sudah dikirim tidak dapat diubah sendiri.</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- SUBMIT --}}
            <div class="space-y-3">
                <button type="submit"
                    id="submitAbsensi"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0c2340] px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#17385f] disabled:cursor-not-allowed disabled:opacity-50">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Kirim {{ $judulSesi }}
                </button>

                <a href="{{ route('pengawas.absensi-karyawan') }}"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batalkan
                </a>
            </div>
        </form>
    </div>
</div>

{{-- CAMERA AND GPS SCRIPT --}}
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('formAbsensi');

        // =========================
        // CAMERA
        // =========================

        const video = document.getElementById('cameraPreview');
        const photoPreview = document.getElementById('photoPreview');
        const cameraPlaceholder = document.getElementById('cameraPlaceholder');
        const cameraError = document.getElementById('cameraError');
        const cameraMessage = document.getElementById('cameraMessage');
        const photoInput = document.getElementById('foto');

        const startCameraButton = document.getElementById('startCamera');
        const captureButton = document.getElementById('capturePhoto');
        const retakeButton = document.getElementById('retakePhoto');

        const photoSuccess = document.getElementById('photoSuccess');

        let cameraStream = null;
        let photoTaken = false;

        function stopCamera() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }

            video.srcObject = null;
        }

        async function activateCamera() {
            cameraError.classList.add('hidden');
            cameraError.textContent = '';

            if (!navigator.mediaDevices?.getUserMedia) {
                cameraError.textContent =
                    'Browser tidak mendukung akses kamera atau halaman belum menggunakan HTTPS.';
                cameraError.classList.remove('hidden');
                return;
            }

            try {
                stopCamera();

                cameraStream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: {
                        facingMode: {
                            ideal: 'environment'
                        },
                        width: {
                            ideal: 1280
                        },
                        height: {
                            ideal: 960
                        }
                    }
                });

                video.srcObject = cameraStream;
                await video.play();

                video.classList.remove('hidden');
                photoPreview.classList.add('hidden');
                cameraPlaceholder.classList.add('hidden');

                startCameraButton.classList.add('hidden');
                captureButton.classList.remove('hidden');
                retakeButton.classList.add('hidden');

                photoSuccess.classList.add('hidden');
                photoTaken = false;
                photoInput.value = '';

                cameraMessage.textContent =
                    'Posisikan wajah atau kondisi kehadiran dengan jelas sebelum mengambil foto.';

            } catch (error) {
                let message = 'Kamera tidak dapat diakses.';

                if (error.name === 'NotAllowedError') {
                    message = 'Akses kamera ditolak. Izinkan penggunaan kamera melalui pengaturan browser.';
                } else if (error.name === 'NotFoundError') {
                    message = 'Kamera tidak ditemukan pada perangkat.';
                } else if (error.name === 'NotReadableError') {
                    message = 'Kamera sedang digunakan aplikasi lain.';
                }

                cameraError.textContent = message;
                cameraError.classList.remove('hidden');
            }
        }

        function capturePhoto() {
            if (!cameraStream || !video.videoWidth) {
                cameraError.textContent = 'Kamera belum siap. Silakan tunggu beberapa saat.';
                cameraError.classList.remove('hidden');
                return;
            }

            const canvas = document.createElement('canvas');

            const maxWidth = 1600;
            const scale = Math.min(1, maxWidth / video.videoWidth);

            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);

            const context = canvas.getContext('2d');

            context.drawImage(
                video,
                0,
                0,
                canvas.width,
                canvas.height
            );

            canvas.toBlob(blob => {
                if (!blob) {
                    cameraError.textContent = 'Foto gagal diproses. Silakan coba kembali.';
                    cameraError.classList.remove('hidden');
                    return;
                }

                const photoFile = new File(
                    [blob],
                    'absensi-' + Date.now() + '.jpg', {
                        type: 'image/jpeg'
                    }
                );

                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(photoFile);

                photoInput.files = dataTransfer.files;

                photoPreview.src = URL.createObjectURL(blob);
                photoPreview.classList.remove('hidden');
                video.classList.add('hidden');

                stopCamera();

                captureButton.classList.add('hidden');
                startCameraButton.classList.add('hidden');
                retakeButton.classList.remove('hidden');

                photoSuccess.classList.remove('hidden');
                cameraError.classList.add('hidden');

                cameraMessage.textContent = 'Foto berhasil diambil. Periksa hasil foto sebelum mengirim absensi.';

                photoTaken = true;
            }, 'image/jpeg', 0.85);
        }

        function retakePhoto() {
            photoInput.value = '';
            photoTaken = false;

            photoPreview.classList.add('hidden');
            photoSuccess.classList.add('hidden');
            retakeButton.classList.add('hidden');

            activateCamera();
        }

        startCameraButton.addEventListener('click', activateCamera);
        captureButton.addEventListener('click', capturePhoto);
        retakeButton.addEventListener('click', retakePhoto);

        // =========================
        // GPS
        // =========================

        const statusGps = document.getElementById('statusGps');
        const latitude = document.getElementById('latitude');
        const longitude = document.getElementById('longitude');
        const akurasiGps = document.getElementById('akurasiGps');

        const gpsStatus = document.getElementById('gpsStatus');
        const gpsIndicator = document.getElementById('gpsIndicator');
        const gpsStatusText = document.getElementById('gpsStatusText');
        const gpsDetail = document.getElementById('gpsDetail');

        const retryGps = document.getElementById('retryGps');
        const gpsUnavailableOption = document.getElementById('gpsUnavailableOption');
        const markGpsUnavailable = document.getElementById('markGpsUnavailable');

        const gpsReasonContainer = document.getElementById('gpsReasonContainer');
        const alasanGps = document.getElementById('alasanGps');

        let gpsAvailable = false;

        function setGpsStatus(type, title, detail) {
            gpsStatus.className = 'mt-4 rounded-xl border p-3';

            if (type === 'success') {
                gpsStatus.classList.add('border-green-200', 'bg-green-50');
                gpsIndicator.className = 'h-2.5 w-2.5 rounded-full bg-green-500';
                gpsStatusText.className = 'text-sm font-semibold text-green-800';
                gpsDetail.className = 'mt-1 text-xs text-green-700';
            } else {
                gpsStatus.classList.add('border-amber-200', 'bg-amber-50');
                gpsIndicator.className = 'h-2.5 w-2.5 rounded-full bg-amber-500';
                gpsStatusText.className = 'text-sm font-semibold text-amber-800';
                gpsDetail.className = 'mt-1 text-xs text-amber-700';
            }

            gpsStatusText.textContent = title;
            gpsDetail.textContent = detail;
        }

        function detectGps() {
            gpsAvailable = false;

            statusGps.value = 'tersedia';
            latitude.value = '';
            longitude.value = '';
            akurasiGps.value = '';

            gpsReasonContainer.classList.add('hidden');
            gpsUnavailableOption.classList.add('hidden');

            setGpsStatus(
                'loading',
                'Sedang mendeteksi lokasi...',
                'Mohon tunggu, sistem sedang mengambil koordinat GPS.'
            );

            if (!navigator.geolocation) {
                setGpsStatus(
                    'error',
                    'GPS tidak didukung',
                    'Browser tidak mendukung fitur lokasi.'
                );

                gpsUnavailableOption.classList.remove('hidden');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                position => {
                    gpsAvailable = true;

                    latitude.value = position.coords.latitude;
                    longitude.value = position.coords.longitude;
                    akurasiGps.value = position.coords.accuracy;

                    statusGps.value = 'tersedia';

                    setGpsStatus(
                        'success',
                        'Lokasi berhasil dideteksi',
                        'Akurasi lokasi sekitar ±' +
                        Math.round(position.coords.accuracy) +
                        ' meter.'
                    );

                    gpsUnavailableOption.classList.add('hidden');
                    gpsReasonContainer.classList.add('hidden');
                },
                error => {
                    gpsAvailable = false;

                    let message = 'Lokasi tidak berhasil dideteksi.';

                    if (error.code === 1) {
                        message = 'Izin lokasi ditolak. Periksa izin lokasi pada browser.';
                    } else if (error.code === 2) {
                        message = 'Informasi lokasi tidak tersedia. Periksa GPS perangkat.';
                    } else if (error.code === 3) {
                        message = 'Waktu pengambilan lokasi habis. Silakan coba lagi.';
                    }

                    setGpsStatus(
                        'error',
                        'Lokasi belum tersedia',
                        message
                    );

                    gpsUnavailableOption.classList.remove('hidden');
                }, {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );
        }

        retryGps.addEventListener('click', detectGps);

        markGpsUnavailable.addEventListener('click', () => {
            gpsAvailable = false;

            statusGps.value = 'tidak_tersedia';
            latitude.value = '';
            longitude.value = '';
            akurasiGps.value = '';

            gpsReasonContainer.classList.remove('hidden');
            gpsUnavailableOption.classList.add('hidden');

            setGpsStatus(
                'error',
                'GPS ditandai tidak tersedia',
                'Anda wajib menjelaskan alasan GPS tidak dapat digunakan.'
            );
        });

        // =========================
        // SUBMIT VALIDATION
        // =========================

        form.addEventListener('submit', event => {
            const errors = [];

            if (!photoTaken || !photoInput.files.length) {
                errors.push('Ambil foto kehadiran melalui kamera terlebih dahulu.');
            }

            if (statusGps.value === 'tersedia' && !gpsAvailable) {
                errors.push('Lokasi GPS belum berhasil dideteksi. Coba deteksi ulang atau tandai GPS tidak tersedia.');
            }

            if (
                statusGps.value === 'tidak_tersedia' &&
                !alasanGps.value.trim()
            ) {
                errors.push('Alasan GPS tidak tersedia wajib diisi.');
            }

            @if($isPengawas)
            if (!document.getElementById('proyek_id').value) {
                errors.push('Pilih proyek terlebih dahulu.');
            }
            @endif

            if (errors.length > 0) {
                event.preventDefault();

                alert(errors.join('\n'));
                return;
            }

            const submitButton = document.getElementById('submitAbsensi');

            submitButton.disabled = true;
            submitButton.textContent = 'Mengirim Absensi...';
        });

        // Deteksi GPS otomatis ketika halaman dibuka.
        detectGps();

        // Matikan kamera jika halaman ditinggalkan.
        window.addEventListener('pagehide', stopCamera);
    });
</script>
@endsection