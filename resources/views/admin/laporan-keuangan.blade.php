@extends('layouts.admin')

@section('title', 'Manajemen Dana Proyek - ' . $proyek->nama_proyek)

@section('content')

@php
$isSuperAdmin = auth()->check()
&& auth()->user()->role === 'super_admin';

// =====================================================
// PERSENTASE SISA DANA
// =====================================================

$persentaseSisaDana = $totalPemasukan > 0
? round(($kasTersedia / $totalPemasukan) * 100, 2)
: 0;

$progressSisaDana = min(max($persentaseSisaDana, 0), 100);

// =====================================================
// STATUS KETERSEDIAAN DANA
// =====================================================

if ($totalPemasukan <= 0) {
    $statusText='Belum Dicairkan' ;
    $statusColor='text-slate-600' ;
    $statusDotColor='bg-slate-400' ;
    $statusBgColor='bg-slate-50' ;
    $statusBorderColor='border-slate-200' ;

    } elseif ($kasTersedia <=0) {
    $statusText='Defisit' ;
    $statusColor='text-rose-600' ;
    $statusDotColor='bg-rose-500' ;
    $statusBgColor='bg-rose-50' ;
    $statusBorderColor='border-rose-100' ;

    } elseif ($persentaseSisaDana <=15) {
    $statusText='Kritis' ;
    $statusColor='text-rose-600' ;
    $statusDotColor='bg-rose-500' ;
    $statusBgColor='bg-rose-50' ;
    $statusBorderColor='border-rose-100' ;

    } elseif ($persentaseSisaDana <=30) {
    $statusText='Waspada' ;
    $statusColor='text-amber-600' ;
    $statusDotColor='bg-amber-500' ;
    $statusBgColor='bg-amber-50' ;
    $statusBorderColor='border-amber-100' ;

    } else {
    $statusText='Aman' ;
    $statusColor='text-emerald-600' ;
    $statusDotColor='bg-emerald-500' ;
    $statusBgColor='bg-emerald-50' ;
    $statusBorderColor='border-emerald-100' ;
    }

    $kategoriPengeluaran=[ 'Belanja Bahan' , 'Ongkos Tukang' , 'Operasional Pegawai' , 'Operasional Kantor' , 'Lain-lain' ,
    ];
    @endphp

    <div class="space-y-6">

    {{-- =====================================================
        HEADER DAN RINGKASAN KEUANGAN
    ====================================================== --}}
    <section class="relative isolate overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="absolute inset-0 -z-20 bg-gradient-to-br from-white via-white to-slate-50"></div>

        <div class="absolute -right-20 -top-20 -z-10 h-64 w-64 rounded-full bg-emerald-100/40 blur-3xl"></div>

        <div class="relative px-6 py-7 sm:px-8 sm:py-8">

            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">

                <div class="min-w-0">

                    <a
                        href="{{ route('proyek.show', $proyek->id) }}"
                        class="mb-6 group inline-flex items-center gap-2.5 text-sm font-medium text-slate-500 transition-all duration-200 hover:text-slate-900">

                        <span class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 shadow-sm transition-all duration-200 group-hover:border-slate-300 group-hover:bg-slate-900 group-hover:text-white">
                            <i class="fas fa-arrow-left text-xs"></i>
                        </span>

                        <span class="transition-transform duration-200 group-hover:-translate-x-0.5">
                            Kembali ke Detail Proyek
                        </span>
                    </a>

                    <div class="mb-3 flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-400">
                            Keuangan & Arus Kas Proyek
                        </span>
                    </div>

                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                        Manajemen Dana
                    </h1>

                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 sm:text-[15px]">
                        Pantau pemasukan, pengeluaran, piutang, kasbon, dan pembayaran upah dalam satu ruang kerja keuangan proyek.
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-400">
                        <span class="font-medium text-slate-600">
                            {{ $proyek->nama_proyek }}
                        </span>

                        <span class="hidden h-1 w-1 rounded-full bg-slate-300 sm:block"></span>

                        <span>{{ $proyek->lokasi }}</span>
                    </div>

                </div>

                <div class="shrink-0">
                    <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-600">
                        <span class="h-1.5 w-1.5 rounded-full
                            {{ $proyek->status === 'Berjalan'
                                ? 'bg-emerald-500'
                                : ($proyek->status === 'Akan Dimulai'
                                    ? 'bg-blue-500'
                                    : 'bg-slate-400') }}">
                        </span>
                        {{ $proyek->status }}
                    </span>
                </div>

            </div>

            {{-- =====================================================
                REALISASI ANGGARAN DAN STATISTIK
            ====================================================== --}}
            <section class="mt-7 border-t border-slate-100 pt-6">

                {{-- HEADER REALISASI --}}
                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-slate-900"></span>

                            <h2 class="text-sm font-semibold text-slate-800">
                                Realisasi Anggaran
                            </h2>
                        </div>

                        <p class="mt-1 text-xs text-slate-400">
                            Ringkasan pencairan dan penggunaan dana proyek.
                        </p>
                    </div>

                    {{-- RAB SEBAGAI INFORMASI PENDUKUNG --}}
                    <div class="inline-flex items-center gap-3 rounded-xl bg-slate-100/80 px-4 py-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-500 shadow-sm">
                            <i class="fas fa-wallet text-sm"></i>
                        </div>

                        <div class="flex flex-col">
                            <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500">
                                Total RAB
                            </span>

                            <span class="text-sm font-semibold tracking-tight text-slate-900">
                                Rp {{ number_format($totalAnggaran, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                </div>


                {{-- PENCAIRAN, PENGGUNAAN, DAN SISA DANA --}}
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">

                    {{-- =================================================
            DANA DICAIRKAN
        ================================================== --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">

                        <div class="flex items-center justify-between gap-3">

                            <div>
                                <p class="text-xs font-medium text-slate-500">
                                    Dana Dicairkan
                                </p>

                                <p class="mt-2 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                                    Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
                                </p>

                                <p class="mt-1 text-xs text-slate-400">
                                    Dana yang telah diterima proyek
                                </p>
                            </div>

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8">

                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M7 14l5-5 5 5M12 9v12M5 3h14" />

                                </svg>

                            </div>

                        </div>

                        <div class="mt-5">

                            <div class="mb-2 flex items-center justify-between">

                                <span class="text-[11px] text-slate-400">
                                    Realisasi pencairan
                                </span>

                                <span class="text-xs font-semibold text-emerald-600">
                                    {{ number_format($persentasePencairan, 1, ',', '.') }}%
                                </span>

                            </div>

                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">

                                <div
                                    class="h-full rounded-full bg-emerald-500 transition-all duration-500"
                                    style="width: {{ $progressPencairan }}%">
                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- =================================================
            DANA DIGUNAKAN
        ================================================== --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">

                        <div class="flex items-center justify-between gap-3">

                            <div>
                                <p class="text-xs font-medium text-slate-500">
                                    Dana Digunakan
                                </p>

                                <p class="mt-2 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                                    Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
                                </p>

                                <p class="mt-1 text-xs text-slate-400">
                                    Total pengeluaran proyek
                                </p>
                            </div>

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8">

                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />

                                </svg>

                            </div>

                        </div>

                        <div class="mt-5">

                            <div class="mb-2 flex items-center justify-between">

                                <span class="text-[11px] text-slate-400">
                                    Realisasi penggunaan
                                </span>

                                <span class="text-xs font-semibold text-slate-600">
                                    {{ number_format($persentasePenggunaan, 1, ',', '.') }}%
                                </span>

                            </div>

                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">

                                <div
                                    class="h-full rounded-full bg-slate-700 transition-all duration-500"
                                    style="width: {{ $progressPenggunaan }}%">
                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- =================================================
            SISA DANA TERSEDIA
        ================================================== --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">

                        <div class="flex items-center justify-between gap-3">

                            <div>
                                <p class="text-xs font-medium text-slate-500">
                                    Sisa Dana Tersedia
                                </p>

                                <p class="mt-2 text-xl font-bold tracking-tight {{ $statusColor }} sm:text-2xl">
                                    Rp {{ number_format($kasTersedia, 0, ',', '.') }}
                                </p>

                                <p class="mt-1 text-xs text-slate-400">
                                    Dana yang masih tersedia
                                </p>
                            </div>

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $statusBgColor }} {{ $statusColor }}">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="h-5 w-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8">

                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 8c-2.21 0-4 1.12-4 2.5S9.79 13 12 13s4 1.12 4 2.5S14.21 18 12 18m0-10V6m0 2v10m0 0v2" />

                                </svg>

                            </div>

                        </div>

                        {{-- PERSENTASE SISA DANA --}}
                        <div class="mt-5">

                            <div class="mb-2 flex items-center justify-between">

                                <span class="text-[11px] text-slate-400">
                                    Persentase sisa dana
                                </span>

                                <span class="text-xs font-semibold {{ $statusColor }}">
                                    {{ number_format($persentaseSisaDana, 1, ',', '.') }}%
                                </span>

                            </div>

                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">

                                <div
                                    class="h-full rounded-full transition-all duration-500
                            {{ $persentaseSisaDana <= 15
                                ? 'bg-rose-500'
                                : ($persentaseSisaDana <= 30
                                    ? 'bg-amber-500'
                                    : 'bg-emerald-500') }}"
                                    style="width: {{ $progressSisaDana }}%">
                                </div>

                            </div>

                        </div>

                        {{-- STATUS SISA DANA --}}
                        <div class="mt-3 flex items-center justify-between">

                            <span class="text-[11px] text-slate-400">
                                Status kas
                            </span>

                            <span class="inline-flex items-center gap-1.5 rounded-full border {{ $statusBorderColor }} {{ $statusBgColor }} px-2.5 py-1 text-[11px] font-semibold {{ $statusColor }}">

                                <span class="h-1.5 w-1.5 rounded-full {{ $statusDotColor }}"></span>

                                {{ $statusText }}

                            </span>

                        </div>

                    </div>

                </div>


                {{-- =================================================
        RINGKASAN PIUTANG
    ================================================== --}}
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">

                    <div class="mb-3 flex items-center justify-between">

                        <h3 class="text-xs font-semibold text-slate-700">
                            Ringkasan Piutang
                        </h3>

                        <span class="text-[11px] text-slate-400">
                            {{ $piutangs->count() }} data
                        </span>

                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                        <div>
                            <p class="text-[11px] text-slate-400">
                                Total Piutang
                            </p>

                            <p class="mt-1 text-sm font-semibold text-slate-800 sm:text-base">
                                Rp {{ number_format($totalPiutang, 0, ',', '.') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-[11px] text-slate-400">
                                Terbayar
                            </p>

                            <p class="mt-1 text-sm font-semibold text-emerald-600 sm:text-base">
                                Rp {{ number_format($piutangTerbayar, 0, ',', '.') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-[11px] text-slate-400">
                                Belum Terbayar
                            </p>

                            <p class="mt-1 text-sm font-semibold text-amber-600 sm:text-base">
                                Rp {{ number_format($sisaPiutang, 0, ',', '.') }}
                            </p>
                        </div>

                    </div>

                </div>

            </section>

            {{-- =====================================================
                AKSI KEUANGAN
            ====================================================== --}}
            @if($isSuperAdmin)
            <div class="mt-7 border-t border-slate-100 pt-6">

                <div class="mb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                        <h2 class="text-sm font-semibold text-slate-800">
                            Aksi Keuangan
                        </h2>
                    </div>

                    <p class="mt-1 text-xs text-slate-500">
                        Catat transaksi dan kelola pembayaran proyek.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">

                    <button
                        type="button"
                        onclick="bukaModalPemasukan()"
                        class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                        + Termin Klien
                    </button>

                    <button
                        type="button"
                        onclick="bukaModalPiutang()"
                        class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-100">
                        + Catat Piutang
                    </button>

                    <button
                        type="button"
                        onclick="bukaModalPengeluaran()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        + Pengeluaran
                    </button>

                    <button
                        type="button"
                        onclick="bukaModalKasbon()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-amber-200 hover:bg-amber-50">
                        + Catat Kasbon
                    </button>

                    <button
                        type="button"
                        onclick="bukaModalGaji()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50">
                        + Bayar Upah
                    </button>

                    <a
                        href="{{ route('proyek.payroll', ['proyek' => $proyek->id, 'from' => 'keuangan']) }}"
                        class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Rincian Upah →
                    </a>

                </div>
            </div>
            @endif

        </div>
    </section>


    {{-- =====================================================
        BUKU KAS PROYEK
    ====================================================== --}}
   {{-- =====================================================
    BUKU KAS PROYEK
====================================================== --}}
<section class="rounded-2xl border border-slate-200 bg-white shadow-sm">

    <div class="flex flex-col gap-4 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <div class="flex items-center gap-2.5">
                <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                <h2 class="text-base font-semibold text-slate-800 sm:text-lg">
                    Buku Kas Proyek
                </h2>
            </div>

            <p class="mt-1.5 text-sm text-slate-500">
                Riwayat pemasukan dan pengeluaran yang telah memengaruhi kas proyek.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">

            <a
                href="{{ route('keuangan.pdf', $proyek->id) }}"
                target="_blank"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">

                <i class="fa-solid fa-file-pdf text-red-600"></i>
                Unduh PDF
            </a>

            <a
                href="{{ route('keuangan.excel', array_merge(
                    ['proyek' => $proyek->id],
                    request()->query()
                )) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-800">

                <i class="fa-solid fa-file-excel"></i>
                Export Excel
            </a>

        </div>
    </div>

    <div class="p-6">

        @if($adaTransaksi)

            {{-- =================================================
                FILTER TRANSAKSI
            ================================================== --}}
            <form
                action="{{ route('proyek.keuangan', $proyek->id) }}"
                method="GET"
                class="mb-6 rounded-2xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5">

                <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <h3 class="text-sm font-semibold text-slate-800">
                            Filter Transaksi
                        </h3>

                        <p class="mt-1 text-xs text-slate-500">
                            Gunakan filter untuk menemukan transaksi berdasarkan informasi tertentu.
                        </p>
                    </div>

                    <span class="text-xs text-slate-400">
                        {{ $keuangans->count() }} dari {{ $keuanganSemua->count() }} transaksi
                    </span>

                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">

                    {{-- PENCARIAN --}}
                    <div>
                        <label
                            for="filterCari"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Cari Transaksi
                        </label>

                        <input
                            type="text"
                            id="filterCari"
                            name="cari"
                            value="{{ $filters['cari'] ?? '' }}"
                            maxlength="255"
                            placeholder="Cari keterangan atau kategori..."
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-4 focus:ring-slate-100">
                    </div>

                    {{-- TANGGAL MULAI --}}
                    <div>
                        <label
                            for="filterTanggalMulai"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Dari Tanggal
                        </label>

                        <input
                            type="date"
                            id="filterTanggalMulai"
                            name="tanggal_mulai"
                            value="{{ $filters['tanggal_mulai'] ?? '' }}"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-4 focus:ring-slate-100">
                    </div>

                    {{-- TANGGAL AKHIR --}}
                    <div>
                        <label
                            for="filterTanggalAkhir"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Sampai Tanggal
                        </label>

                        <input
                            type="date"
                            id="filterTanggalAkhir"
                            name="tanggal_akhir"
                            value="{{ $filters['tanggal_akhir'] ?? '' }}"
                            min="{{ $filters['tanggal_mulai'] ?? '' }}"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-4 focus:ring-slate-100">
                    </div>

                    {{-- JENIS TRANSAKSI --}}
                    <div>
                        <label
                            for="filterTipe"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Jenis Transaksi
                        </label>

                        <select
                            id="filterTipe"
                            name="tipe"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-4 focus:ring-slate-100">

                            <option value="">Semua Jenis</option>

                            <option
                                value="Pemasukan"
                                {{ ($filters['tipe'] ?? '') === 'Pemasukan' ? 'selected' : '' }}>
                                Pemasukan
                            </option>

                            <option
                                value="Pengeluaran"
                                {{ ($filters['tipe'] ?? '') === 'Pengeluaran' ? 'selected' : '' }}>
                                Pengeluaran
                            </option>

                        </select>
                    </div>

                    {{-- KATEGORI --}}
                    <div>
                        <label
                            for="filterKategori"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Kategori
                        </label>

                        <select
                            id="filterKategori"
                            name="kategori"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-4 focus:ring-slate-100">

                            <option value="">Semua Kategori</option>

                            @foreach($daftarKategori as $kategori)
                                <option
                                    value="{{ $kategori }}"
                                    {{ ($filters['kategori'] ?? '') === $kategori ? 'selected' : '' }}>
                                    {{ $kategori }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    {{-- METODE PEMBAYARAN --}}
                    <div>
                        <label
                            for="filterMetode"
                            class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Metode Pembayaran
                        </label>

                        <select
                            id="filterMetode"
                            name="metode_pembayaran"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-4 focus:ring-slate-100">

                            <option value="">Semua Metode</option>

                            <option
                                value="Cash"
                                {{ ($filters['metode_pembayaran'] ?? '') === 'Cash' ? 'selected' : '' }}>
                                Tunai
                            </option>

                            <option
                                value="Transfer"
                                {{ ($filters['metode_pembayaran'] ?? '') === 'Transfer' ? 'selected' : '' }}>
                                Transfer
                            </option>

                        </select>
                    </div>

                </div>

                {{-- TOMBOL FILTER --}}
                <div class="mt-5 flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">

                    <a
                        href="{{ route('proyek.keuangan', $proyek->id) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">

                        <i class="fa-solid fa-rotate-left"></i>
                        Reset Filter
                    </a>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">

                        <i class="fa-solid fa-filter"></i>
                        Terapkan Filter
                    </button>

                </div>

            </form>

            {{-- =================================================
                HASIL FILTER
            ================================================== --}}
            @if($keuangans->count())

                <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">

                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <span class="font-semibold text-slate-800">
                            {{ $keuangans->count() }}
                        </span>
                        transaksi dari
                        <span class="font-semibold text-slate-800">
                            {{ $keuanganSemua->count() }}
                        </span>
                        transaksi.
                    </p>

                    @if(collect($filters)->filter(fn($value) => $value !== null && $value !== '')->isNotEmpty())
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-600">
                            <i class="fa-solid fa-circle-check"></i>
                            Filter sedang diterapkan
                        </span>
                    @endif

                </div>

                {{-- =================================================
                    TABEL BUKU KAS
                ================================================== --}}
                <div class="overflow-x-auto rounded-2xl border border-slate-200">

                    <table class="w-full min-w-[800px] border-collapse text-left">

                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50">

                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Tanggal
                                </th>

                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Transaksi
                                </th>

                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Keterangan
                                </th>

                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Nominal
                                </th>

                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Bukti
                                </th>

                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Aksi
                                </th>

                            </tr>
                        </thead>

                        <tbody class="text-sm text-slate-700">

                            @foreach($keuangans as $item)

                                @php
                                    $terkaitPembayaranPiutang = $item->pembayaranPiutang !== null;

                                    $dapatDiedit = $isSuperAdmin
                                        && is_null($item->kasbon_id)
                                        && !$terkaitPembayaranPiutang
                                        && !in_array($item->kategori, ['Upah Tukang', 'Kasbon Tukang'], true)
                                        && in_array($item->tipe, ['Pemasukan', 'Pengeluaran'], true);
                                @endphp

                                <tr class="border-b border-slate-100 transition hover:bg-slate-50/70">

                                    {{-- TANGGAL --}}
                                    <td class="whitespace-nowrap px-4 py-4 font-medium text-slate-600">
                                        {{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}
                                    </td>

                                    {{-- JENIS TRANSAKSI --}}
                                    <td class="px-4 py-4">

                                        <div class="flex items-center gap-2.5">

                                            <span class="h-2 w-2 shrink-0 rounded-full {{ $item->tipe === 'Pemasukan' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>

                                            <div>

                                                <p class="font-semibold text-slate-700">

                                                    @if($item->kategori === 'Pembayaran Piutang')
                                                        Pembayaran Piutang
                                                    @elseif($item->kategori === 'Termin')
                                                        Termin Klien
                                                    @elseif($item->kategori === 'Kasbon Tukang')
                                                        Pencairan Kasbon
                                                    @elseif($item->kategori === 'Upah Tukang')
                                                        Pembayaran Upah
                                                    @elseif($item->tipe === 'Pengeluaran')
                                                        Pengeluaran Proyek
                                                    @else
                                                        Pemasukan
                                                    @endif

                                                </p>

                                                <p class="mt-0.5 text-xs text-slate-400">
                                                    {{ $item->kategori }}

                                                    @if($item->metode_pembayaran)
                                                        · {{ $item->metode_pembayaran === 'Cash' ? 'Tunai' : $item->metode_pembayaran }}
                                                    @endif
                                                </p>

                                            </div>

                                        </div>

                                    </td>

                                    {{-- KETERANGAN --}}
                                    <td class="min-w-[240px] px-4 py-4 text-slate-500">
                                        {{ $item->keterangan }}
                                    </td>

                                    {{-- NOMINAL --}}
                                    <td class="whitespace-nowrap px-4 py-4 text-right">

                                        <span class="font-semibold {{ $item->tipe === 'Pemasukan' ? 'text-emerald-600' : 'text-slate-800' }}">

                                            {{ $item->tipe === 'Pemasukan' ? '+' : '-' }}
                                            Rp {{ number_format($item->nominal, 0, ',', '.') }}

                                        </span>

                                    </td>

                                    {{-- BUKTI --}}
                                    <td class="px-4 py-4 text-center">

                                        @if($item->bukti_file)

                                            <a
                                                href="{{ asset('storage/' . $item->bukti_file) }}"
                                                target="_blank"
                                                class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                                                Lihat
                                            </a>

                                        @else

                                            <span class="text-slate-300">—</span>

                                        @endif

                                    </td>

                                    {{-- AKSI --}}
                                    <td class="whitespace-nowrap px-4 py-4 text-center">

                                        @if($dapatDiedit)

                                            <button
                                                type="button"
                                                onclick="bukaModalEditTransaksi(this)"
                                                data-url="{{ route('proyek.keuangan.update', [$proyek->id, $item->id]) }}"
                                                data-tipe="{{ $item->tipe }}"
                                                data-kategori="{{ $item->kategori }}"
                                                data-nominal="{{ $item->nominal }}"
                                                data-tanggal="{{ \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') }}"
                                                data-keterangan="{{ $item->keterangan }}"
                                                data-metode="{{ $item->metode_pembayaran ?? 'Cash' }}"
                                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">

                                                Edit

                                            </button>

                                        @else

                                            <span
                                                class="text-xs text-slate-400"
                                                title="Transaksi khusus tidak dapat diedit dari sini">
                                                —
                                            </span>

                                        @endif

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @else

                {{-- TIDAK ADA HASIL FILTER --}}
                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-12 text-center">

                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-lg"></i>
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-800">
                        Tidak Ada Transaksi yang Cocok
                    </h3>

                    <p class="mt-2 text-sm text-slate-500">
                        Tidak ditemukan transaksi berdasarkan filter yang dipilih.
                    </p>

                    <a
                        href="{{ route('proyek.keuangan', $proyek->id) }}"
                        class="mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">

                        <i class="fa-solid fa-rotate-left"></i>
                        Hapus Filter
                    </a>

                </div>

            @endif

        @else

            {{-- BELUM ADA TRANSAKSI SAMA SEKALI --}}
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-14 text-center">

                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <i class="fa-solid fa-wallet text-lg"></i>
                </div>

                <h3 class="mt-4 text-base font-semibold text-slate-800">
                    Buku Kas Kosong
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Belum ada transaksi keuangan yang tercatat untuk proyek ini.
                </p>

            </div>

        @endif

    </div>

</section>


    {{-- =====================================================
        DAFTAR PIUTANG
    ====================================================== --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                    <h2 class="text-base font-semibold text-slate-800 sm:text-lg">
                        Daftar Piutang
                    </h2>
                </div>

                <p class="mt-1.5 text-sm text-slate-500">
                    Pantau tagihan proyek yang belum diterima dan riwayat pembayarannya.
                </p>
            </div>

            <span class="text-xs font-medium text-slate-500">
                {{ $piutangs->count() }} Data Piutang
            </span>
        </div>

        <div class="p-6">

            @if($piutangs->count())

            <div class="space-y-4">

                @foreach($piutangs as $piutang)

                @php
                // Gunakan variabel lokal agar tidak menimpa total sisa piutang.
                $sisaPiutangItem = (float) $piutang->sisa_piutang;
                @endphp

                <div class="rounded-2xl border border-slate-200 p-5">

                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">

                        <div class="min-w-0 flex-1">

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-slate-800">
                                    Piutang #{{ $piutang->id }}
                                </span>

                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                            {{ $piutang->status === 'Lunas'
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : ($piutang->status === 'Dibayar Sebagian'
                                                    ? 'bg-blue-50 text-blue-700'
                                                    : 'bg-amber-50 text-amber-700') }}">
                                    {{ $piutang->status }}
                                </span>
                            </div>

                            <p class="mt-1 text-xs text-slate-400">
                                Dicatat pada {{ \Carbon\Carbon::parse($piutang->tanggal)->translatedFormat('d F Y') }}
                            </p>

                            @if($piutang->keterangan)
                            <p class="mt-3 text-sm leading-6 text-slate-500">
                                {{ $piutang->keterangan }}
                            </p>
                            @endif

                        </div>

                        <div class="grid grid-cols-2 gap-4 lg:min-w-[320px]">

                            <div>
                                <p class="text-xs text-slate-400">Total Piutang</p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    Rp {{ number_format($piutang->nominal, 0, ',', '.') }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">Sisa Piutang</p>
                                <p class="mt-1 text-sm font-semibold {{ $sisaPiutangItem > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                    Rp {{ number_format($sisaPiutangItem, 0, ',', '.') }}
                                </p>
                            </div>

                        </div>

                    </div>

                    {{-- RIWAYAT PEMBAYARAN --}}
                    <div class="mt-5 border-t border-slate-100 pt-4">

                        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Riwayat Pembayaran
                        </p>

                        @if($piutang->pembayaranPiutangs->count())

                        <div class="space-y-3">

                            @foreach($piutang->pembayaranPiutangs as $pembayaran)

                            @php
                            $transaksiBayar = $pembayaran->keuanganProyek;
                            @endphp

                            @if($transaksiBayar)

                            <div class="flex flex-col gap-2 rounded-xl bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">

                                <div>
                                    <p class="text-sm font-semibold text-slate-700">
                                        Rp {{ number_format($transaksiBayar->nominal, 0, ',', '.') }}
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ \Carbon\Carbon::parse($transaksiBayar->tanggal)->translatedFormat('d F Y') }}
                                        ·
                                        {{ $transaksiBayar->metode_pembayaran ?? 'Metode tidak tersedia' }}
                                    </p>

                                    @if($transaksiBayar->keterangan)
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $transaksiBayar->keterangan }}
                                    </p>
                                    @endif
                                </div>

                                <span class="text-xs font-semibold text-emerald-600">
                                    Pembayaran diterima
                                </span>

                            </div>

                            @endif

                            @endforeach

                        </div>

                        @else

                        <div class="rounded-xl bg-amber-50/70 px-4 py-3">
                            <p class="text-xs text-amber-700">
                                Belum ada pembayaran yang dicatat untuk piutang ini.
                            </p>
                        </div>

                        @endif

                    </div>

                    {{-- TOMBOL PEMBAYARAN --}}
                    @if($isSuperAdmin && $sisaPiutangItem > 0)

                    <div class="mt-5 flex justify-end border-t border-slate-100 pt-4">

                        <button
                            type="button"
                            onclick="bukaModalPembayaranPiutang(this)"
                            data-piutang-id="{{ $piutang->id }}"
                            data-sisa="{{ $piutang->sisa_piutang }}"
                            class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                            + Catat Pembayaran
                        </button>

                    </div>

                    @endif

                </div>

                @endforeach

            </div>

            @else

            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-12 text-center">
                <h3 class="text-sm font-semibold text-slate-800">
                    Belum Ada Piutang
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Piutang proyek yang dicatat akan ditampilkan pada bagian ini.
                </p>
            </div>

            @endif

        </div>
    </section>

    </div>


    {{-- =====================================================
    MODAL KHUSUS SUPER ADMIN
====================================================== --}}
    @if($isSuperAdmin)

    {{-- =================================================
        MODAL KASBON
    ================================================== --}}
    <div
        id="modalCatatKasbon"
        data-modal="true"
        class="fixed inset-0 z-[999] hidden items-center justify-center p-4 sm:p-6"
        aria-hidden="true">

        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="tutupModalKasbon()"></div>

        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">

            <div class="flex items-start justify-between border-b border-slate-100 bg-slate-50 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Catat Kasbon</h3>
                    <p class="mt-1 text-sm text-slate-500">Catat pencairan kasbon pekerja.</p>
                </div>

                <button type="button" onclick="tutupModalKasbon()" class="text-slate-400 hover:text-slate-700">
                    ✕
                </button>
            </div>

            <form action="{{ route('kasbon.store', $proyek->id) }}" method="POST">
                @csrf

                <div class="space-y-5 p-6">

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Pekerja *</label>

                        <select
                            name="pegawai_id"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                            @foreach($proyek->pegawais as $p)
                            <option value="{{ $p->id }}">
                                {{ $p->nama }} ({{ $p->jabatan->nama_jabatan ?? 'Pekerja' }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Nominal *</label>
                            <input
                                type="number"
                                name="nominal"
                                min="1"
                                required
                                placeholder="500000"
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Tanggal *</label>
                            <input
                                type="date"
                                name="tanggal"
                                value="{{ date('Y-m-d') }}"
                                required
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Keterangan</label>
                        <input
                            type="text"
                            name="keterangan"
                            placeholder="Keterangan kasbon..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                        <button type="button" onclick="tutupModalKasbon()" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600">
                            Batal
                        </button>

                        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white">
                            Simpan Kasbon
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>


    {{-- =================================================
        MODAL TERMIN
    ================================================== --}}
    <div
        id="modalCatatPemasukan"
        data-modal="true"
        class="fixed inset-0 z-[999] hidden items-center justify-center p-4 sm:p-6"
        aria-hidden="true">

        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="tutupModalPemasukan()"></div>

        <div class="relative z-10 max-h-[92vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">

            <div class="flex items-start justify-between border-b border-slate-100 bg-slate-50 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Catat Termin Klien</h3>
                    <p class="mt-1 text-sm text-slate-500">Catat dana yang telah diterima dari klien.</p>
                </div>

                <button type="button" onclick="tutupModalPemasukan()" class="text-slate-400 hover:text-slate-700">
                    ✕
                </button>
            </div>

            <form
                action="{{ route('proyek.keuangan.store', $proyek->id) }}"
                method="POST"
                enctype="multipart/form-data">
                @csrf

                <input type="hidden" name="aksi" value="termin">

                <div class="space-y-5 p-6">

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Nominal Termin *</label>

                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm text-slate-400">Rp</span>
                            <input
                                type="number"
                                name="nominal"
                                min="1"
                                required
                                placeholder="50000000"
                                class="w-full rounded-xl border border-slate-200 py-3 pl-10 pr-3.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Tanggal Pembayaran *</label>
                        <input
                            type="date"
                            name="tanggal"
                            value="{{ date('Y-m-d') }}"
                            max="{{ date('Y-m-d') }}"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Metode Pembayaran *</label>
                        <select
                            name="metode_pembayaran"
                            data-metode-pembayaran
                            required
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm">
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>

                    <div data-nama-pihak-wrapper class="hidden">
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Nama Pengirim *</label>
                        <input
                            type="text"
                            name="nama_pihak"
                            data-nama-pihak
                            maxlength="150"
                            placeholder="Nama pengirim dana"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Keterangan *</label>
                        <input
                            type="text"
                            name="keterangan"
                            required
                            maxlength="1000"
                            placeholder="Contoh: Termin 1 (30%)"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Bukti Pembayaran
                            <span class="font-normal text-slate-400">(Opsional)</span>
                        </label>

                        <input
                            type="file"
                            name="bukti_file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full text-xs text-slate-500">
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                        <button type="button" onclick="tutupModalPemasukan()" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600">
                            Batal
                        </button>

                        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white">
                            Simpan Termin
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>


    {{-- =================================================
        MODAL PIUTANG
    ================================================== --}}
    <div
        id="modalCatatPiutang"
        data-modal="true"
        class="fixed inset-0 z-[999] hidden items-center justify-center p-4 sm:p-6"
        aria-hidden="true">

        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="tutupModalPiutang()"></div>

        <div class="relative z-10 max-h-[92vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">

            <div class="flex items-start justify-between border-b border-slate-100 bg-amber-50/50 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Catat Piutang</h3>
                    <p class="mt-1 text-sm text-slate-500">Catat tagihan proyek yang belum diterima.</p>
                </div>

                <button type="button" onclick="tutupModalPiutang()" class="text-slate-400 hover:text-slate-700">
                    ✕
                </button>
            </div>

            <form action="{{ route('proyek.keuangan.store', $proyek->id) }}" method="POST">
                @csrf

                <input type="hidden" name="aksi" value="piutang">

                <div class="space-y-5 p-6">

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Nominal Piutang *</label>
                        <input
                            type="number"
                            name="nominal"
                            min="1"
                            required
                            placeholder="10000000"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Tanggal Piutang *</label>
                        <input
                            type="date"
                            name="tanggal"
                            value="{{ date('Y-m-d') }}"
                            max="{{ date('Y-m-d') }}"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Keterangan *</label>
                        <textarea
                            name="keterangan"
                            rows="3"
                            required
                            maxlength="1000"
                            placeholder="Contoh: Tagihan pekerjaan tahap kedua yang belum dibayarkan klien."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm"></textarea>
                    </div>

                    <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-3">
                        <p class="text-xs leading-5 text-amber-800">
                            Piutang tidak langsung menambah kas proyek. Kas bertambah ketika pembayaran benar-benar diterima.
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                        <button type="button" onclick="tutupModalPiutang()" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600">
                            Batal
                        </button>

                        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white">
                            Simpan Piutang
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>


    {{-- =================================================
        MODAL PEMBAYARAN PIUTANG
    ================================================== --}}
    <div
        id="modalPembayaranPiutang"
        data-modal="true"
        class="fixed inset-0 z-[999] hidden items-center justify-center p-4 sm:p-6"
        aria-hidden="true">

        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="tutupModalPembayaranPiutang()"></div>

        <div class="relative z-10 max-h-[92vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">

            <div class="flex items-start justify-between border-b border-slate-100 bg-emerald-50/50 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Catat Pembayaran Piutang</h3>
                    <p class="mt-1 text-sm text-slate-500">Catat pembayaran yang diterima dari klien.</p>
                </div>

                <button type="button" onclick="tutupModalPembayaranPiutang()" class="text-slate-400 hover:text-slate-700">
                    ✕
                </button>
            </div>

            <form action="{{ route('proyek.keuangan.store', $proyek->id) }}" method="POST">
                @csrf

                <input type="hidden" name="aksi" value="bayar_piutang">
                <input type="hidden" name="piutang_id" id="inputPembayaranPiutangId">

                <div class="space-y-5 p-6">

                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                        <p class="text-xs font-medium text-emerald-700">Sisa Piutang</p>
                        <p id="teksSisaPiutang" class="mt-1 text-xl font-semibold text-emerald-700">
                            Rp 0
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Nominal Pembayaran *</label>
                        <input
                            type="number"
                            name="nominal"
                            id="inputNominalPembayaranPiutang"
                            min="1"
                            step="1"
                            required
                            placeholder="5000000"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">

                        <p class="mt-1.5 text-xs text-slate-400">
                            Pembayaran dapat dilakukan sebagian maupun lunas.
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Tanggal Pembayaran *</label>
                        <input
                            type="date"
                            name="tanggal"
                            value="{{ date('Y-m-d') }}"
                            max="{{ date('Y-m-d') }}"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Metode Pembayaran *</label>
                        <select
                            name="metode_pembayaran"
                            data-metode-pembayaran
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>

                    <div data-nama-pihak-wrapper class="hidden">
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Nama Pengirim *</label>
                        <input
                            type="text"
                            name="nama_pihak"
                            data-nama-pihak
                            maxlength="150"
                            placeholder="Nama pengirim pembayaran"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Keterangan</label>
                        <textarea
                            name="keterangan"
                            rows="2"
                            maxlength="1000"
                            placeholder="Keterangan pembayaran..."
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                        <button type="button" onclick="tutupModalPembayaranPiutang()" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600">
                            Batal
                        </button>

                        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white">
                            Simpan Pembayaran
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>


    {{-- =================================================
        MODAL PENGELUARAN
    ================================================== --}}
    <div
        id="modalCatatPengeluaran"
        data-modal="true"
        class="fixed inset-0 z-[999] hidden items-center justify-center p-4 sm:p-6"
        aria-hidden="true">

        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="tutupModalPengeluaran()"></div>

        <div class="relative z-10 max-h-[92vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">

            <div class="flex items-start justify-between border-b border-slate-100 bg-slate-50 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Catat Pengeluaran</h3>
                    <p class="mt-1 text-sm text-slate-500">Catat pengeluaran proyek.</p>
                </div>

                <button type="button" onclick="tutupModalPengeluaran()" class="text-slate-400 hover:text-slate-700">
                    ✕
                </button>
            </div>

            <form
                action="{{ route('proyek.keuangan.store', $proyek->id) }}"
                method="POST"
                enctype="multipart/form-data">
                @csrf

                <input type="hidden" name="aksi" value="pengeluaran">

                <div class="space-y-5 p-6">

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Kategori *</label>
                            <select
                                name="kategori"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm">
                                @foreach($kategoriPengeluaran as $kategori)
                                <option value="{{ $kategori }}">{{ $kategori }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Tanggal *</label>
                            <input
                                type="date"
                                name="tanggal"
                                value="{{ date('Y-m-d') }}"
                                max="{{ date('Y-m-d') }}"
                                required
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                        </div>

                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Nominal *</label>
                        <input
                            type="number"
                            name="nominal"
                            min="1"
                            required
                            placeholder="1500000"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Metode Pembayaran *</label>
                        <select
                            name="metode_pembayaran"
                            data-metode-pembayaran
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>

                    <div data-nama-pihak-wrapper class="hidden">
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Nama Penerima *</label>
                        <input
                            type="text"
                            name="nama_pihak"
                            data-nama-pihak
                            maxlength="150"
                            placeholder="Nama penerima pembayaran"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">Keterangan *</label>
                        <textarea
                            name="keterangan"
                            rows="3"
                            required
                            maxlength="1000"
                            placeholder="Contoh: Pembelian semen 50 sak"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm"></textarea>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Foto Nota / Kwitansi
                            <span class="font-normal text-slate-400">(Opsional)</span>
                        </label>

                        <input
                            type="file"
                            name="bukti_file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full text-xs text-slate-500">
                    </div>

                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                        <button type="button" onclick="tutupModalPengeluaran()" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600">
                            Batal
                        </button>

                        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white">
                            Simpan Pengeluaran
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>


    {{-- =================================================
        MODAL BAYAR UPAH
        Struktur dan ID dipertahankan agar JS lama tetap kompatibel.
    ================================================== --}}
    <div
        id="modalGaji"
        data-modal="true"
        class="fixed inset-0 z-[999] hidden items-center justify-center p-4 sm:p-6"
        aria-hidden="true">

        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="tutupModalGaji()"></div>

        <div class="relative z-10 flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">

            <div class="flex shrink-0 items-start justify-between border-b border-slate-100 bg-slate-50 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Hitung & Bayar Upah</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Hitung hak upah berdasarkan kehadiran dan kasbon pekerja.
                    </p>
                </div>

                <button type="button" onclick="tutupModalGaji()" class="text-slate-400 hover:text-slate-700">
                    ✕
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-5 sm:p-6">

                <form id="formCekGaji" class="space-y-5">
                    @csrf

                    <div>
                        <label for="inputPegawaiGaji" class="mb-2 block text-sm font-semibold text-slate-700">
                            Pekerja *
                        </label>

                        <select
                            id="inputPegawaiGaji"
                            name="pegawai_id"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                            @foreach($proyek->pegawais as $p)
                            <option value="{{ $p->id }}">
                                {{ $p->nama }} ({{ $p->jabatan->nama_jabatan ?? '-' }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="inputStartGaji" class="mb-2 block text-sm font-semibold text-slate-700">
                                Dari Tanggal *
                            </label>
                            <input
                                type="date"
                                id="inputStartGaji"
                                name="start_date"
                                required
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                        </div>

                        <div>
                            <label for="inputEndGaji" class="mb-2 block text-sm font-semibold text-slate-700">
                                Sampai Tanggal *
                            </label>
                            <input
                                type="date"
                                id="inputEndGaji"
                                name="end_date"
                                value="{{ date('Y-m-d') }}"
                                required
                                class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                        </div>
                    </div>

                    <button
                        type="submit"
                        id="btnCekGaji"
                        class="w-full rounded-xl bg-slate-900 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60">
                        Tarik Data Kehadiran & Kasbon
                    </button>
                </form>


                {{-- HASIL PREVIEW --}}
                <div id="areaHasilGaji" class="mt-7 hidden border-t border-slate-100 pt-6">

                    <h4 class="mb-5 text-sm font-semibold text-slate-800">
                        Rincian Slip Gaji
                    </h4>

                    <div class="mb-5 rounded-2xl border border-slate-200 bg-slate-50 p-5">

                        <div class="mb-3 flex justify-between">
                            <span class="text-sm text-slate-500">Hadir Penuh</span>
                            <span class="text-sm font-semibold text-slate-800">
                                <span id="txtHariFull">0</span> Hari
                            </span>
                        </div>

                        <div class="mb-3 flex justify-between">
                            <span class="text-sm text-slate-500">Setengah Hari</span>
                            <span class="text-sm font-semibold text-slate-800">
                                <span id="txtHariSetengah">0</span> Hari
                            </span>
                        </div>

                        <div class="flex justify-between border-t border-slate-200 pt-3">
                            <span class="text-sm font-semibold text-slate-700">Total Upah Kotor</span>
                            <span id="txtUpahKotor" class="text-sm font-semibold text-slate-900">Rp 0</span>
                        </div>

                        <div class="mt-3 flex justify-between text-rose-600">
                            <span class="text-sm">Potongan Kasbon Lama</span>
                            <span id="txtPotonganKasbon" class="text-sm font-semibold">- Rp 0</span>
                        </div>

                    </div>

                    <form
                        id="formBayarGaji"
                        action="{{ route('proyek.keuangan.bayar-gaji', $proyek->id) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="space-y-5">

                        @csrf

                        <input type="hidden" name="pegawai_id" id="finalPegawaiId">
                        <input type="hidden" name="start_date" id="finalStartDate">
                        <input type="hidden" name="end_date" id="finalEndDate">
                        <input type="hidden" name="estimasi_gaji_sistem" id="finalEstimasiSistem">
                        <input type="hidden" name="id_absensi" id="finalIdAbsensi">

                        <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-5">

                            <div class="flex items-center justify-between gap-4">
                                <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                                    Hak Gaji Bersih
                                </span>

                                <span id="txtGajiBersih" class="text-xl font-semibold text-blue-700">
                                    Rp 0
                                </span>
                            </div>

                            <div class="mt-5">
                                <label for="inputNominalDibayar" class="mb-2 block text-sm font-semibold text-slate-700">
                                    Nominal Uang yang Dibayar *
                                </label>

                                <input
                                    type="number"
                                    id="inputNominalDibayar"
                                    name="nominal"
                                    min="0"
                                    step="1"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm font-semibold">
                            </div>

                            <p class="mt-2 text-xs leading-5 text-slate-500">
                                Pembayaran yang melebihi hak gaji akan dicatat sebagai kasbon baru secara otomatis.
                            </p>

                        </div>

                        <div>
                            <label for="inputBuktiFileGaji" class="mb-2 block text-sm font-semibold text-slate-700">
                                Bukti Pembayaran *
                            </label>

                            <input
                                type="file"
                                id="inputBuktiFileGaji"
                                name="bukti_file"
                                accept=".jpg,.jpeg,.png,.pdf"
                                required
                                class="w-full rounded-xl border border-slate-200 p-3 text-xs">

                            <div id="namaBuktiFileGaji" class="mt-3 hidden items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3">
                                <span class="text-sm text-emerald-600">✓</span>
                                <span id="teksNamaBuktiFileGaji" class="min-w-0 flex-1 break-all text-sm text-slate-600"></span>
                            </div>

                            <div id="pratinjauBuktiGaji" class="mt-3 hidden">
                                <p class="mb-2 text-xs text-slate-500">Pratinjau bukti</p>
                                <img
                                    id="gambarBuktiGaji"
                                    src=""
                                    alt="Pratinjau bukti pembayaran"
                                    class="max-h-64 w-full rounded-xl border border-slate-200 object-contain">
                            </div>
                        </div>

                        <button
                            type="submit"
                            id="btnKonfirmasiGaji"
                            class="w-full rounded-xl bg-slate-900 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60">
                            Konfirmasi Pembayaran
                        </button>

                    </form>

                </div>

            </div>
        </div>
    </div>


    {{-- =================================================
        MODAL EDIT TRANSAKSI
    ================================================== --}}
    <div
        id="modalEditTransaksi"
        data-modal="true"
        class="fixed inset-0 z-[1000] hidden items-center justify-center p-4 sm:p-6"
        aria-hidden="true">

        <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" onclick="tutupModalEditTransaksi()"></div>

        <div class="relative z-10 max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">

            <div class="flex items-start justify-between border-b border-slate-100 bg-slate-50 px-6 py-5">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Edit Transaksi</h3>
                    <p class="mt-1 text-sm text-slate-500">Perbarui data transaksi buku kas proyek.</p>
                </div>

                <button type="button" onclick="tutupModalEditTransaksi()" class="text-slate-400 hover:text-slate-700">
                    ✕
                </button>
            </div>

            <form
                id="formEditTransaksi"
                action="#"
                method="POST"
                enctype="multipart/form-data">

                @csrf
                @method('PUT')

                <div class="space-y-5 p-6">

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Jenis Transaksi
                        </label>

                        <input
                            type="text"
                            id="editTipeTransaksi"
                            readonly
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm font-semibold text-slate-500">
                    </div>

                    <div id="wrapperKategoriTransaksi">
                        <label for="editKategoriTransaksi" class="mb-2 block text-sm font-semibold text-slate-700">
                            Kategori Pengeluaran
                        </label>

                        <select
                            id="editKategoriTransaksi"
                            name="kategori"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm">

                            <option value="">Pilih kategori pengeluaran</option>

                            @foreach($kategoriPengeluaran as $kategori)
                            <option value="{{ $kategori }}">{{ $kategori }}</option>
                            @endforeach

                        </select>
                    </div>

                    <div>
                        <label for="editNominalTransaksi" class="mb-2 block text-sm font-semibold text-slate-700">
                            Nominal *
                        </label>

                        <input
                            type="number"
                            id="editNominalTransaksi"
                            name="nominal"
                            min="1"
                            step="1"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label for="editTanggalTransaksi" class="mb-2 block text-sm font-semibold text-slate-700">
                            Tanggal Transaksi *
                        </label>

                        <input
                            type="date"
                            id="editTanggalTransaksi"
                            name="tanggal"
                            max="{{ now()->toDateString() }}"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label for="editMetodePembayaran" class="mb-2 block text-sm font-semibold text-slate-700">
                            Metode Pembayaran *
                        </label>

                        <select
                            id="editMetodePembayaran"
                            name="metode_pembayaran"
                            data-metode-pembayaran
                            required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>

                    <div data-nama-pihak-wrapper class="hidden">
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Nama Pengirim / Penerima *
                        </label>

                        <input
                            type="text"
                            name="nama_pihak"
                            data-nama-pihak
                            maxlength="150"
                            placeholder="Nama pihak terkait"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm">
                    </div>

                    <div>
                        <label for="editKeteranganTransaksi" class="mb-2 block text-sm font-semibold text-slate-700">
                            Keterangan
                        </label>

                        <textarea
                            id="editKeteranganTransaksi"
                            name="keterangan"
                            rows="3"
                            maxlength="1000"
                            class="w-full resize-y rounded-xl border border-slate-200 px-3.5 py-3 text-sm"
                            placeholder="Keterangan transaksi..."></textarea>
                    </div>

                    <div>
                        <label for="editBuktiTransaksi" class="mb-2 block text-sm font-semibold text-slate-700">
                            Bukti Transaksi
                            <span class="font-normal text-slate-400">(Opsional)</span>
                        </label>

                        <input
                            type="file"
                            id="editBuktiTransaksi"
                            name="bukti_file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full text-xs text-slate-500">

                        <p class="mt-2 text-xs text-slate-500">
                            Kosongkan jika ingin mempertahankan bukti lama.
                            Format JPG, JPEG, PNG, atau PDF; maksimal 5 MB.
                        </p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onclick="tutupModalEditTransaksi()"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600">
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white">
                            Simpan Perubahan
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>

    @endif


    {{-- =====================================================
    JAVASCRIPT CONFIGURATION
====================================================== --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        window.manajemenDanaProyekConfig = {
            proyekId: @json($proyek -> id),
            previewGajiUrl: @json(url('/admin/proyek/'.$proyek -> id.
                '/keuangan/preview-gaji')),
            hasValidationErrors: @json($errors -> any()),
            validationErrors: @json($errors -> all()),
            successMessage: @json(session('success')),
            errorMessage: @json(session('error')),
        };
    </script>

    <script src="{{ asset('js/manajemen-dana-proyek.js') }}"></script>

    @endsection