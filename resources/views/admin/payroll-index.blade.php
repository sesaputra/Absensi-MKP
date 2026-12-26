@extends('layouts.admin')

@section('title', 'Payroll')

@section('content')

<div class="space-y-6">

    {{-- HEADER --}}
    <div>
        <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
            <span>Keuangan</span>
            <span>/</span>
            <span class="text-slate-800">Payroll</span>
        </div>

        <div class="mt-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Payroll
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Kelola pembayaran upah pegawai berdasarkan proyek.
            </p>
        </div>
    </div>

    {{-- RINGKASAN --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Total Proyek Payroll
                </p>

                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h2m2 0h2M9 11h2m2 0h2" />
                    </svg>
                </div>
            </div>

            <p class="mt-3 text-2xl font-bold text-slate-900">
                {{ $proyeks->count() }}
            </p>

            <p class="mt-1 text-xs text-slate-500">
                Proyek dengan absensi yang belum dibayar
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">
                    Status Pengelolaan
                </p>

                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M9 12l2 2 4-4m5-1a8 8 0 11-16 0 8 8 0 0116 0z" />
                    </svg>
                </div>
            </div>

            <p class="mt-3 text-lg font-bold text-slate-900">
                Siap Dikelola
            </p>

            <p class="mt-1 text-xs text-slate-500">
                Pembayaran berdasarkan persetujuan absensi
            </p>
        </div>

    </div>

    {{-- DAFTAR PROYEK --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">
                Daftar Proyek
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Pilih proyek untuk melihat dan memproses Payroll.
            </p>
        </div>

        @if($proyeks->isNotEmpty())

        <div class="divide-y divide-slate-100">

            @foreach($proyeks as $proyek)

            <div class="flex flex-col gap-4 px-5 py-5 transition-colors hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex min-w-0 items-start gap-4">

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                d="M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h2m2 0h2M9 11h2m2 0h2" />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-slate-900">
                            {{ $proyek->nama_proyek }}
                        </h3>

                        <div class="mt-2 flex flex-wrap items-center gap-2">

                            @if($proyek->status === 'Berjalan')
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-700">
                                Berjalan
                            </span>
                            @elseif($proyek->status === 'Akan Dimulai')
                            <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-medium text-blue-700">
                                Akan Dimulai
                            </span>
                            @endif

                            <span class="text-xs text-slate-400">
                                ID Proyek: {{ $proyek->id }}
                            </span>

                            @if($proyek->tanggal_mulai)
                            <span class="text-xs text-slate-400">
                                Mulai {{ \Carbon\Carbon::parse($proyek->tanggal_mulai)->translatedFormat('d F Y') }}
                            </span>
                            @endif

                        </div>
                    </div>
                </div>

                <div class="shrink-0">
                    <a
                        href="{{ route('proyek.payroll', [
                                 'proyek' => $proyek->id,
                                'from' => 'sidebar'
                        ]) }}"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-slate-700 sm:w-auto">

                        Kelola Payroll

                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M5 12h14m-6-6 6 6-6 6"
                                stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>

                    </a>
                </div>

            </div>

            @endforeach

        </div>

        @else

        {{-- EMPTY STATE --}}
        <div class="px-5 py-16 text-center">

            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="6" width="18" height="14" rx="2" stroke-width="1.7" />
                    <path d="M3 10h18M7 15h3"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.7" />
                </svg>
            </div>

            <h3 class="mt-4 text-sm font-semibold text-slate-900">
                Belum Ada Payroll
            </h3>

            <p class="mx-auto mt-1 max-w-sm text-xs leading-5 text-slate-500">
                Belum terdapat proyek dengan absensi yang telah disetujui dan menunggu pembayaran.
                Proyek akan muncul di sini setelah memenuhi kriteria Payroll.
            </p>

        </div>

        @endif

    </div>

</div>

@endsection