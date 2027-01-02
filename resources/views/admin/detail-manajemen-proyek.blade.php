@extends('layouts.admin')

@section('title', 'Detail Proyek')

@section('content')

@php
$isAdmin = auth()->check() && in_array(auth()->user()->role, ['admin', 'super_admin']);
$canManageProgress = auth()->check() && auth()->user()->role === 'super_admin';

/*
|--------------------------------------------------------------------------
| DATA ALOKASI PROGRESS
|--------------------------------------------------------------------------
*/

$alokasiProgress = $proyek->progressAnggarans
->keyBy(fn ($item) => strtolower($item->jenis_pekerjaan));

$alokasiStruktur = (int) ($alokasiProgress->get('struktur')?->alokasi_anggaran ?? 0);
$alokasiArsitektur = (int) ($alokasiProgress->get('arsitektur')?->alokasi_anggaran ?? 0);
$alokasiMep = (int) ($alokasiProgress->get('mep')?->alokasi_anggaran ?? 0);

$totalAlokasi = $alokasiStruktur + $alokasiArsitektur + $alokasiMep;
$totalRab = (int) ($proyek->anggaran ?? 0);

$formatRupiah = fn ($nilai) => 'Rp ' . number_format((int) $nilai, 0, ',', '.');

/*
|--------------------------------------------------------------------------
| STATUS PROYEK
|--------------------------------------------------------------------------
*/

$statusConfig = match ($proyek->status) {
'Berjalan' => [
'badge' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
'dot' => 'bg-emerald-500',
'label' => 'Berjalan',
],
'Akan Dimulai' => [
'badge' => 'border-blue-200 bg-blue-50 text-blue-700',
'dot' => 'bg-blue-500',
'label' => 'Akan Dimulai',
],
'Ditunda' => [
'badge' => 'border-amber-200 bg-amber-50 text-amber-700',
'dot' => 'bg-amber-500',
'label' => 'Ditunda',
],
'Selesai' => [
'badge' => 'border-slate-200 bg-slate-100 text-slate-600',
'dot' => 'bg-slate-400',
'label' => 'Selesai',
],
default => [
'badge' => 'border-slate-200 bg-slate-50 text-slate-600',
'dot' => 'bg-slate-400',
'label' => $proyek->status,
],
};

$persenStruktur = $totalRab > 0
? ($alokasiStruktur / $totalRab) * 100
: 0;

$persenArsitektur = $totalRab > 0
? ($alokasiArsitektur / $totalRab) * 100
: 0;

$persenMep = $totalRab > 0
? ($alokasiMep / $totalRab) * 100
: 0;
@endphp

{{-- ===================================================================== --}}
{{-- FLASH MESSAGE --}}
{{-- ===================================================================== --}}

@if(session('success'))
<div class="mb-6 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700 shadow-sm" role="alert">
    <div class="flex items-center gap-2.5">
        <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="text-sm font-medium">{{ session('success') }}</span>
    </div>

    <button type="button" onclick="this.parentElement.remove()" class="rounded-lg p-1 text-emerald-500 transition hover:bg-emerald-100 hover:text-emerald-700" aria-label="Tutup notifikasi">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>
@endif

@if(session('error'))
<div class="mb-6 flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-700 shadow-sm" role="alert">
    <div class="flex items-center gap-2.5">
        <svg class="h-5 w-5 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.82 15a2 2 0 001.71 3h17.64a2 2 0 001.71-3l-8.82-15a2 2 0 00-3.42 0z" />
        </svg>
        <span class="text-sm font-medium">{{ session('error') }}</span>
    </div>

    <button type="button" onclick="this.parentElement.remove()" class="rounded-lg p-1 text-rose-500 transition hover:bg-rose-100 hover:text-rose-700" aria-label="Tutup notifikasi">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>
@endif

{{-- ===================================================================== --}}
{{-- PAGE HEADER --}}
{{-- ===================================================================== --}}

<div class="mb-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

        <div class="min-w-0">
            <div class="mb-2 flex items-center gap-2 text-[11px]">
                <a href="{{ route('proyek.index') }}" class="font-medium text-slate-400 transition hover:text-slate-700">
                    Manajemen Proyek
                </a>

                <svg class="h-3 w-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 18 6-6-6-6" />
                </svg>

                <span class="font-medium text-slate-500">Detail Proyek</span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">
                    {{ $proyek->nama_proyek }}
                </h1>

                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold {{ $statusConfig['badge'] }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $statusConfig['dot'] }}"></span>
                    {{ $statusConfig['label'] }}
                </span>
            </div>

            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Informasi proyek, pengelolaan anggaran, dan akses laporan proyek.
            </p>
        </div>


        <div class="flex shrink-0 items-center gap-2">
            {{-- TOMBOL KEMBALI --}}
            <a
                href="{{ route('proyek.index') }}"
                class="group inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition-all duration-200 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900">
                <svg
                    class="h-4 w-4 transition-transform duration-200 group-hover:-translate-x-0.5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M15 18l-6-6 6-6" />
                </svg>
                Kembali
            </a>

            {{-- TOMBOL EDIT --}}
            @if($isAdmin)
            <button
                type="button"
                onclick="openModal('modalEditProyek')"
                class="group inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-all duration-200 hover:bg-slate-800 hover:shadow-md active:scale-[0.98]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 20h9" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" />
                </svg>

                Edit Proyek
            </button>
            @endif
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- PROJECT COVER --}}
{{-- ===================================================================== --}}

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    <div class="relative">

        @if($proyek->gambar)

        <img
            src="{{ asset('storage/' . $proyek->gambar) }}"
            alt="Foto {{ $proyek->nama_proyek }}"
            class="h-52 w-full object-cover sm:h-64 lg:h-72">

        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 via-black/25 to-transparent p-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <p class="mb-1 text-[10px] font-medium uppercase tracking-wider text-white/70">
                        Proyek
                    </p>

                    <h2 class="truncate text-lg font-semibold text-white sm:text-xl">
                        {{ $proyek->nama_proyek }}
                    </h2>
                </div>

                <span class="{{ $statusConfig['badge'] }} inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold">
                    <span class="{{ $statusConfig['dot'] }} h-1.5 w-1.5 rounded-full"></span>
                    {{ $statusConfig['label'] }}
                </span>
            </div>
        </div>

        @else

        <div class="flex h-52 w-full items-center justify-center bg-slate-50 sm:h-64 lg:h-72">
            <div class="text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-400 shadow-sm">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5l4.5-4.5a2.25 2.25 0 013.182 0L15 16.318m-2.25-2.25l1.568-1.568a2.25 2.25 0 013.182 0L21 16m-9-7.5h.008v.008H12V8.5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 19.5h16.5A1.75 1.75 0 0022 17.75V6.25A1.75 1.75 0 0020.25 4.5H3.75A1.75 1.75 0 002 6.25v11.5a1.75 1.75 0 001.75 1.75z" />
                    </svg>
                </div>

                <p class="mt-3 text-sm font-medium text-slate-700">
                    Belum ada foto proyek
                </p>

                <p class="mt-1 text-xs text-slate-400">
                    Tambahkan foto proyek melalui menu Edit Proyek.
                </p>
            </div>
        </div>

        @endif

    </div>

    {{-- INFORMASI PROYEK --}}

    <div class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">

        {{-- LOKASI --}}
        <div class="px-5 py-4">
            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                Lokasi
            </p>

            <div class="mt-1.5 flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 10.5-7.5 10.5S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                </svg>

                <p class="truncate text-sm font-semibold text-slate-800">
                    {{ $proyek->lokasi ?: '-' }}
                </p>
            </div>
        </div>

        {{-- PEMILIK --}}
        <div class="px-5 py-4">
            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                Pemilik
            </p>

            <div class="mt-1.5 flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20.25a8.25 8.25 0 0115 0" />
                </svg>

                <p class="truncate text-sm font-semibold text-slate-800">
                    {{ $proyek->nama_pemilik ?: '-' }}
                </p>
            </div>
        </div>

        {{-- ANGGARAN --}}
        <div class="px-5 py-4">
            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                Anggaran
            </p>

            <div class="mt-1.5 flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m3-9.75h-4.125a2.625 2.625 0 100 5.25h2.25a2.625 2.625 0 110 5.25H9" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3.75h10.5A2.25 2.25 0 0119.5 6v12a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 18V6a2.25 2.25 0 012.25-2.25z" />
                </svg>

                <p class="truncate text-sm font-semibold text-slate-800">
                    {{ $formatRupiah($totalRab) }}
                </p>
            </div>
        </div>

        {{-- PERIODE --}}
        <div class="px-5 py-4">
            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                Periode Proyek
            </p>

            <div class="mt-1.5 flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3.75 8.25h16.5" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.25h13.5A2.25 2.25 0 0121 7.5v11.25A2.25 2.25 0 0118.75 21H5.25A2.25 2.25 0 013 18.75V7.5a2.25 2.25 0 012.25-2.25z" />
                </svg>

                <p class="truncate text-sm font-semibold text-slate-800">
                    {{ $proyek->tanggal_mulai ? \Carbon\Carbon::parse($proyek->tanggal_mulai)->format('d M Y') : '-' }}
                    <span class="font-normal text-slate-400">—</span>
                    {{ $proyek->estimasi_selesai ? \Carbon\Carbon::parse($proyek->estimasi_selesai)->format('d M Y') : '-' }}
                </p>
            </div>
        </div>

    </div>
</section>

{{-- ===================================================================== --}}
{{-- QUICK ACCESS --}}
{{-- ===================================================================== --}}

<section class="mt-6">

    <div class="mb-4">
        <h2 class="text-base font-semibold tracking-tight text-slate-900">
            Akses Cepat
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Akses informasi utama yang berkaitan dengan proyek.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">

        {{-- BUKU HARIAN --}}

        <a href="{{ route('proyek.laporan.admin', $proyek->id) }}" class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-400 hover:shadow-md">
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition group-hover:bg-slate-900 group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 19.5A2.5 2.5 0 016.5 17H20M4 19.5A2.5 2.5 0 001.5 17V5A2.5 2.5 0 014 2.5h12A2.5 2.5 0 0118.5 5v12" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm font-semibold text-slate-900">
                            Buku Harian Lapangan
                        </h3>

                        <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 18 6-6-6-6" />
                        </svg>
                    </div>

                    <p class="mt-1 text-xs leading-5 text-slate-500">
                        Pantau laporan, foto, aktivitas, dan progres harian.
                    </p>
                </div>
            </div>
        </a>

        {{-- KEUANGAN --}}

        <a href="{{ route('proyek.keuangan', $proyek->id) }}" class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-400 hover:shadow-md">
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition group-hover:bg-slate-900 group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 10h18M7 15h.01M11 15h2M5 6h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2Z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm font-semibold text-slate-900">
                            Laporan Keuangan
                        </h3>

                        <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 18 6-6-6-6" />
                        </svg>
                    </div>

                    <p class="mt-1 text-xs leading-5 text-slate-500">
                        Pantau pemasukan, pengeluaran, kasbon, dan payroll.
                    </p>
                </div>
            </div>
        </a>

        {{-- AI FORECAST --}}

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-slate-500 shadow-sm">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M13 10V3L4 14h7l-2 7 9-11h-7z" />
                    </svg>
                </div>

                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-semibold text-slate-700">
                            AI Forecasting
                        </h3>

                        <span class="rounded-full bg-white px-2 py-0.5 text-[9px] font-medium text-slate-400">
                            Segera
                        </span>
                    </div>

                    <p class="mt-1 text-xs leading-5 text-slate-400">
                        Prediksi kebutuhan material dan tren proyek.
                    </p>
                </div>
            </div>
        </div>

    </div>
</section>

{{-- ===================================================================== --}}
{{-- UNSUR PROGRESS --}}
{{-- ===================================================================== --}}

<section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

    {{-- HEADER --}}

    <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </div>

                    <h2 class="text-base font-semibold tracking-tight text-slate-900">
                        Unsur Progress
                    </h2>
                </div>

                <p class="mt-2 text-sm text-slate-500">
                    Pengaturan pembagian anggaran untuk Struktur, Arsitektur, dan MEP.
                </p>
            </div>

            <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                3 Unsur Pekerjaan
            </span>
        </div>
    </div>

    <div class="space-y-6 p-5 sm:p-6 lg:p-7">

        {{-- RINGKASAN RAB --}}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m3-9.75h-4.125a2.625 2.625 0 100 5.25h2.25a2.625 2.625 0 110 5.25H9" />
                        </svg>
                    </div>

                    <p class="text-sm font-medium text-slate-500">
                        Total RAB Proyek
                    </p>
                </div>

                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    {{ $formatRupiah($totalRab) }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center gap-2">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15l3-3 3 2 5-6" />
                        </svg>
                    </div>

                    <p class="text-sm font-medium text-slate-500">
                        Total Alokasi Progress
                    </p>
                </div>

                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">
                    {{ $formatRupiah($totalAlokasi) }}
                </p>

                <p class="mt-1 text-xs font-medium {{ $totalAlokasi === $totalRab ? 'text-emerald-600' : 'text-amber-600' }}">
                    {{ $totalAlokasi === $totalRab ? 'Alokasi sudah sesuai RAB' : 'Alokasi belum sesuai RAB' }}
                </p>
            </div>

        </div>

        {{-- ALOKASI ANGGARAN --}}

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">

            <div class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <h3 class="text-base font-semibold text-slate-900">
                        Alokasi Anggaran Unsur Progress
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Pembagian total RAB berdasarkan tiga unsur pekerjaan.
                    </p>
                </div>

                @if($canManageProgress)
                <button
                    type="button"
                    id="btnEditAlokasi"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-black">

                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.862 4.487l1.651-1.651a2.121 2.121 0 013 3l-1.651 1.651M16.862 4.487L7.5 13.849 6 18l4.151-1.5 9.862-9.862M16.862 4.487l3 3" />
                    </svg>

                    Edit Alokasi
                </button>
                @endif

            </div>

            <form
                id="formAlokasiProgress"
                action="{{ route('proyek.progress-anggaran.update', $proyek->id) }}"
                method="POST"
                class="space-y-5 p-5">

                @csrf
                @method('PUT')

                {{-- INPUT ALOKASI --}}


                {{-- INPUT ALOKASI DAN PERSENTASE --}}

                <div class="grid grid-cols-1 gap-5 md:grid-cols-3">

                    {{-- STRUKTUR --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between gap-2">
                            <label for="struktur" class="text-sm font-semibold text-slate-800">
                                Pekerjaan Struktur
                            </label>

                            <span id="persenStruktur"
                                class="text-sm font-bold text-slate-900">
                                {{ number_format($persenStruktur, 2, ',', '.') }}%
                            </span>
                        </div>

                        <div class="relative mt-3">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">
                                Rp
                            </span>

                            <input
                                type="number"
                                name="struktur"
                                id="struktur"
                                min="0"
                                step="1"
                                value="{{ old('struktur', $alokasiStruktur) }}"
                                data-original="{{ $alokasiStruktur }}"
                                readonly
                                required
                                @disabled(!$canManageProgress)
                                class="input-alokasi w-full rounded-lg border border-slate-200 bg-slate-50 py-3 pl-10 pr-3 text-sm font-medium text-slate-900 outline-none transition focus:border-slate-900 focus:ring-1 focus:ring-slate-900 disabled:cursor-not-allowed">
                        </div>

                        <div class="mt-4">
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    id="barStruktur"
                                    class="h-full rounded-full bg-slate-800 transition-all duration-300"
                                    style="width: {{ min(100, max(0, $persenStruktur)) }}%">
                                </div>
                            </div>

                            <div class="mt-2 flex items-center justify-between text-xs text-slate-400">
                                <span>Proporsi RAB</span>
                                <span id="nilaiPersenStruktur">
                                    {{ number_format($persenStruktur, 2, ',', '.') }}%
                                </span>
                            </div>
                        </div>

                        @error('struktur')
                        <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- ARSITEKTUR --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between gap-2">
                            <label for="arsitektur" class="text-sm font-semibold text-slate-800">
                                Pekerjaan Arsitektur
                            </label>

                            <span id="persenArsitektur"
                                class="text-sm font-bold text-slate-900">
                                {{ number_format($persenArsitektur, 2, ',', '.') }}%
                            </span>
                        </div>

                        <div class="relative mt-3">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">
                                Rp
                            </span>

                            <input
                                type="number"
                                name="arsitektur"
                                id="arsitektur"
                                min="0"
                                step="1"
                                value="{{ old('arsitektur', $alokasiArsitektur) }}"
                                data-original="{{ $alokasiArsitektur }}"
                                readonly
                                required
                                @disabled(!$canManageProgress)
                                class="input-alokasi w-full rounded-lg border border-slate-200 bg-slate-50 py-3 pl-10 pr-3 text-sm font-medium text-slate-900 outline-none transition focus:border-slate-900 focus:ring-1 focus:ring-slate-900 disabled:cursor-not-allowed">
                        </div>

                        <div class="mt-4">
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    id="barArsitektur"
                                    class="h-full rounded-full bg-slate-500 transition-all duration-300"
                                    style="width: {{ min(100, max(0, $persenArsitektur)) }}%">
                                </div>
                            </div>

                            <div class="mt-2 flex items-center justify-between text-xs text-slate-400">
                                <span>Proporsi RAB</span>
                                <span id="nilaiPersenArsitektur">
                                    {{ number_format($persenArsitektur, 2, ',', '.') }}%
                                </span>
                            </div>
                        </div>

                        @error('arsitektur')
                        <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- MEP --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex items-center justify-between gap-2">
                            <label for="mep" class="text-sm font-semibold text-slate-800">
                                Mechanical, Electrical, and Plumbing
                            </label>

                            <span id="persenMep"
                                class="text-sm font-bold text-slate-900">
                                {{ number_format($persenMep, 2, ',', '.') }}%
                            </span>
                        </div>

                        <div class="relative mt-3">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">
                                Rp
                            </span>

                            <input
                                type="number"
                                name="mep"
                                id="mep"
                                min="0"
                                step="1"
                                value="{{ old('mep', $alokasiMep) }}"
                                data-original="{{ $alokasiMep }}"
                                readonly
                                required
                                @disabled(!$canManageProgress)
                                class="input-alokasi w-full rounded-lg border border-slate-200 bg-slate-50 py-3 pl-10 pr-3 text-sm font-medium text-slate-900 outline-none transition focus:border-slate-900 focus:ring-1 focus:ring-slate-900 disabled:cursor-not-allowed">
                        </div>

                        <div class="mt-4">
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    id="barMep"
                                    class="h-full rounded-full bg-slate-400 transition-all duration-300"
                                    style="width: {{ min(100, max(0, $persenMep)) }}%">
                                </div>
                            </div>

                            <div class="mt-2 flex items-center justify-between text-xs text-slate-400">
                                <span>Proporsi RAB</span>
                                <span id="nilaiPersenMep">
                                    {{ number_format($persenMep, 2, ',', '.') }}%
                                </span>
                            </div>
                        </div>

                        @error('mep')
                        <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- TOTAL ALOKASI --}}

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">

                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-slate-600">
                            Total Alokasi
                        </span>

                        <span id="totalAlokasiTeks" class="text-base font-bold text-slate-900">
                            {{ $formatRupiah($totalAlokasi) }}
                        </span>
                    </div>

                    <div class="mt-2 flex items-center justify-between gap-3">
                        <span class="text-sm text-slate-500">
                            Total RAB
                        </span>

                        <span class="text-sm font-semibold text-slate-700">
                            {{ $formatRupiah($totalRab) }}
                        </span>
                    </div>

                    <div class="mt-3 border-t border-slate-200 pt-3">
                        <p id="statusAlokasi" class="text-xs font-medium {{ $totalAlokasi === $totalRab ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $totalAlokasi === $totalRab ? 'Total alokasi sudah sesuai dengan RAB.' : 'Total alokasi harus sama dengan RAB.' }}
                        </p>
                    </div>

                </div>

                {{-- TOMBOL EDIT --}}

                @if($canManageProgress)
                <div id="aksiEditAlokasi" class="hidden justify-end gap-3 border-t border-slate-100 pt-5">

                    <button
                        type="button"
                        id="btnBatalAlokasi"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        Batal
                    </button>

                    <button
                        type="submit"
                        id="btnSimpanAlokasi"
                        class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-black">
                        Simpan Perubahan
                    </button>

                </div>
                @endif

            </form>
        </div>

    </div>
</section>

{{-- ===================================================================== --}}
{{-- MODAL EDIT PROYEK --}}
{{-- ===================================================================== --}}

@if($isAdmin)

<div id="modalEditProyek" class="fixed inset-0 z-[999] hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="modalEditProyekTitle">

    <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" onclick="closeModal('modalEditProyek')"></div>

    <div class="relative flex min-h-full items-center justify-center p-4 sm:p-6">

        <div class="relative w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl" onclick="event.stopPropagation()">

            {{-- MODAL HEADER --}}

            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Konfigurasi
                    </p>

                    <h3 id="modalEditProyekTitle" class="mt-1 text-base font-semibold text-slate-900">
                        Edit Data Proyek
                    </h3>
                </div>

                <button type="button" onclick="closeModal('modalEditProyek')" class="rounded-lg bg-slate-50 p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('proyek.update', $proyek->id) }}" method="POST" enctype="multipart/form-data">

                @csrf
                @method('PUT')

                <div class="max-h-[calc(100vh-150px)] overflow-y-auto px-5 py-5 sm:px-6">

                    {{-- GAMBAR --}}

                    <div class="mb-5">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                            Gambar Proyek
                        </label>

                        <div class="overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 transition hover:border-slate-400">

                            @if($proyek->gambar)
                            <div class="relative">
                                <img src="{{ asset('storage/' . $proyek->gambar) }}" alt="Foto proyek" class="h-36 w-full object-cover">

                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent px-3 pb-3 pt-8">
                                    <p class="text-[11px] font-medium text-white">
                                        Foto proyek saat ini
                                    </p>
                                </div>
                            </div>
                            @endif

                            <input
                                id="file-upload-edit"
                                name="gambar"
                                type="file"
                                class="sr-only"
                                accept="image/png, image/jpeg, image/jpg"
                                onchange="previewTextEdit(this)">

                            <label for="file-upload-edit" class="flex cursor-pointer items-center gap-4 px-4 py-4">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm">
                                    <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2Z" />
                                    </svg>
                                </div>

                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900">
                                        Pilih gambar baru
                                    </p>

                                    <p id="file-name-edit" class="mt-0.5 truncate text-xs text-slate-400">
                                        JPG / PNG · Maks. 2 MB
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- NAMA PROYEK --}}

                    <div class="mb-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                            Nama Proyek
                        </label>

                        <input
                            type="text"
                            name="nama_proyek"
                            value="{{ $proyek->nama_proyek }}"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">
                    </div>

                    {{-- LOKASI --}}

                    <div class="mb-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                            Lokasi Proyek
                        </label>

                        <input
                            type="text"
                            name="lokasi"
                            value="{{ $proyek->lokasi }}"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">
                    </div>

                    {{-- PEMILIK DAN KONTAK --}}

                    <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                                Pemilik / Klien
                            </label>

                            <input
                                type="text"
                                name="nama_pemilik"
                                value="{{ $proyek->nama_pemilik }}"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                                Kontak
                            </label>

                            <input
                                type="text"
                                name="kontak_pemilik"
                                value="{{ $proyek->kontak_pemilik }}"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">
                        </div>

                    </div>

                    {{-- ANGGARAN --}}

                    <div class="mb-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                            Anggaran / RAB
                        </label>

                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xs font-medium text-slate-400">
                                Rp
                            </span>

                            <input
                                type="number"
                                name="anggaran"
                                value="{{ $proyek->anggaran }}"
                                min="0"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-9 pr-3.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">
                        </div>
                    </div>

                    {{-- TANGGAL --}}

                    <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                                Tanggal Mulai
                            </label>

                            <input
                                type="date"
                                name="tanggal_mulai"
                                value="{{ $proyek->tanggal_mulai?->format('Y-m-d') }}"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                                Estimasi Selesai
                            </label>

                            <input
                                type="date"
                                name="estimasi_selesai"
                                value="{{ $proyek->estimasi_selesai?->format('Y-m-d') }}"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">
                        </div>

                    </div>

                    {{-- STATUS --}}

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-500">
                            Status Proyek
                        </label>

                        <select
                            name="status"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-400 focus:bg-white focus:ring-2 focus:ring-slate-900/10">

                            <option value="Akan Dimulai" {{ $proyek->status === 'Akan Dimulai' ? 'selected' : '' }}>
                                Akan Dimulai
                            </option>

                            <option value="Berjalan" {{ $proyek->status === 'Berjalan' ? 'selected' : '' }}>
                                Berjalan
                            </option>

                            <option value="Ditunda" {{ $proyek->status === 'Ditunda' ? 'selected' : '' }}>
                                Ditunda
                            </option>

                            <option value="Selesai" {{ $proyek->status === 'Selesai' ? 'selected' : '' }}>
                                Selesai
                            </option>

                        </select>
                    </div>

                </div>

                {{-- MODAL FOOTER --}}

                <div class="flex justify-end gap-2.5 border-t border-slate-100 px-5 py-4 sm:px-6">

                    <button
                        type="button"
                        onclick="closeModal('modalEditProyek')"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-black">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

@endif

{{-- ===================================================================== --}}
{{-- JAVASCRIPT --}}
{{-- ===================================================================== --}}

<script>
    document.addEventListener('DOMContentLoaded', function() {

        /*
        |--------------------------------------------------------------------------
        | MODAL
        |--------------------------------------------------------------------------
        */

        window.openModal = function(modalID) {
            const modal = document.getElementById(modalID);

            if (!modal) return;

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        };

        window.closeModal = function(modalID) {
            const modal = document.getElementById(modalID);

            if (!modal) return;

            modal.classList.add('hidden');

            const masihAdaModalTerbuka = document.querySelector('[id^="modal"]:not(.hidden)');

            if (!masihAdaModalTerbuka) {
                document.body.classList.remove('overflow-hidden');
            }
        };

        document.addEventListener('keydown', function(event) {
            if (event.key !== 'Escape') return;

            const modalTerbuka = document.querySelector('[id^="modal"]:not(.hidden)');

            if (modalTerbuka) {
                window.closeModal(modalTerbuka.id);
            }
        });

        /*
        |--------------------------------------------------------------------------
        | PREVIEW NAMA FILE
        |--------------------------------------------------------------------------
        */

        window.previewTextEdit = function(input) {
            const fileName = document.getElementById('file-name-edit');

            if (!fileName) return;

            fileName.textContent = input.files.length ?
                input.files[0].name :
                'JPG / PNG · Maks. 2 MB';
        };

        /*
        |--------------------------------------------------------------------------
        | ALOKASI ANGGARAN PROGRESS
        |--------------------------------------------------------------------------
        */

        const form = document.getElementById('formAlokasiProgress');

        if (form) {

            const btnEdit = document.getElementById('btnEditAlokasi');
            const btnBatal = document.getElementById('btnBatalAlokasi');
            const aksiEdit = document.getElementById('aksiEditAlokasi');

            const totalTeks = document.getElementById('totalAlokasiTeks');
            const statusAlokasi = document.getElementById('statusAlokasi');

            const inputs = [
                document.getElementById('struktur'),
                document.getElementById('arsitektur'),
                document.getElementById('mep')
            ].filter(Boolean);

            const totalRab = Number(@json($totalRab));

            const formatRupiah = (nilai) => {
                return 'Rp ' + new Intl.NumberFormat('id-ID', {
                    maximumFractionDigits: 0
                }).format(nilai);
            };

            /*
            |--------------------------------------------------------------------------
            | HITUNG TOTAL ALOKASI
            |--------------------------------------------------------------------------
            */

            function hitungTotal() {

                const total = inputs.reduce((jumlah, input) => {
                    return jumlah + Math.max(0, Number(input.value) || 0);
                }, 0);

                if (totalTeks) {
                    totalTeks.textContent = formatRupiah(total);
                }

                const sesuai = total === totalRab;

                if (statusAlokasi) {
                    statusAlokasi.textContent = sesuai ?
                        'Total alokasi sudah sesuai dengan RAB.' :
                        'Total alokasi harus sama dengan RAB proyek.';

                    statusAlokasi.classList.remove(
                        'text-emerald-600',
                        'text-amber-600'
                    );

                    statusAlokasi.classList.add(
                        sesuai ? 'text-emerald-600' : 'text-amber-600'
                    );
                }

                return {
                    total,
                    sesuai
                };
            }

            /*
            |--------------------------------------------------------------------------
            | MODE EDIT
            |--------------------------------------------------------------------------
            */

            function aktifkanModeEdit() {

                inputs.forEach(input => {
                    input.readOnly = false;

                    input.classList.remove('bg-slate-50');
                    input.classList.add('bg-white');
                });

                if (btnEdit) {
                    btnEdit.classList.add('hidden');
                }

                if (aksiEdit) {
                    aksiEdit.classList.remove('hidden');
                    aksiEdit.classList.add('flex');
                }

                hitungTotal();
            }

            /*
            |--------------------------------------------------------------------------
            | BATAL EDIT
            |--------------------------------------------------------------------------
            */

            function batalkanEdit() {

                inputs.forEach(input => {
                    input.value = input.dataset.original;

                    input.readOnly = true;

                    input.classList.remove('bg-white');
                    input.classList.add('bg-slate-50');
                });

                hitungTotal();

                if (aksiEdit) {
                    aksiEdit.classList.add('hidden');
                    aksiEdit.classList.remove('flex');
                }

                if (btnEdit) {
                    btnEdit.classList.remove('hidden');
                }
            }

            if (btnEdit) {
                btnEdit.addEventListener('click', aktifkanModeEdit);
            }

            if (btnBatal) {
                btnBatal.addEventListener('click', batalkanEdit);
            }

            inputs.forEach(input => {
                input.addEventListener('input', hitungTotal);
            });

            /*
            |--------------------------------------------------------------------------
            | KONFIRMASI SIMPAN ALOKASI
            |--------------------------------------------------------------------------
            */

            form.addEventListener('submit', async function(event) {

                event.preventDefault();

                const hasilHitung = hitungTotal();

                if (hasilHitung.total !== totalRab) {

                    if (window.Swal) {
                        await window.Swal.fire({
                            icon: 'warning',
                            title: 'Total Alokasi Tidak Sesuai',
                            text: 'Total alokasi Struktur, Arsitektur, dan MEP harus sama dengan RAB proyek.',
                            confirmButtonText: 'Mengerti',
                            confirmButtonColor: '#0f172a'
                        });
                    } else {
                        alert('Total alokasi harus sama dengan RAB proyek.');
                    }

                    return;
                }

                if (window.Swal) {

                    const konfirmasi = await window.Swal.fire({
                        icon: 'question',
                        title: 'Simpan Perubahan?',
                        text: 'Pastikan pembagian anggaran ketiga unsur sudah benar sebelum disimpan.',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Simpan',
                        cancelButtonText: 'Periksa Kembali',
                        reverseButtons: true,
                        confirmButtonColor: '#0f172a',
                        cancelButtonColor: '#64748b'
                    });

                    if (!konfirmasi.isConfirmed) {
                        return;
                    }

                } else {

                    if (!confirm('Simpan perubahan alokasi anggaran?')) {
                        return;
                    }

                }

                /*
                 * Menggunakan native submit agar event submit
                 * tidak dipanggil kembali.
                 */

                HTMLFormElement.prototype.submit.call(form);
            });

            /*
            |--------------------------------------------------------------------------
            | HITUNG SAAT HALAMAN DIBUKA
            |--------------------------------------------------------------------------
            */

            hitungTotal();
        }

        /*
        |--------------------------------------------------------------------------
        | SWEETALERT FLASH MESSAGE
        |--------------------------------------------------------------------------
        */

        const validationErrors = @json($errors -> all());
        const successMessage = @json(session('success'));
        const errorMessage = @json(session('error'));

        if (window.Swal) {

            if (validationErrors.length > 0) {

                window.Swal.fire({
                    icon: 'error',
                    title: 'Periksa Input',
                    text: validationErrors.join(' '),
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#0f172a'
                });

            } else if (errorMessage) {

                window.Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: errorMessage,
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#0f172a'
                });

            } else if (successMessage) {

                window.Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: successMessage,
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0f172a',
                    timer: 3000,
                    timerProgressBar: true
                });

            }

        }

    });
</script>

@endsection