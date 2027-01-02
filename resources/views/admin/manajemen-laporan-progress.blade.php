
@extends('layouts.admin')

@section('title', 'Manajemen Laporan Progress')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | Ringkasan Data
    |--------------------------------------------------------------------------
    */

    $daftarProyek = $proyeks->getCollection();

    $totalProyek = $proyeks->total();
    $totalLaporan = $daftarProyek->sum('laporan_progress_count');

    $jumlahAlokasiLengkap = $daftarProyek->filter(function ($proyek) {
        $alokasi = $proyek->progressAnggarans
            ->keyBy(fn ($item) => strtolower($item->jenis_pekerjaan));

        return collect(['struktur', 'arsitektur', 'mep'])
            ->every(fn ($jenis) =>
                (float) ($alokasi->get($jenis)?->alokasi_anggaran ?? 0) > 0
            );
    })->count();

    $jumlahAlokasiBelumLengkap = $daftarProyek->count() - $jumlahAlokasiLengkap;

    $keyword = trim(request('search', ''));
    $filterAlokasi = request('alokasi', 'semua');

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Status Proyek
    |--------------------------------------------------------------------------
    */

    $statusConfig = [
        'Berjalan' => [
            'label' => 'Berjalan',
            'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'dot' => 'bg-emerald-500',
        ],
        'Akan Dimulai' => [
            'label' => 'Akan Dimulai',
            'class' => 'bg-blue-50 text-blue-700 border-blue-200',
            'dot' => 'bg-blue-500',
        ],
        'Ditunda' => [
            'label' => 'Ditunda',
            'class' => 'bg-amber-50 text-amber-700 border-amber-200',
            'dot' => 'bg-amber-500',
        ],
        'Selesai' => [
            'label' => 'Selesai',
            'class' => 'bg-slate-100 text-slate-600 border-slate-200',
            'dot' => 'bg-slate-400',
        ],
    ];
@endphp

<div class="space-y-6">

    {{-- ========================================================= --}}
    {{-- HEADER --}}
    {{-- ========================================================= --}}

    <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="absolute inset-0 opacity-[0.035]"
             style="background-image: radial-gradient(#0f172a 1px, transparent 1px); background-size: 18px 18px;">
        </div>

        <div class="relative flex flex-col gap-5 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">

            <div>
                <div class="mb-3 inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-slate-800"></span>
                    <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-600">
                        Administrasi & Operasional
                    </span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">
                    Manajemen Laporan Progress
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-500">
                    Pantau perkembangan pekerjaan dan laporan progress
                    dari seluruh proyek yang sedang dikelola.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                    </svg>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-500">Total Proyek</p>
                    <p class="text-xl font-bold text-slate-900">
                        {{ number_format($totalProyek, 0, ',', '.') }}
                    </p>
                </div>
            </div>

        </div>
    </section>


    {{-- ========================================================= --}}
    {{-- RINGKASAN --}}
    {{-- ========================================================= --}}

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4">

        {{-- Total Proyek --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Total Proyek</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-2xl font-bold text-slate-900">
                {{ number_format($totalProyek, 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">Seluruh proyek terdaftar</p>
        </div>

        {{-- Total Laporan --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Total Laporan</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-2xl font-bold text-slate-900">
                {{ number_format($totalLaporan, 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">Laporan pada halaman ini</p>
        </div>

        {{-- Alokasi Lengkap --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Alokasi Lengkap</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-2xl font-bold text-slate-900">
                {{ number_format($jumlahAlokasiLengkap, 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">Pada halaman ini</p>
        </div>

        {{-- Alokasi Belum Lengkap --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Alokasi Belum Lengkap</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 8v4m0 4h.01M10.3 3.9L2.7 17a2 2 0 001.7 3h15.2a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-2xl font-bold text-slate-900">
                {{ number_format($jumlahAlokasiBelumLengkap, 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">Pada halaman ini</p>
        </div>

    </section>


    {{-- ========================================================= --}}
    {{-- DAFTAR PROYEK --}}
    {{-- ========================================================= --}}

    <section class="space-y-5">

        {{-- HEADER DAFTAR --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                    Daftar Proyek
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Pilih proyek untuk melihat ringkasan dan riwayat laporan progress.
                </p>
            </div>

            <span class="text-xs font-medium text-slate-400">
                {{ $proyeks->firstItem() ?? 0 }}–{{ $proyeks->lastItem() ?? 0 }}
                dari {{ number_format($totalProyek, 0, ',', '.') }} proyek
            </span>
        </div>


        {{-- ===================================================== --}}
        {{-- PENCARIAN DAN FILTER --}}
        {{-- ===================================================== --}}

        <form action="{{ route('laporan-progress.index') }}"
              method="GET"
              class="flex flex-col gap-3 sm:flex-row">

            <div class="relative flex-1">
                <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="m16 16 4 4"/>
                </svg>

                <input type="text"
                       name="search"
                       value="{{ $keyword }}"
                       placeholder="Cari nama proyek..."
                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-2 focus:ring-slate-100">
            </div>

            <select name="alokasi"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-100">
                <option value="semua" {{ $filterAlokasi === 'semua' ? 'selected' : '' }}>
                    Semua Status Alokasi
                </option>
                <option value="lengkap" {{ $filterAlokasi === 'lengkap' ? 'selected' : '' }}>
                    Alokasi Lengkap
                </option>
                <option value="belum" {{ $filterAlokasi === 'belum' ? 'selected' : '' }}>
                    Alokasi Belum Lengkap
                </option>
            </select>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="m16 16 4 4"/>
                </svg>
                Cari
            </button>

            @if(request()->filled('search') || request('alokasi', 'semua') !== 'semua')
                <a href="{{ route('laporan-progress.index') }}"
                   class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Reset
                </a>
            @endif

        </form>


        {{-- ===================================================== --}}
        {{-- CARD PROYEK --}}
        {{-- ===================================================== --}}

        @if($proyeks->isNotEmpty())

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">

                @foreach($proyeks as $proyek)

                    @php
                        $alokasi = $proyek->progressAnggarans
                            ->keyBy(fn ($item) => strtolower($item->jenis_pekerjaan));

                        $unsurProgress = [
                            'Struktur' => 'struktur',
                            'Arsitektur' => 'arsitektur',
                            'MEP' => 'mep',
                        ];

                        /*
                        |--------------------------------------------------------------------------
                        | Perhitungan Total RAB Proyek
                        |--------------------------------------------------------------------------
                        */

                        $totalRAB = (float) ($proyek->anggaran ?? 0);

                        /*
                        |--------------------------------------------------------------------------
                        | Perhitungan Total Dana Terpakai
                        |--------------------------------------------------------------------------
                        */

                        $totalTerpakai = (float) $proyek->laporanProgress->sum(function ($laporan) {
                            return
                                (float) $laporan->nominal_struktur +
                                (float) $laporan->nominal_arsitektur +
                                (float) $laporan->nominal_mep;
                        });

                        /*
                        |--------------------------------------------------------------------------
                        | Perhitungan Persentase Progress
                        |--------------------------------------------------------------------------
                        */

                        $persentaseProgress = $totalRAB > 0
                            ? ($totalTerpakai / $totalRAB) * 100
                            : 0;

                        $persentaseBar = min(max($persentaseProgress, 0), 100);

                        /*
                        |--------------------------------------------------------------------------
                        | Warna Progress Bar
                        |--------------------------------------------------------------------------
                        */

                        if ($persentaseProgress >= 90) {
                            $warnaProgress = 'bg-amber-500';
                            $warnaPersentase = 'text-amber-700';
                        } elseif ($persentaseProgress >= 70) {
                            $warnaProgress = 'bg-blue-500';
                            $warnaPersentase = 'text-blue-700';
                        } else {
                            $warnaProgress = 'bg-emerald-500';
                            $warnaPersentase = 'text-emerald-700';
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | Status Alokasi
                        |--------------------------------------------------------------------------
                        */

                        $jumlahUnsurDialokasikan = collect($unsurProgress)
                            ->filter(fn ($key) =>
                                (float) ($alokasi->get($key)?->alokasi_anggaran ?? 0) > 0
                            )
                            ->count();

                        $alokasiLengkap = $jumlahUnsurDialokasikan === 3;

                        /*
                        |--------------------------------------------------------------------------
                        | Status Proyek
                        |--------------------------------------------------------------------------
                        */

                        $statusProyek = $proyek->status ?? '';

                        $konfigurasiStatus = $statusConfig[$statusProyek] ?? [
                            'label' => $statusProyek ?: 'Belum ditentukan',
                            'class' => 'bg-slate-100 text-slate-600 border-slate-200',
                            'dot' => 'bg-slate-400',
                        ];
                    @endphp

                    <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:border-slate-300 hover:shadow-lg">

                        {{-- BAGIAN ATAS CARD --}}
                        <div class="flex-1 p-5">

                            <div class="flex items-start justify-between gap-3">

                                {{-- ICON PROYEK --}}
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition group-hover:bg-slate-800 group-hover:text-white">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                              d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                                    </svg>
                                </div>

                                {{-- STATUS PROYEK --}}
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-semibold {{ $konfigurasiStatus['class'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $konfigurasiStatus['dot'] }}"></span>
                                    {{ $konfigurasiStatus['label'] }}
                                </span>

                            </div>

                            {{-- NAMA DAN LOKASI --}}
                            <div class="mt-4">
                                <h3 class="line-clamp-2 text-base font-semibold leading-snug text-slate-900">
                                    {{ $proyek->nama_proyek }}
                                </h3>

                                <div class="mt-2 flex items-center gap-1.5 text-xs text-slate-500">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                              d="M12 21s7-5.5 7-12a7 7 0 10-14 0c0 6.5 7 12 7 12z"/>
                                        <circle cx="12" cy="9" r="2.2" stroke-width="1.8"/>
                                    </svg>

                                    <span class="truncate">
                                        {{ $proyek->lokasi ?: 'Lokasi belum diisi' }}
                                    </span>
                                </div>
                            </div>

                            {{-- PERIODE --}}
                            <div class="mt-5 rounded-xl bg-slate-50 p-3">
                                <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <rect x="3" y="5" width="18" height="16" rx="2" stroke-width="1.7"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                              d="M16 3v4M8 3v4M3 10h18"/>
                                    </svg>
                                    Periode Pelaksanaan
                                </div>

                                <p class="mt-2 text-xs font-semibold text-slate-800">
                                    {{ $proyek->tanggal_mulai
                                        ? \Carbon\Carbon::parse($proyek->tanggal_mulai)->format('d M Y')
                                        : '-' }}

                                    <span class="mx-1 font-normal text-slate-400">s.d.</span>

                                    {{ $proyek->tanggal_selesai
                                        ? \Carbon\Carbon::parse($proyek->tanggal_selesai)->format('d M Y')
                                        : 'Belum ditentukan' }}
                                </p>
                            </div>

                            {{-- JUMLAH LAPORAN --}}
                            <div class="mt-4 flex items-center justify-between rounded-xl border border-slate-100 px-3.5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                  d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                                        </svg>
                                    </span>

                                    <div>
                                        <p class="text-xs font-semibold text-slate-700">
                                            Laporan Progress
                                        </p>
                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                            Total laporan Pengawas
                                        </p>
                                    </div>
                                </div>

                                <p class="text-xl font-bold tabular-nums text-slate-900">
                                    {{ number_format($proyek->laporan_progress_count, 0, ',', '.') }}
                                </p>
                            </div>

                            {{-- ================================================= --}}
                            {{-- PERSENTASE PROGRESS PROYEK --}}
                            {{-- ================================================= --}}

                            <div class="mt-5 rounded-xl border border-slate-200 p-4">

                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-slate-700">
                                        Progress Proyek
                                    </p>

                                    <span class="text-sm font-semibold tabular-nums {{ $warnaPersentase }}">
                                        {{ number_format($persentaseProgress, 1, ',', '.') }}%
                                    </span>
                                </div>

                                {{-- GARIS PROGRESS --}}
                                <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        class="h-full rounded-full transition-all duration-500 {{ $warnaProgress }}"
                                        style="width: {{ $persentaseBar }}%"
                                    ></div>
                                </div>

                                @if($totalRAB <= 0)
                                    <p class="mt-2 text-[10px] text-amber-600">
                                        Progress belum dapat dihitung karena RAB belum tersedia.
                                    </p>
                                @endif

                            </div>


                            {{-- STATUS ALOKASI --}}
                            <div class="mt-5">

                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-slate-700">
                                        Kelengkapan Alokasi
                                    </p>

                                    @if($alokasiLengkap)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Lengkap
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            Belum Lengkap
                                        </span>
                                    @endif
                                </div>

                                {{-- INDIKATOR 3 UNSUR --}}
                                <div class="mt-3 grid grid-cols-3 gap-2">

                                    @foreach($unsurProgress as $namaUnsur => $key)
                                        @php
                                            $sudahDialokasikan = (float) (
                                                $alokasi->get($key)?->alokasi_anggaran ?? 0
                                            ) > 0;
                                        @endphp

                                        <div class="rounded-lg border px-2 py-2.5 text-center
                                            {{ $sudahDialokasikan
                                                ? 'border-emerald-100 bg-emerald-50/70'
                                                : 'border-slate-200 bg-slate-50' }}">

                                            <div class="flex items-center justify-center gap-1">
                                                @if($sudahDialokasikan)
                                                    <svg class="h-3 w-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                                              d="m5 12 4 4L19 6"/>
                                                    </svg>
                                                @else
                                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                                @endif

                                                <span class="text-[10px] font-semibold
                                                    {{ $sudahDialokasikan ? 'text-emerald-700' : 'text-slate-500' }}">
                                                    {{ $namaUnsur }}
                                                </span>
                                            </div>

                                        </div>
                                    @endforeach

                                </div>

                                <p class="mt-2 text-[10px] text-slate-400">
                                    {{ $jumlahUnsurDialokasikan }} dari 3 unsur telah dialokasikan.
                                </p>

                            </div>

                        </div>


                        {{-- FOOTER CARD --}}
                        <div class="mt-auto border-t border-slate-100 bg-slate-50/50 p-4">

                            <a href="{{ route('laporan-progress.show', $proyek->id) }}"
                               class="group/button flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-xs font-semibold text-slate-600 transition duration-200 hover:border-slate-300 hover:bg-slate-200 hover:text-slate-800">

                                <span class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 text-slate-400 transition-colors group-hover/button:text-slate-600"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                              d="M9 5h10v14H5V5h4zm-1 7h8m-8 4h5"/>
                                    </svg>

                                    Lihat Laporan Progress
                                </span>

                                <svg class="h-4 w-4 text-slate-400 transition-transform duration-200 group-hover/button:translate-x-1 group-hover/button:text-slate-700"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M5 12h14m-6-6 6 6-6 6"/>
                                </svg>

                            </a>

                        </div>

                    </article>

                @endforeach

            </div>

        @else

            {{-- EMPTY STATE --}}
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-16 text-center">

                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                    </svg>
                </div>

                <h3 class="mt-4 text-base font-semibold text-slate-800">
                    Tidak Ada Proyek Ditemukan
                </h3>

                <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-slate-500">
                    Belum ada proyek yang sesuai dengan pencarian atau filter yang Anda pilih.
                </p>

                @if(request()->filled('search') || request('alokasi', 'semua') !== 'semua')
                    <a href="{{ route('laporan-progress.index') }}"
                       class="mt-5 inline-flex items-center gap-2 rounded-lg bg-slate-700 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                        Reset Pencarian
                    </a>
                @endif

            </div>

        @endif


        {{-- ===================================================== --}}
        {{-- PAGINATION --}}
        {{-- ===================================================== --}}

        @if($proyeks->hasPages())
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <span class="font-semibold text-slate-700">
                            {{ $proyeks->firstItem() ?? 0 }}
                        </span>
                        sampai
                        <span class="font-semibold text-slate-700">
                            {{ $proyeks->lastItem() ?? 0 }}
                        </span>
                        dari
                        <span class="font-semibold text-slate-700">
                            {{ $proyeks->total() }}
                        </span>
                        proyek
                    </p>

                    <div>
                        {{ $proyeks->withQueryString()->links() }}
                    </div>

                </div>
            </div>
        @endif

    </section>

</div>

@endsection
