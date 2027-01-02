@extends('layouts.admin')

@section('title', 'Riwayat Absensi Pegawai')

@section('content')
@php
/*
|--------------------------------------------------------------------------
| Persiapan tampilan
|--------------------------------------------------------------------------
*/

$namaBulan = $tanggalAwal->translatedFormat('F Y');

$formatMenit = function ($menit) {
$menit = (int) $menit;

$jam = intdiv($menit, 60);
$sisaMenit = $menit % 60;

if ($jam > 0 && $sisaMenit > 0) {
return $jam . ' jam ' . $sisaMenit . ' menit';
}

if ($jam > 0) {
return $jam . ' jam';
}

return $sisaMenit . ' menit';
};

$formatWaktu = function ($waktu) {
return $waktu
? \Illuminate\Support\Carbon::parse($waktu)->format('H:i')
: '-';
};

$statusClasses = [
'hadir' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
'menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
'alpha' => 'bg-red-50 text-red-700 border-red-200',
'ditolak' => 'bg-red-50 text-red-700 border-red-200',
'libur' => 'bg-blue-50 text-blue-700 border-blue-200',
'belum_ditentukan' => 'bg-orange-50 text-orange-700 border-orange-200',
'izin' => 'bg-violet-50 text-violet-700 border-violet-200',
'sakit' => 'bg-sky-50 text-sky-700 border-sky-200',
'izin_sakit' => 'bg-violet-50 text-violet-700 border-violet-200',
'izin_sesi' => 'bg-violet-50 text-violet-700 border-violet-200',
'sakit_sesi' => 'bg-sky-50 text-sky-700 border-sky-200',
'izin_sakit_sesi' => 'bg-violet-50 text-violet-700 border-violet-200',
'hari_kerja' => 'bg-gray-50 text-gray-600 border-gray-200',
];

$statusLabelSesi = [
'Disetujui' => 'Disetujui',
'Menunggu Persetujuan' => 'Menunggu',
'Ditolak' => 'Ditolak',
];

$statusSesiClasses = [
'Disetujui' => 'bg-emerald-100 text-emerald-700',
'Menunggu Persetujuan' => 'bg-amber-100 text-amber-700',
'Ditolak' => 'bg-red-100 text-red-700',
];

$statusDotSesi = [
'Disetujui' => 'bg-emerald-500',
'Menunggu Persetujuan' => 'bg-amber-500',
'Ditolak' => 'bg-red-500',
];

$statusDotClasses = [
'hadir' => 'bg-emerald-500',
'menunggu' => 'bg-amber-500',
'alpha' => 'bg-red-500',
'ditolak' => 'bg-red-500',
'libur' => 'bg-blue-500',
'belum_ditentukan' => 'bg-orange-500',
'izin' => 'bg-violet-500',
'sakit' => 'bg-sky-500',
'izin_sakit' => 'bg-violet-500',
'izin_sesi' => 'bg-violet-400',
'sakit_sesi' => 'bg-sky-400',
'izin_sakit_sesi' => 'bg-violet-400',
'hari_kerja' => 'bg-gray-400',
];

$kalenderByDate = collect($kalenderHari)->keyBy('tanggal_string');

$jumlahHariAwal = $tanggalAwal->dayOfWeekIso - 1;
$jumlahHariBulan = $tanggalAwal->daysInMonth;

// Tentukan tanggal awal yang akan dipilih.
$tanggalTerpilihAwal = $hariIni >= $tanggalAwal->toDateString()
&& $hariIni <= $tanggalAkhir->toDateString()
    ? $hariIni
    : $tanggalAwal->toDateString();
    @endphp

    <div class="space-y-6">

        {{-- ============================================================
         HEADER
    ============================================================= --}}
        {{-- ============================================================
     HEADER
============================================================= --}}
        <div class="relative isolate overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="absolute inset-0 -z-20">
                <img
                    src="{{ asset('images/flower-mkp.jpg') }}"
                    alt=""
                    class="h-full w-full object-cover opacity-[0.06]">
            </div>

            <div class="absolute inset-0 -z-10 bg-white/90"></div>

            <div
                class="absolute inset-0 -z-10 opacity-[0.035]"
                style="background-image: linear-gradient(#64748b 1px, transparent 1px), linear-gradient(90deg, #64748b 1px, transparent 1px); background-size: 28px 28px;"></div>

            <div class="flex flex-col gap-5 px-5 py-6 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-8">
                <div>
                    <div class="mb-3 flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Administrasi & Pengelolaan Kehadiran
                    </div>

                    <div class="mb-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                        <a
                            href="{{ route('admin.absensi.index') }}"
                            class="transition hover:text-slate-900">
                            Manajemen Absensi
                        </a>

                        <span class="text-slate-300">/</span>

                        <span class="font-medium text-slate-700">
                            Riwayat Pegawai
                        </span>
                    </div>

                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                        Riwayat Absensi Pegawai
                    </h1>

                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-[15px]">
                        Pantau rekapitulasi kehadiran, aktivitas absensi, serta riwayat
                        validasi pegawai berdasarkan periode yang dipilih.
                    </p>
                </div>

                <a
                    href="{{ route('admin.absensi.index') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Kembali
                </a>
            </div>
        </div>


        {{-- ============================================================
        IDENTITAS PEGAWAI & FILTER PERIODE
        ============================================================= --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="h-1 bg-slate-900"></div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:p-6 lg:grid-cols-[1fr_320px] lg:items-center lg:gap-8">

                {{-- IDENTITAS PEGAWAI --}}
                <div class="flex min-w-0 items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-100 text-xl font-bold text-slate-700">
                        {{ strtoupper(substr($pegawai->nama, 0, 1)) }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="truncate text-lg font-semibold tracking-tight text-slate-900">
                                {{ $pegawai->nama }}
                            </h2>

                            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                                {{ ucfirst($pegawai->status ?? 'Tidak diketahui') }}
                            </span>
                        </div>

                        <p class="mt-1 text-sm text-slate-500">
                            {{ $pegawai->jabatan->nama_jabatan ?? 'Jabatan belum ditentukan' }}
                        </p>

                        <p class="mt-1 truncate text-xs text-slate-400">
                            {{ $pegawai->user->email ?? 'Tidak terhubung dengan akun pengguna' }}
                        </p>
                    </div>
                </div>

                <!-- {{-- PEMISAH DESKTOP --}}
                <div class="hidden h-16 w-px bg-slate-200 lg:block lg:absolute lg:left-[calc(100%-352px)]"></div> -->

                {{-- FILTER PERIODE --}}
                <div class="border-t border-slate-100 pt-5 lg:border-l lg:border-t-0 lg:pl-7 lg:pt-0">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>

                                <h3 class="text-sm font-semibold text-slate-900">
                                    Filter Periode
                                </h3>
                            </div>

                            <p class="mt-1 text-xs text-slate-400">
                                Pilih bulan riwayat absensi.
                            </p>
                        </div>

                        <span class="shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">
                            {{ $namaBulan }}
                        </span>
                    </div>

                    <form
                        method="GET"
                        action="{{ route('admin.absensi.pegawai.riwayat', $pegawai->id) }}"
                        class="flex flex-col gap-2 sm:flex-row lg:flex-col xl:flex-row">

                        <input
                            type="month"
                            id="bulan"
                            name="bulan"
                            value="{{ $bulan }}"
                            class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100">

                        <button
                            type="submit"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300 focus:ring-offset-2">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2l-7 8v5l-4 2v-7L3 6V4z" />
                            </svg>

                            Tampilkan
                        </button>
                    </form>
                </div>

            </div>
        </div>


        {{-- ============================================================
         INFORMASI KALENDER
        ============================================================= --}}
        @unless($kalenderTersedia)
        <div class="flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 9v4m0 4h.01M10.3 3.86L1.82 18a2 2 0 001.7 3h16.96a2 2 0 001.7-3L13.7 3.86a2 2 0 00-3.4 0z" />
                </svg>
            </div>

            <div>
                <h3 class="text-sm font-bold text-amber-800">
                    Kalender kerja belum tersedia
                </h3>

                <p class="mt-1 text-sm leading-relaxed text-amber-700">
                    Kalender kerja untuk periode {{ $namaBulan }} belum memiliki
                    tanggal yang dipublikasikan. Perhitungan hari kerja, hadir,
                    dan Alpha belum dapat dipastikan.
                </p>
            </div>
        </div>
        @endunless

        {{-- ============================================================
         RINGKASAN KEHADIRAN
        ============================================================= --}}

        <div>
            {{-- Header Ringkasan --}}
            <div class="mb-4">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <h3 class="text-base font-semibold tracking-tight text-slate-900">
                        Ringkasan Kehadiran
                    </h3>
                </div>

                <p class="mt-1 text-sm text-slate-500">
                    Rekapitulasi kehadiran pegawai pada {{ $namaBulan }}.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">

                {{-- Hari Kerja --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Hari Kerja
                        </span>
                        <span class="rounded-xl bg-slate-100 p-2 text-slate-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 7V3m8 4V3M4 11h16M5 21h14a1 1 0 001-1V6a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                        {{ $statistik['hari_kerja'] ?? '—' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Hari kerja terjadwal
                    </p>
                </div>

                {{-- Hadir --}}
                <div class="rounded-2xl border border-slate-200 border-t-2 border-t-emerald-500 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Hadir
                        </span>
                        <span class="rounded-xl bg-emerald-50 p-2 text-emerald-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-2xl font-bold tracking-tight text-emerald-700">
                        {{ $statistik['hadir'] ?? '—' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Tanggal dengan minimal satu sesi disetujui
                    </p>
                </div>

                {{-- Alpha --}}
                <div class="rounded-2xl border border-slate-200 border-t-2 border-t-rose-500 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Alpha
                        </span>
                        <span class="rounded-xl bg-rose-50 p-2 text-rose-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-2xl font-bold tracking-tight text-rose-700">
                        {{ $statistik['alpha'] ?? '—' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Hari kerja tanpa absensi atau izin/sakit yang disetujui
                    </p>
                </div>

                {{-- Menunggu Validasi --}}
                <div class="rounded-2xl border border-slate-200 border-t-2 border-t-amber-500 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Menunggu Validasi
                        </span>
                        <span class="rounded-xl bg-amber-50 p-2 text-amber-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-2xl font-bold tracking-tight text-amber-700">
                        {{ $statistik['menunggu'] }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Tanggal dengan pengajuan menunggu
                    </p>
                </div>

                {{-- Izin --}}
                <div class="rounded-2xl border border-slate-200 border-t-2 border-t-violet-500 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Izin
                        </span>
                        <span class="rounded-xl bg-violet-50 p-2 text-violet-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 7V3m8 4V3M4 11h16M5 21h14a1 1 0 001-1V6a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-2xl font-bold tracking-tight text-violet-700">
                        {{ $statistik['izin'] ?? '—' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Izin satu hari penuh
                    </p>
                </div>

                {{-- Sakit --}}
                <div class="rounded-2xl border border-slate-200 border-t-2 border-t-sky-500 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Sakit
                        </span>
                        <span class="rounded-xl bg-sky-50 p-2 text-sky-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v8m-4-4h8M4 6h16v12H4z" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-2xl font-bold tracking-tight text-sky-700">
                        {{ $statistik['sakit'] ?? '—' }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Sakit satu hari penuh
                    </p>
                </div>

                {{-- Terlambat --}}
                <div class="rounded-2xl border border-slate-200 border-t-2 border-t-orange-500 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Terlambat
                        </span>
                        <span class="rounded-xl bg-orange-50 p-2 text-orange-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-2xl font-bold tracking-tight text-orange-700">
                        {{ $statistik['terlambat'] }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Total {{ $formatMenit($statistik['total_terlambat_menit']) }}
                    </p>
                </div>

                {{-- Total Lembur --}}
                <div class="rounded-2xl border border-slate-200 border-t-2 border-t-indigo-500 bg-white p-4 shadow-sm transition hover:border-slate-300">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-slate-500">
                            Total Lembur
                        </span>
                        <span class="rounded-xl bg-indigo-50 p-2 text-indigo-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 6v6l4 2m5-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-xl font-bold tracking-tight text-indigo-700">
                        {{ $formatMenit($statistik['total_lembur_menit']) }}
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        Lembur yang disetujui
                    </p>
                </div>

            </div>
        </div>


        {{-- ============================================================
         KALENDER INTERAKTIF
        ============================================================= --}}

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Header Kalender --}}
            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <h3 class="text-base font-semibold tracking-tight text-slate-900">
                            Kalender Kehadiran
                        </h3>
                    </div>

                    <p class="mt-1 text-sm text-slate-500">
                        Pilih tanggal untuk melihat detail absensi pegawai.
                    </p>
                </div>

                <span class="w-fit rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                    {{ $namaBulan }}
                </span>
            </div>

            <div class="p-3 sm:p-5">

                {{-- Legenda Status --}}
                <div class="mb-4 flex flex-wrap gap-x-4 gap-y-2 text-xs text-slate-600">

                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                        Disetujui
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                        Menunggu
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                        Ditolak / Alpha
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-violet-500"></span>
                        Izin
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span>
                        Sakit
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                        Libur
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-orange-500"></span>
                        Belum ditentukan
                    </div>
                </div>

                {{-- Keterangan Indikator --}}
                <div class="mb-4 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-500">
                    <span class="font-bold text-slate-900">P</span> = Pagi
                    <span class="mx-2 text-slate-300">|</span>
                    <span class="font-bold text-slate-900">S</span> = Sore
                    <span class="mx-2 text-slate-300">|</span>
                    Setiap titik menunjukkan status validasi sesi.
                </div>

                {{-- Grid Kalender --}}
                <div class="grid grid-cols-7 gap-1.5 sm:gap-2">

                    {{-- Nama Hari --}}
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                    <div class="py-2 text-center text-[11px] font-semibold uppercase tracking-wide text-slate-500 sm:text-xs">
                        {{ $hari }}
                    </div>
                    @endforeach

                    {{-- Ruang Kosong Sebelum Tanggal Pertama --}}
                    @for($i = 0; $i < $jumlahHariAwal; $i++)
                        <div
                        aria-hidden="true"
                        class="min-h-[76px] rounded-xl border border-transparent bg-slate-50/70 sm:min-h-[100px]">
                </div>
                @endfor

                {{-- Tanggal Kalender --}}
                @for($nomorHari = 1; $nomorHari <= $jumlahHariBulan; $nomorHari++)
                    @php
                    $tanggalString=$tanggalAwal->copy()
                    ->day($nomorHari)
                    ->toDateString();

                    $itemHari = $kalenderByDate->get($tanggalString);

                    $statusHari = $itemHari['status'] ?? 'hari_kerja';
                    $labelHari = $itemHari['label_status'] ?? 'Kalender Belum Tersedia';

                    $jenisHari = $itemHari['jenis_hari'] ?? null;

                    if ($jenisHari === 'belum_ditentukan') {
                    $statusHari = 'belum_ditentukan';
                    $labelHari = 'Belum Ditentukan';
                    }

                    $kelasStatus = $statusClasses[$statusHari]
                    ?? $statusClasses['hari_kerja'];

                    $isHariIni = $tanggalString === $hariIni;

                    $sesiHari = $itemHari['sesi'] ?? collect();

                    $sesiPagi = $sesiHari->firstWhere('sesi', 'pagi');
                    $sesiSore = $sesiHari->firstWhere('sesi', 'sore');

                    $statusPagi = $sesiPagi?->status_validasi;
                    $statusSore = $sesiSore?->status_validasi;

                    $dotPagi = $statusDotSesi[$statusPagi ?? ''] ?? null;
                    $dotSore = $statusDotSesi[$statusSore ?? ''] ?? null;

                    $adaCatatanIzin = isset($itemHari['izin'])
                    && $itemHari['izin']->isNotEmpty();

                    $dotKhusus = match($statusHari) {
                    'libur' => 'bg-blue-500',
                    'belum_ditentukan' => 'bg-orange-500',
                    'izin', 'izin_sesi', 'izin_sakit', 'izin_sakit_sesi' => 'bg-violet-500',
                    'sakit', 'sakit_sesi' => 'bg-sky-500',
                    'alpha', 'ditolak' => 'bg-rose-500',
                    default => 'bg-slate-400',
                    };

                    $adaIndikatorKhusus = !$sesiPagi && !$sesiSore
                    && ($statusHari !== 'hari_kerja' || $adaCatatanIzin);

                    $isTerpilih = $tanggalString === $tanggalTerpilihAwal;
                    @endphp

                    <div>
                        <button
                            type="button"
                            class="calendar-date-button group flex min-h-[76px] w-full flex-col rounded-xl border p-2 text-left transition duration-150 hover:border-slate-400 hover:shadow-sm focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-1 sm:min-h-[100px] sm:p-3
                            {{ $kelasStatus }}
                            {{ $isHariIni ? 'ring-2 ring-slate-900 ring-offset-1' : '' }}
                            {{ $isTerpilih ? 'calendar-date-active border-slate-900 bg-slate-900/5' : '' }}"
                            data-date="{{ $tanggalString }}"
                            aria-label="Lihat detail tanggal {{ $tanggalString }}">

                            {{-- Nomor Tanggal --}}
                            <div class="flex w-full items-start justify-between gap-1">
                                <span class="text-sm font-bold">
                                    {{ $nomorHari }}
                                </span>

                                @if($isHariIni)
                                <span class="rounded-md bg-slate-900 px-1.5 py-0.5 text-[8px] font-bold text-white sm:text-[9px]">
                                    Hari ini
                                </span>
                                @endif
                            </div>

                            {{-- Indikator Status --}}
                            <div class="mt-auto w-full pt-2">

                                {{-- Indikator Pagi dan Sore --}}
                                @if($sesiPagi || $sesiSore)
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center gap-1">
                                        <span class="text-[9px] font-bold text-slate-600 opacity-80">P</span>
                                        <span class="h-2 w-2 rounded-full {{ $dotPagi ?? 'bg-slate-300' }}"></span>
                                    </div>

                                    <div class="flex items-center gap-1">
                                        <span class="text-[9px] font-bold text-slate-600 opacity-80">S</span>
                                        <span class="h-2 w-2 rounded-full {{ $dotSore ?? 'bg-slate-300' }}"></span>
                                    </div>
                                </div>

                                @elseif($adaIndikatorKhusus)
                                <div class="flex items-center gap-1.5">
                                    <span class="h-2 w-2 shrink-0 rounded-full {{ $dotKhusus }}"></span>
                                    <span class="truncate text-[9px] font-semibold text-slate-700 sm:text-[10px]">
                                        {{ $labelHari }}
                                    </span>
                                </div>

                                @else
                                <span class="text-[9px] text-slate-400">
                                    -
                                </span>
                                @endif

                                {{-- Keterangan Hari --}}
                                @if($itemHari && $itemHari['keterangan_hari'])
                                <p
                                    class="mt-1 hidden truncate text-[10px] text-slate-500 sm:block"
                                    title="{{ $itemHari['keterangan_hari'] }}">
                                    {{ $itemHari['keterangan_hari'] }}
                                </p>
                                @endif

                            </div>
                        </button>
                    </div>
                    @endfor

            </div>

            {{-- Informasi Kalender Belum Tersedia --}}
            @unless($kalenderTersedia)
            <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50/60 p-3">
                <span class="mt-0.5 text-amber-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                    </svg>
                </span>

                <p class="text-xs leading-relaxed text-amber-800">
                    Status tanggal belum dapat dipastikan karena kalender kerja
                    pada periode ini belum tersedia.
                </p>
            </div>
            @endunless

        </div>
    </div>


    {{-- ============================================================
         PANEL DETAIL TANGGAL TERPILIH
    ============================================================= --}}
    <section id="panelDetailHarian"
        class="scroll-mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-100 p-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900">
                        Detail Absensi Harian
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Rincian absensi berdasarkan tanggal yang dipilih.
                    </p>
                </div>

                <span id="tanggalDetailLabel"
                    class="w-fit rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-600">
                    Pilih tanggal
                </span>
            </div>
        </div>

        <div id="detailHarianContent" class="p-5">
            <div class="py-8 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="1.8"
                            d="M8 7V3m8 4V3M4 11h16M5 21h14a1 1 0 001-1V6a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z" />
                    </svg>
                </div>

                <p class="mt-3 text-sm font-semibold text-gray-700">
                    Pilih tanggal pada kalender
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    Detail absensi akan ditampilkan di bagian ini.
                </p>
            </div>
        </div>
    </section>

    {{-- ============================================================
         TEMPLATE DETAIL PER TANGGAL
         Template disembunyikan dan ditampilkan melalui JavaScript.
    ============================================================= --}}
    <div class="hidden" aria-hidden="true">

        @foreach($kalenderHari as $hari)
        @php
        $tanggalDetail = $hari['tanggal'];
        $statusDetail = $hari['status'];

        $jenisHariDetail = $hari['jenis_hari'] ?? null;

        if ($jenisHariDetail === 'belum_ditentukan') {
        $statusDetail = 'belum_ditentukan';
        }

        $kelasDetail = $statusClasses[$statusDetail]
        ?? $statusClasses['hari_kerja'];

        $labelDetail = $jenisHariDetail === 'belum_ditentukan'
        ? 'Belum Ditentukan'
        : $hari['label_status'];

        $sesiDetailPagi = $hari['sesi']->firstWhere('sesi', 'pagi');
        $sesiDetailSore = $hari['sesi']->firstWhere('sesi', 'sore');

        $adaDetailTanggal = $hari['absensi']
        || $hari['izin']->isNotEmpty()
        || in_array($statusDetail, ['libur', 'belum_ditentukan']);
        @endphp

        <template id="detail-{{ $hari['tanggal_string'] }}">
            <div class="space-y-5">

                {{-- Ringkasan status tanggal --}}
                <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-500">
                            Status kalender
                        </p>

                        <p class="mt-1 text-sm font-bold text-gray-900">
                            {{ $tanggalDetail->translatedFormat('l, d F Y') }}
                        </p>

                        @if($hari['keterangan_hari'])
                        <p class="mt-1 text-xs text-gray-500">
                            {{ $hari['keterangan_hari'] }}
                        </p>
                        @endif
                    </div>

                    <span class="inline-flex w-fit items-center rounded-full border px-3 py-1.5 text-xs font-semibold {{ $kelasDetail }}">
                        {{ $labelDetail }}
                    </span>
                </div>

                {{-- Ringkasan dua sesi --}}
                <div>
                    <div class="mb-3">
                        <h4 class="text-sm font-bold text-gray-900">
                            Status Sesi Absensi
                        </h4>

                        <p class="mt-1 text-xs text-gray-500">
                            Validasi sesi pagi dan sore ditampilkan secara terpisah.
                        </p>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">

                        @foreach([
                        ['nama' => 'Pagi', 'data' => $sesiDetailPagi],
                        ['nama' => 'Sore', 'data' => $sesiDetailSore],
                        ] as $ringkasanSesi)
                        @php
                        $dataSesi = $ringkasanSesi['data'];

                        $statusRingkasan = $dataSesi
                        ? $dataSesi->status_validasi
                        : 'Belum Ada Pengajuan';

                        $kelasRingkasan = match($statusRingkasan) {
                        'Disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                        'Menunggu Persetujuan' => 'border-amber-200 bg-amber-50 text-amber-700',
                        'Ditolak' => 'border-red-200 bg-red-50 text-red-700',
                        default => 'border-gray-200 bg-gray-50 text-gray-500',
                        };
                        @endphp

                        <div class="rounded-xl border p-4 {{ $kelasRingkasan }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold">
                                    Sesi {{ $ringkasanSesi['nama'] }}
                                </span>

                                <span class="h-2 w-2 rounded-full {{ $dataSesi ? ($statusDotSesi[$dataSesi->status_validasi] ?? 'bg-gray-400') : 'bg-gray-300' }}"></span>
                            </div>

                            <p class="mt-2 text-sm font-bold">
                                {{ $statusLabelSesi[$statusRingkasan] ?? $statusRingkasan }}
                            </p>

                            <p class="mt-1 text-xs opacity-80">
                                {{ $dataSesi ? $formatWaktu($dataSesi->waktu_absen) : 'Belum ada pengajuan absensi' }}
                            </p>
                        </div>
                        @endforeach

                    </div>
                </div>

                {{-- Detail setiap sesi --}}
                @if($hari['sesi']->isNotEmpty())
                <div>
                    <h4 class="mb-3 text-sm font-bold text-gray-900">
                        Informasi Pengajuan Absensi
                    </h4>

                    <div class="space-y-4">
                        @foreach($hari['sesi'] as $sesi)
                        @php
                        $statusValidasi = $sesi->status_validasi ?? 'Tidak diketahui';

                        $kelasValidasi = $statusSesiClasses[$statusValidasi]
                        ?? 'bg-gray-100 text-gray-600';
                        @endphp

                        <div class="overflow-hidden rounded-xl border border-gray-200">

                            <div class="flex flex-col gap-2 border-b border-gray-100 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
                                        Sesi {{ ucfirst($sesi->sesi) }}
                                    </p>

                                    <p class="mt-1 text-xl font-bold text-gray-900">
                                        {{ $formatWaktu($sesi->waktu_absen) }}
                                    </p>
                                </div>

                                <span class="w-fit rounded-full px-3 py-1 text-[11px] font-semibold {{ $kelasValidasi }}">
                                    {{ $statusValidasi }}
                                </span>
                            </div>

                            <div class="space-y-3 p-4">

                                {{-- Proyek --}}
                                @if($sesi->proyek)
                                <div class="flex flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4">
                                    <span class="text-xs text-gray-500">Proyek</span>

                                    <span class="text-xs font-semibold text-gray-800 sm:text-right">
                                        {{ $sesi->proyek->nama_proyek }}
                                    </span>
                                </div>
                                @endif

                                {{-- Keterangan tugas --}}
                                @if($sesi->keterangan_tugas)
                                <div>
                                    <p class="text-xs text-gray-500">
                                        Keterangan Tugas
                                    </p>

                                    <p class="mt-1 text-sm leading-relaxed text-gray-800">
                                        {{ $sesi->keterangan_tugas }}
                                    </p>
                                </div>
                                @endif

                                {{-- Keterlambatan --}}
                                @if(($sesi->terlambat_menit ?? 0) > 0)
                                <div class="flex justify-between gap-3">
                                    <span class="text-xs text-gray-500">Keterlambatan</span>

                                    <span class="text-xs font-semibold text-orange-600">
                                        {{ $formatMenit($sesi->terlambat_menit) }}
                                    </span>
                                </div>
                                @endif

                                {{-- Lembur --}}
                                @if(($sesi->durasi_lembur_menit ?? 0) > 0)
                                <div class="flex justify-between gap-3">
                                    <span class="text-xs text-gray-500">Durasi Lembur</span>

                                    <span class="text-xs font-semibold text-indigo-600">
                                        {{ $formatMenit($sesi->durasi_lembur_menit) }}
                                    </span>
                                </div>
                                @endif

                                @if($sesi->keterangan_lembur)
                                <div>
                                    <p class="text-xs text-gray-500">
                                        Keterangan Lembur
                                    </p>

                                    <p class="mt-1 text-sm leading-relaxed text-gray-800">
                                        {{ $sesi->keterangan_lembur }}
                                    </p>
                                </div>
                                @endif

                                {{-- GPS --}}
                                <div class="border-t border-gray-100 pt-3">
                                    <p class="mb-2 text-xs font-bold text-gray-700">
                                        Informasi GPS
                                    </p>

                                    <div class="space-y-2">
                                        <div class="flex justify-between gap-3">
                                            <span class="text-xs text-gray-500">Status GPS</span>

                                            <span class="text-xs font-medium text-gray-800">
                                                {{ $sesi->status_gps === 'tersedia' ? 'Tersedia' : 'Tidak tersedia' }}
                                            </span>
                                        </div>

                                        @if($sesi->status_gps === 'tersedia')
                                        <div class="flex justify-between gap-3">
                                            <span class="text-xs text-gray-500">Akurasi GPS</span>

                                            <span class="text-xs font-medium text-gray-800">
                                                {{ $sesi->akurasi_gps ? $sesi->akurasi_gps . ' meter' : '-' }}
                                            </span>
                                        </div>

                                        @if($sesi->latitude && $sesi->longitude)
                                        <div class="flex flex-wrap justify-between gap-2">
                                            <span class="text-xs text-gray-500">Koordinat</span>

                                            <span class="text-xs font-medium text-gray-800">
                                                {{ $sesi->latitude }}, {{ $sesi->longitude }}
                                            </span>
                                        </div>

                                        <a
                                            href="https://www.google.com/maps?q={{ $sesi->latitude }},{{ $sesi->longitude }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-[#0c2340] hover:underline">
                                            Lihat lokasi di peta
                                        </a>
                                        @endif
                                        @elseif($sesi->alasan_gps_gagal)
                                        <div>
                                            <p class="text-xs text-gray-500">
                                                Alasan GPS tidak tersedia
                                            </p>

                                            <p class="mt-1 text-sm text-gray-800">
                                                {{ $sesi->alasan_gps_gagal }}
                                            </p>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Validator --}}
                                <div class="border-t border-gray-100 pt-3">
                                    @if($sesi->validator)
                                    <div class="flex justify-between gap-3">
                                        <span class="text-xs text-gray-500">Validator terakhir</span>

                                        <span class="text-right text-xs font-medium text-gray-800">
                                            {{ $sesi->validator->name }}
                                        </span>
                                    </div>
                                    @endif

                                    @if($sesi->divalidasi_pada)
                                    <div class="mt-2 flex justify-between gap-3">
                                        <span class="text-xs text-gray-500">Waktu validasi terakhir</span>

                                        <span class="text-right text-xs font-medium text-gray-800">
                                            {{ $sesi->divalidasi_pada->format('d/m/Y H:i') }}
                                        </span>
                                    </div>
                                    @endif

                                    @if($sesi->catatan_validasi)
                                    <div class="mt-3 rounded-lg bg-gray-50 p-3">
                                        <p class="text-xs font-semibold text-gray-700">
                                            Catatan Validasi
                                        </p>

                                        <p class="mt-1 text-xs leading-relaxed text-gray-600">
                                            {{ $sesi->catatan_validasi }}
                                        </p>
                                    </div>
                                    @endif
                                </div>

                                {{-- Foto absensi --}}
                                @if($sesi->foto || $sesi->foto_watermark)
                                <div class="border-t border-gray-100 pt-3">
                                    <p class="mb-2 text-xs font-bold text-gray-700">
                                        Dokumentasi Foto Absensi
                                    </p>

                                    <div class="flex flex-wrap gap-3">
                                        @if($sesi->foto)
                                        <a href="{{ asset('storage/' . $sesi->foto) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-[#0c2340] transition hover:bg-gray-50">
                                            Lihat foto asli
                                        </a>
                                        @endif

                                        @if($sesi->foto_watermark)
                                        <a href="{{ asset('storage/' . $sesi->foto_watermark) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-[#0c2340] transition hover:bg-gray-50">
                                            Lihat foto watermark
                                        </a>
                                        @endif
                                    </div>
                                </div>
                                @endif

                                {{-- Riwayat validasi --}}
                                @if($sesi->riwayatValidasi->isNotEmpty())
                                <div class="border-t border-gray-100 pt-3">
                                    <details class="group/history">
                                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                                            <span class="text-xs font-bold text-gray-800">
                                                Riwayat Validasi ({{ $sesi->riwayatValidasi->count() }})
                                            </span>

                                            <svg class="h-4 w-4 text-gray-400 transition group-open/history:rotate-180"
                                                fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </summary>

                                        <div class="mt-3 space-y-3">
                                            @foreach($sesi->riwayatValidasi->sortBy('divalidasi_pada') as $riwayat)
                                            <div class="border-l-2 border-gray-200 pl-3">
                                                <p class="text-xs font-semibold text-gray-800">
                                                    {{ $riwayat->validator->name ?? 'Pengguna tidak diketahui' }}

                                                    <span class="font-normal text-gray-500">
                                                        — {{ $riwayat->aksi }}
                                                    </span>
                                                </p>

                                                <p class="mt-1 text-[11px] text-gray-400">
                                                    {{ $riwayat->divalidasi_pada
                                                                            ? $riwayat->divalidasi_pada->format('d/m/Y H:i')
                                                                            : '-' }}
                                                </p>

                                                @if($riwayat->catatan)
                                                <p class="mt-1 text-xs leading-relaxed text-gray-600">
                                                    {{ $riwayat->catatan }}
                                                </p>
                                                @endif
                                            </div>
                                            @endforeach
                                        </div>
                                    </details>
                                </div>
                                @endif

                                {{-- Riwayat koreksi --}}
                                @if($sesi->riwayatKoreksi->isNotEmpty())
                                <div class="border-t border-gray-100 pt-3">
                                    <details class="group/correction">
                                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                                            <span class="text-xs font-bold text-gray-800">
                                                Riwayat Koreksi ({{ $sesi->riwayatKoreksi->count() }})
                                            </span>

                                            <svg class="h-4 w-4 text-gray-400 transition group-open/correction:rotate-180"
                                                fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </summary>

                                        <div class="mt-3 space-y-3">
                                            @foreach($sesi->riwayatKoreksi->sortBy('dikoreksi_pada') as $koreksi)
                                            <div class="rounded-lg border border-amber-100 bg-amber-50/50 p-3">
                                                <div class="flex flex-wrap justify-between gap-2">
                                                    <p class="text-xs font-semibold text-gray-800">
                                                        Koreksi data
                                                    </p>

                                                    <p class="text-[11px] text-gray-500">
                                                        {{ $koreksi->dikoreksi_pada
                                                                                ? $koreksi->dikoreksi_pada->format('d/m/Y H:i')
                                                                                : '-' }}
                                                    </p>
                                                </div>

                                                <p class="mt-2 text-xs text-gray-600">
                                                    ID pengguna yang mengoreksi:
                                                    {{ $koreksi->dikoreksi_oleh }}
                                                </p>

                                                <p class="mt-2 text-xs font-semibold text-gray-700">
                                                    Alasan koreksi
                                                </p>

                                                <p class="mt-1 text-xs leading-relaxed text-gray-600">
                                                    {{ $koreksi->alasan_koreksi }}
                                                </p>

                                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                                    <div>
                                                        <p class="mb-1 text-[11px] font-bold text-gray-600">
                                                            Data Sebelum
                                                        </p>

                                                        <pre class="overflow-x-auto rounded-lg bg-white p-2 text-[10px] leading-relaxed text-gray-600">{{ json_encode($koreksi->data_sebelum, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                    </div>

                                                    <div>
                                                        <p class="mb-1 text-[11px] font-bold text-gray-600">
                                                            Data Sesudah
                                                        </p>

                                                        <pre class="overflow-x-auto rounded-lg bg-white p-2 text-[10px] leading-relaxed text-gray-600">{{ json_encode($koreksi->data_sesudah, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                    </div>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </details>
                                </div>
                                @endif

                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Izin dan sakit --}}
                @if($hari['izin']->isNotEmpty())
                <div>
                    <h4 class="mb-3 text-sm font-bold text-gray-900">
                        Catatan Izin dan Sakit
                    </h4>

                    <div class="space-y-3">
                        @foreach($hari['izin'] as $catatanIzin)
                        @php
                        $kelasIzin = $catatanIzin->jenis === 'Sakit'
                        ? 'bg-sky-100 text-sky-700'
                        : 'bg-violet-100 text-violet-700';
                        @endphp

                        <div class="rounded-xl border border-gray-200 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $kelasIzin }}">
                                    {{ $catatanIzin->jenis }}
                                </span>

                                <span class="text-xs text-gray-500">
                                    {{ $catatanIzin->sesi
                                                    ? 'Sesi ' . ucfirst($catatanIzin->sesi)
                                                    : 'Sehari penuh' }}
                                </span>
                            </div>

                            @if($catatanIzin->alasan)
                            <p class="mt-3 text-sm leading-relaxed text-gray-700">
                                {{ $catatanIzin->alasan }}
                            </p>
                            @endif

                            <div class="mt-3 flex flex-col gap-1 border-t border-gray-100 pt-3 text-[11px] text-gray-400 sm:flex-row sm:justify-between">
                                <span>
                                    Dicatat oleh:
                                    {{ $catatanIzin->pencatat->name ?? 'Tidak diketahui' }}
                                </span>

                                <span>
                                    {{ $catatanIzin->dicatat_pada
                                                    ? $catatanIzin->dicatat_pada->format('d/m/Y H:i')
                                                    : '-' }}
                                </span>
                            </div>

                            @if($catatanIzin->bukti)
                            <a href="{{ asset('storage/' . $catatanIzin->bukti) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-3 inline-flex text-xs font-semibold text-[#0c2340] hover:underline">
                                Lihat bukti izin/sakit
                            </a>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Hari libur --}}
                @if($statusDetail === 'libur')
                <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                    <p class="text-sm font-bold text-blue-800">
                        Hari Libur
                    </p>

                    <p class="mt-1 text-sm leading-relaxed text-blue-700">
                        {{ $hari['keterangan_hari'] ?: 'Tidak ada keterangan tambahan.' }}
                    </p>
                </div>
                @endif

                {{-- Belum ditentukan --}}
                @if($jenisHariDetail === 'belum_ditentukan')
                <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
                    <p class="text-sm font-bold text-orange-800">
                        Jadwal belum ditentukan
                    </p>

                    <p class="mt-1 text-sm leading-relaxed text-orange-700">
                        Tanggal ini belum ditetapkan sebagai hari kerja atau hari libur.
                        Status kehadiran tidak dapat disimpulkan dari tanggal ini.
                    </p>
                </div>
                @endif

                {{-- Tidak ada aktivitas --}}
                @if(!$adaDetailTanggal)
                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 p-5 text-center">
                    <p class="text-sm font-semibold text-gray-700">
                        Belum Ada Pengajuan Absensi
                    </p>

                    <p class="mt-1 text-xs leading-relaxed text-gray-500">
                        Tidak terdapat pengajuan absensi maupun catatan izin/sakit
                        pada tanggal ini.
                    </p>
                </div>
                @endif

            </div>
        </template>
        @endforeach

    </div>

    </div>
    @endsection

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tombolTanggal = document.querySelectorAll('.calendar-date-button');
            const kontenDetail = document.getElementById('detailHarianContent');
            const labelTanggal = document.getElementById('tanggalDetailLabel');
            const panelDetail = document.getElementById('panelDetailHarian');

            if (!tombolTanggal.length || !kontenDetail || !labelTanggal) {
                return;
            }

            function formatTanggal(tanggal) {
                const date = new Date(tanggal + 'T00:00:00');

                return new Intl.DateTimeFormat('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                }).format(date);
            }

            function pilihTanggal(tombol, scrollKeDetail = false) {
                const tanggal = tombol.dataset.date;

                if (!tanggal) {
                    return;
                }

                // Hilangkan tampilan tanggal terpilih sebelumnya.
                tombolTanggal.forEach(function(item) {
                    item.classList.remove(
                        'calendar-date-active',
                        'border-[#0c2340]',
                        'bg-[#0c2340]/5'
                    );
                });

                // Tandai tanggal yang sedang dipilih.
                tombol.classList.add(
                    'calendar-date-active',
                    'border-[#0c2340]',
                    'bg-[#0c2340]/5'
                );

                // Ambil template detail berdasarkan tanggal.
                const template = document.getElementById('detail-' + tanggal);

                if (template) {
                    kontenDetail.replaceChildren(
                        template.content.cloneNode(true)
                    );
                } else {
                    kontenDetail.innerHTML = `
                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 p-6 text-center">
                    <p class="text-sm font-semibold text-gray-700">
                        Detail belum tersedia
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        Data kalender atau absensi untuk tanggal ini belum tersedia.
                    </p>
                </div>
            `;
                }

                labelTanggal.textContent = formatTanggal(tanggal);

                if (scrollKeDetail) {
                    panelDetail.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }

            // Klik tanggal pada kalender.
            tombolTanggal.forEach(function(tombol) {
                tombol.addEventListener('click', function() {
                    pilihTanggal(tombol, true);
                });
            });

            // Pilih tanggal awal ketika halaman pertama kali dibuka.
            const tanggalAwal = @json($tanggalTerpilihAwal);

            const tombolAwal = document.querySelector(
                '.calendar-date-button[data-date="' + tanggalAwal + '"]'
            );

            if (tombolAwal) {
                pilihTanggal(tombolAwal, false);
            } else {
                const tombolPertama = tombolTanggal[0];

                if (tombolPertama) {
                    pilihTanggal(tombolPertama, false);
                }
            }
        });
    </script>
    @endpush