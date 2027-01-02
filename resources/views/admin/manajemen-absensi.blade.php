@extends('layouts.admin')

@section('title', 'Manajemen Absensi')

@section('content')
@php
$mode = $mode ?? request('mode', 'harian');
$tanggalFilter = $tanggalFilter ?? request('filter_tanggal', now()->format('Y-m-d'));
$bulanFilter = $bulanFilter ?? now()->format('Y-m');

$isAdmin = auth()->check() && in_array(auth()->user()->role, ['admin', 'super_admin']);

$namaSesi = [
'pagi' => 'Absensi Pagi',
'sore' => 'Absensi Sore',
];

/*
|--------------------------------------------------------------------------
| FORMAT DURASI
|--------------------------------------------------------------------------
*/

$formatDurasi = function ($menit) {
$menit = max(0, (int) $menit);

if ($menit === 0) {
return '-';
}

$jam = intdiv($menit, 60);
$sisaMenit = $menit % 60;

if ($jam > 0 && $sisaMenit > 0) {
return "{$jam} jam {$sisaMenit} menit";
}

if ($jam > 0) {
return "{$jam} jam";
}

return "{$sisaMenit} menit";
};

/*
|--------------------------------------------------------------------------
| HITUNG LEMBUR
|--------------------------------------------------------------------------
*/

$hitungLembur = function ($sesi) {
if (!$sesi || !$sesi->waktu_absen) {
return 0;
}

$waktuAbsen = $sesi->waktu_absen;
$batasLembur = $waktuAbsen->copy()->setTime(18, 0, 0);

if ($waktuAbsen->lessThanOrEqualTo($batasLembur)) {
return 0;
}

return $batasLembur->diffInMinutes($waktuAbsen);
};

/*
|--------------------------------------------------------------------------
| BADGE STATUS
|--------------------------------------------------------------------------
*/

$badgeValidasi = function ($status) {
return match ($status) {
'Disetujui' => 'bg-emerald-50 text-emerald-700',
'Ditolak' => 'bg-rose-50 text-rose-700',
'Menunggu Persetujuan' => 'bg-amber-50 text-amber-700',
default => 'bg-slate-100 text-slate-600',
};
};

$badgeStatusHarian = function ($status) {
return match ($status) {
'Full' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
'Setengah Hari' => 'bg-amber-50 text-amber-700 ring-amber-100',
'Alfa' => 'bg-rose-50 text-rose-700 ring-rose-100',
default => 'bg-slate-100 text-slate-600 ring-slate-200',
};
};

/*
|--------------------------------------------------------------------------
| ANTREAN VALIDASI BERDASARKAN DATA ABSENSI HARIAN
|--------------------------------------------------------------------------
|
| Satu data AbsensiKaryawan mewakili satu karyawan pada satu tanggal.
| Data dimasukkan ke antrean jika minimal ada satu sesi yang menunggu
| persetujuan.
|
| Dengan cara ini, sesi pagi dan sore tetap dapat ditampilkan bersama,
| meskipun salah satunya sudah disetujui atau ditolak.
|
*/

$antreanValidasi = $absensiHarian
->filter(function ($absensi) {
return $absensi->sesiAbsensi->contains(function ($sesi) {
return $sesi->status_validasi === 'Menunggu Persetujuan';
});
})
->values();

$totalSesiMenunggu = $sesiMenunggu->count();
@endphp

<div class="min-h-screen space-y-6  p-1 sm:p-2">

    {{-- ========================================================= --}}
    {{-- HEADER DAN STATISTIK --}}
    {{-- ========================================================= --}}

    <section class="relative isolate overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    {{-- HEADER --}}
    <div class="relative isolate overflow-hidden border-b border-slate-100">

        {{-- BACKGROUND IMAGE --}}
        <div class="absolute inset-0 bg-cover bg-center opacity-[0.06]"
            style="background-image: url('{{ asset('images/flower-mkp.jpg') }}');">
        </div>
        {{-- WHITE OVERLAY --}}
        <div class="absolute inset-0 bg-white/90"></div>
        {{-- GRID OVERLAY --}}
        <div class="absolute inset-0 opacity-[0.025]"
            style="background-image: linear-gradient(to right, #64748b 1px, transparent 1px), linear-gradient(to bottom, #64748b 1px, transparent 1px); background-size: 32px 32px;">
        </div>

        {{-- HEADER CONTENT --}}
        <div class="relative flex flex-col gap-5 px-5 py-6 sm:px-8 sm:py-8 lg:flex-row lg:items-center lg:justify-between">

            {{-- IDENTITAS HALAMAN --}}
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <span class="h-2 w-2 shrink-0 rounded-full bg-green-500"></span>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">
                        Administrasi & Pengelolaan Kehadiran
                    </p>
                </div>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                    Manajemen Absensi
                </h1>
                <p class="mt-1.5 max-w-xl text-sm leading-6 text-slate-500 sm:text-[15px]">
                    Kelola dan pantau kehadiran, keterlambatan, serta lembur karyawan secara terpusat.
                </p>
            </div>

            {{-- INFORMASI PERIODE --}}
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white/90 px-4 py-3 shadow-sm backdrop-blur-sm lg:min-w-[230px]">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="16" rx="2" />
                        <path d="M16 3v4M8 3v4M3 10h18" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Periode Tampilan
                    </p>
                    <p class="mt-1 truncate text-sm font-semibold text-slate-800">
                        {{ $mode === 'harian'
                            ? \Illuminate\Support\Carbon::parse($tanggalFilter)->translatedFormat('d F Y')
                            : \Illuminate\Support\Carbon::createFromFormat('Y-m', $bulanFilter)->translatedFormat('F Y') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- RINGKASAN STATISTIK --}}
    <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4 sm:gap-4 sm:p-5">

        {{-- MENUNGGU VALIDASI --}}
        <div class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-amber-200 hover:shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-slate-500 sm:text-sm">
                    Menunggu Validasi
                </p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                {{ number_format($totalSesiMenunggu) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Sesi perlu diperiksa
            </p>
        </div>

        {{-- FULL DAY --}}
        <div class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-emerald-200 hover:shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-slate-500 sm:text-sm">
                    Full Day
                </p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="m5 12 4 4L19 6" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                {{ number_format($totalFull ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Kehadiran penuh
            </p>
        </div>

        {{-- SETENGAH HARI --}}
        <div class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-blue-200 hover:shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-slate-500 sm:text-sm">
                    Setengah Hari
                </p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a9 9 0 1 0 0 18V3Z" />
                        <path d="M12 3a9 9 0 0 1 9 9h-9V3Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                {{ number_format($totalSetengahHari ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Kehadiran sebagian
            </p>
        </div>

        {{-- TERLAMBAT --}}
        <div class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-rose-200 hover:shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-slate-500 sm:text-sm">
                    Terlambat
                </p>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                {{ number_format($totalTerlambat ?? 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Absensi pagi lewat 09.00
            </p>
        </div>
    </div>
</section>


    {{-- ========================================================= --}}
    {{-- NOTIFIKASI --}}
    {{-- ========================================================= --}}

    @if(session('success'))
    <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <span class="font-medium">{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-semibold">Ada data yang perlu diperiksa:</p>

        <ul class="mt-1 list-inside list-disc">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- ========================================================= --}}
    {{-- NAVIGASI --}}
    {{-- ========================================================= --}}

    <div class="inline-flex w-full rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm sm:w-auto">
        <a href="{{ route('admin.absensi.index', ['mode' => 'harian']) }}"
            class="flex flex-1 items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold transition sm:flex-none
           {{ $mode === 'harian' ? 'bg-[#0c2340] text-white shadow-md shadow-slate-900/10' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
            Absensi Harian
        </a>

        <a href="{{ route('admin.absensi.index', ['mode' => 'bulanan']) }}"
            class="flex flex-1 items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold transition sm:flex-none
           {{ $mode === 'bulanan' ? 'bg-[#0c2340] text-white shadow-md shadow-slate-900/10' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800' }}">
            Riwayat Bulanan
        </a>
    </div>

    @if($mode === 'harian')


    {{-- ===================================================== --}}
    {{-- ANTREAN VALIDASI ABSENSI --}}
    {{-- ===================================================== --}}

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-bold text-slate-900">
                        Antrean Validasi Absensi
                    </h2>

                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                        {{ $antreanValidasi->count() }} Karyawan
                    </span>
                </div>

                <p class="mt-1 text-sm text-slate-500">
                    Periksa absensi pagi dan sore setiap karyawan. Validasi dilakukan secara terpisah untuk setiap sesi.
                </p>
            </div>

            <form action="{{ route('admin.absensi.index') }}" method="GET" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="mode" value="harian">

                <div>
                    <label for="filter_tanggal" class="mb-1.5 block text-xs font-semibold text-slate-500">
                        Tanggal
                    </label>

                    <input id="filter_tanggal"
                        type="date"
                        name="filter_tanggal"
                        value="{{ $tanggalFilter }}"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-[#0c2340] focus:bg-white">
                </div>

                <button type="submit"
                    class="rounded-xl bg-[#0c2340] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#17395f]">
                    Terapkan
                </button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">

            @forelse($antreanValidasi as $absensi)

            @php
            $pegawai = $absensi->pegawai;
            $pagi = $absensi->sesiAbsensi->firstWhere('sesi', 'pagi');
            $sore = $absensi->sesiAbsensi->firstWhere('sesi', 'sore');

            $jumlahMenunggu = $absensi->sesiAbsensi
            ->where('status_validasi', 'Menunggu Persetujuan')
            ->count();

            $jumlahDisetujui = $absensi->sesiAbsensi
            ->where('status_validasi', 'Disetujui')
            ->count();

            $jumlahDitolak = $absensi->sesiAbsensi
            ->where('status_validasi', 'Ditolak')
            ->count();

            $detailId = 'antrean-absensi-' . $absensi->id;
            @endphp

            <article class="p-4 transition hover:bg-slate-50/40 sm:p-5">

                {{-- HEADER KARTU ANTREAN --}}
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                    <div class="flex min-w-0 items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#0c2340] text-sm font-bold text-white">
                            {{ strtoupper(substr($pegawai?->nama ?? 'P', 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-slate-900">
                                    {{ $pegawai?->nama ?? 'Pegawai tidak ditemukan' }}
                                </h3>

                                @if($jumlahMenunggu > 0)
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                    {{ $jumlahMenunggu }} Menunggu
                                </span>
                                @endif
                            </div>

                            <p class="mt-1 text-sm text-slate-500">
                                {{ $pegawai?->jabatan?->nama_jabatan ?? 'Jabatan tidak tersedia' }}
                            </p>

                            <p class="mt-1 text-xs text-slate-400">
                                {{ $absensi->tanggal?->translatedFormat('d F Y') ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 sm:justify-end">

                        @if($jumlahDisetujui > 0)
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700">
                            {{ $jumlahDisetujui }} Disetujui
                        </span>
                        @endif

                        @if($jumlahDitolak > 0)
                        <span class="rounded-full bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700">
                            {{ $jumlahDitolak }} Ditolak
                        </span>
                        @endif

                        <button type="button"
                            class="btn-expand-antrean inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-[#0c2340] hover:bg-slate-50 hover:text-[#0c2340]"
                            data-expand-target="{{ $detailId }}"
                            aria-expanded="false">

                            <span class="label-expand">Periksa Absensi</span>

                            <svg class="icon-expand h-4 w-4 transition-transform"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor">
                                <path d="m6 9 6 6 6-6"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </button>

                    </div>
                </div>

                {{-- DETAIL ANTREAN --}}
                <div id="{{ $detailId }}" class="mt-5 hidden">

                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">
                                Rincian Sesi Absensi
                            </h4>

                            <p class="mt-1 text-xs text-slate-500">
                                Periksa informasi setiap sesi sebelum memberikan keputusan.
                            </p>
                        </div>

                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                            Absensi Pagi & Sore
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">

                        @foreach(['pagi' => $pagi, 'sore' => $sore] as $jenisSesi => $detailSesi)

                        @php
                        $detailLembur = $jenisSesi === 'sore'
                        ? $hitungLembur($detailSesi)
                        : 0;

                        $detailTerlambat = $jenisSesi === 'pagi'
                        ? (int) ($detailSesi?->terlambat_menit ?? 0)
                        : 0;

                        $gpsBermasalah = $detailSesi
                        && in_array($detailSesi->status_gps, [
                        'tidak_tersedia',
                        'gagal',
                        'tidak_valid'
                        ]);

                        $statusSesi = $detailSesi?->status_validasi ?? 'Belum Absen';

                        $koordinatValid = $detailSesi
                        && $detailSesi->latitude !== null
                        && $detailSesi->longitude !== null
                        && is_numeric($detailSesi->latitude)
                        && is_numeric($detailSesi->longitude)
                        && $detailSesi->latitude >= -90
                        && $detailSesi->latitude <= 90
                            && $detailSesi->longitude >= -180
                            && $detailSesi->longitude <= 180;

                                $koordinatMaps=$koordinatValid
                                ? $detailSesi->latitude . ',' . $detailSesi->longitude
                                : null;
                                @endphp

                                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">

                                    {{-- HEADER SESI --}}
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-4 py-3">

                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0c2340] text-xs font-bold text-white">
                                                {{ $jenisSesi === 'pagi' ? 'P' : 'S' }}
                                            </span>

                                            <div>
                                                <p class="text-sm font-bold text-slate-800">
                                                    {{ $namaSesi[$jenisSesi] }}
                                                </p>

                                                <p class="text-xs text-slate-400">
                                                    {{ $jenisSesi === 'pagi' ? 'Sesi pagi' : 'Sesi sore' }}
                                                </p>
                                            </div>
                                        </div>

                                        <span class="rounded-full px-3 py-1.5 text-[11px] font-semibold {{ $detailSesi ? $badgeValidasi($statusSesi) : 'bg-slate-100 text-slate-500' }}">
                                            {{ $statusSesi }}
                                        </span>

                                    </div>

                                    @if($detailSesi)

                                    <div class="space-y-4 p-4">

                                        {{-- WAKTU DAN DURASI --}}
                                        <div class="grid grid-cols-2 gap-3">
                                            <div class="rounded-xl bg-slate-50 p-3">
                                                <p class="text-xs text-slate-500">
                                                    Waktu Absensi
                                                </p>

                                                <p class="mt-1 text-sm font-bold text-slate-800">
                                                    {{ $detailSesi->waktu_absen?->format('H:i:s') ?? '-' }}
                                                </p>
                                            </div>

                                            <div class="rounded-xl bg-slate-50 p-3">
                                                <p class="text-xs text-slate-500">
                                                    {{ $jenisSesi === 'pagi' ? 'Keterlambatan' : 'Durasi Lembur' }}
                                                </p>

                                                <p class="mt-1 text-sm font-bold {{ ($detailTerlambat > 0 || $detailLembur > 0) ? 'text-rose-600' : 'text-slate-800' }}">
                                                    {{ $formatDurasi($jenisSesi === 'pagi' ? $detailTerlambat : $detailLembur) }}
                                                </p>
                                            </div>
                                        </div>

                                        {{-- PROYEK --}}
                                        <div>
                                            <p class="text-xs font-semibold text-slate-500">
                                                Proyek
                                            </p>

                                            <p class="mt-1 text-sm text-slate-800">
                                                {{ $detailSesi->proyek?->nama_proyek ?? '-' }}
                                            </p>
                                        </div>

                                        {{-- KETERANGAN TUGAS --}}
                                        <div>
                                            <p class="text-xs font-semibold text-slate-500">
                                                Keterangan Tugas
                                            </p>

                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">
                                                {{ $detailSesi->keterangan_tugas ?: '-' }}
                                            </p>
                                        </div>

                                        {{-- KETERANGAN LEMBUR --}}
                                        @if($detailSesi->keterangan_lembur)
                                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                                            <p class="text-xs font-semibold text-amber-800">
                                                Keterangan Lembur
                                            </p>

                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900">
                                                {{ $detailSesi->keterangan_lembur }}
                                            </p>
                                        </div>
                                        @endif

                                        {{-- KETERANGAN GPS --}}
                                        @if($gpsBermasalah || $detailSesi->alasan_gps_gagal)
                                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                                            <p class="text-xs font-semibold text-rose-700">
                                                Keterangan GPS
                                            </p>

                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-rose-800">
                                                {{ $detailSesi->alasan_gps_gagal ?: 'Lokasi GPS tidak berhasil diperoleh.' }}
                                            </p>
                                        </div>
                                        @endif

                                        {{-- INFORMASI GPS --}}
                                        <div class="flex flex-wrap items-center gap-2 text-xs">

                                            <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-slate-600">
                                                Akurasi GPS:
                                                {{ $detailSesi->akurasi_gps ? $detailSesi->akurasi_gps . ' meter' : 'Tidak tersedia' }}
                                            </span>

                                            @if($detailSesi->status_gps)
                                            <span class="rounded-lg px-2.5 py-1.5 {{ $gpsBermasalah ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                                                GPS:
                                                {{ ucfirst(str_replace('_', ' ', $detailSesi->status_gps)) }}
                                            </span>
                                            @endif

                                        </div>

                                        {{-- PREVIEW LOKASI GPS --}}
                                        @if($koordinatValid)

                                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">

                                            {{-- HEADER LOKASI --}}
                                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-3 py-3">

                                                <div class="flex min-w-0 items-center gap-2.5">

                                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#0c2340]">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1116 0z" />
                                                            <circle cx="12" cy="10" r="2.5" />
                                                        </svg>
                                                    </span>

                                                    <div class="min-w-0">
                                                        <p class="text-sm font-bold text-slate-800">
                                                            Lokasi Absensi
                                                        </p>

                                                        <p class="truncate text-[11px] text-slate-400">
                                                            {{ $koordinatMaps }}
                                                        </p>
                                                    </div>

                                                </div>

                                                <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">
                                                    GPS Tersimpan
                                                </span>

                                            </div>

                                            {{-- GOOGLE MAPS MINI --}}
                                            <div class="relative h-40 w-full bg-slate-100 sm:h-48">

                                                <iframe
                                                    src="https://maps.google.com/maps?q={{ urlencode($koordinatMaps) }}&z=16&output=embed"
                                                    width="100%"
                                                    height="100%"
                                                    style="border:0;"
                                                    loading="lazy"
                                                    referrerpolicy="no-referrer-when-downgrade"
                                                    allowfullscreen
                                                    title="Lokasi {{ $namaSesi[$jenisSesi] }}">
                                                </iframe>

                                            </div>

                                            {{-- FOOTER LOKASI --}}
                                            <div class="flex flex-wrap items-center justify-between gap-2 bg-white px-3 py-3">

                                                <div class="text-xs text-slate-500">
                                                    Akurasi GPS:
                                                    <span class="font-semibold text-slate-700">
                                                        {{ $detailSesi->akurasi_gps ? $detailSesi->akurasi_gps . ' meter' : 'Tidak tersedia' }}
                                                    </span>
                                                </div>

                                                <a href="https://www.google.com/maps?q={{ urlencode($koordinatMaps) }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-2 rounded-xl bg-[#0c2340] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#17395f]">

                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M14 3h7v7m-10 4L21 3M19 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6" />
                                                    </svg>

                                                    Buka Google Maps
                                                </a>

                                            </div>

                                        </div>

                                        @else

                                        <div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4">

                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-200 text-slate-500">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1116 0z" />
                                                    <path stroke-linecap="round" d="m9 9 6 6m0-6-6 6" />
                                                </svg>
                                            </span>

                                            <div>
                                                <p class="text-sm font-semibold text-slate-600">
                                                    Lokasi tidak tersedia
                                                </p>

                                                <p class="mt-1 text-xs text-slate-400">
                                                    Koordinat GPS tidak tersimpan atau tidak valid pada sesi ini.
                                                </p>
                                            </div>

                                        </div>

                                        @endif

                                        {{-- FOTO --}}
                                        @if($detailSesi->foto)
                                        @php
                                        $fotoTampilan = $detailSesi->foto_watermark ?: $detailSesi->foto;
                                        @endphp

                                        <a href="{{ asset('storage/' . $fotoTampilan) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="block">

                                            <img src="{{ asset('storage/' . $fotoTampilan) }}"
                                                alt="Foto absensi {{ $jenisSesi }}"
                                                class="h-48 w-full rounded-xl border border-slate-200 bg-slate-100 object-cover sm:h-56">

                                            <p class="mt-2 text-center text-xs text-slate-400">
                                                Klik foto untuk memperbesar
                                            </p>
                                        </a>
                                        @else
                                        <div class="flex h-32 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">
                                            Foto tidak tersedia
                                        </div>
                                        @endif

                                        {{-- CATATAN VALIDASI --}}
                                        @if($detailSesi->catatan_validasi)
                                        <div class="rounded-xl bg-slate-50 p-3">
                                            <p class="text-xs font-semibold text-slate-500">
                                                Catatan Validasi
                                            </p>

                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">
                                                {{ $detailSesi->catatan_validasi }}
                                            </p>
                                        </div>
                                        @endif

                                        {{-- RIWAYAT VALIDASI --}}
                                        @if($detailSesi->riwayatValidasi && $detailSesi->riwayatValidasi->isNotEmpty())
                                        <div class="rounded-xl border border-slate-100 p-3">
                                            <p class="text-xs font-semibold text-slate-600">
                                                Riwayat Validasi
                                            </p>

                                            <div class="mt-3 space-y-3">
                                                @foreach($detailSesi->riwayatValidasi as $riwayat)
                                                <div class="border-l-2 border-slate-200 pl-3">
                                                    <p class="text-xs font-semibold text-slate-700">
                                                        {{ $riwayat->status_validasi ?? $riwayat->status ?? 'Riwayat validasi' }}
                                                    </p>

                                                    <p class="mt-1 text-xs text-slate-500">
                                                        {{ $riwayat->validator?->name ?? 'Validator tidak tersedia' }}

                                                        @if($riwayat->created_at)
                                                        · {{ $riwayat->created_at->translatedFormat('d F Y H:i') }}
                                                        @endif
                                                    </p>

                                                    @if($riwayat->catatan)
                                                    <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">
                                                        {{ $riwayat->catatan }}
                                                    </p>
                                                    @endif
                                                </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        @endif

                                        {{-- TINDAKAN VALIDASI PER SESI --}}
                                        @if($isAdmin && $detailSesi->status_validasi === 'Menunggu Persetujuan')

                                        <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">

                                            <form method="POST"
                                                action="{{ route('admin.absensi.tolak', ['sesi' => $detailSesi->id]) }}"
                                                class="form-tolak-sesi">

                                                @csrf

                                                <input type="hidden" name="catatan" value="">

                                                <button type="button"
                                                    class="btn-tolak-sesi rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">
                                                    Tolak Sesi
                                                </button>
                                            </form>

                                            <form method="POST"
                                                action="{{ route('admin.absensi.setujui', ['sesi' => $detailSesi->id]) }}"
                                                class="form-setujui-sesi">

                                                @csrf

                                                <button type="button"
                                                    class="btn-setujui-sesi rounded-xl bg-[#0c2340] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#17395f]">
                                                    Setujui Sesi
                                                </button>
                                            </form>

                                        </div>

                                        @elseif($detailSesi->status_validasi === 'Disetujui')

                                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3">
                                            <p class="text-xs font-semibold text-emerald-700">
                                                Sesi ini sudah disetujui.
                                            </p>

                                            @if($detailSesi->validator)
                                            <p class="mt-1 text-xs text-emerald-600">
                                                Validator:
                                                {{ $detailSesi->validator->name }}
                                            </p>
                                            @endif
                                        </div>

                                        @elseif($detailSesi->status_validasi === 'Ditolak')

                                        <div class="rounded-xl border border-rose-100 bg-rose-50/70 p-3">
                                            <p class="text-xs font-semibold text-rose-700">
                                                Sesi ini telah ditolak.
                                            </p>

                                            <p class="mt-1 text-xs text-rose-600">
                                                Alasan penolakan dapat dilihat pada catatan validasi atau riwayat validasi.
                                            </p>
                                        </div>

                                        @endif

                                    </div>

                                    @else

                                    {{-- BELUM ABSEN --}}
                                    <div class="flex flex-col items-center justify-center px-4 py-12 text-center">

                                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                <circle cx="12" cy="12" r="9" stroke-width="1.7" />
                                                <path d="M12 7v5l3 2" stroke-width="1.7" stroke-linecap="round" />
                                            </svg>
                                        </div>

                                        <p class="mt-3 text-sm font-semibold text-slate-600">
                                            Belum Absen
                                        </p>

                                        <p class="mt-1 text-xs text-slate-400">
                                            Karyawan belum melakukan {{ strtolower($namaSesi[$jenisSesi]) }}.
                                        </p>

                                    </div>

                                    @endif

                                </div>

                                @endforeach

                    </div>

                </div>

            </article>

            @empty

            <div class="px-5 py-14 text-center">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="m5 12 4 4L19 6"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </div>

                <h3 class="mt-4 text-sm font-bold text-slate-800">
                    Tidak ada sesi menunggu validasi
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Belum ada pengajuan absensi yang perlu diperiksa pada tanggal ini.
                </p>

            </div>

            @endforelse

        </div>
    </section>


    {{-- ===================================================== --}}
    {{-- REKAP KEHADIRAN HARIAN --}}
    {{-- ===================================================== --}}


    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        {{-- HEADER TABEL --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">
                        Monitoring Kehadiran
                    </p>
                </div>

                <h2 class="mt-1.5 text-base font-semibold tracking-tight text-slate-900 sm:text-lg">
                    Rekap Kehadiran Harian
                </h2>

                <p class="mt-1 text-sm leading-6 text-slate-500">
                    Pantau absensi pagi, sore, keterlambatan, dan lembur setiap karyawan.
                </p>
            </div>

            <div class="flex items-center gap-2 self-start rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 sm:self-center">
                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="16" rx="2" />
                    <path d="M16 3v4M8 3v4M3 10h18" />
                </svg>

                <span class="text-xs font-medium text-slate-600">
                    {{ \Illuminate\Support\Carbon::parse($tanggalFilter)->translatedFormat('d F Y') }}
                </span>
            </div>
        </div>

        {{-- TABEL KEHADIRAN --}}
        <div class="p-4 sm:p-5">
            <div class="overflow-hidden rounded-xl border border-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-[1050px] w-full divide-y divide-slate-200 text-left">

                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-4 text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Karyawan
                                </th>
                                <th class="px-5 py-4 text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Jabatan
                                </th>
                                <th class="px-5 py-4 text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Absensi Pagi
                                </th>
                                <th class="px-5 py-4 text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Absensi Sore
                                </th>
                                <th class="px-5 py-4 text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Terlambat
                                </th>
                                <th class="px-5 py-4 text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Lembur
                                </th>
                                <th class="px-5 py-4 text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Status Harian
                                </th>
                                <th class="px-5 py-4 text-center text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Detail
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 bg-white">

                            @forelse($absensiHarian as $absensi)

                            @php
                            $pagi = $absensi->sesiAbsensi->firstWhere('sesi', 'pagi');
                            $sore = $absensi->sesiAbsensi->firstWhere('sesi', 'sore');

                            $terlambat = (int) ($pagi?->terlambat_menit ?? 0);
                            $lembur = $hitungLembur($sore);

                            $detailId = 'detail-harian-' . $absensi->id;
                            @endphp

                            <tr class="transition-colors hover:bg-slate-50/80">

                                {{-- KARYAWAN --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-100 text-sm font-bold text-slate-700">
                                            {{ strtoupper(substr($absensi->pegawai?->nama ?? '-', 0, 1)) }}
                                        </div>

                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-800">
                                                {{ $absensi->pegawai?->nama ?? '-' }}
                                            </p>

                                            <p class="mt-1 truncate text-xs text-slate-400">
                                                {{ $absensi->pegawai?->user?->name ?? '' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- JABATAN --}}
                                <td class="px-5 py-4">
                                    <span class="text-sm text-slate-600">
                                        {{ $absensi->pegawai?->jabatan?->nama_jabatan ?? '-' }}
                                    </span>
                                </td>

                                {{-- ABSENSI PAGI & SORE --}}
                                @foreach([$pagi, $sore] as $sesi)
                                <td class="px-5 py-4">
                                    @if($sesi)
                                    <p class="text-sm font-semibold tabular-nums text-slate-800">
                                        {{ $sesi->waktu_absen?->format('H:i') ?? '-' }}
                                    </p>

                                    <p class="mt-1 text-xs font-medium {{ $sesi->status_validasi === 'Disetujui' ? 'text-emerald-600' : ($sesi->status_validasi === 'Ditolak' ? 'text-rose-600' : 'text-amber-600') }}">
                                        {{ $sesi->status_validasi ?? 'Belum divalidasi' }}
                                    </p>
                                    @else
                                    <span class="text-sm text-slate-400">
                                        Belum absen
                                    </span>
                                    @endif
                                </td>
                                @endforeach

                                {{-- TERLAMBAT --}}
                                <td class="px-5 py-4">
                                    @if($terlambat > 0)
                                    <span class="inline-flex whitespace-nowrap rounded-lg border border-rose-100 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold tabular-nums text-rose-700">
                                        {{ $formatDurasi($terlambat) }}
                                    </span>
                                    @else
                                    <span class="text-sm text-slate-400">-</span>
                                    @endif
                                </td>

                                {{-- LEMBUR --}}
                                <td class="px-5 py-4">
                                    @if($lembur > 0)
                                    <span class="inline-flex whitespace-nowrap rounded-lg border border-blue-100 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold tabular-nums text-blue-700">
                                        {{ $formatDurasi($lembur) }}
                                    </span>
                                    @else
                                    <span class="text-sm text-slate-400">-</span>
                                    @endif
                                </td>

                                {{-- STATUS HARIAN --}}
                                <td class="px-5 py-4">
                                    <span class="inline-flex whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset {{ $badgeStatusHarian($absensi->status_harian) }}">
                                        {{ $absensi->status_harian ?: 'Belum Lengkap' }}
                                    </span>
                                </td>

                                {{-- TOMBOL DETAIL --}}
                                <td class="px-5 py-4 text-center">
                                    <button type="button"
                                        class="btn-expand-detail inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:bg-slate-50 hover:text-slate-900"
                                        data-expand-target="{{ $detailId }}"
                                        aria-expanded="false">

                                        <span class="label-expand">Lihat</span>

                                        <svg class="icon-expand h-4 w-4 transition-transform"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="m6 9 6 6 6-6" />
                                        </svg>
                                    </button>
                                </td>

                            </tr>

                            {{-- DETAIL REKAP HARIAN --}}
                            <tr id="{{ $detailId }}" class="hidden bg-slate-50/70">
                                <td colspan="8" class="px-4 py-5 sm:px-6">

                                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">

                                        {{-- HEADER DETAIL --}}
                                        <div class="mb-5 flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                                    <p class="text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">
                                                        Detail Kehadiran
                                                    </p>
                                                </div>

                                                <h3 class="mt-1.5 text-sm font-semibold text-slate-900">
                                                    {{ $absensi->pegawai?->nama ?? '-' }}
                                                </h3>

                                                <p class="mt-1 text-xs text-slate-500">
                                                    {{ $absensi->tanggal?->translatedFormat('d F Y') ?? '-' }}
                                                </p>
                                            </div>

                                            <span class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600">
                                                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.8"
                                                    stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="12" cy="12" r="9" />
                                                    <path d="M12 7v5l3 2" />
                                                </svg>
                                                2 Sesi Absensi
                                            </span>
                                        </div>

                                        {{-- DETAIL SESI --}}
                                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

                                            @foreach(['pagi' => $pagi, 'sore' => $sore] as $jenisSesi => $detailSesi)

                                            @php
                                            $detailLembur = $jenisSesi === 'sore'
                                            ? $hitungLembur($detailSesi)
                                            : 0;

                                            $detailTerlambat = $jenisSesi === 'pagi'
                                            ? (int) ($detailSesi?->terlambat_menit ?? 0)
                                            : 0;

                                            $gpsBermasalah = $detailSesi
                                            && in_array($detailSesi->status_gps, [
                                            'tidak_tersedia',
                                            'gagal',
                                            'tidak_valid'
                                            ]);
                                            @endphp

                                            <div class="overflow-hidden rounded-xl border border-slate-200">

                                                {{-- JUDUL SESI --}}
                                                <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-4 py-3">

                                                    <div class="flex items-center gap-3">
                                                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900 text-xs font-bold text-white">
                                                            {{ $jenisSesi === 'pagi' ? 'P' : 'S' }}
                                                        </span>

                                                        <div>
                                                            <p class="text-sm font-semibold text-slate-800">
                                                                {{ $namaSesi[$jenisSesi] }}
                                                            </p>

                                                            <p class="text-xs text-slate-400">
                                                                {{ $jenisSesi === 'pagi' ? 'Sesi pagi' : 'Sesi sore' }}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    @if($detailSesi)
                                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badgeValidasi($detailSesi->status_validasi) }}">
                                                        {{ $detailSesi->status_validasi ?? 'Menunggu Persetujuan' }}
                                                    </span>
                                                    @else
                                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500">
                                                        Belum Absen
                                                    </span>
                                                    @endif

                                                </div>

                                                @if($detailSesi)

                                                <div class="space-y-4 p-4">

                                                    {{-- WAKTU & DURASI --}}
                                                    <div class="grid grid-cols-2 gap-3">
                                                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                                            <p class="text-xs font-medium text-slate-500">
                                                                Waktu Absensi
                                                            </p>

                                                            <p class="mt-1.5 text-base font-bold tabular-nums text-slate-800">
                                                                {{ $detailSesi->waktu_absen?->format('H:i:s') ?? '-' }}
                                                            </p>
                                                        </div>

                                                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                                            <p class="text-xs font-medium text-slate-500">
                                                                {{ $jenisSesi === 'pagi' ? 'Keterlambatan' : 'Durasi Lembur' }}
                                                            </p>

                                                            <p class="mt-1.5 text-base font-bold tabular-nums {{ ($detailTerlambat > 0 || $detailLembur > 0) ? ($jenisSesi === 'pagi' ? 'text-rose-600' : 'text-blue-700') : 'text-slate-800' }}">
                                                                {{ $formatDurasi($jenisSesi === 'pagi' ? $detailTerlambat : $detailLembur) }}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    {{-- PROYEK --}}
                                                    <div>
                                                        <p class="text-xs font-semibold text-slate-500">
                                                            Proyek
                                                        </p>

                                                        <p class="mt-1 text-sm text-slate-800">
                                                            {{ $detailSesi->proyek?->nama_proyek ?? '-' }}
                                                        </p>
                                                    </div>

                                                    {{-- KETERANGAN TUGAS --}}
                                                    <div>
                                                        <p class="text-xs font-semibold text-slate-500">
                                                            Keterangan Tugas
                                                        </p>

                                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">
                                                            {{ $detailSesi->keterangan_tugas ?: '-' }}
                                                        </p>
                                                    </div>

                                                    {{-- KETERANGAN LEMBUR --}}
                                                    @if($detailSesi->keterangan_lembur)
                                                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                                                        <p class="text-xs font-semibold text-amber-800">
                                                            Keterangan Lembur
                                                        </p>

                                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900">
                                                            {{ $detailSesi->keterangan_lembur }}
                                                        </p>
                                                    </div>
                                                    @endif

                                                    {{-- KETERANGAN GPS --}}
                                                    @if($gpsBermasalah || $detailSesi->alasan_gps_gagal)
                                                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                                                        <p class="text-xs font-semibold text-rose-700">
                                                            Keterangan GPS
                                                        </p>

                                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-rose-800">
                                                            {{ $detailSesi->alasan_gps_gagal ?: 'Lokasi GPS tidak berhasil diperoleh.' }}
                                                        </p>
                                                    </div>
                                                    @endif

                                                    {{-- INFORMASI GPS --}}
                                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                                        <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-slate-600">
                                                            Akurasi GPS:
                                                            {{ $detailSesi->akurasi_gps ? $detailSesi->akurasi_gps . ' meter' : 'Tidak tersedia' }}
                                                        </span>

                                                        @if($detailSesi->status_gps)
                                                        <span class="rounded-lg px-2.5 py-1.5 {{ $gpsBermasalah ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                                                            GPS:
                                                            {{ ucfirst(str_replace('_', ' ', $detailSesi->status_gps)) }}
                                                        </span>
                                                        @endif
                                                    </div>

                                                    {{-- LOKASI --}}
                                                    @if($detailSesi->latitude !== null && $detailSesi->longitude !== null)
                                                    <a href="https://www.google.com/maps?q={{ $detailSesi->latitude }},{{ $detailSesi->longitude }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 transition hover:text-slate-950 hover:underline">

                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.8"
                                                            stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" />
                                                            <circle cx="12" cy="10" r="2.5" />
                                                        </svg>

                                                        Lihat lokasi di Google Maps
                                                    </a>
                                                    @endif

                                                    {{-- FOTO ABSENSI --}}
                                                    @if($detailSesi->foto)
                                                    @php
                                                    $fotoTampilan = $detailSesi->foto_watermark ?: $detailSesi->foto;
                                                    @endphp

                                                    <div>
                                                        <p class="mb-2 text-xs font-semibold text-slate-500">
                                                            Foto Absensi
                                                        </p>

                                                        <a href="{{ asset('storage/' . $fotoTampilan) }}"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="block">

                                                            <img src="{{ asset('storage/' . $fotoTampilan) }}"
                                                                alt="Foto absensi {{ $jenisSesi }}"
                                                                class="h-48 w-full rounded-xl border border-slate-200 bg-slate-100 object-cover transition hover:opacity-95 sm:h-56">

                                                            <p class="mt-2 text-center text-xs text-slate-400">
                                                                Klik foto untuk memperbesar
                                                            </p>
                                                        </a>
                                                    </div>
                                                    @else
                                                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 py-6 text-center">
                                                        <p class="text-xs text-slate-400">
                                                            Foto absensi tidak tersedia
                                                        </p>
                                                    </div>
                                                    @endif

                                                    {{-- CATATAN VALIDASI --}}
                                                    @if($detailSesi->catatan_validasi)
                                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                                        <p class="text-xs font-semibold text-slate-500">
                                                            Catatan Validasi
                                                        </p>

                                                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">
                                                            {{ $detailSesi->catatan_validasi }}
                                                        </p>
                                                    </div>
                                                    @endif

                                                </div>

                                                @else

                                                <div class="px-4 py-10 text-center">
                                                    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.8"
                                                            stroke-linecap="round" stroke-linejoin="round">
                                                            <circle cx="12" cy="12" r="9" />
                                                            <path d="M12 8v4m0 4h.01" />
                                                        </svg>
                                                    </div>

                                                    <p class="mt-3 text-sm font-semibold text-slate-500">
                                                        Belum melakukan absensi
                                                    </p>

                                                    <p class="mt-1 text-xs text-slate-400">
                                                        Data sesi ini belum tersedia.
                                                    </p>
                                                </div>

                                                @endif

                                            </div>

                                            @endforeach

                                        </div>
                                    </div>

                                </td>
                            </tr>

                            @empty

                            <tr>
                                <td colspan="8" class="px-5 py-14 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="1.7"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="5" width="18" height="16" rx="2" />
                                            <path d="M16 3v4M8 3v4M3 10h18" />
                                        </svg>
                                    </div>

                                    <p class="mt-3 text-sm font-semibold text-slate-700">
                                        Belum ada data absensi
                                    </p>

                                    <p class="mt-1 text-xs text-slate-400">
                                        Belum ada data absensi untuk tanggal ini.
                                    </p>
                                </td>
                            </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>
            </div>

            {{-- FOOTER TABEL --}}
            @if($absensiHarian->count() > 0)
            <div class="mt-4 flex flex-col gap-2 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <p>
                    Menampilkan
                    <span class="font-semibold text-slate-600">{{ $absensiHarian->count() }}</span>
                    data karyawan.
                </p>

                <p>
                    Klik tombol <span class="font-semibold text-slate-600">Lihat</span>
                    untuk membuka rincian absensi.
                </p>
            </div>
            @endif

        </div>
    </section>


    @else

    {{-- ===================================================== --}}
    {{-- RIWAYAT ABSENSI BULANAN --}}
    {{-- ===================================================== --}}


    {{-- ===================================================== --}}
    {{-- REKAPITULASI ABSENSI BULANAN --}}
    {{-- ===================================================== --}}

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        {{-- SECTION HEADER --}}
        <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">

            <div>
                <div class="flex items-center gap-2.5">
                    <span class="h-2 w-2 rounded-full bg-green-500"></span>

                    <h2 class="text-base font-semibold tracking-tight text-slate-900 sm:text-lg">
                        Rekapitulasi Absensi Bulanan
                    </h2>
                </div>

                <p class="mt-1.5 text-sm leading-6 text-slate-500">
                    Ringkasan kehadiran, keterlambatan, dan total lembur setiap karyawan.
                </p>
            </div>


            {{-- FILTER & EXPORT --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">

                {{-- FILTER BULAN --}}
                <form action="{{ route('admin.absensi.index') }}"
                    method="GET"
                    class="flex items-end gap-2">

                    <input type="hidden" name="mode" value="bulanan">

                    <div>
                        <label for="filter_bulan"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Periode Bulan
                        </label>

                        <input
                            id="filter_bulan"
                            type="month"
                            name="filter_bulan"
                            value="{{ $bulanFilter }}"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-500 focus:ring-4 focus:ring-slate-100">
                    </div>

                    <button
                        type="submit"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 active:bg-black">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 7h16M7 12h10M10 17h4" />
                        </svg>

                        Terapkan
                    </button>
                </form>


                {{-- EXPORT EXCEL --}}
                <form action="{{ route('admin.absensi.export') }}" method="GET">

                    <input type="hidden" name="filter_bulan" value="{{ $bulanFilter }}">

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 sm:w-auto">

                        <svg class="h-4 w-4 text-emerald-600" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M12 3v12m0 0 4-4m-4 4-4-4" />
                            <path d="M4 17v3h16v-3" />
                        </svg>

                        Export Excel
                    </button>
                </form>

            </div>
        </div>


        {{-- TABLE DESCRIPTION --}}
        <div class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">

            <div>
                <h3 class="text-sm font-semibold text-slate-800">
                    Daftar Kehadiran Karyawan
                </h3>

                <p class="mt-1 text-xs leading-5 text-slate-500">
                    Data rekapitulasi berdasarkan periode yang dipilih.
                </p>
            </div>

            <p class="text-xs font-medium text-slate-500">
                {{ $rekapAbsensiBulanan->count() }} karyawan
            </p>
        </div>


        {{-- TABLE --}}
        <div class="px-4 pb-4 sm:px-6 sm:pb-6">

            <div class="overflow-hidden rounded-xl border border-slate-200">

                <div class="overflow-x-auto">
                    <table class="min-w-[850px] w-full divide-y divide-slate-200">

                        <thead class="bg-slate-50">
                            <tr>
                                <th class="w-16 px-5 py-4 text-center text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    No.
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Nama Karyawan
                                </th>

                                <th class="px-5 py-4 text-center text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Total Hadir
                                </th>

                                <th class="px-5 py-4 text-center text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Terlambat
                                </th>

                                <th class="px-5 py-4 text-center text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Total Lembur
                                </th>

                                <th class="w-44 px-5 py-4 text-right text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                                    Aksi
                                </th>
                            </tr>
                        </thead>


                        <tbody class="divide-y divide-slate-100 bg-white">

                            @forelse($rekapAbsensiBulanan as $index => $rekap)

                            @php
                            $pegawai = $rekap->pegawai;

                            $totalLembur = (int) $rekap->total_lembur_menit;

                            $jamLembur = intdiv($totalLembur, 60);
                            $menitLembur = $totalLembur % 60;
                            @endphp

                            <tr class="transition-colors hover:bg-slate-50">

                                {{-- NUMBER --}}
                                <td class="px-5 py-4 text-center">
                                    <span class="text-sm font-medium text-slate-400">
                                        {{ $index + 1 }}
                                    </span>
                                </td>


                                {{-- EMPLOYEE --}}
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center gap-3">

                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-100 text-sm font-semibold text-slate-700">
                                            {{ strtoupper(substr($pegawai->nama ?? 'K', 0, 1)) }}
                                        </div>

                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-slate-800">
                                                {{ $pegawai->nama ?? '-' }}
                                            </p>

                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ $pegawai->jabatan?->nama_jabatan ?? '-' }}
                                            </p>
                                        </div>

                                    </div>
                                </td>


                                {{-- TOTAL ATTENDANCE --}}
                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>

                                        {{ $rekap->total_hadir }} hari
                                    </span>
                                </td>


                                {{-- LATE --}}
                                <td class="whitespace-nowrap px-5 py-4 text-center">

                                    @if($rekap->jumlah_terlambat > 0)

                                    <span class="inline-flex items-center gap-2 rounded-full border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>

                                        {{ $rekap->jumlah_terlambat }} kali
                                    </span>

                                    @else

                                    <span class="text-sm font-medium text-slate-400">
                                        0 kali
                                    </span>

                                    @endif

                                </td>


                                {{-- OVERTIME --}}
                                <td class="whitespace-nowrap px-5 py-4 text-center">

                                    @if($totalLembur > 0)

                                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>

                                        @if($jamLembur > 0)
                                        {{ $jamLembur }} jam
                                        @endif

                                        @if($menitLembur > 0)
                                        {{ $menitLembur }} menit
                                        @endif
                                    </span>

                                    @else

                                    <span class="text-sm font-medium text-slate-400">
                                        -
                                    </span>

                                    @endif

                                </td>


                                {{-- ACTION --}}
                                <td class="whitespace-nowrap px-5 py-4 text-right">

                                    <a
                                        href="{{ route('admin.absensi.pegawai.riwayat', $pegawai->id) }}?bulan={{ $bulanFilter }}"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-3.5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-800 active:bg-black">

                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                stroke-width="1.8"
                                                d="M2.25 12s3.75-6 9.75-6 9.75 6 9.75 6-3.75 6-9.75 6-9.75-6-9.75-6z" />
                                            <circle cx="12" cy="12" r="2.5" />
                                        </svg>

                                        Detail
                                    </a>

                                </td>

                            </tr>

                            @empty

                            {{-- EMPTY STATE --}}
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center">

                                    <div class="mx-auto flex max-w-sm flex-col items-center">

                                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50">
                                            <svg class="h-6 w-6 text-slate-400"
                                                fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="1.5"
                                                    d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                                            </svg>
                                        </div>

                                        <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                            Belum Ada Data Absensi
                                        </h3>

                                        <p class="mt-2 max-w-xs text-sm leading-6 text-slate-500">
                                            Tidak ditemukan data rekapitulasi karyawan pada periode yang dipilih.
                                        </p>

                                    </div>

                                </td>
                            </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>
            </div>
        </div>


        {{-- FOOTER --}}
        @if($rekapAbsensiBulanan->isNotEmpty())
        <div class="border-t border-slate-200 bg-slate-50/50 px-5 py-3.5 sm:px-6">
            <p class="text-xs text-slate-500">
                Menampilkan
                <span class="font-semibold text-slate-700">
                    {{ $rekapAbsensiBulanan->count() }} karyawan
                </span>
                untuk periode
                <span class="font-semibold text-slate-700">
                    {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $bulanFilter)->translatedFormat('F Y') }}
                </span>.
            </p>
        </div>
        @endif

    </section>
    @endif

</div>

{{-- ============================================================= --}}
{{-- SWEETALERT --}}
{{-- ============================================================= --}}

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {

        /*
        |--------------------------------------------------------------------------
        | EXPAND / COLLAPSE ANTREAN VALIDASI
        |--------------------------------------------------------------------------
        */

        document.querySelectorAll('.btn-expand-antrean').forEach((button) => {
            button.addEventListener('click', () => {

                const targetId = button.dataset.expandTarget;
                const detailElement = document.getElementById(targetId);

                if (!detailElement) return;

                const sedangTerbuka = !detailElement.classList.contains('hidden');

                detailElement.classList.toggle('hidden', sedangTerbuka);

                button.setAttribute('aria-expanded', String(!sedangTerbuka));

                const label = button.querySelector('.label-expand');
                const icon = button.querySelector('.icon-expand');

                if (label) {
                    label.textContent = sedangTerbuka ?
                        'Periksa Absensi' :
                        'Tutup Detail';
                }

                if (icon) {
                    icon.classList.toggle('rotate-180', !sedangTerbuka);
                }

            });
        });

        /*
        |--------------------------------------------------------------------------
        | EXPAND / COLLAPSE REKAP HARIAN DAN BULANAN
        |--------------------------------------------------------------------------
        */

        document.querySelectorAll('.btn-expand-detail').forEach((button) => {
            button.addEventListener('click', () => {

                const targetId = button.dataset.expandTarget;
                const detailRow = document.getElementById(targetId);

                if (!detailRow) return;

                const sedangTerbuka = !detailRow.classList.contains('hidden');

                detailRow.classList.toggle('hidden', sedangTerbuka);

                button.setAttribute('aria-expanded', String(!sedangTerbuka));

                const label = button.querySelector('.label-expand');
                const icon = button.querySelector('.icon-expand');

                if (label) {
                    label.textContent = sedangTerbuka ? 'Lihat' : 'Tutup';
                }

                if (icon) {
                    icon.classList.toggle('rotate-180', !sedangTerbuka);
                }

            });
        });

        /*
        |--------------------------------------------------------------------------
        | SETUJUI ABSENSI
        |--------------------------------------------------------------------------
        */

        document.querySelectorAll('.btn-setujui-sesi').forEach((button) => {
            button.addEventListener('click', async () => {

                const form = button.closest('form');

                if (!form) return;

                const result = await Swal.fire({
                    title: 'Setujui absensi ini?',
                    text: 'Validasi hanya berlaku untuk sesi ini, tidak mengubah sesi lainnya.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, setujui',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'mx-1 rounded-lg bg-[#0c2340] px-4 py-2.5 text-sm font-semibold text-white',
                        cancelButton: 'mx-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600'
                    }
                });

                if (result.isConfirmed) {
                    form.submit();
                }

            });
        });

        /*
        |--------------------------------------------------------------------------
        | TOLAK ABSENSI
        |--------------------------------------------------------------------------
        */

        document.querySelectorAll('.btn-tolak-sesi').forEach((button) => {
            button.addEventListener('click', async () => {

                const form = button.closest('form');

                if (!form) return;

                const result = await Swal.fire({
                    title: 'Tolak absensi ini?',
                    input: 'textarea',
                    inputLabel: 'Alasan penolakan',
                    inputPlaceholder: 'Tuliskan alasan penolakan...',
                    inputAttributes: {
                        'aria-label': 'Alasan penolakan'
                    },
                    inputValidator: (value) => {
                        return !value || !value.trim() ?
                            'Alasan penolakan wajib diisi.' :
                            undefined;
                    },
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Tolak absensi',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'mx-1 rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white',
                        cancelButton: 'mx-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600'
                    }
                });

                if (result.isConfirmed) {

                    const inputCatatan = form.querySelector('input[name="catatan"]');

                    if (inputCatatan) {
                        inputCatatan.value = result.value.trim();
                    }

                    form.submit();
                }

            });
        });

    });
</script>
@endsection