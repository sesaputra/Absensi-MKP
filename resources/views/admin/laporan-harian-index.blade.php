
@extends('layouts.admin')

@section('title', 'Laporan Harian')

@section('content')

@php
    // =========================================================
    // DATA FILTER
    // =========================================================

    $totalProyek = $proyeks->count();

    $keyword = trim($data['search'] ?? '');
    $proyekAktif = $data['proyek_id'] ?? '';
    $bulanAktif = $data['bulan'] ?? '';

    $filterAktif = $proyekAktif !== '' || $bulanAktif !== '';

@endphp

<div class="space-y-6">

    {{-- =====================================================
        PAGE HEADER
    ====================================================== --}}
    <section class="rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm sm:px-8">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <div class="mb-2 flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-slate-900"></span>

                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Administrasi & Operasional
                    </span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                    Laporan Harian
                </h1>

                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Pantau laporan harian dan status persetujuan dari seluruh proyek.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z"/>
                    </svg>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Proyek dengan laporan</p>
                    <p class="text-lg font-semibold tabular-nums text-slate-900">
                        {{ number_format($totalProyek) }}
                        <span class="text-xs font-normal text-slate-500">Proyek</span>
                    </p>
                </div>
            </div>

        </div>

    </section>


    {{-- =====================================================
        PROJECT DIRECTORY
    ====================================================== --}}
    <section class="overflow-visible rounded-2xl border border-slate-200 bg-white shadow-sm">

        {{-- SECTION HEADER --}}
        <div class="flex flex-col gap-2 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="text-base font-semibold text-slate-900 sm:text-lg">
                    Daftar Proyek
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Pilih proyek untuk melihat riwayat laporan hariannya.
                </p>
            </div>

            <span class="text-sm text-slate-400">
                {{ number_format($totalProyek) }} proyek ditampilkan
            </span>

        </div>


        <div class="p-6">

            {{-- =================================================
                SEARCH DAN FILTER
            ================================================== --}}
            <form
                action="{{ route('laporan-harian.index') }}"
                method="GET"
                class="mb-7">

                <div class="flex flex-col gap-3 sm:flex-row">

                    {{-- SEARCH --}}
                    <div class="relative min-w-0 flex-1">

                        <svg
                            class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="m21 21-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>

                        <input
                            type="search"
                            name="search"
                            value="{{ $keyword }}"
                            placeholder="Cari nama proyek..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-12 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-2 focus:ring-slate-100">

                    </div>


                    {{-- FILTER DROPDOWN --}}
                    <details class="group relative shrink-0">

                        <summary class="flex h-full min-h-[46px] cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 [&::-webkit-details-marker]:hidden">

                            <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M4 6h16M7 12h10m-7 6h4"/>
                            </svg>

                            Filter

                            @if($filterAktif)
                                <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-900 px-1.5 text-[10px] font-semibold text-white">
                                    {{ ($proyekAktif ? 1 : 0) + ($bulanAktif ? 1 : 0) }}
                                </span>
                            @endif

                            <svg class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="m6 9 6 6 6-6"/>
                            </svg>

                        </summary>


                        {{-- FILTER PANEL --}}
                        <div class="absolute right-0 z-30 mt-2 w-[min(320px,calc(100vw-3rem))] rounded-2xl border border-slate-200 bg-white p-5 shadow-xl">

                            <div class="mb-4 flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Filter Laporan
                                </h3>

                                <span class="text-xs text-slate-400">
                                    Pilih kriteria
                                </span>
                            </div>


                            {{-- FILTER PROYEK --}}
                            <div class="mb-4">
                                <label for="filter_proyek" class="mb-2 block text-xs font-semibold text-slate-600">
                                    Proyek
                                </label>

                                <select
                                    id="filter_proyek"
                                    name="proyek_id"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100">

                                    <option value="">Semua Proyek</option>

                                    @foreach($daftarProyek as $item)
                                        <option
                                            value="{{ $item->id }}"
                                            {{ (string) $proyekAktif === (string) $item->id ? 'selected' : '' }}>
                                            {{ $item->nama_proyek }}
                                        </option>
                                    @endforeach

                                </select>
                            </div>


                            {{-- FILTER BULAN --}}
                            <div class="mb-5">
                                <label for="filter_bulan" class="mb-2 block text-xs font-semibold text-slate-600">
                                    Periode Laporan
                                </label>

                                <input
                                    id="filter_bulan"
                                    type="month"
                                    name="bulan"
                                    value="{{ $bulanAktif }}"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100">
                            </div>


                            {{-- FILTER ACTION --}}
                            <div class="flex items-center gap-2">

                                <button
                                    type="submit"
                                    class="flex-1 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                                    Terapkan Filter
                                </button>

                                <a
                                    href="{{ route('laporan-harian.index', ['search' => $keyword ?: null]) }}"
                                    class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                                    Reset
                                </a>

                            </div>

                        </div>

                    </details>


                    {{-- SEARCH BUTTON --}}
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m21 21-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>

                        Cari
                    </button>

                </div>


                {{-- ACTIVE FILTER INFO --}}
                @if($filterAktif || $keyword !== '')
                    <div class="mt-3 flex flex-wrap items-center gap-2">

                        <span class="text-xs text-slate-400">
                            Filter aktif:
                        </span>

                        @if($keyword !== '')
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs text-slate-600">
                                Pencarian: {{ $keyword }}
                            </span>
                        @endif

                        @if($proyekAktif)
                            @php
                                $namaProyekFilter = $daftarProyek->firstWhere('id', $proyekAktif)?->nama_proyek;
                            @endphp

                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs text-slate-600">
                                Proyek: {{ $namaProyekFilter ?? 'Dipilih' }}
                            </span>
                        @endif

                        @if($bulanAktif)
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs text-slate-600">
                                Periode: {{ \Carbon\Carbon::createFromFormat('Y-m', $bulanAktif)->translatedFormat('F Y') }}
                            </span>
                        @endif

                        <a
                            href="{{ route('laporan-harian.index') }}"
                            class="text-xs font-semibold text-slate-600 underline decoration-slate-300 underline-offset-2 transition hover:text-slate-900">
                            Hapus semua
                        </a>

                    </div>
                @endif

            </form>


            {{-- =================================================
                PROJECT GRID
            ================================================== --}}
            @if($proyeks->count())

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">

                    @foreach($proyeks as $proyek)

                        {{-- PROJECT CARD --}}
                        <div class="group relative flex min-h-full overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-200 hover:border-slate-300 hover:shadow-md">

                            {{-- VERTICAL ACCENT --}}
                            <div class="w-1 shrink-0 bg-slate-900"></div>

                            <div class="flex min-w-0 flex-1 flex-col p-5">

                                {{-- CARD HEADER --}}
                                <div class="mb-5">

                                    <div class="mb-2 flex items-center justify-between gap-2">

                                        <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                                            Ringkasan Proyek
                                        </span>

                                        <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                d="M7 17 17 7M7 7h10v10"/>
                                        </svg>

                                    </div>

                                    <h3 class="line-clamp-2 text-base font-semibold leading-6 tracking-tight text-slate-900">
                                        {{ $proyek->nama_proyek }}
                                    </h3>

                                </div>


                                {{-- TOTAL REPORT --}}
                                <div class="mb-5">

                                    <p class="text-xs font-medium text-slate-500">
                                        Total Laporan Terkirim
                                    </p>

                                    <div class="mt-1 flex items-baseline gap-2">

                                        <span class="text-4xl font-semibold tracking-tight tabular-nums text-slate-900">
                                            {{ number_format($proyek->total_laporan) }}
                                        </span>

                                        <span class="text-xs text-slate-400">
                                            laporan
                                        </span>

                                    </div>

                                </div>


                                {{-- STATUS REPORT --}}
                                <div class="mb-5 grid grid-cols-3 gap-2">

                                    {{-- PENDING --}}
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">

                                        <p class="text-[10px] font-medium leading-4 text-slate-500 sm:text-xs">
                                            Menunggu
                                        </p>

                                        <p class="mt-2 text-xl font-semibold tabular-nums text-slate-900">
                                            {{ number_format($proyek->jumlah_menunggu) }}
                                        </p>

                                    </div>


                                    {{-- APPROVED --}}
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">

                                        <p class="text-[10px] font-medium leading-4 text-slate-500 sm:text-xs">
                                            Disetujui
                                        </p>

                                        <p class="mt-2 text-xl font-semibold tabular-nums text-slate-900">
                                            {{ number_format($proyek->jumlah_disetujui) }}
                                        </p>

                                    </div>


                                    {{-- REJECTED --}}
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">

                                        <p class="text-[10px] font-medium leading-4 text-slate-500 sm:text-xs">
                                            Ditolak
                                        </p>

                                        <p class="mt-2 text-xl font-semibold tabular-nums text-slate-900">
                                            {{ number_format($proyek->jumlah_ditolak) }}
                                        </p>

                                    </div>

                                </div>


                                {{-- FOOTER --}}
                                <div class="mt-auto border-t border-slate-100 pt-4">

                                    <a
                                        href="{{ route('proyek.laporan.admin', $proyek->id) }}"
                                        class="flex items-center justify-between gap-3 text-sm font-semibold text-slate-700 transition hover:text-slate-950">

                                        <span>
                                            Lihat Riwayat Laporan
                                        </span>

                                        <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                d="M5 12h14m-7-7 7 7-7 7"/>
                                        </svg>

                                    </a>

                                </div>

                            </div>

                        </div>

                    @endforeach

                </div>


            @else

                {{-- =================================================
                    EMPTY STATE
                ================================================== --}}
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-16 text-center">

                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-400">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M8 7h8m-8 4h8m-8 4h5m-9 5h16V4H4v16z"/>
                        </svg>
                    </div>

                    <h3 class="mt-5 text-base font-semibold text-slate-900">

                        @if($keyword !== '')
                            Proyek Tidak Ditemukan
                        @elseif($proyekAktif || $bulanAktif)
                            Tidak Ada Laporan pada Filter Ini
                        @else
                            Belum Ada Laporan Harian
                        @endif

                    </h3>

                    <p class="mt-2 max-w-sm text-sm leading-6 text-slate-500">

                        @if($keyword !== '')
                            Tidak ditemukan proyek dengan nama "{{ $keyword }}".
                            Silakan gunakan kata kunci lainnya.

                        @elseif($proyekAktif || $bulanAktif)
                            Tidak ditemukan laporan harian pada proyek atau periode yang dipilih.

                        @else
                            Belum ada proyek yang mengirimkan laporan harian.
                            Laporan yang dikirimkan Pengawas akan muncul di halaman ini.
                        @endif

                    </p>

                    @if($keyword !== '' || $proyekAktif || $bulanAktif)
                        <a
                            href="{{ route('laporan-harian.index') }}"
                            class="mt-6 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            Tampilkan Semua Laporan
                        </a>
                    @endif

                </div>

            @endif

        </div>

    </section>

</div>

@endsection
