<aside
    id="admin-sidebar"
    class="fixed inset-y-0 left-0 z-[60] flex h-dvh w-64 shrink-0
           -translate-x-full flex-col border-r border-white/[0.06]
           bg-[#0F172A] text-slate-300 shadow-2xl
           transition-transform duration-300 ease-in-out
           md:static md:z-auto md:h-auto md:translate-x-0 md:shadow-none">

    {{-- LOGO AREA --}}
    <div class="px-5 pb-6 pt-3">

        {{-- HEADER MOBILE --}}
        <div class="mb-4 flex items-center justify-between md:hidden">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Menu Navigasi
            </span>

            <button
                type="button"
                id="sidebar-close-button"
                aria-label="Tutup menu navigasi"
                class="flex h-9 w-9 items-center justify-center rounded-xl
                       text-slate-400 transition-colors
                       hover:bg-white/10 hover:text-white">

                <svg
                    class="h-5 w-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- LOGO --}}
        <div class="flex items-center justify-center rounded-2xl border border-white/[0.08] bg-white px-4 py-4 shadow-lg shadow-black/10">
            <img
                src="{{ asset('images/logo-mkp.png') }}"
                alt="Logo MKP"
                class="h-20 w-full max-w-[190px] object-contain">
        </div>

        {{-- IDENTITAS SISTEM --}}
        <div class="mt-5 px-1">
            <h2 class="mt-1.5 text-sm font-semibold tracking-wide text-white">
                Sistem Administrasi
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Kegiatan Proyek MKP
            </p>
        </div>
    </div>

    {{-- MENU NAVIGASI --}}
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-5">

        {{-- =====================================================
            MENU UTAMA
        ====================================================== --}}
        <p class="mb-3 px-3 pt-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">
            Menu Utama
        </p>

        {{-- DASHBOARD --}}
        <a
            href="{{ url('/dashboard') }}"
            @if(request()->is('dashboard'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->is('dashboard')
                ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
                : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            @if(request()->is('dashboard'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
                {{ request()->is('dashboard')
                    ? 'text-amber-400'
                    : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">
                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" stroke-width="1.7" />
                <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" stroke-width="1.7" />
                <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" stroke-width="1.7" />
                <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" stroke-width="1.7" />
            </svg>

            <span>Dashboard</span>

            @if(request()->is('dashboard'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a>

        {{-- MANAJEMEN PEGAWAI --}}
        <a
            href="{{ url('/manajemen-pegawai') }}"
            @if(request()->is('manajemen-pegawai*'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->is('manajemen-pegawai*')
                ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
                : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            @if(request()->is('manajemen-pegawai*'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
                {{ request()->is('manajemen-pegawai*')
                    ? 'text-amber-400'
                    : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m12-13a4 4 0 11-8 0 4 4 0 018 0zm2 3a4 4 0 010 7m4 3v-2a4 4 0 00-3-3.87" />
            </svg>

            <span>Manajemen Pegawai</span>

            @if(request()->is('manajemen-pegawai*'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a>

        {{-- MANAJEMEN KALENDER KERJA --}}
        <a
            href="{{ route('admin.kalender-kerja.index') }}"
            @if(request()->is('manajemen-kalender-kerja*'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->is('manajemen-kalender-kerja*')
        ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
        : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            {{-- Indikator Aktif --}}
            @if(request()->is('manajemen-kalender-kerja*'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            {{-- Icon Kalender --}}
            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
        {{ request()->is('manajemen-kalender-kerja*')
            ? 'text-amber-400'
            : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">

                <rect
                    x="3.5"
                    y="5"
                    width="17"
                    height="16"
                    rx="2"
                    stroke-width="1.7" />

                <path
                    d="M7.5 3v4M16.5 3v4M3.5 10h17M8 14h2m4 0h2m-8 3h2m4 0h2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7" />
            </svg>

            <span>Kalender Kerja</span>

            {{-- Indikator Status Aktif --}}
            @if(request()->is('manajemen-kalender-kerja*'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a>

        {{-- MANAJEMEN ABSENSI --}}
        @php
        $menuAbsensiAktif = request()->is('manajemen-absensi*')
        || request()->routeIs('admin.izin.*');
        @endphp

        <details
            class="group"
            {{ $menuAbsensiAktif ? 'open' : '' }}>

            {{-- TOMBOL DROPDOWN --}}
            <summary
                class="group relative flex cursor-pointer list-none items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
        {{ $menuAbsensiAktif
            ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
            : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

                {{-- Indikator Aktif --}}
                @if ($menuAbsensiAktif)
                <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
                @endif

                {{-- Icon Absensi --}}
                <svg
                    class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
            {{ $menuAbsensiAktif
                ? 'text-amber-400'
                : 'text-slate-500 group-hover:text-slate-300' }}"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true">

                    <rect x="4" y="5" width="16" height="16" rx="2" stroke-width="1.7" />

                    <path
                        d="M8 3v4m8-4v4M4 10h16m-11 5 2 2 4-4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.7" />
                </svg>

                <span class="flex-1">Manajemen Absensi</span>

                {{-- Icon Panah Dropdown --}}
                <svg
                    class="h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200 group-open:rotate-180
            {{ $menuAbsensiAktif ? 'text-slate-300' : '' }}"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true">

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.8"
                        d="m6 9 6 6 6-6" />
                </svg>

            </summary>

            {{-- SUBMENU --}}
            <div class="ml-6 mt-1.5 space-y-1 border-l border-white/[0.08] py-1 pl-4">
                {{-- DATA ABSENSI --}}
                <a
                    href="{{ url('/manajemen-absensi') }}"
                    @if(request()->is('manajemen-absensi*'))
                    aria-current="page"
                    @endif
                    class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-xs font-medium transition
                    {{ request()->is('manajemen-absensi*')
            ? 'bg-white/[0.08] text-white'
            : 'text-slate-500 hover:bg-white/[0.05] hover:text-slate-200' }}">

                    <i class="fa-solid fa-calendar-check w-4 text-center text-[13px]
            {{ request()->is('manajemen-absensi*')
                ? 'text-amber-400'
                : 'text-slate-500' }}">
                    </i>
                    <span>Data Absensi</span>
                </a>
                {{-- PENGAJUAN IZIN/SAKIT --}}
                <a
                    href="{{ route('admin.izin.index') }}"
                    @if(request()->routeIs('admin.izin.*'))
                    aria-current="page"
                    @endif
                    class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-xs font-medium transition
                    {{ request()->routeIs('admin.izin.*')
            ? 'bg-white/[0.08] text-white'
            : 'text-slate-500 hover:bg-white/[0.05] hover:text-slate-200' }}">

                    <i class="fa-solid fa-file-lines w-4 text-center text-[13px]
            {{ request()->routeIs('admin.izin.*')
                ? 'text-amber-400'
                : 'text-slate-500' }}">
                    </i>
                    <span>Pengajuan Izin/Sakit</span>
                    @if(request()->routeIs('admin.izin.*'))
                    <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                    @endif
                </a>
            </div>
        </details>

        <!-- {{-- LAPORAN HARIAN --}}
        <a
            href="{{ route('laporan-harian.index') }}"
            @if(request()->is('laporan-harian*'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->is('laporan-harian*')
        ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
        : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            @if(request()->is('laporan-harian*'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
        {{ request()->is('laporan-harian*')
            ? 'text-amber-400'
            : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M8 4h8l4 4v12H4V4h4z" />

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M8 12h8M8 16h8M8 8h3" />

            </svg>

            <span>Laporan Harian</span>

            @if(request()->is('laporan-harian*'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a> -->


        {{-- MANAJEMEN PROYEK --}}
        <a
            href="{{ route('proyek.index') }}"
            @if(request()->is('manajemen-proyek*', 'proyek', 'proyek/*'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->is('manajemen-proyek*', 'proyek', 'proyek/*')
                ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
                : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            @if(request()->is('manajemen-proyek*', 'proyek', 'proyek/*'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
                {{ request()->is('manajemen-proyek*', 'proyek', 'proyek/*')
                    ? 'text-amber-400'
                    : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h2m2 0h2M9 11h2m2 0h2M9 15h2m2 0h2M10 21v-3a2 2 0 014 0v3" />
            </svg>

            <span>Manajemen Proyek</span>

            @if(request()->is('manajemen-proyek*', 'proyek', 'proyek/*'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a>

        {{-- MANAJEMEN LAPORAN PROGRESS --}}
        <a
            href="{{ route('laporan-progress.index') }}"
            @if(request()->is('laporan-progress*'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->is('laporan-progress*')
        ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
        : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            {{-- Indikator Aktif --}}
            @if(request()->is('laporan-progress*'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            {{-- Icon --}}
            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
        {{ request()->is('laporan-progress*')
            ? 'text-amber-400'
            : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M9 4h6l4 3v13H5V4h4z" />

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M9 11h6M9 15h6M9 8h2" />

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M15 4v3h4" />

            </svg>

            <span>Laporan Progress</span>

            {{-- Indikator Status Aktif --}}
            @if(request()->is('laporan-progress*'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a>


        {{-- =====================================================
            KEUANGAN (KHUSUS SUPER ADMIN)
        ====================================================== --}}
        @if(auth()->check() && auth()->user()->role === 'super_admin')

        <div class="mb-3 mt-7 border-t border-white/[0.07] pt-5">
            <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">
                Keuangan
            </p>
        </div>

        {{-- KEUANGAN PROYEK --}}
        <a
            href="{{ route('keuangan.index') }}"
            @if(request()->routeIs('keuangan.*', 'proyek.keuangan'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->routeIs('keuangan.*', 'proyek.keuangan')
                    ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
                    : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            @if(request()->routeIs('keuangan.*', 'proyek.keuangan'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
                    {{ request()->routeIs('keuangan.*', 'proyek.keuangan')
                        ? 'text-amber-400'
                        : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    d="M3 3v18h18M7 14l4-4 4 4 6-7" />
            </svg>

            <span>Keuangan Proyek</span>

            @if(request()->routeIs('keuangan.*', 'proyek.keuangan'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a>

        {{-- PAYROLL --}}
        <a
            href="{{ route('payroll.index') }}"
            @if(request()->routeIs('payroll.*', 'proyek.payroll'))
            aria-current="page"
            @endif
            class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3.5 py-3 text-[13px] font-medium transition-all duration-200
            {{ request()->routeIs('payroll.*', 'proyek.payroll')
                    ? 'bg-white/[0.09] text-white shadow-sm ring-1 ring-inset ring-white/[0.06]'
                    : 'text-slate-400 hover:bg-white/[0.045] hover:text-slate-100' }}">

            @if(request()->routeIs('payroll.*', 'proyek.payroll'))
            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3px] rounded-r-full bg-amber-400"></span>
            @endif

            <svg
                class="h-[19px] w-[19px] shrink-0 transition-colors duration-200
                    {{ request()->routeIs('payroll.*', 'proyek.payroll')
                        ? 'text-amber-400'
                        : 'text-slate-500 group-hover:text-slate-300' }}"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true">

                <rect
                    x="3"
                    y="6"
                    width="18"
                    height="14"
                    rx="2"
                    stroke-width="1.7" />

                <path
                    d="M3 10h18M7 15h3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7" />

                <path
                    d="M7 6V4.5A1.5 1.5 0 018.5 3h7A1.5 1.5 0 0117 4.5V6"
                    stroke-linecap="round"
                    stroke-width="1.7" />
            </svg>

            <span>Payroll</span>

            @if(request()->routeIs('payroll.*', 'proyek.payroll'))
            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-amber-400"></span>
            @endif
        </a>

        @endif

    </nav>

    {{-- FOOTER --}}
    <div class="mt-auto border-t border-white/[0.07] px-5 py-5">
        <div class="flex items-center gap-3">

            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-amber-400/15 bg-amber-400/[0.08]">
                <svg
                    class="h-4 w-4 text-amber-400"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.7"
                        d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4z" />
                    <path
                        d="M9 12l2 2 4-4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.7" />
                </svg>
            </div>

            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wide text-slate-200">
                    SAKP
                </p>

                <p class="mt-1 text-[10px] leading-4 text-slate-500">
                    Sistem Administrasi Kegiatan Proyek
                </p>
            </div>
        </div>

        <div class="mt-4 flex items-center justify-between border-t border-white/[0.06] pt-3">
            <span class="text-[10px] text-slate-500">
                &copy; {{ now()->year }} MKP
            </span>

            <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-500">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                Sistem Aktif
            </span>
        </div>
    </div>

</aside>