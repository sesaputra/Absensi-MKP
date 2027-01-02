@extends('layouts.admin')

@section('title', 'Keuangan Proyek')

@section('content')

@php
$formatRupiah = function ($nilai) {
return 'Rp' . number_format(abs((float) $nilai), 0, ',', '.');
};

$statusAktif = $status ?? request('status');
$kondisiDanaAktif = $kondisiDana ?? request('kondisi_dana');

$statusList = [
'Berjalan',
'Akan Dimulai',
'Ditunda',
'Selesai',
];

$kondisiDanaList = [
'Kritis',
'Menipis',
'Aman',
];

$jumlahDanaKritis = $ringkasan['jumlah_dana_kritis'] ?? 0;
$jumlahDanaMenipis = $ringkasan['jumlah_dana_menipis'] ?? 0;

$jumlahPerluPerhatian = $jumlahDanaKritis + $jumlahDanaMenipis;

$statusStyle = [
'Berjalan' => 'bg-slate-900 text-white',
'Akan Dimulai' => 'bg-slate-100 text-slate-600',
'Ditunda' => 'bg-amber-50 text-amber-700',
'Selesai' => 'bg-slate-100 text-slate-500',
];

$statusDanaStyle = [
'Kritis' => 'bg-red-100 text-red-800 ring-1 ring-inset ring-red-200',
'Menipis' => 'bg-amber-50 text-amber-700',
'Aman' => 'bg-emerald-50 text-emerald-700',
];

$statusDanaDot = [
'Kritis' => 'bg-red-500',
'Menipis' => 'bg-amber-500',
'Aman' => 'bg-emerald-500',
];

$statusPencairanStyle = [
'Belum Penuh' => 'text-blue-700 bg-blue-50',
'Sudah Diterima' => 'text-emerald-700 bg-emerald-50',
'Melebihi RAB' => 'text-amber-700 bg-amber-50',
'Belum Ditentukan' => 'text-slate-500 bg-slate-100',
];
@endphp

<div class="space-y-7">

    {{-- HEADER --}}
    {{-- HEADER --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <div class="mb-3 flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>

                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Manajemen Keuangan
                    </span>
                </div>

                <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                    Keuangan Proyek
                </h1>

                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                    Pantau saldo, pencairan, dan penggunaan dana seluruh proyek.
                </p>
            </div>

            {{-- Jumlah Proyek --}}
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-slate-700 shadow-sm ring-1 ring-slate-200">
                    <i class="fa-solid fa-building text-sm"></i>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-500">
                        Total Proyek Terdaftar
                    </p>

                    <p class="text-lg font-bold tabular-nums text-slate-900">
                        {{ number_format($ringkasan['total_proyek'] ?? 0, 0, ',', '.') }}
                        <span class="text-xs font-medium text-slate-500">proyek</span>
                    </p>
                </div>
            </div>

        </div>
    </section>


    {{-- STATISTIK UTAMA --}}
    {{-- STATISTIK UTAMA --}}
    <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">

        {{-- TOTAL SALDO TERSEDIA --}}
        <div class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">

            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-700">
                        Total Saldo Tersedia
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Akumulasi saldo seluruh proyek
                    </p>
                </div>

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>

            <div class="mt-6">
                <p class="break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ $formatRupiah($ringkasan['sisa_dana'] ?? 0) }}
                </p>

                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Dana masuk dikurangi total pengeluaran proyek.
                </p>
            </div>

        </div>


        {{-- PROYEK PERLU PERHATIAN --}}
        <div class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">

            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-700">
                        Proyek Perlu Perhatian
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        Kondisi saldo proyek
                    </p>
                </div>

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                    </svg>
                </div>
            </div>

            <div class="mt-6">
                <div class="flex items-baseline gap-2">
                    <p class="text-3xl font-bold tracking-tight text-slate-900">
                        {{ number_format($jumlahPerluPerhatian, 0, ',', '.') }}
                    </p>

                    <span class="text-sm text-slate-500">
                        proyek
                    </span>
                </div>

                {{-- Rincian Kondisi --}}
                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2">

                    <span class="inline-flex items-center gap-2 text-sm font-semibold {{ $jumlahDanaKritis > 0 ? 'text-red-600' : 'text-slate-500' }}">
                        <span class="h-2 w-2 rounded-full {{ $jumlahDanaKritis > 0 ? 'bg-red-500' : 'bg-slate-300' }}"></span>
                        {{ number_format($jumlahDanaKritis, 0, ',', '.') }} kritis
                    </span>

                    <span class="inline-flex items-center gap-2 text-sm font-semibold {{ $jumlahDanaMenipis > 0 ? 'text-amber-600' : 'text-slate-500' }}">
                        <span class="h-2 w-2 rounded-full {{ $jumlahDanaMenipis > 0 ? 'bg-amber-500' : 'bg-slate-300' }}"></span>
                        {{ number_format($jumlahDanaMenipis, 0, ',', '.') }} menipis
                    </span>

                </div>
            </div>

            {{-- Informasi Kondisi --}}
            <div class="mt-auto pt-4">
                @if ($jumlahDanaKritis > 0)
                <div class="rounded-xl border border-red-100 bg-red-50 px-3 py-2.5">
                    <p class="text-xs font-medium leading-relaxed text-red-700">
                        {{ $jumlahDanaKritis }} proyek memiliki saldo di bawah 15% dari dana yang sudah dicairkan.
                    </p>
                </div>
                @else
                <div class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2.5">
                    <p class="text-xs leading-relaxed text-slate-500">
                        Tidak ada proyek dengan kondisi dana kritis.
                    </p>
                </div>
                @endif
            </div>

        </div>


        {{-- DANA BELUM DITERIMA --}}
        <div class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">

            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-700">
                        Dana Belum Diterima
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        Sisa pencairan dana proyek
                    </p>
                </div>

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v8m-4-4h8M4 4h16v16H4z" />
                    </svg>
                </div>
            </div>

            <div class="mt-6">
                <p class="break-words text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ $formatRupiah($ringkasan['dana_belum_diterima'] ?? 0) }}
                </p>

                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Selisih total RAB dengan dana yang sudah diterima.
                </p>
            </div>
        </div>
    </section>


    {{-- RINGKASAN TAMBAHAN --}}
    <section class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <p class="text-xs font-semibold text-slate-700">
                Ringkasan keseluruhan
            </p>

            <p class="mt-0.5 text-[11px] text-slate-400">
                Akumulasi seluruh proyek
            </p>
        </div>

        <div class="grid grid-cols-2 gap-x-6 gap-y-2 sm:flex sm:items-center sm:gap-7">

            <div>
                <p class="text-[11px] text-slate-400">
                    Total RAB
                </p>

                <p class="mt-0.5 text-sm font-semibold text-slate-800">
                    {{ $formatRupiah($ringkasan['total_anggaran'] ?? 0) }}
                </p>
            </div>

            <div>
                <p class="text-[11px] text-slate-400">
                    Dana Masuk
                </p>

                <p class="mt-0.5 text-sm font-semibold text-slate-800">
                    {{ $formatRupiah($ringkasan['total_pemasukan'] ?? 0) }}
                </p>
            </div>

            <div>
                <p class="text-[11px] text-slate-400">
                    Pengeluaran
                </p>

                <p class="mt-0.5 text-sm font-semibold text-slate-800">
                    {{ $formatRupiah($ringkasan['total_pengeluaran'] ?? 0) }}
                </p>
            </div>

        </div>

    </section>


    {{-- DAFTAR PROYEK --}}
    <section class="space-y-4">

        {{-- HEADER --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">

            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">
                    Daftar Proyek
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Informasi saldo dan analisis kondisi keuangan proyek.
                </p>
            </div>

            <span class="text-xs text-slate-400">
                {{ $proyeks->count() }} hasil ditemukan
            </span>

        </div>


        {{-- FILTER --}}
        <form action="{{ route('keuangan.index') }}" method="GET"
            class="rounded-xl border border-slate-200 bg-white p-3">

            <div class="flex flex-col gap-2 lg:flex-row">

                {{-- SEARCH --}}
                <div class="relative min-w-0 flex-1">

                    <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m20 20-4-4" />
                    </svg>

                    <input
                        type="text"
                        name="search"
                        value="{{ $keyword }}"
                        placeholder="Cari nama proyek..."
                        class="w-full rounded-lg border border-transparent bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-slate-300 focus:bg-white focus:ring-2 focus:ring-slate-100">

                </div>


                {{-- STATUS PROYEK --}}
                <div class="w-full lg:w-48">

                    <select
                        name="status"
                        class="w-full rounded-lg border border-transparent bg-slate-50 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-300 focus:bg-white focus:ring-2 focus:ring-slate-100">
                        <option value="">Semua Status Proyek</option>

                        @foreach ($statusList as $item)
                        <option value="{{ $item }}"
                            {{ $statusAktif === $item ? 'selected' : '' }}>
                            {{ $item }}
                        </option>
                        @endforeach

                    </select>

                </div>


                {{-- KONDISI DANA --}}
                <div class="w-full lg:w-44">

                    <select
                        name="kondisi_dana"
                        class="w-full rounded-lg border border-transparent bg-slate-50 px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-300 focus:bg-white focus:ring-2 focus:ring-slate-100">
                        <option value="">Semua Kondisi Dana</option>

                        @foreach ($kondisiDanaList as $item)
                        <option value="{{ $item }}"
                            {{ $kondisiDanaAktif === $item ? 'selected' : '' }}>
                            Dana {{ $item }}
                        </option>
                        @endforeach

                    </select>

                </div>


                {{-- ACTION --}}
                <div class="flex gap-2">

                    <button
                        type="submit"
                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 lg:flex-none">
                        <svg class="h-4 w-4" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 6h16M7 12h10m-7 6h4" />
                        </svg>

                        Terapkan
                    </button>

                    @if ($keyword !== '' || $statusAktif || $kondisiDanaAktif)
                    <a href="{{ route('keuangan.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 text-sm font-medium text-slate-500 transition hover:bg-slate-50">
                        Reset
                    </a>
                    @endif

                </div>

            </div>

        </form>


        {{-- GRID KARTU PROYEK --}}
        <div class="grid grid-cols-1 items-stretch gap-4 md:grid-cols-2 xl:grid-cols-3">

            @forelse ($proyeks as $proyek)

            @php
            $totalDanaMasuk = (float) $proyek->total_pemasukan;
            $sisaDana = (float) $proyek->sisa_dana_tersedia;

            $persentaseSisaDana = $totalDanaMasuk > 0
            ? ($sisaDana / $totalDanaMasuk) * 100
            : 0;

            $isDefisit = $sisaDana < 0;

                // Penentuan kondisi dana
                if ($sisaDana <=0 || $totalDanaMasuk <=0) {
                $statusDanaKartu='Kritis' ;
                } elseif ($persentaseSisaDana <=15) {
                $statusDanaKartu='Kritis' ;
                } elseif ($persentaseSisaDana <=30) {
                $statusDanaKartu='Menipis' ;
                } else {
                $statusDanaKartu='Aman' ;
                }

                $isKritis=$statusDanaKartu==='Kritis' ;
                $isMenipis=$statusDanaKartu==='Menipis' ;

                $saldoKartu=$formatRupiah($sisaDana);
                @endphp

                <article class="group relative flex h-full flex-col overflow-hidden rounded-2xl border bg-white transition duration-200
                    {{ $isKritis
                        ? 'border-red-200 shadow-sm shadow-red-100/50 hover:border-red-300'
                        : 'border-slate-200 hover:border-slate-300 hover:shadow-md' }}">

                {{-- GARIS AKSEN --}}
                <div class="absolute inset-y-0 left-0 w-1
                        {{ $isKritis ? 'bg-red-500' : ($isMenipis ? 'bg-amber-400' : 'bg-slate-200') }}">
                </div>

                <div class="flex h-full flex-1 flex-col p-4 pl-5 sm:p-5 sm:pl-6">

                    {{-- HEADER KARTU --}}
                    <div class="min-w-0">

                        <div class="flex flex-wrap items-center gap-1.5">

                            <span class="inline-flex rounded-md px-2 py-1 text-[10px] font-semibold
                                    {{ $statusStyle[$proyek->status] ?? 'bg-slate-100 text-slate-600' }}">
                                {{ $proyek->status }}
                            </span>

                            <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-[10px] font-semibold
                                    {{ $statusDanaStyle[$statusDanaKartu] ?? 'bg-slate-100 text-slate-600' }}">

                                <span class="h-1.5 w-1.5 rounded-full
                                        {{ $statusDanaDot[$statusDanaKartu] ?? 'bg-slate-400' }}">
                                </span>

                                @if ($isKritis)
                                DANA KRITIS
                                @else
                                DANA {{ strtoupper($statusDanaKartu) }}
                                @endif

                            </span>

                            @if ($isDefisit)
                            <span class="inline-flex rounded-md bg-red-600 px-2 py-1 text-[10px] font-bold text-white">
                                DEFISIT
                            </span>
                            @endif

                        </div>

                        <h3 class="mt-3 min-h-[3rem] break-words text-base font-bold leading-6 text-slate-900">
                            {{ $proyek->nama_proyek }}
                        </h3>

                        <div class="mt-1 flex items-center justify-between gap-2">
                            <p class="text-xs text-slate-400">
                                Nilai RAB
                            </p>

                            <p class="break-words text-xs font-semibold text-slate-700">
                                {{ $formatRupiah($proyek->total_anggaran) }}
                            </p>
                        </div>

                    </div>


                    {{-- SISA DANA --}}
                    <div class="mt-4 rounded-xl p-3
                            {{ $isKritis ? 'border border-red-200 bg-red-50' : 'bg-slate-50' }}">

                        <div class="flex items-center justify-between gap-2">

                            <p class="text-xs font-medium
                                    {{ $isKritis ? 'text-red-700' : 'text-slate-500' }}">
                                {{ $isDefisit ? 'Defisit Dana' : 'Sisa Dana Tersedia' }}
                            </p>

                            @if ($isKritis)
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-red-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                KRITIS
                            </span>
                            @endif

                        </div>

                        <p class="mt-1.5 break-words text-xl font-bold tracking-tight
                                {{ $isKritis ? 'text-red-700' : 'text-slate-900' }}">

                            @if ($isDefisit)
                            -{{ $saldoKartu }}
                            @else
                            {{ $saldoKartu }}
                            @endif

                        </p>

                        @if ($isKritis)
                        <p class="mt-1 text-[10px] font-medium text-red-600">
                            @if ($isDefisit)
                            Saldo mengalami defisit.
                            @else
                            Sisa dana {{ number_format($persentaseSisaDana, 1, ',', '.') }}%
                            dari total dana masuk.
                            @endif
                        </p>
                        @endif

                    </div>


                    {{-- INFORMASI KEUANGAN --}}
                    <div class="mt-4 grid grid-cols-2 gap-x-3 gap-y-3">

                        <div class="min-w-0">
                            <p class="text-[11px] text-slate-400">
                                Dana Masuk
                            </p>

                            <p class="mt-1 break-words text-sm font-semibold text-slate-800">
                                {{ $formatRupiah($proyek->total_pemasukan) }}
                            </p>
                        </div>

                        <div class="min-w-0">
                            <p class="text-[11px] text-slate-400">
                                Pengeluaran
                            </p>

                            <p class="mt-1 break-words text-sm font-semibold text-slate-800">
                                {{ $formatRupiah($proyek->total_pengeluaran) }}
                            </p>
                        </div>

                        <div class="col-span-2 border-t border-slate-100 pt-3">
                            <div class="flex items-center justify-between gap-2">

                                <p class="text-[11px] text-slate-400">
                                    Dana Belum Diterima
                                </p>

                                <p class="break-words text-sm font-semibold text-slate-800">
                                    {{ $formatRupiah($proyek->dana_belum_diterima) }}
                                </p>

                            </div>
                        </div>

                    </div>


                    {{-- STATUS PENCAIRAN --}}
                    <div class="mt-4">

                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-medium text-slate-400">
                                Status Pencairan
                            </p>

                            <span class="inline-flex rounded-md px-2 py-1 text-[10px] font-medium
                                    {{ $statusPencairanStyle[$proyek->status_pencairan] ?? 'bg-slate-100 text-slate-600' }}">

                                @if ($proyek->status_pencairan === 'Belum Penuh')
                                Belum Penuh
                                @elseif ($proyek->status_pencairan === 'Sudah Diterima')
                                Sudah Diterima
                                @elseif ($proyek->status_pencairan === 'Melebihi RAB')
                                Melebihi RAB
                                @else
                                Belum Ditentukan
                                @endif

                            </span>
                        </div>

                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-slate-800 transition-all"
                                style="width: {{ $proyek->progress_pencairan }}%">
                            </div>
                        </div>

                        <p class="mt-1 text-right text-[10px] text-slate-400">
                            {{ number_format($proyek->persentase_pencairan, 1, ',', '.') }}% dari RAB
                        </p>

                    </div>


                    {{-- ANALISIS KONDISI KAS --}}
                    <div class="mt-3 rounded-lg px-3 py-2.5
                            {{ $isKritis ? 'bg-red-50' : ($isMenipis ? 'bg-amber-50' : 'bg-slate-50') }}">

                        <div class="flex items-start gap-2">

                            @if ($isKritis)
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600"
                                fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                            </svg>
                            @elseif ($isMenipis)
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"
                                fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 8v8m-4-4h8" />
                            </svg>
                            @else
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-500"
                                fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M5 12l4 4L19 6" />
                            </svg>
                            @endif

                            <div class="min-w-0">

                                <p class="text-[11px] font-semibold
                                        {{ $isKritis ? 'text-red-800' : ($isMenipis ? 'text-amber-800' : 'text-slate-700') }}">

                                    @if ($isKritis)
                                    Kondisi Kas Kritis
                                    @elseif ($isMenipis)
                                    Kondisi Kas Menipis
                                    @else
                                    Kondisi Kas Aman
                                    @endif

                                </p>

                                <p class="mt-0.5 text-[11px] leading-4
                                        {{ $isKritis ? 'text-red-700' : ($isMenipis ? 'text-amber-700' : 'text-slate-500') }}">

                                    @if ($isKritis)

                                    @if ($isDefisit)
                                    Pengeluaran melebihi dana masuk sebesar
                                    {{ $formatRupiah($proyek->sisa_dana_tersedia) }}.
                                    @else
                                    Saldo berada di bawah batas minimum Rp5 juta.
                                    @endif

                                    @elseif ($isMenipis)

                                    Saldo mulai menipis. Pantau pengeluaran operasional.

                                    @else

                                    Saldo masih berada dalam batas aman.

                                    @endif

                                </p>

                            </div>

                        </div>

                    </div>


                    {{-- REALISASI PENGELUARAN --}}
                    <div class="mt-4">

                        <div class="mb-2 flex items-center justify-between">

                            <p class="text-[11px] text-slate-400">
                                Realisasi Pengeluaran
                            </p>

                            <p class="text-[11px] font-semibold text-slate-700">
                                {{ number_format($proyek->persentase_pengeluaran, 1, ',', '.') }}%
                            </p>

                        </div>

                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-slate-400 transition-all"
                                style="width: {{ $proyek->progress_pengeluaran }}%">
                            </div>
                        </div>

                    </div>


                    {{-- FOOTER --}}
                    <div class="mt-auto border-t border-slate-100 pt-4">

                        <a
                            href="{{ route('proyek.keuangan', ['proyek' => $proyek->id]) }}"
                            class="inline-flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-xs font-semibold transition
                                    {{ $isKritis
                                        ? 'bg-red-50 text-red-700 hover:bg-red-100'
                                        : 'bg-slate-50 text-slate-800 hover:bg-slate-100' }}">
                            <span>
                                Lihat Detail Keuangan
                            </span>

                            <svg class="h-4 w-4 transition-transform group-hover:translate-x-1"
                                fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>

                        </a>

                    </div>

                </div>

                </article>

                @empty

                {{-- EMPTY STATE --}}
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center">

                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100">

                        <svg class="h-6 w-6 text-slate-400" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 7h18M5 7l1 14h12l1-14M9 7V4h6v3" />
                        </svg>

                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-slate-900">
                        Tidak Ada Proyek
                    </h3>

                    <p class="mx-auto mt-1 max-w-sm text-xs leading-5 text-slate-500">
                        Tidak ada proyek yang sesuai dengan pencarian atau filter yang digunakan.
                    </p>

                    @if ($keyword !== '' || $statusAktif || $kondisiDanaAktif)

                    <a href="{{ route('keuangan.index') }}"
                        class="mt-4 inline-flex items-center rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-medium text-white transition hover:bg-slate-700">
                        Reset Filter
                    </a>

                    @endif

                </div>

                @endforelse

        </div>

    </section>

</div>

@endsection