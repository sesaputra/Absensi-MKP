@extends('layouts.mobile')

@section('title', 'Dashboard')

@section('content')

@php
$totalProyek = $proyeks->count();

$totalProyekBerjalan = $proyeks
->where('status', 'Berjalan')
->count();

$totalProyekSelesai = $proyeks
->where('status', 'Selesai')
->count();

$tanggalHariIni = now()->translatedFormat('l, d F Y');
@endphp

<div class="mx-auto max-w-[1600px] px-4 py-6 pb-28 sm:px-6 lg:px-8 lg:py-8">

    {{-- =========================================================
        PAGE INTRODUCTION
    ========================================================== --}}
    <section class="mb-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">

            <div>
                <div class="mb-3 flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
                        Panel Pengawas
                    </p>
                </div>

                <h1 class="text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">
                    Dashboard
                </h1>

                <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500">
                    Selamat datang kembali, {{ $pegawai->nama }}.
                    Pantau penugasan dan aktivitas pekerjaan lapangan Anda melalui halaman ini.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z" />
                    </svg>
                </div>

                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Hari ini
                    </p>
                    <p class="mt-1 text-xs font-bold text-slate-800">
                        {{ $tanggalHariIni }}
                    </p>
                </div>
            </div>

        </div>
    </section>


    {{-- =========================================================
        SUMMARY
    ========================================================== --}}
    <section class="mb-9">

        <div class="mb-4">
            <h2 class="text-sm font-bold text-slate-900">
                Ringkasan Penugasan
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                Gambaran umum proyek yang menjadi tanggung jawab Anda.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            {{-- TOTAL PROYEK --}}
            <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">
                            Total Proyek
                        </p>

                        <h3 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">
                            {{ $totalProyek }}
                        </h3>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-900">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M9 14h.01M9 18h.01M15 10h.01M15 14h.01M15 18h.01" />
                        </svg>
                    </div>
                </div>

                <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
                    <span class="text-[11px] font-semibold text-slate-500">
                        Seluruh penugasan
                    </span>
                </div>
            </div>


            {{-- PROYEK BERJALAN --}}
            <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">
                            Proyek Berjalan
                        </p>

                        <h3 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">
                            {{ $totalProyekBerjalan }}
                        </h3>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-900">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>

                <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    <span class="text-[11px] font-semibold text-slate-500">
                        Sedang dikerjakan
                    </span>
                </div>
            </div>


            {{-- PROYEK SELESAI --}}
            <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">
                            Proyek Selesai
                        </p>

                        <h3 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">
                            {{ $totalProyekSelesai }}
                        </h3>
                    </div>

                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-900">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                d="M5 13l4 4L19 7M12 22a10 10 0 110-20 10 10 0 010 20z" />
                        </svg>
                    </div>
                </div>

                <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
                    <span class="text-[11px] font-semibold text-slate-500">
                        Penugasan telah selesai
                    </span>
                </div>
            </div>

        </div>
    </section>


    {{-- =========================================================
        QUICK ACCESS
    ========================================================== --}}
    <section class="mb-9">

        <div class="mb-4">
            <h2 class="text-sm font-bold text-slate-900">
                Akses Cepat
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                Akses fitur utama untuk menunjang pekerjaan lapangan.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

            {{-- RIWAYAT ABSENSI --}}
            <a href="{{ route('pengawas.riwayat.absensi') }}"
                class="group flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition duration-200 hover:-translate-y-1 hover:border-slate-400 hover:shadow-md">

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-900 transition group-hover:bg-black group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 class="text-xs font-bold text-slate-900">
                        Riwayat Absensi
                    </h3>
                    <p class="mt-1 text-[11px] leading-5 text-slate-500">
                        Lihat catatan absensi.
                    </p>
                </div>

                <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-black"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="m9 18 6-6-6-6" />
                </svg>
            </a>


            {{-- LAPORAN PROGRESS --}}
            <a href="{{ route('pengawas.laporan-progress.index') }}"
                class="group flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition duration-200 hover:-translate-y-1 hover:border-slate-400 hover:shadow-md">

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-900 transition group-hover:bg-black group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v10a2 2 0 01-2 2z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M13 3v6h6" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 class="text-xs font-bold text-slate-900">
                        Laporan Progress
                    </h3>
                    <p class="mt-1 text-[11px] leading-5 text-slate-500">
                        Pantau perkembangan proyek.
                    </p>
                </div>

                <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-black"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="m9 18 6-6-6-6" />
                </svg>
            </a>


            {{-- ABSENSI TERTUNDA --}}
            <a href="{{ route('pengawas.absensi-tertunda') }}"
                class="group flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition duration-200 hover:-translate-y-1 hover:border-slate-400 hover:shadow-md">

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-900 transition group-hover:bg-black group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 class="text-xs font-bold text-slate-900">
                        Absensi Tertunda
                    </h3>
                    <p class="mt-1 text-[11px] leading-5 text-slate-500">
                        Periksa absensi yang belum lengkap.
                    </p>
                </div>

                <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-black"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="m9 18 6-6-6-6" />
                </svg>
            </a>


            {{-- TUGAS LAPANGAN --}}
            <a href="#daftar-proyek"
                class="group flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 transition duration-200 hover:-translate-y-1 hover:border-slate-400 hover:shadow-md">

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-900 transition group-hover:bg-black group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 class="text-xs font-bold text-slate-900">
                        Tugas Lapangan
                    </h3>
                    <p class="mt-1 text-[11px] leading-5 text-slate-500">
                        Lihat daftar proyek Anda.
                    </p>
                </div>

                <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-black"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="m9 18 6-6-6-6" />
                </svg>
            </a>

        </div>
    </section>


    {{-- =========================================================
        PROJECT LIST
    ========================================================== --}}
    <section id="daftar-proyek" class="scroll-mt-24">

        <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">

            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">
                    Manajemen Penugasan
                </p>

                <h2 class="mt-2 text-lg font-extrabold tracking-tight text-slate-950">
                    Tugas Lapangan Anda
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Informasi proyek dan status absensi harian.
                </p>
            </div>

            <div class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                <span class="text-[11px] font-bold text-slate-700">
                    {{ $totalProyek }} Proyek Ditugaskan
                </span>
            </div>

        </div>


        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

            @forelse($proyeks as $proyek)

            @php
            $laporanHariIni = \App\Models\LaporanHarian::where('proyek_id', $proyek->id)
            ->whereDate('tanggal', now()->toDateString())
            ->latest('id')
            ->first();

            $statusValidasi = $laporanHariIni?->status_validasi;

            $statusProyekClass = match ($proyek->status) {
            'Berjalan' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            'Selesai' => 'bg-slate-100 text-slate-700 border-slate-200',
            default => 'bg-amber-50 text-amber-700 border-amber-100',
            };
            @endphp

            <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:border-slate-300 hover:shadow-md">

                {{-- PROJECT INFORMATION --}}
                <div class="p-5 sm:p-6">

                    <div class="flex items-start justify-between gap-4">

                        <div class="min-w-0 flex-1">

                            <div class="mb-3 flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                            d="M3 21h18M5 21V7l7-4 7 4v14" />
                                    </svg>
                                </span>

                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    Proyek Penugasan
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold leading-snug text-slate-950">
                                {{ $proyek->nama_proyek }}
                            </h3>

                            <div class="mt-2 flex items-start gap-2 text-xs leading-5 text-slate-500">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>

                                <span>{{ $proyek->lokasi }}</span>
                            </div>

                        </div>

                        <span class="shrink-0 rounded-lg border px-2.5 py-1.5 text-[10px] font-bold {{ $statusProyekClass }}">
                            {{ $proyek->status }}
                        </span>

                    </div>


                    {{-- PROJECT ACTIONS --}}
                    <div class="mt-5 grid grid-cols-1 gap-2 border-t border-slate-100 pt-5 sm:grid-cols-2">

                        <a href="{{ route('pengawas.laporan-progress.show', $proyek->id) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-xs font-bold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v10a2 2 0 01-2 2z" />
                            </svg>

                            Lihat Progress
                        </a>


                        {{-- ATTENDANCE STATUS --}}
                        @if(!$laporanHariIni)

                        <a href="{{ route('absensi.create', $proyek->id) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-black px-4 py-3 text-xs font-bold text-white transition hover:bg-slate-800">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 3v18m9-9H3" />
                            </svg>

                            Buka Absensi Pagi
                        </a>

                        @elseif($statusValidasi === 'Draft Pagi')

                        <a href="{{ route('absensi.create', $proyek->id) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-black px-4 py-3 text-xs font-bold text-white transition hover:bg-slate-800">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 3v18m9-9H3" />
                            </svg>

                            Tutup Absensi Sore
                        </a>

                        @elseif($statusValidasi === 'Menunggu Persetujuan')

                        <div class="inline-flex items-center justify-center gap-2 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-xs font-bold text-blue-700">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>

                            Menunggu Validasi Admin
                        </div>

                        @elseif($statusValidasi === 'Ditolak')

                        <a href="{{ route('absensi.create', $proyek->id) }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700 transition hover:bg-rose-100">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 9v4m0 4h.01M10.29 3.86l-7.82 13.5A2 2 0 004.2 20.4h15.6a2 2 0 001.73-3.04l-7.82-13.5a2 2 0 00-3.46 0z" />
                            </svg>

                            Perbaiki Absensi
                        </a>

                        @elseif($statusValidasi === 'Disetujui')

                        <div class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M5 13l4 4L19 7" />
                            </svg>

                            Absensi Disetujui
                        </div>

                        @else

                        <div class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs font-bold text-slate-600">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>

                            {{ $statusValidasi ?: 'Status Belum Tersedia' }}
                        </div>

                        @endif

                    </div>

                </div>

            </article>

            @empty

            {{-- EMPTY STATE --}}
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center xl:col-span-2">

                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                </div>

                <h3 class="mt-5 text-sm font-bold text-slate-900">
                    Saat ini belum terdapat proyek dengan status Akan Dimulai atau Berjalan.
                </h3>

                <p class="mx-auto mt-2 max-w-sm text-xs leading-6 text-slate-500">
                    Saat ini belum terdapat proyek yang ditugaskan kepada Anda.
                    Silakan hubungi admin untuk mendapatkan informasi lebih lanjut.
                </p>

            </div>

            @endforelse

        </div>

    </section>


    {{-- =========================================================
        FOOTER
    ========================================================== --}}
    <footer class="mt-10 border-t border-slate-200 pt-5">
        <div class="flex flex-col items-center justify-between gap-2 text-center sm:flex-row sm:text-left">
            <p class="text-[10px] font-medium text-slate-400">
                &copy; {{ date('Y') }} CV Mahesa Karya Perdana.
                Seluruh hak cipta dilindungi.
            </p>

            <p class="text-[10px] font-medium text-slate-400">
                Panel Pengawas
            </p>
        </div>
    </footer>

</div>

@endsection