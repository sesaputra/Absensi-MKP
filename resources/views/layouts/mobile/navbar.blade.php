
@php
    $pegawaiNavbar = auth()->check()
        ? auth()->user()->pegawai
        : null;

    $namaNavbar = $pegawaiNavbar?->nama
        ?? auth()->user()?->name
        ?? 'Pengawas';

    $jabatanNavbar = $pegawaiNavbar?->jabatan?->nama_jabatan
        ?? 'Pengawas';

    $inisialNama = strtoupper(substr($namaNavbar, 0, 1));
@endphp

{{-- MOBILE HEADER --}}
<header class="relative overflow-hidden bg-[#0c2340] px-5 pb-7 pt-6 text-white lg:hidden">

    <div class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-white/5 blur-2xl"></div>

    <div class="relative flex items-center justify-between gap-3">

        <div class="flex min-w-0 items-center gap-3">

            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border-2 border-white/20 bg-white/10 text-lg font-extrabold">
                {{ $inisialNama }}
            </div>

            <div class="min-w-0">
                <p class="text-[10px] font-medium uppercase tracking-wider text-slate-300">
                    Selamat bekerja,
                </p>

                <h1 class="mt-0.5 truncate text-base font-bold">
                    {{ $namaNavbar }}
                </h1>

                <p class="mt-0.5 text-[10px] text-slate-300">
                    {{ $jabatanNavbar }}
                </p>
            </div>

        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit"
                title="Keluar"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/10 text-slate-200 transition hover:bg-rose-500">

                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M17 16l4-4m0 0-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>

            </button>
        </form>

    </div>

    <div class="relative mt-6">
        <p class="text-xs font-medium text-slate-300">
            Panel Pengawas
        </p>

        <h2 class="mt-1 text-xl font-extrabold">
            @yield('header-title', 'Dashboard Pengawas')
        </h2>

        <p class="mt-1 text-xs text-slate-300">
            {{ now()->translatedFormat('l, d F Y') }}
        </p>
    </div>

</header>


{{-- DESKTOP TOPBAR --}}
<header class="sticky top-0 z-30 hidden h-20 items-center justify-between border-b border-slate-200 bg-white/95 px-8 backdrop-blur lg:flex xl:px-10">

    <div>
        <h1 class="text-lg font-bold text-slate-800">
            @yield('header-title', 'Dashboard Pengawas')
        </h1>

        <p class="mt-0.5 text-xs text-slate-500">
            @yield('header-description', 'Ringkasan aktivitas dan tugas lapangan Anda.')
        </p>
    </div>

    <div class="flex items-center gap-5">

        <div class="text-right">
            <p class="text-xs font-semibold text-slate-700">
                {{ now()->translatedFormat('l, d F Y') }}
            </p>

            <p class="mt-1 text-[10px] text-slate-400">
                CV Mahesa Karya Perdana
            </p>
        </div>

        <div class="h-9 w-px bg-slate-200"></div>

        <div class="flex items-center gap-3">

            <div class="text-right">
                <p class="text-xs font-bold text-slate-800">
                    {{ $namaNavbar }}
                </p>

                <p class="mt-0.5 text-[10px] text-slate-500">
                    {{ $jabatanNavbar }}
                </p>
            </div>

            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#0c2340] text-sm font-bold text-white">
                {{ $inisialNama }}
            </div>

        </div>

    </div>

</header>
