@extends('layouts.admin')

@section('title', 'Kalender Kerja')

@section('content')
@php
$modeHalaman = $modeHalaman ?? 'index';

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

$isRiwayat = $modeHalaman === 'riwayat';
$isDetail = isset($kalenderAktif) && $kalenderAktif !== null;

$kalenderUntukDetail = $kalenderAktif ?? null;

$tanggalAktif = $kalenderUntukDetail?->tanggalKalender ?? collect();

$totalHariKerja = $tanggalAktif->where('jenis_hari', 'kerja')->count();
$totalHariLibur = $tanggalAktif->where('jenis_hari', 'libur')->count();
$totalBelumDitentukan = $tanggalAktif->where('jenis_hari', 'belum_ditentukan')->count();

$jumlahCutiBersama = $tanggalAktif
->where('jenis_libur', 'cuti_bersama')
->count();

$jumlahLiburNasional = $tanggalAktif
->where('jenis_libur', 'libur_nasional')
->count();

$namaBulanAktif = $kalenderUntukDetail
? ($namaBulan[$kalenderUntukDetail->bulan] ?? '-')
: '-';

$tanggalPertama = $kalenderUntukDetail
? \Carbon\Carbon::create(
$kalenderUntukDetail->tahun,
$kalenderUntukDetail->bulan,
1
)
: null;

$jumlahHariDalamBulan = $tanggalPertama?->daysInMonth ?? 0;

// Senin = 0 sampai Minggu = 6.
$offsetHariPertama = $tanggalPertama
? $tanggalPertama->dayOfWeekIso - 1
: 0;

$sinkronisasiPreview = session('sinkronisasi_preview');
$daftarUsulanSinkronisasi = $sinkronisasiPreview['usulan'] ?? [];
$jumlahManualDilewati = $sinkronisasiPreview['manual_dilewati'] ?? 0;
@endphp

<div class="space-y-6">

    {{-- HEADER --}}

    <section class="relative isolate mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        {{-- BACKGROUND IMAGE --}}
        <div
            class="absolute inset-0 -z-20 bg-cover bg-center opacity-[0.06]"
            style="background-image: url('{{ asset('images/flower-mkp.jpg') }}');">
        </div>

        {{-- WHITE OVERLAY --}}
        <div class="absolute inset-0 -z-10 bg-white/90"></div>

        {{-- GRID PATTERN --}}
        <div
            class="absolute inset-0 -z-10 opacity-[0.025]"
            style="
            background-image:
                linear-gradient(rgba(15,23,42,.8) 1px, transparent 1px),
                linear-gradient(90deg, rgba(15,23,42,.8) 1px, transparent 1px);
            background-size: 32px 32px;
        ">
        </div>

        <div class="relative px-5 py-6 sm:px-8 sm:py-8">
            {{-- HEADER CONTENT --}}
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                {{-- INFORMASI HALAMAN --}}
                <div class="min-w-0">
                    {{-- BREADCRUMB --}}
                    <div class="mb-3 flex flex-wrap items-center gap-2.5">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-green-500"></span>
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-[0.10em] text-slate-500">
                            <span>Manajemen</span>
                            <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                            <span>Kalender Kerja</span>
                            @if ($isRiwayat)
                            <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                            <span class="text-slate-700">Riwayat</span>
                            @elseif ($isDetail)
                            <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                            <span class="text-slate-700">
                                {{ $namaBulanAktif }} {{ $kalenderUntukDetail->tahun }}
                            </span>
                            @endif
                        </div>
                    </div>

                    {{-- JUDUL --}}
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                        @if ($isRiwayat)
                        Riwayat Perubahan Kalender
                        @elseif ($isDetail)
                        Kalender Kerja {{ $namaBulanAktif }} {{ $kalenderUntukDetail->tahun }}
                        @else
                        Kalender Kerja
                        @endif
                    </h1>
                    {{-- DESKRIPSI --}}
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-[15px]">
                        @if ($isRiwayat)
                        Riwayat perubahan jadwal dan hari libur kalender kerja perusahaan.
                        @elseif ($isDetail)
                        Pengaturan jadwal kerja dan hari libur yang berlaku untuk seluruh karyawan.
                        @else
                        Kelola dan tetapkan jadwal kerja serta hari libur perusahaan setiap bulan.
                        @endif
                    </p>
                </div>

                {{-- TOMBOL AKSI --}}
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($isRiwayat)
                    <a href="{{ route('admin.kalender-kerja.index', ['kalender' => $kalender->id]) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white/90 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm backdrop-blur-sm transition hover:border-slate-300 hover:bg-white">
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        Kembali ke Kalender
                    </a>
                    @elseif ($isDetail)
                    <a href="{{ route('admin.kalender-kerja.index') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white/90 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm backdrop-blur-sm transition hover:border-slate-300 hover:bg-white">
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        Daftar Kalender
                    </a>
                    <a href="{{ route('admin.kalender-kerja.riwayat', $kalenderUntukDetail->id) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white/90 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm backdrop-blur-sm transition hover:border-slate-300 hover:bg-white">
                        <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                        Riwayat
                    </a>
                    @else
                    <button type="button"
                        onclick="bukaModalBuatKalender()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">
                        <i class="fa-solid fa-plus text-xs"></i>
                        Buat Kalender
                    </button>
                    @endif
                </div>
            </div>

            {{-- STATISTICS: KHUSUS HALAMAN DAFTAR --}}
            @if (!$isRiwayat && !$isDetail)
            <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-4">
                {{-- Total Kalender --}}
                <div class="rounded-xl border border-slate-200 bg-white/90 px-4 py-4 backdrop-blur-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                            Total Kalender
                        </p>
                        <i class="fa-solid fa-calendar-days text-sm text-slate-400"></i>
                    </div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ number_format($daftarKalender->total()) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Kalender terdaftar
                    </p>
                </div>
                {{-- Kalender Published --}}
                <div class="rounded-xl border border-slate-200 bg-white/90 px-4 py-4 backdrop-blur-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                            Published
                        </p>
                        <i class="fa-solid fa-circle-check text-sm text-emerald-600"></i>
                    </div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ number_format($daftarKalender->getCollection()->where('status', 'published')->count()) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Pada halaman ini
                    </p>
                </div>
                {{-- Kalender Draft --}}
                <div class="rounded-xl border border-slate-200 bg-white/90 px-4 py-4 backdrop-blur-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                            Draft
                        </p>
                        <i class="fa-solid fa-file-pen text-sm text-amber-600"></i>
                    </div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ number_format($daftarKalender->getCollection()->where('status', 'draft')->count()) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Pada halaman ini
                    </p>
                </div>
                {{-- Periode --}}
                <div class="rounded-xl border border-slate-200 bg-white/90 px-4 py-4 backdrop-blur-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-[0.07em] text-slate-500">
                            Periode
                        </p>
                        <i class="fa-solid fa-clock text-sm text-slate-400"></i>
                    </div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">
                        Bulanan
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Pengaturan kalender kerja
                    </p>
                </div>
            </div>
            @endif
        </div>
    </section>


    {{-- NOTIFIKASI --}}
    @if (session('success'))
    <div class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-green-800">
        <i class="fa-solid fa-circle-check mt-0.5"></i>
        <div class="text-sm font-medium">{{ session('success') }}</div>
    </div>
    @endif

    @if (session('warning'))
    <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800">
        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
        <div class="text-sm font-medium">{{ session('warning') }}</div>
    </div>
    @endif

    @if ($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">
        <div class="flex items-center gap-2 font-semibold">
            <i class="fa-solid fa-circle-exclamation"></i>
            Terdapat kesalahan
        </div>

        <ul class="mt-2 list-inside list-disc space-y-1 text-sm">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- ========================================================= --}}
    {{-- HALAMAN DAFTAR KALENDER --}}
    {{-- ========================================================= --}}
    @if (!$isDetail && !$isRiwayat)


    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="h-2 w-2 shrink-0 rounded-full bg-green-500"></span>
                    <h2 class="text-base font-semibold tracking-tight text-slate-900">
                        Daftar Kalender
                    </h2>
                </div>
                <p class="mt-1 text-sm leading-5 text-slate-500">
                    Kalender kerja bulanan perusahaan.
                </p>
            </div>
            <span class="text-sm font-medium text-slate-500">
                {{ $daftarKalender->total() }} kalender
            </span>
        </div>

        @if ($daftarKalender->isEmpty())
        <div class="px-5 py-16 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                <i class="fa-solid fa-calendar-xmark text-2xl"></i>
            </div>
            <h3 class="mt-4 font-semibold text-gray-900">
                Belum Ada Kalender
            </h3>
            <p class="mt-1 text-sm text-gray-500">
                Buat kalender kerja untuk mulai mengatur jadwal perusahaan.
            </p>
            <button type="button"
                onclick="bukaModalBuatKalender()"
                class="mt-5 rounded-xl bg-[#0c2340] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#17375e]">
                Buat Kalender
            </button>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Periode</th>
                        <th class="px-5 py-4 font-semibold">Hari Kerja</th>
                        <th class="px-5 py-4 font-semibold">Hari Libur</th>
                        <th class="px-5 py-4 font-semibold">Belum Ditentukan</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @foreach ($daftarKalender as $item)
                    <tr class="transition hover:bg-gray-50/70">
                        <td class="px-5 py-4">
                            <div class="font-semibold text-gray-900">
                                {{ $namaBulan[$item->bulan] ?? '-' }}
                                {{ $item->tahun }}
                            </div>

                            <div class="mt-1 text-xs text-gray-500">
                                Dibuat oleh {{ $item->pembuat->name ?? '-' }}
                            </div>
                        </td>

                        <td class="px-5 py-4">
                            <span class="font-semibold text-green-700">
                                {{ $item->total_hari_kerja }}
                            </span>
                            <span class="text-gray-400">hari</span>
                        </td>

                        <td class="px-5 py-4">
                            <span class="font-semibold text-blue-700">
                                {{ $item->total_hari_libur }}
                            </span>
                            <span class="text-gray-400">hari</span>
                        </td>

                        <td class="px-5 py-4">
                            <span class="font-semibold {{ $item->total_belum_ditentukan > 0 ? 'text-amber-600' : 'text-gray-500' }}">
                                {{ $item->total_belum_ditentukan }}
                            </span>
                            <span class="text-gray-400">hari</span>
                        </td>

                        <td class="px-5 py-4">
                            @if ($item->status === 'published')
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                Published
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                Draft
                            </span>
                            @endif
                        </td>

                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('admin.kalender-kerja.index', ['kalender' => $item->id]) }}"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#0c2340] hover:text-[#0c2340]">
                                Lihat Kalender
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($daftarKalender->hasPages())
        <div class="border-t border-gray-100 px-5 py-4">
            {{ $daftarKalender->links() }}
        </div>
        @endif
        @endif
    </div>
    @endif
    {{-- ========================================================= --}}
    {{-- HALAMAN DETAIL KALENDER --}}
    {{-- ========================================================= --}}
    @if ($isDetail)
    {{-- PANEL INFORMASI KALENDER --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        {{-- HEADER KALENDER --}}
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-3">

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-white">
                        <i class="fa-regular fa-calendar text-base"></i>
                    </div>

                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                            {{ $namaBulanAktif }} {{ $kalenderUntukDetail->tahun }}
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Periode kalender kerja perusahaan
                        </p>
                    </div>

                    @if ($kalenderUntukDetail->status === 'published')
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Published
                    </span>
                    @else
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Draft
                    </span>
                    @endif
                </div>
                <p class="mt-3 text-sm leading-6 text-slate-500">
                    Kalender kerja berlaku untuk seluruh karyawan.
                </p>
            </div>
        </div>

        {{-- RINGKASAN --}}
        <div class="grid grid-cols-2 gap-3 bg-slate-50/70 p-4 sm:p-5 lg:grid-cols-4">

            {{-- TOTAL HARI --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 transition hover:border-slate-300">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Total Hari
                    </p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <i class="fa-solid fa-calendar-days text-sm"></i>
                    </div>
                </div>
                <h3 class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                    {{ $tanggalAktif->count() }}
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Dalam satu bulan
                </p>
            </div>

            {{-- HARI KERJA --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 transition hover:border-slate-300">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Hari Kerja
                    </p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-briefcase text-sm"></i>
                    </div>
                </div>
                <h3 class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                    {{ $totalHariKerja }}
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Hari operasional
                </p>
            </div>

            {{-- HARI LIBUR --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 transition hover:border-slate-300">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Hari Libur
                    </p>

                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                        <i class="fa-solid fa-umbrella-beach text-sm"></i>
                    </div>
                </div>

                <h3 class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                    {{ $totalHariLibur }}
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                    Termasuk libur nasional
                </p>
            </div>

            {{-- BELUM DITENTUKAN --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 transition hover:border-slate-300">

                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Belum Ditentukan
                    </p>

                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <i class="fa-solid fa-circle-question text-sm"></i>
                    </div>
                </div>

                <h3 class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">
                    {{ $totalBelumDitentukan }}
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                    Perlu keputusan Admin
                </p>
            </div>

        </div>

        {{-- INFORMASI CUTI BERSAMA --}}
        @if ($jumlahCutiBersama > 0)
        <div class="border-t border-slate-100 px-5 py-4">

            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50/60 p-4">

                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <i class="fa-solid fa-calendar-exclamation text-sm"></i>
                </div>

                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900">
                        Terdapat {{ $jumlahCutiBersama }} tanggal Cuti Bersama
                    </p>

                    <p class="mt-1 text-sm leading-5 text-slate-600">
                        Pastikan seluruh tanggal Cuti Bersama sudah ditentukan menjadi Kerja atau Libur sebelum kalender dipublikasikan.
                    </p>
                </div>

            </div>

        </div>
        @endif

        {{-- LEGENDA --}}
        <div class="border-t border-slate-100 px-5 py-4">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Keterangan
                </span>
                <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                    <span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>
                    Hari Kerja
                </div>
                <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                    <span class="h-2.5 w-2.5 rounded-sm bg-sky-500"></span>
                    Libur Nasional
                </div>
                <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                    <span class="h-2.5 w-2.5 rounded-sm bg-amber-400"></span>
                    Cuti Bersama
                </div>
                <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                    <span class="h-2.5 w-2.5 rounded-sm bg-slate-300"></span>
                    Hari Biasa
                </div>
            </div>
        </div>
    </div>

    {{-- GRID KALENDER --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-5">
            <div class="flex items-start gap-3">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-green-500"></span>
                <div class="min-w-0">
                    <h3 class="text-base font-semibold tracking-tight text-slate-900">
                        Jadwal Bulanan
                    </h3>
                    <p class="mt-1 text-sm leading-5 text-slate-500">
                        Pilih tanggal untuk melihat atau mengubah pengaturan hari.
                    </p>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-6">
            <div class="grid grid-cols-7 gap-2">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $namaHari)
                <div class="py-2 text-center text-xs font-bold uppercase tracking-wider text-gray-400">
                    {{ $namaHari }}
                </div>
                @endforeach

                @for ($i = 0; $i < $offsetHariPertama; $i++)
                    <div class="min-h-[76px] rounded-xl bg-gray-50/50 sm:min-h-[100px]">
            </div>
            @endfor

            @foreach ($tanggalAktif as $tanggal)
            @php
            $nomorHari = \Carbon\Carbon::parse($tanggal->tanggal)->day;

            $jenisHari = $tanggal->jenis_hari;
            $jenisLibur = $tanggal->jenis_libur;

            if ($jenisLibur === 'cuti_bersama') {
            $warnaTanggal = 'border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100';
            $warnaLabel = 'bg-amber-100 text-amber-700';
            $labelTanggal = 'Cuti Bersama';
            } elseif ($jenisLibur === 'libur_nasional') {
            $warnaTanggal = 'border-blue-200 bg-blue-50 text-blue-900 hover:bg-blue-100';
            $warnaLabel = 'bg-blue-100 text-blue-700';
            $labelTanggal = 'Libur Nasional';
            } elseif ($jenisHari === 'libur') {
            $warnaTanggal = 'border-gray-200 bg-gray-100 text-gray-800 hover:bg-gray-200';
            $warnaLabel = 'bg-gray-200 text-gray-600';
            $labelTanggal = 'Libur';
            } elseif ($jenisHari === 'belum_ditentukan') {
            $warnaTanggal = 'border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100';
            $warnaLabel = 'bg-amber-100 text-amber-700';
            $labelTanggal = 'Belum Ditentukan';
            } else {
            $warnaTanggal = 'border-green-100 bg-green-50/70 text-gray-800 hover:bg-green-100';
            $warnaLabel = 'bg-green-100 text-green-700';
            $labelTanggal = 'Kerja';
            }
            @endphp

            <button type="button"
                onclick="bukaModalEditTanggal(this)"
                data-id="{{ $tanggal->id }}"
                data-date="{{ $tanggal->tanggal->format('Y-m-d') }}"
                data-day="{{ $nomorHari }}"
                data-weekday="{{ \Carbon\Carbon::parse($tanggal->tanggal)->translatedFormat('l') }}"
                data-kind="{{ $jenisHari }}"
                data-holiday="{{ $jenisLibur ?? '' }}"
                data-note="{{ $tanggal->keterangan ?? '' }}"
                data-calendar="{{ $kalenderUntukDetail->id }}"
                data-status="{{ $kalenderUntukDetail->status }}"
                class="flex min-h-[76px] flex-col items-start rounded-xl border p-2 text-left transition sm:min-h-[100px] sm:p-3 {{ $warnaTanggal }}">
                <span class="text-sm font-bold sm:text-base">
                    {{ $nomorHari }}
                </span>

                <span class="mt-2 rounded-md px-1.5 py-1 text-[9px] font-semibold leading-tight sm:text-[10px]">
                    <span class="{{ $warnaLabel }} rounded-md px-1.5 py-1">
                        {{ $labelTanggal }}
                    </span>
                </span>

                @if ($tanggal->keterangan)
                <span class="mt-2 hidden max-w-full truncate text-[10px] text-gray-500 sm:block">
                    {{ $tanggal->keterangan }}
                </span>
                @endif
            </button>
            @endforeach
        </div>
    </div>
</div>

{{-- FOOTER KALENDER --}}
@if ($kalenderUntukDetail->status === 'draft')
<div class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h3 class="font-semibold text-gray-900">Publikasikan Kalender</h3>
        <p class="mt-1 text-sm text-gray-500">
            Kalender yang dipublikasikan akan menjadi acuan jadwal kerja perusahaan.
        </p>

        @if ($totalBelumDitentukan > 0)
        <p class="mt-2 text-xs font-medium text-amber-700">
            Masih ada {{ $totalBelumDitentukan }} tanggal yang belum ditentukan.
        </p>
        @endif
    </div>

    <form
        action="{{ route('admin.kalender-kerja.publish', $kalenderUntukDetail->id) }}"
        method="POST"
        onsubmit="konfirmasiPublikasi(event)">
        @csrf

        <button
            type="submit"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0c2340] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#17375e] sm:w-auto">
            <i class="fa-solid fa-check-circle"></i>
            Publikasikan Kalender
        </button>
    </form>
</div>
@else
<div class="rounded-2xl border border-green-200 bg-green-50/70 p-5">
    <div class="flex items-start gap-3">
        <i class="fa-solid fa-circle-check mt-0.5 text-green-600"></i>

        <div>
            <h3 class="font-semibold text-green-900">
                Kalender Telah Dipublikasikan
            </h3>

            <p class="mt-1 text-sm text-green-800">
                Dipublikasikan oleh
                <strong>{{ $kalenderUntukDetail->penerbit->name ?? '-' }}</strong>
                pada
                <strong>
                    {{ $kalenderUntukDetail->dipublikasikan_pada
                                    ? \Carbon\Carbon::parse($kalenderUntukDetail->dipublikasikan_pada)->translatedFormat('d F Y, H:i')
                                    : '-' }}
                </strong>.
            </p>

            <p class="mt-2 text-xs text-green-700">
                Perubahan kalender Published wajib disertai alasan dan akan tercatat dalam riwayat perubahan.
            </p>
        </div>
    </div>
</div>
@endif

@endif

{{-- ========================================================= --}}
{{-- HALAMAN RIWAYAT --}}
{{-- ========================================================= --}}
@if ($isRiwayat)
<div class="rounded-2xl border border-gray-200 bg-white shadow-sm">
    <div class="border-b border-gray-100 p-5">
        <h2 class="font-bold text-gray-900">
            {{ $namaBulan[$kalender->bulan] ?? '-' }} {{ $kalender->tahun }}
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Catatan perubahan jadwal kalender kerja.
        </p>
    </div>

    @if ($riwayatPerubahan->isEmpty())
    <div class="px-5 py-16 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
            <i class="fa-solid fa-clock-rotate-left text-xl"></i>
        </div>

        <h3 class="mt-3 font-semibold text-gray-900">
            Belum Ada Riwayat
        </h3>

        <p class="mt-1 text-sm text-gray-500">
            Belum terdapat perubahan pada kalender ini.
        </p>
    </div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full min-w-[1000px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="px-5 py-4 font-semibold">Tanggal</th>
                    <th class="px-5 py-4 font-semibold">Perubahan Sebelumnya</th>
                    <th class="px-5 py-4 font-semibold">Perubahan Terbaru</th>
                    <th class="px-5 py-4 font-semibold">Alasan</th>
                    <th class="px-5 py-4 font-semibold">Diubah Oleh</th>
                    <th class="px-5 py-4 font-semibold">Waktu</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
                @foreach ($riwayatPerubahan as $riwayat)
                @php
                $labelJenisHariLama = match ($riwayat->jenis_hari_sebelumnya) {
                'kerja' => 'Kerja',
                'libur' => 'Libur',
                'belum_ditentukan' => 'Belum Ditentukan',
                default => '-',
                };

                $labelJenisHariBaru = match ($riwayat->jenis_hari_baru) {
                'kerja' => 'Kerja',
                'libur' => 'Libur',
                'belum_ditentukan' => 'Belum Ditentukan',
                default => '-',
                };

                $labelLiburLama = match ($riwayat->jenis_libur_sebelumnya) {
                'libur_nasional' => 'Libur Nasional',
                'cuti_bersama' => 'Cuti Bersama',
                default => '-',
                };

                $labelLiburBaru = match ($riwayat->jenis_libur_baru) {
                'libur_nasional' => 'Libur Nasional',
                'cuti_bersama' => 'Cuti Bersama',
                default => '-',
                };
                @endphp

                <tr class="align-top hover:bg-gray-50/70">
                    <td class="whitespace-nowrap px-5 py-4">
                        <p class="font-semibold text-gray-900">
                            {{ $riwayat->tanggalKalender?->tanggal
                                                ? \Carbon\Carbon::parse($riwayat->tanggalKalender->tanggal)->translatedFormat('d F Y')
                                                : '-' }}
                        </p>
                    </td>

                    <td class="px-5 py-4">
                        <p class="font-medium text-gray-800">
                            {{ $labelJenisHariLama }}
                        </p>

                        <p class="mt-1 text-xs text-gray-500">
                            {{ $labelLiburLama }}
                        </p>

                        @if ($riwayat->keterangan_sebelumnya)
                        <p class="mt-1 text-xs text-gray-400">
                            {{ $riwayat->keterangan_sebelumnya }}
                        </p>
                        @endif
                    </td>

                    <td class="px-5 py-4">
                        <p class="font-semibold text-[#0c2340]">
                            {{ $labelJenisHariBaru }}
                        </p>

                        <p class="mt-1 text-xs text-gray-500">
                            {{ $labelLiburBaru }}
                        </p>

                        @if ($riwayat->keterangan_baru)
                        <p class="mt-1 text-xs text-gray-400">
                            {{ $riwayat->keterangan_baru }}
                        </p>
                        @endif
                    </td>

                    <td class="max-w-xs whitespace-normal px-5 py-4 text-gray-600">
                        {{ $riwayat->alasan_perubahan }}
                    </td>

                    <td class="whitespace-nowrap px-5 py-4 text-gray-700">
                        {{ $riwayat->pengubah->name ?? '-' }}
                    </td>

                    <td class="whitespace-nowrap px-5 py-4 text-xs text-gray-500">
                        {{ $riwayat->created_at
                                            ? $riwayat->created_at->translatedFormat('d M Y, H:i')
                                            : '-' }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($riwayatPerubahan->hasPages())
    <div class="border-t border-gray-100 px-5 py-4">
        {{ $riwayatPerubahan->links() }}
    </div>
    @endif
    @endif
</div>
@endif

</div>

{{-- ============================================================= --}}
{{-- MODAL BUAT KALENDER --}}
{{-- ============================================================= --}}
<div id="modalBuatKalender"
    class="fixed inset-0 z-50 hidden items-start justify-center overflow-y-auto bg-gray-900/50 px-4 py-4 sm:items-center sm:py-6">

    <div
        class="my-auto flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">

        {{-- HEADER MODAL --}}
        <div class="flex shrink-0 items-center justify-between border-b border-gray-200 px-6 py-4">

            <div>
                <h2 class="text-lg font-semibold text-gray-900">
                    Buat Kalender Kerja
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Atur kalender kerja dan pilih hari libur nasional.
                </p>
            </div>

            <button type="button"
                onclick="tutupModalBuatKalender()"
                class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">

                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>

            </button>

        </div>

        {{-- FORM --}}
        <form id="formBuatKalender"
            action="{{ route('admin.kalender-kerja.store') }}"
            method="POST"
            onsubmit="konfirmasiSimpanKalender(event)"
            class="flex min-h-0 flex-1 flex-col">

            @csrf
            <input
                type="hidden"
                name="preview_token"
                id="preview_token"
                value="">
            {{-- AREA KONTEN YANG BISA DI-SCROLL --}}
            <div class="min-h-0 flex-1 space-y-6 overflow-y-auto overscroll-contain px-6 py-5">

                {{-- INFORMASI --}}
                <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                    <div class="flex gap-3">

                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">

                            <path stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M12 22a10 10 0 110-20 10 10 0 010 20z" />

                        </svg>

                        <div>
                            <p class="text-sm font-semibold text-blue-900">
                                Informasi Kalender Kerja
                            </p>

                            <p class="mt-1 text-sm leading-relaxed text-blue-800">
                                Sistem akan membuat seluruh tanggal dalam bulan
                                yang dipilih. Hari Minggu otomatis menjadi hari
                                libur, sedangkan Senin sampai Sabtu menjadi hari
                                kerja. Anda dapat memilih libur nasional dan
                                cuti bersama yang ingin dimasukkan.
                            </p>
                        </div>

                    </div>
                </div>

                {{-- PILIH BULAN DAN TAHUN --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                    <div>
                        <label for="bulan"
                            class="mb-2 block text-sm font-medium text-gray-700">
                            Bulan
                            <span class="text-red-500">*</span>
                        </label>

                        <select id="bulan"
                            name="bulan"
                            required
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-700 outline-none transition focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">

                            <option value="">Pilih Bulan</option>

                            @foreach ([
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
                            12 => 'Desember'
                            ] as $angka => $nama)

                            <option value="{{ $angka }}"
                                {{ old('bulan') == $angka ? 'selected' : '' }}>
                                {{ $nama }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tahun"
                            class="mb-2 block text-sm font-medium text-gray-700">
                            Tahun
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="number"
                            id="tahun"
                            name="tahun"
                            value="{{ old('tahun', date('Y')) }}"
                            min="2020"
                            max="2100"
                            required
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm text-gray-700 outline-none transition focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">
                    </div>
                </div>

                {{-- SINKRONISASI LIBUR NASIONAL --}}
                <div class="space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900">
                                Libur Nasional dan Cuti Bersama
                            </h3>
                            <p class="mt-1 text-xs text-gray-500">
                                Sinkronkan data terlebih dahulu untuk memilih
                                tanggal libur.
                            </p>
                        </div>
                        <button type="button"
                            id="btnSinkronisasiLibur"
                            onclick="sinkronisasiLiburUntukKalender()"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0c2340] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#16365f] disabled:cursor-not-allowed disabled:opacity-50">

                            <svg id="iconSinkronisasi"
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span id="textSinkronisasi">
                                Sinkronisasi Libur Nasional
                            </span>
                        </button>
                    </div>
                    {{-- STATUS SINKRONISASI --}}
                    <div id="statusSinkronisasi"
                        class="hidden rounded-lg p-3 text-sm">
                    </div>
                    {{-- DAFTAR LIBUR --}}
                    <div id="containerDaftarLibur"
                        class="hidden overflow-hidden rounded-xl border border-gray-200">
                        <div class="flex flex-col gap-2 border-b border-gray-200 bg-gray-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-gray-800">
                                    Pilih Tanggal Libur
                                </p>
                                <p class="text-xs text-gray-500">
                                    Hanya tanggal yang dicentang yang akan diterapkan.
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button"
                                    onclick="pilihSemuaLibur(true)"
                                    class="text-xs font-medium text-[#0c2340] hover:underline">
                                    Pilih Semua
                                </button>
                                <span class="text-gray-300">|</span>
                                <button type="button"
                                    onclick="pilihSemuaLibur(false)"
                                    class="text-xs font-medium text-gray-500 hover:underline">
                                    Hapus Pilihan
                                </button>
                            </div>
                        </div>
                        {{-- LIST CHECKBOX MEMILIKI SCROLL SENDIRI --}}
                        <div id="daftarLibur"
                            class="max-h-[40vh] overflow-y-auto overscroll-contain divide-y divide-gray-100">
                        </div>
                        <div class="border-t border-gray-200 bg-gray-50 px-4 py-2.5">
                            <p id="jumlahLiburDipilih"
                                class="text-xs text-gray-500">
                                Belum ada tanggal libur dipilih.
                            </p>
                        </div>
                    </div>
                    {{-- KONDISI BELUM SINKRONISASI --}}
                    <div id="infoBelumSinkron"
                        class="rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center">
                        <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-gray-100">
                            <svg class="h-5 w-5 text-gray-400"
                                fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <p class="mt-2 text-sm font-medium text-gray-700">
                            Belum ada data libur
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            Pilih bulan dan tahun, kemudian klik tombol
                            sinkronisasi.
                        </p>
                    </div>
                    {{-- PERINGATAN CUTI BERSAMA --}}
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                        <div class="flex gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"
                                fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 9v2m0 4h.01M10.29 3.86l-8.1 14.02A1 1 0 003.06 19h17.88a1 1 0 00.87-1.5l-8.1-14.02a1 1 0 00-1.73 0z" />
                            </svg>
                            <p class="text-xs leading-relaxed text-amber-800">
                                <strong>Perhatian:</strong>
                                Cuti bersama yang dipilih akan berstatus
                                <strong>Belum Ditentukan</strong>.
                                Admin perlu menetapkan apakah tanggal tersebut
                                menjadi hari kerja atau hari libur sebelum
                                kalender dapat dipublikasikan.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            {{-- FOOTER: TETAP TERLIHAT --}}
            <div class="flex shrink-0 items-center justify-between gap-3 border-t border-gray-200 bg-white px-6 py-4">
                <p class="hidden text-xs text-gray-500 sm:block">
                    Periksa kembali pilihan sebelum membuat kalender.
                </p>
                <div class="ml-auto flex items-center gap-3">
                    <button type="button"
                        onclick="tutupModalBuatKalender()"
                        class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit"
                        id="btnBuatKalender"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#0c2340] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#16365f]">
                        <svg class="h-4 w-4"
                            fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">

                            <path stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 4v16m8-8H4" />
                        </svg>
                        Buat Kalender
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ============================================================= --}}
{{-- MODAL EDIT TANGGAL --}}
{{-- ============================================================= --}}
@if ($isDetail)
<div id="modalEditTanggal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-950/50 p-4 backdrop-blur-sm">

    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <div>
                <h3 class="font-bold text-gray-900">Pengaturan Tanggal</h3>
                <p id="editTanggalSubjudul" class="mt-1 text-xs text-gray-500">
                    Ubah pengaturan hari kalender.
                </p>
            </div>

            <button type="button"
                onclick="tutupModalEditTanggal()"
                class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formEditTanggal"
            method="POST"
            class="space-y-5 p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="editJenisHari" class="mb-2 block text-sm font-semibold text-gray-700">
                    Jenis Hari
                    <span class="text-red-500">*</span>
                </label>

                <select name="jenis_hari"
                    id="editJenisHari"
                    required
                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 outline-none focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">
                    <option value="kerja">Kerja</option>
                    <option value="libur">Libur</option>
                </select>
            </div>

            <div id="informasiCutiBersama"
                class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800">
                <p class="font-semibold">Tanggal Cuti Bersama</p>
                <p class="mt-1">
                    Pilih Kerja atau Libur untuk menentukan status Cuti Bersama ini.
                </p>
            </div>

            <div>
                <label for="editKeterangan" class="mb-2 block text-sm font-semibold text-gray-700">
                    Keterangan
                </label>

                <textarea name="keterangan"
                    id="editKeterangan"
                    rows="3"
                    maxlength="255"
                    placeholder="Masukkan keterangan jika diperlukan..."
                    class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 outline-none focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10"></textarea>
            </div>

            @if ($kalenderUntukDetail->status === 'published')
            <div id="kolomAlasanPerubahan"
                class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <label for="editAlasanPerubahan"
                    class="mb-2 block text-sm font-semibold text-amber-900">
                    Alasan Perubahan
                    <span class="text-red-500">*</span>
                </label>

                <textarea name="alasan_perubahan"
                    id="editAlasanPerubahan"
                    rows="3"
                    maxlength="2000"
                    placeholder="Jelaskan alasan perubahan tanggal..."
                    class="w-full rounded-xl border border-amber-200 bg-white px-3 py-2.5 text-sm text-gray-800 outline-none focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10"></textarea>

                <p class="mt-2 text-xs text-amber-800">
                    Perubahan kalender Published akan dicatat dalam riwayat.
                </p>
            </div>
            @endif

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button"
                    onclick="tutupModalEditTanggal()"
                    class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Batal
                </button>

                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0c2340] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#17375e]">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@endsection


@push('scripts')
<script>
    // =========================================================
    // SWEETALERT - NOTIFIKASI SESSION
    // =========================================================

    document.addEventListener('DOMContentLoaded', function() {

        @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: @json(session('success')),
            confirmButtonColor: '#0c2340',
            confirmButtonText: 'Mengerti'
        });
        @endif

        @if(session('warning'))
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian!',
            text: @json(session('warning')),
            confirmButtonColor: '#0c2340',
            confirmButtonText: 'Mengerti'
        });
        @endif

        @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Terjadi Kesalahan!',
            text: @json(session('error')),
            confirmButtonColor: '#0c2340',
            confirmButtonText: 'Mengerti'
        });
        @endif

    });
    async function konfirmasiSimpanKalender(event) {
        event.preventDefault();

        const form = event.currentTarget;

        const bulanSelect = document.getElementById('bulan');
        const tahunInput = document.getElementById('tahun');

        const namaBulan = bulanSelect.options[bulanSelect.selectedIndex]?.text;
        const tahun = tahunInput.value;

        const jumlahDipilih = document.querySelectorAll(
            '#daftarLibur input[name="tanggal_libur[]"]:checked'
        ).length;

        // Validasi awal
        if (!bulanSelect.value || !tahun) {
            Swal.fire({
                icon: 'warning',
                title: 'Data Belum Lengkap',
                text: 'Silakan pilih bulan dan tahun kalender terlebih dahulu.',
                confirmButtonColor: '#0c2340'
            });

            return;
        }

        // Konfirmasi
        const hasil = await Swal.fire({
            icon: 'question',
            title: 'Buat Kalender Kerja?',
            html: `
            <div class="text-sm text-gray-600">
                <p>Kalender kerja akan dibuat dengan rincian berikut:</p>

                <div class="mt-4 rounded-xl bg-gray-50 p-4 text-left">
                    <div class="flex justify-between gap-3 py-1">
                        <span>Periode</span>
                        <strong class="text-gray-900">
                            ${namaBulan} ${tahun}
                        </strong>
                    </div>

                    <div class="flex justify-between gap-3 py-1">
                        <span>Tanggal libur dipilih</span>
                        <strong class="text-gray-900">
                            ${jumlahDipilih} tanggal
                        </strong>
                    </div>
                </div>

                <p class="mt-4">
                    Hari Minggu akan otomatis menjadi hari libur.
                    Cuti bersama yang dipilih akan berstatus
                    Belum Ditentukan.
                </p>

                <p class="mt-2 font-medium text-gray-700">
                    Apakah Anda yakin ingin membuat kalender ini?
                </p>
            </div>
        `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Buat Kalender',
            cancelButtonText: 'Periksa Kembali',
            confirmButtonColor: '#0c2340',
            cancelButtonColor: '#6b7280',
            reverseButtons: true,
            focusCancel: true
        });

        if (hasil.isConfirmed) {
            form.submit();
        }
    }
    // =========================================================
    // KONFIRMASI SIMPAN KALENDER
    // =========================================================

    async function konfirmasiSimpanKalender(event) {
        event.preventDefault();

        const form = event.currentTarget;

        const bulan = document.getElementById('bulan')?.value;
        const tahun = document.getElementById('tahun')?.value;

        const jumlahDipilih = document.querySelectorAll(
            '#daftarLibur input[name="tanggal_libur[]"]:checked'
        ).length;

        if (!bulan || !tahun) {
            await Swal.fire({
                icon: 'warning',
                title: 'Data Belum Lengkap',
                text: 'Silakan pilih bulan dan tahun kalender terlebih dahulu.',
                confirmButtonColor: '#0c2340'
            });

            return;
        }

        const hasil = await Swal.fire({
            icon: 'question',
            title: 'Simpan Kalender Kerja?',
            html: `
            <div class="text-sm text-gray-600">
                <p>Kalender kerja untuk periode ini akan dibuat dengan ketentuan:</p>
                <div class="mt-3 rounded-xl bg-gray-50 p-3 text-left">
                    <p><strong>Periode:</strong> ${bulan}/${tahun}</p>
                    <p><strong>Tanggal libur dipilih:</strong> ${jumlahDipilih} tanggal</p>
                </div>
                <p class="mt-3">Pastikan pilihan sudah benar sebelum melanjutkan.</p>
            </div>
        `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Simpan Kalender',
            cancelButtonText: 'Periksa Kembali',
            confirmButtonColor: '#0c2340',
            cancelButtonColor: '#6b7280',
            reverseButtons: true,
            focusCancel: true
        });

        if (hasil.isConfirmed) {
            form.submit();
        }
    }
    // =========================================================
    // MODAL BUAT KALENDER
    // =========================================================

    function bukaModalBuatKalender() {
        const modal = document.getElementById('modalBuatKalender');

        if (!modal) return;

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        document.body.classList.add('overflow-hidden');
    }

    function tutupModalBuatKalender() {
        const modal = document.getElementById('modalBuatKalender');

        if (!modal) return;

        modal.classList.add('hidden');
        modal.classList.remove('flex');

        document.body.classList.remove('overflow-hidden');
    }


    // =========================================================
    // STATUS SINKRONISASI
    // =========================================================

    function tampilkanStatusSinkronisasi(pesan, tipe = 'info') {
        const status = document.getElementById('statusSinkronisasi');

        if (!status) return;

        const konfigurasi = {
            success: 'bg-green-50 text-green-800 border-green-200',
            warning: 'bg-amber-50 text-amber-800 border-amber-200',
            error: 'bg-red-50 text-red-800 border-red-200',
            info: 'bg-blue-50 text-blue-800 border-blue-200'
        };

        status.className =
            `rounded-lg border p-3 text-sm ${konfigurasi[tipe] || konfigurasi.info}`;

        status.textContent = pesan;
        status.classList.remove('hidden');
    }

    function sembunyikanStatusSinkronisasi() {
        document.getElementById('statusSinkronisasi')
            ?.classList.add('hidden');
    }


    // =========================================================
    // LOADING TOMBOL SINKRONISASI
    // =========================================================

    function setLoadingSinkronisasi(loading) {
        const tombol = document.getElementById('btnSinkronisasiLibur');
        const teks = document.getElementById('textSinkronisasi');
        const icon = document.getElementById('iconSinkronisasi');

        if (!tombol || !teks || !icon) return;

        tombol.disabled = loading;

        teks.textContent = loading ?
            'Mengambil Data...' :
            'Sinkronisasi Libur Nasional';

        icon.classList.toggle('animate-spin', loading);
    }


    // =========================================================
    // FORMAT TANGGAL
    // =========================================================

    function formatTanggalLibur(tanggal) {
        const date = new Date(`${tanggal}T00:00:00`);

        if (Number.isNaN(date.getTime())) {
            return tanggal;
        }

        return new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        }).format(date);
    }


    // =========================================================
    // SINKRONISASI LIBUR NASIONAL DAN CUTI BERSAMA
    // =========================================================

    async function sinkronisasiLiburUntukKalender() {
        const bulan = document.getElementById('bulan')?.value;
        const tahun = document.getElementById('tahun')?.value;

        const container = document.getElementById('containerDaftarLibur');
        const daftar = document.getElementById('daftarLibur');
        const infoKosong = document.getElementById('infoBelumSinkron');

        const inputPreviewToken = document.getElementById('preview_token');

        if (!bulan) {
            tampilkanStatusSinkronisasi(
                'Silakan pilih bulan terlebih dahulu.',
                'warning'
            );

            document.getElementById('bulan')?.focus();
            return;
        }

        if (!tahun || Number(tahun) < 2020 || Number(tahun) > 2100) {
            tampilkanStatusSinkronisasi(
                'Masukkan tahun yang valid.',
                'warning'
            );

            document.getElementById('tahun')?.focus();
            return;
        }

        sembunyikanStatusSinkronisasi();

        // Hapus token preview sebelumnya.
        if (inputPreviewToken) {
            inputPreviewToken.value = '';
        }

        container?.classList.add('hidden');
        daftar?.replaceChildren();
        infoKosong?.classList.add('hidden');

        setLoadingSinkronisasi(true);

        try {
            const csrfToken = document.querySelector(
                '#formBuatKalender input[name="_token"]'
            )?.value;

            if (!csrfToken) {
                throw new Error(
                    'Token keamanan tidak ditemukan. Silakan muat ulang halaman.'
                );
            }

            const response = await fetch(
                @json(route('admin.kalender-kerja.preview-libur')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        bulan: bulan,
                        tahun: tahun
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Gagal mengambil data libur dari API.'
                );
            }

            // Pastikan API memberikan token preview.
            if (!result.token) {
                throw new Error(
                    'Token preview tidak diterima. Silakan sinkronisasi kembali.'
                );
            }

            // SIMPAN TOKEN PREVIEW KE FORM.
            // Token ini akan dikirim ke method store().
            if (!inputPreviewToken) {
                throw new Error(
                    'Input preview_token tidak ditemukan pada form.'
                );
            }

            inputPreviewToken.value = result.token;

            const dataLibur = Array.isArray(result.data) ?
                result.data : [];

            tampilkanDaftarLibur(dataLibur);

            tampilkanStatusSinkronisasi(
                result.message ||
                `Berhasil mengambil ${dataLibur.length} data libur.`,
                'success'
            );

        } catch (error) {
            // Jika sinkronisasi gagal, hapus token.
            if (inputPreviewToken) {
                inputPreviewToken.value = '';
            }

            container?.classList.add('hidden');
            daftar?.replaceChildren();
            infoKosong?.classList.remove('hidden');

            tampilkanStatusSinkronisasi(
                `${error.message} Kalender tetap dapat dibuat menggunakan pengaturan default.`,
                'warning'
            );

        } finally {
            setLoadingSinkronisasi(false);
        }
    }


    // =========================================================
    // MENAMPILKAN DAFTAR LIBUR
    // =========================================================

    function tampilkanDaftarLibur(dataLibur) {
        const container = document.getElementById('containerDaftarLibur');
        const daftar = document.getElementById('daftarLibur');
        const infoKosong = document.getElementById('infoBelumSinkron');

        if (!container || !daftar || !infoKosong) return;

        daftar.replaceChildren();

        container.classList.remove('hidden');
        infoKosong.classList.add('hidden');

        if (dataLibur.length === 0) {
            const pesan = document.createElement('div');

            pesan.className =
                'px-4 py-8 text-center text-sm text-gray-500';

            pesan.textContent =
                'Tidak ditemukan Libur Nasional atau Cuti Bersama pada bulan ini.';

            daftar.appendChild(pesan);

            updateJumlahLiburDipilih();

            return;
        }

        dataLibur.forEach(function(item) {
            if (
                !item.tanggal ||
                !['libur_nasional', 'cuti_bersama'].includes(item.jenis_libur)
            ) {
                return;
            }

            const isNasional = item.jenis_libur === 'libur_nasional';

            const labelJenis = isNasional ?
                'Libur Nasional' :
                'Cuti Bersama';

            const warnaBadge = isNasional ?
                'bg-blue-50 text-blue-700' :
                'bg-amber-50 text-amber-700';

            const wrapper = document.createElement('label');

            wrapper.className =
                'flex cursor-pointer items-start gap-3 px-4 py-3 transition hover:bg-gray-50';

            const checkbox = document.createElement('input');

            checkbox.type = 'checkbox';
            checkbox.name = 'tanggal_libur[]';
            checkbox.value = item.tanggal;

            // Tidak dicentang otomatis.
            checkbox.checked = false;

            checkbox.className =
                'mt-1 h-4 w-4 shrink-0 rounded border-gray-300 text-[#0c2340] focus:ring-[#0c2340]';

            checkbox.addEventListener(
                'change',
                updateJumlahLiburDipilih
            );

            const content = document.createElement('div');

            content.className = 'min-w-0 flex-1';

            const barisAtas = document.createElement('div');

            barisAtas.className =
                'flex flex-wrap items-center gap-2';

            const tanggal = document.createElement('p');

            tanggal.className =
                'text-sm font-semibold text-gray-800';

            tanggal.textContent =
                formatTanggalLibur(item.tanggal);

            const badge = document.createElement('span');

            badge.className =
                `rounded-full px-2 py-0.5 text-[10px] font-semibold ${warnaBadge}`;

            badge.textContent = labelJenis;

            const keterangan = document.createElement('p');

            keterangan.className =
                'mt-1 text-xs text-gray-500';

            keterangan.textContent =
                item.keterangan || '-';

            barisAtas.appendChild(tanggal);
            barisAtas.appendChild(badge);

            content.appendChild(barisAtas);
            content.appendChild(keterangan);

            wrapper.appendChild(checkbox);
            wrapper.appendChild(content);

            daftar.appendChild(wrapper);
        });

        updateJumlahLiburDipilih();
    }


    // =========================================================
    // PILIH SEMUA / HAPUS PILIHAN
    // =========================================================

    function pilihSemuaLibur(pilih) {
        document.querySelectorAll(
            '#daftarLibur input[name="tanggal_libur[]"]'
        ).forEach(function(checkbox) {
            checkbox.checked = pilih;
        });

        updateJumlahLiburDipilih();
    }


    // =========================================================
    // JUMLAH LIBUR DIPILIH
    // =========================================================

    function updateJumlahLiburDipilih() {
        const semua = document.querySelectorAll(
            '#daftarLibur input[name="tanggal_libur[]"]'
        );

        const dipilih = document.querySelectorAll(
            '#daftarLibur input[name="tanggal_libur[]"]:checked'
        );

        const informasi = document.getElementById('jumlahLiburDipilih');

        if (!informasi) return;

        informasi.textContent =
            `${dipilih.length} dari ${semua.length} tanggal libur dipilih.`;
    }


    // =========================================================
    // RESET PREVIEW KETIKA BULAN / TAHUN BERUBAH
    // =========================================================

    function resetPreviewLibur() {
        // Hapus token agar tidak menggunakan hasil preview lama.
        const inputPreviewToken =
            document.getElementById('preview_token');

        if (inputPreviewToken) {
            inputPreviewToken.value = '';
        }

        document.getElementById('containerDaftarLibur')
            ?.classList.add('hidden');

        document.getElementById('infoBelumSinkron')
            ?.classList.remove('hidden');

        document.getElementById('daftarLibur')
            ?.replaceChildren();

        sembunyikanStatusSinkronisasi();

        updateJumlahLiburDipilih();
    }

    document.getElementById('bulan')?.addEventListener(
        'change',
        resetPreviewLibur
    );

    document.getElementById('tahun')?.addEventListener(
        'change',
        resetPreviewLibur
    );


    // =========================================================
    // IMPORT LIBUR LAMA
    // =========================================================

    function konfirmasiImportLibur() {
        return confirm(
            'Import data libur terbaru dari API?\n\nPerubahan manual tidak akan ditimpa.'
        );
    }


    // =========================================================
    // SINKRONISASI KALENDER PUBLISHED
    // =========================================================

    function konfirmasiPreviewSinkronisasi() {
        return confirm(
            'Ambil data libur terbaru dari API untuk dibandingkan dengan kalender Published?\n\nData kalender belum akan diubah pada tahap ini.'
        );
    }

    function pilihSemuaSinkronisasi(status) {
        document.querySelectorAll('.checkbox-sinkronisasi')
            .forEach(function(checkbox) {
                checkbox.checked = status;
            });
    }

    function tutupPreviewSinkronisasi() {
        const url = new URL(window.location.href);

        url.searchParams.delete('preview');

        window.location.href = url.toString();
    }

    function konfirmasiTerapkanSinkronisasi() {
        const jumlahDipilih = document.querySelectorAll(
            '.checkbox-sinkronisasi:checked'
        ).length;

        const alasan = document.getElementById(
            'alasan_perubahan'
        )?.value.trim();

        if (jumlahDipilih === 0) {
            alert('Pilih minimal satu tanggal yang akan diterapkan.');
            return false;
        }

        if (!alasan) {
            alert('Alasan sinkronisasi wajib diisi.');

            document.getElementById('alasan_perubahan')?.focus();

            return false;
        }

        return confirm(
            `Terapkan sinkronisasi untuk ${jumlahDipilih} tanggal yang dipilih?\n\nSetiap perubahan akan dicatat dalam riwayat kalender.`
        );
    }


    // =========================================================
    // PUBLIKASI KALENDER
    // =========================================================

    // =========================================================
    // KONFIRMASI PUBLIKASI KALENDER
    // =========================================================

    async function konfirmasiPublikasi(event) {
        event.preventDefault();

        const form = event.currentTarget;

        const hasil = await Swal.fire({
            icon: 'question',
            title: 'Publikasikan Kalender Kerja?',
            html: `
            <div class="text-sm text-gray-600">
                <p>
                    Kalender kerja ini akan dipublikasikan dan
                    dapat digunakan sebagai acuan jadwal kerja karyawan.
                </p>

                <div class="mt-3 rounded-xl bg-gray-50 p-3 text-left">
                    <p class="font-semibold text-gray-800">
                        Pastikan sebelum melanjutkan:
                    </p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>Seluruh tanggal sudah diperiksa.</li>
                        <li>Hari kerja dan hari libur sudah sesuai.</li>
                        <li>Tidak ada Cuti Bersama yang belum ditentukan.</li>
                    </ul>
                </div>

                <p class="mt-3">
                    Apakah Anda yakin ingin memublikasikan kalender ini?
                </p>
            </div>
        `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Publikasikan',
            cancelButtonText: 'Periksa Kembali',
            confirmButtonColor: '#0c2340',
            cancelButtonColor: '#6b7280',
            reverseButtons: true,
            focusCancel: true
        });

        if (hasil.isConfirmed) {
            form.submit();
        }
    }


    // =========================================================
    // EDIT TANGGAL
    // =========================================================

    @if($isDetail)

    function bukaModalEditTanggal(button) {
        const modal = document.getElementById('modalEditTanggal');
        const form = document.getElementById('formEditTanggal');

        if (!modal || !form) return;

        const id = button.dataset.id;
        const hari = button.dataset.day;
        const weekday = button.dataset.weekday;
        const jenisHari = button.dataset.kind;
        const jenisLibur = button.dataset.holiday;
        const keterangan = button.dataset.note;

        const templateAction = @json(
            route('admin.kalender-kerja.tanggal.update', [
                $kalenderUntukDetail -> id,
                '__TANGGAL_ID__'
            ])
        );

        form.action = templateAction.replace('__TANGGAL_ID__', id);

        document.getElementById('editTanggalSubjudul').textContent =
            `${weekday}, tanggal ${hari}`;

        document.getElementById('editJenisHari').value =
            jenisHari === 'belum_ditentukan' ? 'kerja' : jenisHari;

        document.getElementById('editKeterangan').value =
            keterangan || '';

        const informasiCuti = document.getElementById(
            'informasiCutiBersama'
        );

        if (informasiCuti) {
            informasiCuti.classList.toggle(
                'hidden',
                jenisLibur !== 'cuti_bersama'
            );
        }

        const alasan = document.getElementById('editAlasanPerubahan');

        if (alasan) {
            alasan.value = '';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        document.body.classList.add('overflow-hidden');
    }

    function tutupModalEditTanggal() {
        const modal = document.getElementById('modalEditTanggal');

        if (!modal) return;

        modal.classList.add('hidden');
        modal.classList.remove('flex');

        document.body.classList.remove('overflow-hidden');
    }

    @endif


    // =========================================================
    // KLIK AREA LUAR MODAL
    // =========================================================

    document.getElementById('modalBuatKalender')
        ?.addEventListener('click', function(event) {
            if (event.target === this) {
                tutupModalBuatKalender();
            }
        });

    @if($isDetail)

    document.getElementById('modalEditTanggal')
        ?.addEventListener('click', function(event) {
            if (event.target === this) {
                tutupModalEditTanggal();
            }
        });

    @endif


    // =========================================================
    // TOMBOL ESCAPE
    // =========================================================

    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Escape') return;

        tutupModalBuatKalender();

        @if($isDetail)
        tutupModalEditTanggal();
        @endif
    });


    // =========================================================
    // BUKA KEMBALI MODAL JIKA VALIDASI GAGAL
    // =========================================================

    @if(
        $errors -> has('bulan') ||
        $errors -> has('tahun') ||
        $errors -> has('tanggal_libur') ||
        collect($errors -> keys()) -> contains(
            fn($key) => str_starts_with($key, 'tanggal_libur.')
        )
    )

    document.addEventListener('DOMContentLoaded', function() {
        bukaModalBuatKalender();
    });

    @endif
</script>

@endpush