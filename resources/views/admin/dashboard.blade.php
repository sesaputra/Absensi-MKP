@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')

@php

$waktuSekarang = now()->setTimezone('Asia/Makassar');
$jam = $waktuSekarang->hour;

$sapaan = match (true) {
$jam >= 4 && $jam < 11=> 'Selamat Pagi',
    $jam >= 11 && $jam < 15=> 'Selamat Siang',
        $jam >= 15 && $jam < 18=> 'Selamat Sore',
            default => 'Selamat Malam',
            };

            $tanggalHariIni = $waktuSekarang
            ->locale('id')
            ->translatedFormat('l, d F Y');


            $totalPendingValidasi = $totalPendingValidasi ?? 0;
            $totalProyekKritis = $totalProyekKritis ?? 0;
            $totalProyekDanaMenipis = $totalProyekDanaMenipis ?? 0;
            $totalPegawaiTanpaAkun = $totalPegawaiTanpaAkun ?? 0;

            $adaPending = $totalPendingValidasi > 0;

            // Ikon
            $ikonGedung = 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-7h6v7';
            $ikonJam = 'M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z';
            $ikonCentang = 'm5 12 4 4L19 6';
            $ikonPanah = 'M5 12h14m-6-6 6 6-6 6';

            /*
            |--------------------------------------------------------------------------
            | RINGKASAN DASHBOARD
            |--------------------------------------------------------------------------
            */
            $ringkasan = [
            [
            'judul' => 'Proyek Aktif',
            'nilai' => $totalProyekAktif,
            'keterangan' => 'Proyek dengan status berjalan',
            'ikon' => $ikonGedung,
            ],
            [
            'judul' => 'Proyek Selesai',
            'nilai' => $totalProyekSelesai,
            'keterangan' => 'Proyek yang telah selesai',
            'ikon' => $ikonCentang,
            ],
            [
            'judul' => 'Pegawai Aktif',
            'nilai' => $totalPegawai,
            'keterangan' => 'Pegawai dengan status aktif',
            'ikon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
            ],
            [
            'judul' => 'Menunggu Validasi',
            'nilai' => $totalPendingValidasi,
            'keterangan' => $adaPending ? 'Perlu segera diperiksa' : 'Tidak ada laporan tertunda',
            'ikon' => $ikonJam,
            ],
            ];

            /*
            |--------------------------------------------------------------------------
            | PERINGATAN ADMINISTRATIF
            |--------------------------------------------------------------------------
            */


            /*
            |--------------------------------------------------------------------------
            | GABUNGKAN SELURUH PERINGATAN
            |--------------------------------------------------------------------------
            */
            $peringatan = collect($peringatan ?? [])
            ->sortBy('prioritas')
            ->values();

            $totalPeringatan = $peringatan->count();
            $peringatanDashboard = $peringatan->take(2);

            $adaNotifikasi = $totalPeringatan > 0;
            $adaPeringatanLain = $totalPeringatan > 2;

            /*
            |--------------------------------------------------------------------------
            | WARNA KESEHATAN KEUANGAN PROYEK
            |--------------------------------------------------------------------------
            */
            $gayaKesehatan = [
            'danger' => [
            'bar' => 'bg-red-600',
            'teks' => 'text-red-700',
            'badge' => 'bg-red-50 text-red-700 ring-red-200',
            'titik' => 'bg-red-600',
            'dana' => 'text-red-700',
            'labelDana' => 'text-red-600',
            ],
            'warning' => [
            'bar' => 'bg-amber-500',
            'teks' => 'text-amber-700',
            'badge' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'titik' => 'bg-amber-500',
            'dana' => 'text-amber-700',
            'labelDana' => 'text-amber-600',
            ],
            'safe' => [
            'bar' => 'bg-emerald-500',
            'teks' => 'text-emerald-700',
            'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'titik' => 'bg-emerald-500',
            'dana' => 'text-emerald-700',
            'labelDana' => 'text-emerald-600',
            ],
            'neutral' => [
            'bar' => 'bg-slate-300',
            'teks' => 'text-slate-500',
            'badge' => 'bg-slate-100 text-slate-600 ring-slate-200',
            'titik' => 'bg-slate-400',
            'dana' => 'text-slate-800',
            'labelDana' => 'text-slate-400',
            ],
            ];

            $rupiah = fn ($nilai) => 'Rp ' . number_format($nilai, 0, ',', '.');
            @endphp

            <div class="space-y-6">

                {{-- HEADER --}}
                <section class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="absolute right-0 top-0 h-full w-1.5 bg-slate-950"></div>
                    <div class="absolute -right-12 -top-20 h-56 w-56 rounded-full bg-slate-100 blur-3xl"></div>

                    <div class="relative flex flex-col gap-5 px-6 py-7 sm:px-8 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <div class="mb-3 flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-green-500"></span>
                                <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-500">
                                    Sistem Manajemen MKP
                                </span>
                            </div>

                            <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">
                                {{ $sapaan }}, {{ auth()->user()->name }}
                            </h1>

                            <p class="mt-2 text-sm text-slate-500">
                                Pantau perkembangan proyek dan aktivitas perusahaan melalui dashboard ini.
                            </p>
                        </div>

                        <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:min-w-[220px]">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-slate-800 shadow-sm">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <rect x="3" y="5" width="18" height="16" rx="2" />
                                    <path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18" />
                                </svg>
                            </div>

                            <div>
                                <p class="text-[11px] font-medium text-slate-400">Hari ini</p>
                                <p class="mt-1 text-sm font-semibold text-slate-700">{{ $tanggalHariIni }}</p>
                            </div>
                        </div>
                    </div>
                </section>


                {{-- RINGKASAN --}}
                <section>
                    <div class="mb-4">
                        <h2 class="text-base font-bold text-slate-950">Ringkasan Dashboard</h2>
                        <p class="mt-1 text-xs text-slate-500">Gambaran umum kondisi perusahaan.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach($ringkasan as $kartu)
                        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-medium text-slate-500">{{ $kartu['judul'] }}</p>

                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-800">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $kartu['ikon'] }}" />
                                    </svg>
                                </div>
                            </div>

                            <p class="mt-4 text-3xl font-bold tracking-tight text-slate-950">
                                {{ number_format($kartu['nilai'], 0, ',', '.') }}
                            </p>

                            <div class="mt-3 flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                <span class="text-xs text-slate-400">{{ $kartu['keterangan'] }}</span>
                            </div>
                        </article>
                        @endforeach
                    </div>
                </section>


                {{-- PERLU DIPERHATIKAN --}}
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $adaNotifikasi ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-500' }}">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.2a2 2 0 0 1 3.4 0l7 12.1A2 2 0 0 1 19 19.3H5a2 2 0 0 1-1.7-3l7-12.1ZM12 9v4M12 16.5h.01" />
                                </svg>
                            </div>

                            <div>
                                <h2 class="text-base font-bold text-slate-950">Perlu Diperhatikan</h2>
                                <p class="mt-1 text-xs text-slate-500">Informasi yang membutuhkan perhatian Anda.</p>
                            </div>
                        </div>

                        <span class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                            <span class="h-1.5 w-1.5 rounded-full {{ $adaNotifikasi ? 'bg-red-500' : 'bg-slate-300' }}"></span>
                            {{ $adaNotifikasi ? $totalPeringatan . ' peringatan' : 'Semua dalam kondisi baik' }}
                        </span>
                    </div>

                    @if($adaNotifikasi)
                    <div class="divide-y divide-slate-100">
                        @foreach($peringatanDashboard as $item)
                        @php
                        $prioritas = (int) ($item['prioritas'] ?? 4);

                        $warnaPeringatan = 'bg-slate-100 text-slate-700 group-hover:bg-slate-900 group-hover:text-white';

                        if (($item['jenis'] ?? '') === 'proyek') {
                        if ($prioritas <= 1) {
                            $warnaPeringatan='bg-red-50 text-red-600 group-hover:bg-red-600 group-hover:text-white' ;
                            } elseif ($prioritas===2) {
                            $warnaPeringatan='bg-amber-50 text-amber-600 group-hover:bg-amber-500 group-hover:text-white' ;
                            }
                            }
                            @endphp

                            <a href="{{ $item['url'] }}"
                            class="group flex items-center gap-4 px-5 py-4 transition duration-200 hover:bg-slate-50 sm:px-6">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $warnaPeringatan }} transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['ikon'] }}" />
                                </svg>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-800">
                                    @if(($item['jenis'] ?? '') === 'proyek')
                                    {{ $item['judul'] }}
                                    @else
                                    {{ number_format($item['jumlah'], 0, ',', '.') }}
                                    {{ $item['judul'] }}
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-slate-500">{{ $item['deskripsi'] }}</p>
                            </div>

                            <span class="hidden shrink-0 text-xs font-semibold text-slate-500 transition group-hover:translate-x-1 group-hover:text-slate-950 sm:block">
                                {{ $item['aksi'] }}
                            </span>

                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:translate-x-1 group-hover:text-slate-900" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6" />
                            </svg>
                            </a>
                            @endforeach
                    </div>

                    {{-- TOMBOL LIHAT SEMUA --}}
                    @if($adaPeringatanLain)
                    <div class="flex justify-end border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:px-6">
                        <button type="button"
                            onclick="bukaModalPeringatan()"
                            class="group inline-flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-800 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-slate-950 hover:bg-slate-950 hover:text-white hover:shadow-md focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">

                            <span>Lihat Semua Peringatan</span>

                            <span class="flex h-5 min-w-5 items-center justify-center rounded-md bg-slate-100 px-1.5 text-[10px] font-bold text-slate-700 transition group-hover:bg-white/15 group-hover:text-white">
                                +{{ $totalPeringatan - 2 }}
                            </span>

                            <svg class="h-3.5 w-3.5 transition duration-200 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                            </svg>
                        </button>
                    </div>
                    @endif
                    @else
                    <div class="flex flex-col items-center justify-center px-6 py-10 text-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-700">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonCentang }}" />
                            </svg>
                        </div>

                        <h3 class="mt-3 text-sm font-semibold text-slate-800">Tidak ada hal yang perlu diperhatikan</h3>
                        <p class="mt-1 max-w-md text-xs text-slate-500">
                            Semua laporan, kondisi proyek, dan data pegawai saat ini dalam kondisi baik.
                        </p>
                    </div>
                    @endif
                </section>


                {{-- KESEHATAN PROYEK --}}
                <section>
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 class="text-lg font-bold tracking-tight text-slate-950">Kesehatan Proyek</h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Pantau penggunaan anggaran dan kondisi keuangan setiap proyek.
                            </p>
                        </div>

                        <a href="{{ route('proyek.index') }}"
                            class="group inline-flex items-center gap-2 text-sm font-semibold text-slate-700 transition hover:text-slate-950">
                            Lihat semua proyek
                            <svg class="h-4 w-4 transition group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonPanah }}" />
                            </svg>
                        </a>
                    </div>

                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2 2xl:grid-cols-3">
                        @forelse($proyekKesehatan as $proyek)
                        @php
                        $persentase = (float) ($proyek->persentase_pengeluaran ?? 0);
                        $persentaseTeks = number_format($persentase, 1, ',', '.') . '%';
                        $persentaseBar = max(0, min($persentase, 100));

                        $kasTersedia = (float) ($proyek->kas_tersedia ?? 0);

                        $levelKesehatan = $proyek->health_level ?? 'neutral';
                        $gaya = $gayaKesehatan[$levelKesehatan] ?? $gayaKesehatan['neutral'];

                        // Dana negatif selalu ditandai merah.
                        $warnaDana = $kasTersedia < 0
                            ? $gayaKesehatan['danger']['dana']
                            : $gaya['dana'];

                            $warnaLabelDana=$kasTersedia < 0
                            ? $gayaKesehatan['danger']['labelDana']
                            : $gaya['labelDana'];
                            @endphp

                            <article class="group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md">
                            <a href="{{ route('proyek.show', ['proyek' => $proyek->id]) }}">

                                {{-- GAMBAR PROYEK --}}
                                <div class="relative h-36 overflow-hidden bg-slate-100">
                                    @if($proyek->gambar)
                                    <img src="{{ asset('storage/' . $proyek->gambar) }}"
                                        alt="{{ $proyek->nama_proyek }}"
                                        class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                    @else
                                    <div class="flex h-full items-center justify-center text-slate-300">
                                        <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonGedung }}" />
                                        </svg>
                                    </div>
                                    @endif

                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/10 to-transparent"></div>

                                    <div class="absolute bottom-4 left-4 right-4 flex items-end justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-white">{{ $proyek->nama_proyek }}</h3>
                                            <p class="mt-1 truncate text-xs text-white/75">{{ $proyek->lokasi }}</p>
                                        </div>

                                        <span class="shrink-0 rounded-lg bg-white/95 px-2.5 py-1 text-[10px] font-bold text-slate-700 shadow-sm">
                                            Berjalan
                                        </span>
                                    </div>
                                </div>

                                <div class="p-5">

                                    {{-- STATUS KESEHATAN --}}
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full {{ $gaya['titik'] }}"></span>
                                            <span class="text-xs font-bold uppercase tracking-wide {{ $gaya['teks'] }}">
                                                {{ $proyek->health_status }}
                                            </span>
                                        </div>

                                        <span class="rounded-lg px-2.5 py-1 text-[10px] font-bold ring-1 {{ $persentase > 100 ? $gayaKesehatan['danger']['badge'] : $gaya['badge'] }}">
                                            {{ $persentase > 100 ? 'Over Budget' : $persentaseTeks }}
                                        </span>
                                    </div>

                                    {{-- RINGKASAN KEUANGAN --}}
                                    <div class="mt-5 grid grid-cols-2 gap-4">
                                        <div class="min-w-0">
                                            <p class="text-xs {{ $warnaLabelDana }}">Dana Tersedia</p>
                                            <p class="mt-1 truncate text-sm font-bold {{ $warnaDana }}">
                                                {{ $rupiah($kasTersedia) }}
                                            </p>
                                        </div>

                                        <div class="min-w-0 text-right">
                                            <p class="text-xs text-slate-400">Total Pengeluaran</p>
                                            <p class="mt-1 truncate text-sm font-bold text-slate-800">
                                                {{ $rupiah((float) ($proyek->total_pengeluaran ?? 0)) }}
                                            </p>
                                        </div>
                                    </div>

                                    {{-- PROGRES RAB --}}
                                    <div class="mt-6">
                                        <div class="mb-2 flex items-center justify-between">
                                            <span class="text-xs font-semibold text-slate-500">Penggunaan RAB</span>
                                            <span class="text-xs font-bold {{ $gaya['teks'] }}">
                                                {{ $persentaseTeks }}
                                            </span>
                                        </div>

                                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full transition-all duration-700 {{ $persentase > 100 ? $gayaKesehatan['danger']['bar'] : $gaya['bar'] }}"
                                                style="width: {{ $persentaseBar }}%;"></div>
                                        </div>
                                    </div>

                                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                                        <span class="text-xs font-medium text-slate-400">RAB Proyek</span>
                                        <span class="text-sm font-bold text-slate-800">
                                            {{ $rupiah((float) ($proyek->anggaran ?? 0)) }}
                                        </span>
                                    </div>
                                </div>
                            </a>
                            </article>
                            @empty
                            <div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonGedung }}" />
                                    </svg>
                                </div>

                                <h3 class="mt-4 text-sm font-bold text-slate-800">Belum ada proyek aktif</h3>
                                <p class="mt-1 text-xs text-slate-500">
                                    Proyek dengan status berjalan akan ditampilkan di sini.
                                </p>
                            </div>
                            @endforelse
                    </div>
                </section>


                {{-- PEGAWAI & AKTIVITAS --}}
                <section class="grid grid-cols-1 gap-5 xl:grid-cols-5">

                    {{-- PEGAWAI TERBARU --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-3">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6">
                            <div>
                                <h2 class="text-base font-bold text-slate-950">Pegawai Terbaru</h2>
                                <p class="mt-1 text-xs text-slate-500">Data pegawai yang terakhir ditambahkan.</p>
                            </div>

                            <a href="{{ route('pegawai.index') }}"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 transition hover:text-slate-950">
                                Lihat semua
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonPanah }}" />
                                </svg>
                            </a>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[480px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                        <th class="px-6 py-3 text-left">Pegawai</th>
                                        <th class="px-6 py-3 text-left">Jabatan</th>
                                        <th class="px-6 py-3 text-right">Status</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @forelse($pegawais as $pegawai)
                                    @php $aktif = $pegawai->status === 'aktif'; @endphp

                                    <tr class="transition hover:bg-slate-50">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-700">
                                                    {{ mb_strtoupper(mb_substr($pegawai->nama, 0, 1)) }}
                                                </div>

                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $pegawai->nama }}</p>

                                                    @if($pegawai->no_telp)
                                                    <p class="mt-0.5 text-xs text-slate-400">{{ $pegawai->no_telp }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        <td class="px-6 py-4 text-sm text-slate-600">
                                            {{ $pegawai->jabatan->nama_jabatan ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4 text-right">
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $aktif ? 'bg-green-500 text-white' : 'bg-slate-100 text-slate-500' }}">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $aktif ? 'bg-white' : 'bg-slate-400' }}"></span>
                                                {{ ucfirst($pegawai->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="px-6 py-12 text-center">
                                            <p class="text-sm font-medium text-slate-500">Belum ada data pegawai.</p>
                                            <p class="mt-1 text-xs text-slate-400">Data pegawai akan ditampilkan di sini.</p>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>


                    {{-- AKTIVITAS TERBARU --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
                        <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                            <h2 class="text-base font-bold text-slate-950">Aktivitas Terbaru</h2>
                            <p class="mt-1 text-xs text-slate-500">Riwayat aktivitas sistem.</p>
                        </div>

                        @if($recentActivities->isNotEmpty())
                        <div class="px-6 py-2">
                            @foreach($recentActivities as $activity)
                            <div class="relative flex gap-4 py-4">
                                <div class="relative flex flex-col items-center">
                                    <span class="z-10 mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-slate-900 ring-4 ring-slate-100"></span>

                                    @if(!$loop->last)
                                    <span class="absolute top-5 h-full w-px bg-slate-200"></span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1 pb-1">
                                    <p class="text-sm leading-5 text-slate-700">{{ $activity->description }}</p>
                                    <p class="mt-1.5 text-xs text-slate-400">{{ $activity->created_at }}</p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="flex min-h-[240px] flex-col items-center justify-center px-6 text-center">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonJam }}" />
                                </svg>
                            </div>

                            <p class="mt-3 text-sm font-semibold text-slate-600">Belum ada aktivitas</p>
                            <p class="mt-1 max-w-xs text-xs leading-5 text-slate-400">
                                Riwayat aktivitas sistem akan ditampilkan di sini.
                            </p>
                        </div>
                        @endif
                    </div>
                </section>
            </div>


            {{-- MODAL SELURUH PERINGATAN --}}
            @if($adaNotifikasi && $adaPeringatanLain)
            <div id="modalPeringatan"
                class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                aria-hidden="true">

                <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">

                    {{-- HEADER MODAL --}}
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.2a2 2 0 0 1 3.4 0l7 12.1A2 2 0 0 1 19 19.3H5a2 2 0 0 1-1.7-3l7-12.1ZM12 9v4M12 16.5h.01" />
                                    </svg>
                                </span>
                                <h2 class="text-lg font-bold text-slate-950">Seluruh Peringatan</h2>
                            </div>

                            <p class="mt-2 text-xs text-slate-500">
                                Terdapat {{ $totalPeringatan }} informasi yang membutuhkan perhatian.
                            </p>
                        </div>

                        <button type="button"
                            onclick="tutupModalPeringatan()"
                            class="flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-950"
                            aria-label="Tutup modal">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- ISI MODAL --}}
                    <div class="overflow-y-auto">
                        <div class="divide-y divide-slate-100">
                            @foreach($peringatan as $item)
                            @php
                            $prioritas = (int) ($item['prioritas'] ?? 4);

                            $warnaPeringatan = 'bg-slate-100 text-slate-700 group-hover:bg-slate-900 group-hover:text-white';

                            if (($item['jenis'] ?? '') === 'proyek') {
                            if ($prioritas <= 1) {
                                $warnaPeringatan='bg-red-50 text-red-600 group-hover:bg-red-600 group-hover:text-white' ;
                                } elseif ($prioritas===2) {
                                $warnaPeringatan='bg-amber-50 text-amber-600 group-hover:bg-amber-500 group-hover:text-white' ;
                                }
                                }
                                @endphp

                                <a href="{{ $item['url'] }}"
                                class="group flex items-center gap-4 px-6 py-4 transition hover:bg-slate-50">

                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $warnaPeringatan }} transition">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['ikon'] }}" />
                                    </svg>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-800">
                                            @if(($item['jenis'] ?? '') === 'proyek')
                                            {{ $item['judul'] }}
                                            @else
                                            {{ number_format($item['jumlah'], 0, ',', '.') }}
                                            {{ $item['judul'] }}
                                            @endif
                                        </p>

                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                            {{ ($item['jenis'] ?? '') === 'proyek' ? 'Proyek' : 'Administratif' }}
                                        </span>
                                    </div>

                                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ $item['deskripsi'] }}</p>
                                </div>

                                <span class="shrink-0 text-xs font-semibold text-slate-500 transition group-hover:text-slate-950">
                                    {{ $item['aksi'] }}
                                </span>

                                <svg class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:translate-x-1 group-hover:text-slate-900" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6" />
                                </svg>
                                </a>
                                @endforeach
                        </div>
                    </div>

                    {{-- FOOTER MODAL --}}
                    <div class="flex justify-between border-t border-slate-100 bg-slate-50/70 px-6 py-4">
                        <span class="self-center text-xs text-slate-500">
                            {{ $totalPeringatan }} total peringatan
                        </span>

                        <button type="button"
                            onclick="tutupModalPeringatan()"
                            class="rounded-xl bg-slate-950 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
            @endif


            {{-- JAVASCRIPT MODAL PERINGATAN --}}
            <script>
                // Pindahkan modal ke body agar posisi fixed mengacu ke layar.
                const modalPeringatan = document.getElementById('modalPeringatan');

                if (modalPeringatan) {
                    document.body.appendChild(modalPeringatan);
                }

                function bukaModalPeringatan() {
                    const modal = document.getElementById('modalPeringatan');

                    if (!modal) return;

                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('overflow-hidden');
                }

                function tutupModalPeringatan() {
                    const modal = document.getElementById('modalPeringatan');

                    if (!modal) return;

                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    modal.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('overflow-hidden');
                }

                // Tutup ketika area luar modal diklik.
                document.getElementById('modalPeringatan')?.addEventListener('click', function(event) {
                    if (event.target === this) {
                        tutupModalPeringatan();
                    }
                });

                // Tutup menggunakan tombol Escape.
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        tutupModalPeringatan();
                    }
                });
            </script>

            @endsection