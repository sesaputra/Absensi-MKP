@extends('layouts.mobile')

@section('title', 'Laporan Progress')

@section('content')

@php
    $formatRupiah = fn ($nominal) => 'Rp ' . number_format(
        (float) $nominal,
        0,
        ',',
        '.'
    );
@endphp

<div class="mx-auto max-w-[1600px] space-y-6 px-4 py-6 pb-28 sm:px-6 lg:px-8 lg:py-8">

        {{-- HEADER --}}
        <section>
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">

                <div>
                    <div class="mb-3 flex items-center gap-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
                            Manajemen Proyek
                        </p>
                    </div>

                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">
                        Laporan Progress
                    </h1>

                    <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500">
                        Pilih proyek untuk melihat alokasi anggaran dan
                        mengelola laporan progress pekerjaan.
                    </p>
                </div>

            </div>
        </section>


        {{-- STATISTIK --}}
        <section>

            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">
                    Ringkasan Proyek
                </h2>

                <p class="mt-1 text-xs text-slate-500">
                    Gambaran kelengkapan alokasi anggaran seluruh proyek aktif.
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
                            <i class="fa-solid fa-building text-lg"></i>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
                        <span class="text-[11px] font-semibold text-slate-500">
                            Seluruh proyek aktif
                        </span>
                    </div>

                </div>


                {{-- ALOKASI LENGKAP --}}
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500">
                                Alokasi Lengkap
                            </p>

                            <h3 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">
                                {{ $totalLengkap }}
                            </h3>
                        </div>

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <i class="fa-solid fa-circle-check text-lg"></i>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        <span class="text-[11px] font-semibold text-slate-500">
                            Ketiga unsur tersedia
                        </span>
                    </div>

                </div>


                {{-- ALOKASI BELUM LENGKAP --}}
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500">
                                Belum Lengkap
                            </p>

                            <h3 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">
                                {{ $totalBelumLengkap }}
                            </h3>
                        </div>

                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <i class="fa-solid fa-clock text-lg"></i>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span class="text-[11px] font-semibold text-slate-500">
                            Menunggu konfigurasi
                        </span>
                    </div>

                </div>

            </div>

        </section>


        {{-- DAFTAR PROYEK --}}
        <section>

            <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">

                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">
                        Manajemen Progress
                    </p>

                    <h2 class="mt-2 text-lg font-extrabold tracking-tight text-slate-950">
                        Daftar Proyek Aktif
                    </h2>

                    <p class="mt-1 text-xs text-slate-500">
                        Informasi alokasi anggaran dan laporan progress proyek.
                    </p>
                </div>

                <div class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                    <span class="text-[11px] font-bold text-slate-700">
                        {{ $totalProyek }} Proyek Aktif
                    </span>
                </div>

            </div>


            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">

                @forelse ($proyeks as $proyek)

                    @php
                        $alokasi = $proyek->progressAnggarans
                            ->keyBy('jenis_pekerjaan');

                        $totalAlokasi = 0;
                        $jumlahUnsurTerisi = 0;

                        foreach ($jenisProgress as $jenis) {
                            $nominal = (int) (
                                $alokasi->get($jenis)?->alokasi_anggaran ?? 0
                            );

                            $totalAlokasi += $nominal;

                            if ($nominal > 0) {
                                $jumlahUnsurTerisi++;
                            }
                        }

                        $persentaseKelengkapan = round(
                            ($jumlahUnsurTerisi / 3) * 100
                        );

                        $alokasiLengkap = $jumlahUnsurTerisi === 3;
                    @endphp

                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:border-slate-300 hover:shadow-md">

                        {{-- CARD HEADER --}}
                        <div class="p-5 sm:p-6">

                            <div class="flex items-start justify-between gap-4">

                                <div class="min-w-0 flex-1">

                                    <div class="mb-3 flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                                            <i class="fa-solid fa-building text-xs"></i>
                                        </span>

                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                            Proyek Perusahaan
                                        </span>
                                    </div>

                                    <h3 class="text-base font-extrabold leading-snug text-slate-950">
                                        {{ $proyek->nama_proyek }}
                                    </h3>

                                    <div class="mt-2 flex items-start gap-2 text-xs leading-5 text-slate-500">
                                        <i class="fa-solid fa-location-dot mt-0.5 shrink-0 text-slate-400"></i>

                                        <span>
                                            {{ $proyek->lokasi ?: 'Lokasi belum tersedia' }}
                                        </span>
                                    </div>

                                </div>

                                @if ($alokasiLengkap)
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1.5 text-[10px] font-semibold text-emerald-700">
                                        <i class="fa-solid fa-check-circle"></i>
                                        Lengkap
                                    </span>
                                @else
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1.5 text-[10px] font-semibold text-amber-700">
                                        <i class="fa-solid fa-clock"></i>
                                        Belum lengkap
                                    </span>
                                @endif

                            </div>


                            {{-- RINGKASAN ALOKASI --}}
                            <div class="mt-5 rounded-xl bg-slate-50 p-4">

                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-slate-700">
                                        Alokasi Anggaran Progress
                                    </span>

                                    <span class="text-[10px] font-medium text-slate-400">
                                        {{ $jumlahUnsurTerisi }}/3 Unsur
                                    </span>
                                </div>

                                <div class="mt-4 space-y-3">

                                    @foreach ($jenisProgress as $jenis)

                                        @php
                                            $nominal = (int) (
                                                $alokasi->get($jenis)?->alokasi_anggaran ?? 0
                                            );

                                            $persentase = $totalAlokasi > 0
                                                ? round(($nominal / $totalAlokasi) * 100, 1)
                                                : 0;
                                        @endphp

                                        <div>

                                            <div class="mb-1.5 flex items-center justify-between gap-2">

                                                <span class="text-xs font-medium text-slate-600">
                                                    {{ $jenis }}
                                                </span>

                                                <span class="text-xs font-semibold text-slate-900">
                                                    {{ $nominal > 0 ? $formatRupiah($nominal) : 'Belum dialokasikan' }}
                                                </span>

                                            </div>

                                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-200">
                                                <div
                                                    class="h-full rounded-full bg-slate-900 transition-all duration-500"
                                                    style="width: {{ $persentase }}%">
                                                </div>
                                            </div>

                                            @if ($nominal > 0)
                                                <p class="mt-1 text-right text-[10px] text-slate-400">
                                                    Proporsi alokasi {{ $persentase }}%
                                                </p>
                                            @endif

                                        </div>

                                    @endforeach

                                </div>


                                {{-- TOTAL ALOKASI --}}
                                <div class="mt-4 border-t border-slate-200 pt-3">

                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-medium text-slate-500">
                                            Total Alokasi
                                        </span>

                                        <span class="text-sm font-bold text-slate-950">
                                            {{ $formatRupiah($totalAlokasi) }}
                                        </span>
                                    </div>

                                </div>

                            </div>


                            {{-- KELENGKAPAN ALOKASI --}}
                            <div class="mt-4">

                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-xs font-medium text-slate-500">
                                        Kelengkapan alokasi
                                    </span>

                                    <span class="text-xs font-bold text-slate-900">
                                        {{ $persentaseKelengkapan }}%
                                    </span>
                                </div>

                                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        class="h-full rounded-full {{ $alokasiLengkap ? 'bg-emerald-500' : 'bg-slate-900' }}"
                                        style="width: {{ $persentaseKelengkapan }}%">
                                    </div>
                                </div>

                            </div>

                        </div>


                        {{-- CARD FOOTER --}}
                        <div class="flex flex-col gap-3 border-t border-slate-100 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">

                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                <i class="fa-solid fa-file-lines"></i>

                                <span>
                                    {{ $proyek->laporan_progress_count }} laporan dibuat
                                </span>
                            </div>

                            <a
                                href="{{ route('pengawas.laporan-progress.show', $proyek->id) }}"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 py-3 text-xs font-semibold text-white transition hover:bg-slate-800 sm:w-auto">

                                Lihat Laporan Progress

                                <i class="fa-solid fa-arrow-right"></i>
                            </a>

                        </div>

                    </article>

                @empty

                    {{-- EMPTY STATE --}}
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center xl:col-span-2">

                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                            <i class="fa-solid fa-building text-2xl"></i>
                        </div>

                        <h3 class="mt-5 text-sm font-bold text-slate-900">
                            Belum Ada Proyek Aktif
                        </h3>

                        <p class="mx-auto mt-2 max-w-sm text-xs leading-6 text-slate-500">
                            Saat ini belum terdapat proyek dengan status Akan Dimulai atau Berjalan.
                            Silakan hubungi Admin untuk informasi lebih lanjut.
                        </p>

                    </div>

                @endforelse

            </div>

        </section>


        {{-- INFORMASI --}}
        <section>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">

                <div class="flex items-start gap-3">

                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        <i class="fa-solid fa-circle-info text-sm"></i>
                    </div>

                    <div>
                        <h4 class="text-xs font-bold text-slate-900">
                            Informasi Laporan Progress
                        </h4>

                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Seluruh proyek aktif tetap ditampilkan meskipun alokasi
                            anggaran belum lengkap. Pengisian laporan progress
                            hanya dapat dilakukan apabila alokasi Struktur,
                            Arsitektur, dan MEP telah tersedia.
                        </p>
                    </div>

                </div>

            </div>

        </section>

    </div>


@endsection
