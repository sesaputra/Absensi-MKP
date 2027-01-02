
@extends('layouts.admin')

@section('title', 'Detail Laporan Progress')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | Data Proyek
    |--------------------------------------------------------------------------
    */

    $daftarAlokasi = $proyek->progressAnggarans
        ->keyBy(fn ($item) => strtolower($item->jenis_pekerjaan));

    $daftarLaporan = $laporanProgress
        ->sortByDesc('tanggal');

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Unsur Pekerjaan
    |--------------------------------------------------------------------------
    */

    $unsurPekerjaan = [
        'Struktur' => 'struktur',
        'Arsitektur' => 'arsitektur',
        'MEP' => 'mep',
    ];

    /*
    |--------------------------------------------------------------------------
    | Perhitungan Ringkasan Progress
    |--------------------------------------------------------------------------
    */

    $ringkasanProgress = [];

    $totalRab = 0;
    $totalTerpakai = 0;

    foreach ($unsurPekerjaan as $nama => $key) {

        $alokasi = (float) (
            $daftarAlokasi->get($key)?->alokasi_anggaran ?? 0
        );

        $terpakai = (float) $daftarLaporan->sum(
            'nominal_' . $key
        );

        $sisa = max($alokasi - $terpakai, 0);

        $persentase = $alokasi > 0
            ? ($terpakai / $alokasi) * 100
            : 0;

        $ringkasanProgress[$key] = [
            'nama' => $nama,
            'alokasi' => $alokasi,
            'terpakai' => $terpakai,
            'sisa' => $sisa,
            'persentase' => $persentase,
            'persentase_bar' => min(max($persentase, 0), 100),
        ];

        $totalRab += $alokasi;
        $totalTerpakai += $terpakai;
    }

    $totalSisa = max($totalRab - $totalTerpakai, 0);

    $persentaseKeseluruhan = $totalRab > 0
        ? ($totalTerpakai / $totalRab) * 100
        : 0;

    $persentaseKeseluruhanBar = min(
        max($persentaseKeseluruhan, 0),
        100
    );

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Warna Progress
    |--------------------------------------------------------------------------
    */

    $getWarnaProgress = function ($persentase) {
        if ($persentase >= 90) {
            return [
                'bar' => 'bg-amber-500',
                'text' => 'text-amber-700',
                'background' => 'bg-amber-50',
            ];
        }

        if ($persentase >= 70) {
            return [
                'bar' => 'bg-blue-500',
                'text' => 'text-blue-700',
                'background' => 'bg-blue-50',
            ];
        }

        return [
            'bar' => 'bg-emerald-500',
            'text' => 'text-emerald-700',
            'background' => 'bg-emerald-50',
        ];
    };

    /*
    |--------------------------------------------------------------------------
    | Status Proyek
    |--------------------------------------------------------------------------
    */

    $statusConfig = [
        'Berjalan' => [
            'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'dot' => 'bg-emerald-500',
        ],
        'Akan Dimulai' => [
            'class' => 'bg-blue-50 text-blue-700 border-blue-200',
            'dot' => 'bg-blue-500',
        ],
        'Ditunda' => [
            'class' => 'bg-amber-50 text-amber-700 border-amber-200',
            'dot' => 'bg-amber-500',
        ],
        'Selesai' => [
            'class' => 'bg-slate-100 text-slate-600 border-slate-200',
            'dot' => 'bg-slate-400',
        ],
    ];

    $statusProyek = $proyek->status ?? '';

    $konfigurasiStatus = $statusConfig[$statusProyek] ?? [
        'class' => 'bg-slate-100 text-slate-600 border-slate-200',
        'dot' => 'bg-slate-400',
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

        <div class="relative p-6 sm:p-8">

            {{-- NAVIGASI --}}
            <a href="{{ route('laporan-progress.index') }}"
               class="mb-5 inline-flex items-center gap-2 text-xs font-semibold text-slate-500 transition hover:text-slate-900">

                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M19 12H5m7 7-7-7 7-7"/>
                </svg>

                Kembali ke Daftar Proyek
            </a>

            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">

                <div class="flex items-start gap-4">

                    <div class="hidden h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 sm:flex">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                  d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                        </svg>
                    </div>

                    <div>
                        <div class="mb-3 inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-800"></span>
                            <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-600">
                                Detail Proyek
                            </span>
                        </div>

                        <h1 class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">
                            {{ $proyek->nama_proyek }}
                        </h1>

                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-500">

                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M12 21s7-5.5 7-12a7 7 0 10-14 0c0 6.5 7 12 7 12z"/>
                                    <circle cx="12" cy="9" r="2.2" stroke-width="1.8"/>
                                </svg>

                                {{ $proyek->lokasi ?: 'Lokasi belum diisi' }}
                            </span>

                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <rect x="3" y="5" width="18" height="16" rx="2" stroke-width="1.7"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                          d="M16 3v4M8 3v4M3 10h18"/>
                                </svg>

                                {{ $proyek->tanggal_mulai
                                    ? \Carbon\Carbon::parse($proyek->tanggal_mulai)->format('d M Y')
                                    : '-' }}

                                s.d.

                                {{ $proyek->tanggal_selesai
                                    ? \Carbon\Carbon::parse($proyek->tanggal_selesai)->format('d M Y')
                                    : 'Belum ditentukan' }}
                            </span>

                        </div>
                    </div>

                </div>

                <span class="inline-flex w-fit items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold {{ $konfigurasiStatus['class'] }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $konfigurasiStatus['dot'] }}"></span>
                    {{ $statusProyek ?: 'Belum ditentukan' }}
                </span>

            </div>

        </div>
    </section>


    {{-- ========================================================= --}}
    {{-- RINGKASAN KEUANGAN --}}
    {{-- ========================================================= --}}

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">

        {{-- Total Alokasi --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">
                    Total Alokasi
                </p>

                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 8c-2.2 0-4 1-4 2.5S9.8 13 12 13s4 1 4 2.5S14.2 18 12 18m0-10V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-xl font-bold text-slate-900">
                Rp {{ number_format($totalRab, 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Total anggaran Struktur, Arsitektur, dan MEP
            </p>
        </div>

        {{-- Dana Terpakai --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">
                    Dana Terpakai
                </p>

                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-xl font-bold text-slate-900">
                Rp {{ number_format($totalTerpakai, 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Akumulasi seluruh laporan Pengawas
            </p>
        </div>

        {{-- Sisa Anggaran --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">
                    Sisa Anggaran
                </p>

                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-xl font-bold {{ $totalSisa > 0 ? 'text-emerald-700' : 'text-slate-900' }}">
                Rp {{ number_format($totalSisa, 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Sisa dari total alokasi anggaran
            </p>
        </div>

        {{-- Total Laporan --}}
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">
                    Total Laporan
                </p>

                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                    </svg>
                </span>
            </div>

            <p class="mt-3 text-xl font-bold text-slate-900">
                {{ number_format($daftarLaporan->count(), 0, ',', '.') }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                Seluruh laporan progress proyek
            </p>
        </div>

    </section>


    {{-- ========================================================= --}}
    {{-- PROGRESS KESELURUHAN --}}
    {{-- ========================================================= --}}

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    Progress Keseluruhan Proyek
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Persentase realisasi penggunaan dana terhadap total alokasi.
                </p>
            </div>

            <div class="text-left sm:text-right">
                <p class="text-2xl font-bold tabular-nums {{ $getWarnaProgress($persentaseKeseluruhan)['text'] }}">
                    {{ number_format($persentaseKeseluruhan, 1, ',', '.') }}%
                </p>

                <p class="mt-1 text-[10px] text-slate-400">
                    Realisasi keseluruhan
                </p>
            </div>

        </div>

        <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-slate-100">
            <div
                class="h-full rounded-full transition-all duration-500 {{ $getWarnaProgress($persentaseKeseluruhan)['bar'] }}"
                style="width: {{ $persentaseKeseluruhanBar }}%"
            ></div>
        </div>

        @if($totalRab <= 0)
            <p class="mt-3 text-xs text-amber-600">
                Alokasi anggaran belum tersedia sehingga progress belum dapat dihitung.
            </p>
        @elseif($totalTerpakai > $totalRab)
            <p class="mt-3 text-xs text-amber-600">
                Realisasi penggunaan dana telah melebihi total alokasi.
            </p>
        @endif

    </section>


    {{-- ========================================================= --}}
    {{-- RINCIAN PROGRESS PER UNSUR --}}
    {{-- ========================================================= --}}

    <section class="space-y-4">

        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                Rincian Progress Pekerjaan
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Pantau alokasi, realisasi, dan sisa anggaran setiap unsur pekerjaan.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">

            @foreach($ringkasanProgress as $key => $item)

                @php
                    $warna = $getWarnaProgress($item['persentase']);
                @endphp

                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div class="flex items-start justify-between gap-3">

                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">
                                {{ $item['nama'] }}
                            </h3>

                            <p class="mt-1 text-[10px] text-slate-400">
                                Progress penggunaan anggaran
                            </p>
                        </div>

                        <span class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $warna['background'] }} {{ $warna['text'] }}">
                            {{ number_format($item['persentase'], 1, ',', '.') }}%
                        </span>

                    </div>

                    {{-- PROGRESS BAR --}}
                    <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full transition-all duration-500 {{ $warna['bar'] }}"
                            style="width: {{ $item['persentase_bar'] }}%"
                        ></div>
                    </div>

                    {{-- RINCIAN NOMINAL --}}
                    <div class="mt-5 space-y-3">

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-slate-500">
                                Alokasi Anggaran
                            </span>

                            <span class="text-xs font-semibold text-slate-800">
                                Rp {{ number_format($item['alokasi'], 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-slate-500">
                                Dana Terpakai
                            </span>

                            <span class="text-xs font-semibold text-slate-800">
                                Rp {{ number_format($item['terpakai'], 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                            <span class="text-xs font-medium text-slate-500">
                                Sisa Anggaran
                            </span>

                            <span class="text-xs font-semibold {{ $item['sisa'] > 0 ? 'text-emerald-700' : 'text-slate-700' }}">
                                Rp {{ number_format($item['sisa'], 0, ',', '.') }}
                            </span>
                        </div>

                    </div>

                    @if($item['alokasi'] <= 0)
                        <p class="mt-3 text-[10px] text-amber-600">
                            Alokasi untuk unsur ini belum tersedia.
                        </p>
                    @elseif($item['terpakai'] > $item['alokasi'])
                        <p class="mt-3 text-[10px] text-amber-600">
                            Realisasi telah melebihi alokasi.
                        </p>
                    @endif

                </article>

            @endforeach

        </div>

    </section>


    {{-- ========================================================= --}}
    {{-- RIWAYAT LAPORAN PROGRESS --}}
    {{-- ========================================================= --}}

    <section class="space-y-4">

        {{-- HEADER RIWAYAT --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">

            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                    Riwayat Laporan Progress
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Seluruh laporan progress yang telah disampaikan oleh Pengawas.
                </p>
            </div>

            <span class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600">
                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                </svg>

                {{ number_format($daftarLaporan->count(), 0, ',', '.') }} Laporan
            </span>

        </div>


        @if($daftarLaporan->isNotEmpty())

            <div class="space-y-4">

                @foreach($daftarLaporan as $index => $laporan)

                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                        {{-- HEADER LAPORAN --}}
                        <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">

                            <div class="flex items-center gap-3">

                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                              d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                                    </svg>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold text-slate-800">
                                        Laporan Progress #{{ $daftarLaporan->count() - $index }}
                                    </p>

                                    <p class="mt-1 text-[10px] text-slate-500">
                                        {{ $laporan->tanggal
                                            ? \Carbon\Carbon::parse($laporan->tanggal)->translatedFormat('d F Y')
                                            : '-' }}
                                    </p>
                                </div>

                            </div>

                            <div class="flex items-center gap-2 text-xs text-slate-500">

                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-10a4 4 0 010 8m-4-12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>

                                <span>
                                    {{ $laporan->pengawas?->name ?? 'Pengawas tidak diketahui' }}
                                </span>

                            </div>

                        </div>


                        {{-- ISI LAPORAN --}}
                        <div class="space-y-5 p-4 sm:p-5">

                            {{-- NOMINAL PER UNSUR --}}
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                                @foreach($unsurPekerjaan as $nama => $key)

                                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">

                                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                            {{ $nama }}
                                        </p>

                                        <p class="mt-2 text-sm font-bold text-slate-800">
                                            Rp {{ number_format((float) ($laporan->{'nominal_' . $key} ?? 0), 0, ',', '.') }}
                                        </p>

                                    </div>

                                @endforeach

                            </div>


                            {{-- KETERANGAN --}}
                            @if($laporan->keterangan)

                                <div>
                                    <p class="text-xs font-semibold text-slate-700">
                                        Keterangan Laporan
                                    </p>

                                    <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-slate-500">
                                        {{ $laporan->keterangan }}
                                    </p>
                                </div>

                            @endif


                            {{-- LAMPIRAN --}}
                            @if($laporan->lampiran)

                                <div class="flex flex-col gap-3 rounded-xl border border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">

                                    <div class="flex items-center gap-3">

                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                      d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                      d="M14 2v6h6M8 13h8m-8 4h8"/>
                                            </svg>
                                        </span>

                                        <div>
                                            <p class="text-xs font-semibold text-slate-700">
                                                Lampiran Laporan
                                            </p>

                                            <p class="mt-1 text-[10px] text-slate-400">
                                                Dokumen pendukung laporan progress
                                            </p>
                                        </div>

                                    </div>

                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($laporan->lampiran) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-200 hover:text-slate-800">

                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                  d="M14 3h7v7m-11 4L21 3M19 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6"/>
                                        </svg>

                                        Lihat Lampiran
                                    </a>

                                </div>

                            @else

                                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-3">
                                    <p class="text-xs text-slate-400">
                                        Tidak ada lampiran pada laporan ini.
                                    </p>
                                </div>

                            @endif

                        </div>

                    </article>

                @endforeach

            </div>

        @else

            {{-- EMPTY STATE RIWAYAT --}}
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-14 text-center">

                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                              d="M8 7h8M8 11h8M8 15h5M6 3h9l4 4v14H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                    </svg>
                </div>

                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                    Belum Ada Laporan Progress
                </h3>

                <p class="mx-auto mt-2 max-w-sm text-xs leading-relaxed text-slate-500">
                    Belum ada laporan progress yang disampaikan oleh Pengawas untuk proyek ini.
                </p>

            </div>

        @endif

    </section>

</div>

@endsection
