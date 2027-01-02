@extends('layouts.mobile')

@section('title', 'Absensi Karyawan')

@section('content')
@php
$tanggalSekarang = now('Asia/Makassar');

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

$tanggalFormat = ($namaHari[$tanggalSekarang->format('l')] ?? '')
. ', '
. $tanggalSekarang->format('d')
. ' '
. ($namaBulan[(int) $tanggalSekarang->format('n')] ?? '')
. ' '
. $tanggalSekarang->format('Y');

$sesiPagi = $absensiHariIni?->sesiAbsensi?->firstWhere('sesi', 'pagi');
$sesiSore = $absensiHariIni?->sesiAbsensi?->firstWhere('sesi', 'sore');

$jumlahSesi = collect([$sesiPagi, $sesiSore])->filter()->count();

$statusHarian = $absensiHariIni?->status_harian ?? 'Belum Lengkap';

$statusHarianClass = match ($statusHarian) {
'Full' => 'bg-green-50 text-green-700 border-green-200',
'Setengah Hari' => 'bg-amber-50 text-amber-700 border-amber-200',
'Alfa' => 'bg-red-50 text-red-700 border-red-200',
default => 'bg-slate-100 text-slate-600 border-slate-200',
};
@endphp

<div class="min-h-screen bg-slate-50 pb-8">
    <div class="mx-auto max-w-md md:max-w-3xl lg:max-w-5xl px-4 py-5 md:px-6">

        {{-- Header --}}
        <div class="mb-6">
            <div class="flex items-center justify-between gap-3 mb-5">
                <a href="{{ route('pengawas.dashboard') }}"
                    class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-[#0c2340] transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Kembali
                </a>

                <span class="inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-500">
                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                    Sistem Absensi
                </span>
            </div>

            <div>
                <p class="text-sm font-medium text-slate-500 mb-1">
                    {{ $tanggalFormat }}
                </p>

                <h1 class="text-2xl md:text-3xl font-bold tracking-tight text-slate-900">
                    Absensi Karyawan
                </h1>

                <p class="text-sm text-slate-500 mt-1">
                    Pantau dan ajukan kehadiran harian Anda.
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
                            {{ $tanggalFormat }}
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
                    Jadwal kerja bulan ini belum dipublikasikan oleh Admin.
                    Pengajuan absensi tetap dapat dilakukan.
                </p>
                @elseif ($jadwalHariIni->jenis_hari === 'libur')
                <p class="text-sm font-medium text-slate-700">
                    {{ $jadwalHariIni->keterangan ?: 'Hari libur sesuai Kalender Kerja MKP.' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Absensi tetap dapat diajukan apabila terdapat aktivitas pekerjaan.
                </p>
                @else
                <p class="text-sm text-slate-700">
                    {{ $jadwalHariIni->keterangan ?: 'Hari kerja sesuai Kalender Kerja MKP.' }}
                </p>
                @endif
            </div>
        </section>

        {{-- Notifikasi --}}
        @if (session('success'))
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <p>{{ session('success') }}</p>
        </div>
        @endif

        @if (session('error'))
        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <p>{{ session('error') }}</p>
        </div>
        @endif

        {{-- Identitas Pegawai --}}
        <section class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#0c2340]/[0.07] text-[#0c2340]">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="1.7"
                            d="M20 21a8 8 0 00-16 0m8-10a4 4 0 100-8 4 4 0 000 8z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="font-bold text-slate-900 text-lg truncate">
                        {{ $pegawai->nama ?? 'Nama Pegawai' }}
                    </h2>

                    <p class="text-sm text-slate-500 mt-0.5">
                        {{ $pegawai->jabatan?->nama_jabatan ?? 'Jabatan belum ditentukan' }}
                    </p>

                    <p class="text-xs text-slate-400 mt-1">
                        Data kehadiran pribadi
                    </p>
                </div>
            </div>
        </section>

        {{-- Ringkasan Kehadiran --}}
        <section class="mb-6">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Ringkasan Hari Ini</h2>
                <span class="text-xs text-slate-400">2 sesi absensi</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Sesi Tercatat</p>
                    <div class="mt-2 flex items-end gap-1">
                        <span class="text-3xl font-bold text-slate-900 tabular-nums">
                            {{ $jumlahSesi }}
                        </span>
                        <span class="mb-1 text-sm text-slate-400">/ 2 sesi</span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-[#0c2340]"
                            style="width: {{ ($jumlahSesi / 2) * 100 }}%">
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Status Harian</p>
                    <div class="mt-3">
                        <span class="inline-flex rounded-full border px-3 py-1.5 text-xs font-semibold {{ $statusHarianClass }}">
                            {{ $statusHarian }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs text-slate-400">
                        Status kehadiran hari ini
                    </p>
                </div>
            </div>
        </section>

        {{-- Sesi Absensi --}}
        <section class="mb-6">
            <div class="mb-3">
                <h2 class="font-bold text-slate-900">Sesi Kehadiran</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Setiap sesi diajukan dan divalidasi secara terpisah.
                </p>
            </div>

            <div class="space-y-4">

                {{-- Sesi Pagi --}}
                @foreach ([
                [
                'key' => 'pagi',
                'judul' => 'Absensi Pagi',
                'deskripsi' => 'Kehadiran awal sebelum memulai pekerjaan.',
                'waktu' => '09.00 WITA',
                'data' => $sesiPagi,
                ],
                [
                'key' => 'sore',
                'judul' => 'Absensi Sore',
                'deskripsi' => 'Kehadiran akhir setelah menyelesaikan pekerjaan.',
                'waktu' => 'Jam kerja reguler berakhir 17.00 WITA',
                'data' => $sesiSore,
                ],
                ] as $item)
                @php
                $sesi = $item['data'];

                $statusValidasiClass = match ($sesi?->status_validasi) {
                'Disetujui' => 'bg-green-50 text-green-700 border-green-200',
                'Ditolak' => 'bg-red-50 text-red-700 border-red-200',
                'Menunggu Persetujuan' => 'bg-amber-50 text-amber-700 border-amber-200',
                default => 'bg-slate-100 text-slate-600 border-slate-200',
                };
                @endphp

                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-4 md:p-5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $item['key'] === 'pagi' ? 'bg-amber-50 text-amber-600' : 'bg-indigo-50 text-indigo-600' }}">
                                @if ($item['key'] === 'pagi')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36-6.36l-1.42 1.42M7.06 16.94l-1.42 1.42m12.72 0l-1.42-1.42M7.06 7.06L5.64 5.64M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                @else
                                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="1.8"
                                        d="M20.5 14.5A8.5 8.5 0 019.5 3.5a8.5 8.5 0 1011 11z" />
                                </svg>
                                @endif
                            </div>

                            <div>
                                <h3 class="font-bold text-slate-900">
                                    {{ $item['judul'] }}
                                </h3>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $item['deskripsi'] }}
                                </p>
                            </div>
                        </div>

                        @if ($sesi)
                        <span class="inline-flex shrink-0 rounded-full border px-2.5 py-1 text-[10px] font-semibold {{ $statusValidasiClass }}">
                            {{ $sesi->status_validasi }}
                        </span>
                        @else
                        <span class="inline-flex shrink-0 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-semibold text-slate-500">
                            Belum Absen
                        </span>
                        @endif
                    </div>

                    <div class="p-4 md:p-5">
                        @if ($sesi)
                        <div class="mb-4 grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Waktu Pengajuan</p>
                                <p class="mt-1 text-lg font-bold text-slate-900 tabular-nums">
                                    {{ \Carbon\Carbon::parse($sesi->waktu_absen)->format('H:i') }}
                                </p>
                                <p class="text-[10px] text-slate-400">WITA</p>
                            </div>

                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Status GPS</p>
                                @if ($sesi->status_gps === 'tersedia')
                                <p class="mt-2 text-sm font-semibold text-green-700">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-2 w-2 rounded-full bg-green-500"></span>
                                        Tersedia
                                    </span>
                                </p>
                                @if ($sesi->akurasi_gps !== null)
                                <p class="mt-1 text-[10px] text-slate-400">
                                    Akurasi ±{{ number_format((float) $sesi->akurasi_gps, 0) }} meter
                                </p>
                                @endif
                                @else
                                <p class="mt-2 text-sm font-semibold text-amber-700">
                                    Tidak Tersedia
                                </p>
                                @endif
                            </div>
                        </div>

                        @if ($item['key'] === 'pagi' && $sesi->terlambat_menit > 0)
                        <div class="mb-3 rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <p class="text-xs font-semibold text-amber-800">
                                Terlambat {{ $sesi->terlambat_menit }} menit
                            </p>
                            <p class="mt-1 text-xs text-amber-700">
                                Absensi tercatat setelah pukul 09.00 WITA.
                            </p>
                        </div>
                        @endif

                        @if ($item['key'] === 'sore' && $sesi->durasi_lembur_menit > 0)
                        <div class="mb-3 rounded-xl border border-indigo-200 bg-indigo-50 p-3">
                            <p class="text-xs font-semibold text-indigo-800">
                                Pengajuan Lembur
                            </p>
                            <p class="mt-1 text-xs text-indigo-700">
                                Durasi tercatat {{ $sesi->durasi_lembur_menit }} menit.
                            </p>
                            @if ($sesi->keterangan_lembur)
                            <p class="mt-2 text-xs text-indigo-700">
                                {{ $sesi->keterangan_lembur }}
                            </p>
                            @endif
                        </div>
                        @endif

                        @if ($sesi->proyek)
                        <div class="mb-3">
                            <p class="text-[11px] font-medium text-slate-400">Proyek</p>
                            <p class="mt-1 text-sm font-medium text-slate-700">
                                {{ $sesi->proyek->nama_proyek }}
                            </p>
                        </div>
                        @endif

                        @if ($sesi->keterangan_tugas)
                        <div class="mb-3">
                            <p class="text-[11px] font-medium text-slate-400">Keterangan Tugas</p>
                            <p class="mt-1 text-sm text-slate-700">
                                {{ $sesi->keterangan_tugas }}
                            </p>
                        </div>
                        @endif

                        @if ($sesi->status_gps === 'tidak_tersedia' && $sesi->alasan_gps_gagal)
                        <div class="mb-3 rounded-xl bg-amber-50 p-3">
                            <p class="text-[11px] font-semibold text-amber-800">Alasan GPS tidak tersedia</p>
                            <p class="mt-1 text-xs text-amber-700">
                                {{ $sesi->alasan_gps_gagal }}
                            </p>
                        </div>
                        @endif

                        @if ($sesi->catatan_validasi)
                        <div class="mb-3 rounded-xl {{ $sesi->status_validasi === 'Ditolak' ? 'bg-red-50' : 'bg-slate-50' }} p-3">
                            <p class="text-[11px] font-semibold {{ $sesi->status_validasi === 'Ditolak' ? 'text-red-700' : 'text-slate-600' }}">
                                Catatan Admin
                            </p>
                            <p class="mt-1 text-xs {{ $sesi->status_validasi === 'Ditolak' ? 'text-red-600' : 'text-slate-600' }}">
                                {{ $sesi->catatan_validasi }}
                            </p>
                        </div>
                        @endif

                        <div class="flex items-center gap-2 border-t border-slate-100 pt-3 text-xs text-slate-400">
                            <svg class="h-4 w-4 shrink-0" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622C17.176 19.29 21 14.591 21 9c0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            @if ($sesi->status_validasi === 'Disetujui')
                            Absensi telah disetujui.
                            @elseif ($sesi->status_validasi === 'Ditolak')
                            Hubungi Super Admin untuk proses koreksi.
                            @else
                            Menunggu pemeriksaan dan persetujuan Admin.
                            @endif
                        </div>
                        @else
                        <p class="mb-4 text-sm text-slate-500">
                            {{ $item['waktu'] }}.
                            Silakan ajukan absensi ketika Anda melakukan sesi kehadiran ini.
                        </p>

                        <a href="{{ route('absensi-karyawan.create', $item['key']) }}"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0c2340] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#17385f]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Ajukan Absensi {{ ucfirst($item['key']) }}
                        </a>
                        @endif
                    </div>
                </article>
                @endforeach
            </div>
        </section>

        {{-- Informasi Sakit dan Izin --}}
        @if ($absensiHariIni?->statusIzin?->isNotEmpty())
        <section class="mb-6">
            <h2 class="mb-3 font-bold text-slate-900">Informasi Sakit / Izin</h2>

            <div class="space-y-3">
                @foreach ($absensiHariIni->statusIzin as $izin)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-slate-800">
                            {{ $izin->jenis }}
                        </span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-medium text-slate-500">
                            {{ $izin->sesi ? ucfirst($izin->sesi) : 'Sehari penuh' }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ $izin->alasan }}
                    </p>
                </div>
                @endforeach
            </div>
        </section>
        @endif

        {{-- Informasi --}}
        <section class="rounded-2xl border border-[#0c2340]/10 bg-[#0c2340]/[0.035] p-4">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 text-[#0c2340]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 8h.01M11 12h1v4h1m9-4a10 10 0 11-20 0 10 10 0 0120 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-[#0c2340]">
                        Informasi Absensi
                    </h3>
                    <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-600">
                        <li>• Absensi pagi dimulai pukul 09.00 WITA.</li>
                        <li>• Keterlambatan tetap dapat diajukan dan tercatat.</li>
                        <li>• Absensi sore digunakan untuk mencatat kehadiran akhir.</li>
                        <li>• Lembur mulai dihitung setelah pukul 18.00 WITA.</li>
                        <li>• Setiap sesi harus menunggu validasi Admin.</li>
                        <li>• Jika absensi ditolak, hubungi Super Admin untuk proses koreksi.</li>
                    </ul>
                </div>
            </div>
        </section>

    </div>
</div>
@endsection