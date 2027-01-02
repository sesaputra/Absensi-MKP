
@php
$pegawaiSidebar = auth()->user()?->pegawai;

$menuSidebar = [
    [
        'label' => 'Dashboard',
        'route' => 'pengawas.dashboard',
        'aktif' => 'pengawas.dashboard',
        'ikon' => '
        <path d="m3 10 9-7 9 7v10a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z" />',
    ],
    [
        'label' => 'Absensi Karyawan',
        'route' => 'pengawas.absensi-karyawan',
        'aktif' => 'pengawas.absensi-karyawan.*',
        'ikon' => '
        <rect x="3" y="4" width="18" height="17" rx="2" />
        <path d="M16 2v4M8 2v4M3 10h18m-13 5 2 2 4-4" />',
    ],
    [
        'label' => 'Riwayat Absensi',
        'route' => 'pengawas.riwayat.absensi',
        'aktif' => 'pengawas.riwayat.absensi',
        'ikon' => '
        <path d="M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01" />',
    ],
    [
        'label' => 'Pengajuan Izin / Sakit',
        'route' => 'izin.riwayat',
        'aktif' => 'izin.*',
        'ikon' => '
        <path d="M9 12h6m-3-3v6" />
        <path d="M7 3h10a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z" />',
    ],
    [
        'label' => 'Laporan Progress',
        'route' => 'pengawas.laporan-progress.index',
        'aktif' => 'pengawas.laporan-progress.*',
        'ikon' => '
        <path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v10a2 2 0 01-2 2z" />
        <path d="M13 3v6h6" />',
    ],
    [
        'label' => 'Absensi Sore Tertunda',
        'route' => 'pengawas.absensi-tertunda',
        'aktif' => 'pengawas.absensi-tertunda',
        'ikon' => '
        <path d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />',
    ],
];
@endphp


<aside class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r border-slate-200 bg-white lg:flex">

    {{-- BRAND --}}
    <div class="flex h-20 items-center gap-3 border-b border-slate-100 px-7">
        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#0c2340] text-white shadow-sm">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01M15 12v.01M15 15v.01M15 18v.01" />
            </svg>
        </div>
        <div>
            <h1 class="text-sm font-extrabold tracking-wide text-[#0c2340]">MAHESA KARYA</h1>
            <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">Panel Pengawas</p>
        </div>
    </div>

    {{-- NAVIGATION --}}
    <div class="flex-1 overflow-y-auto px-4 py-6">
        <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Menu Utama</p>

        <nav class="space-y-1.5">
            @foreach($menuSidebar as $menu)
                @php($aktif = request()->routeIs($menu['aktif']))

                <a href="{{ route($menu['route']) }}"
                   @if($aktif) aria-current="page" @endif
                   class="group flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition
                       {{ $aktif ? 'bg-[#0c2340] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-[#0c2340]' }}">

                    <svg class="h-5 w-5 shrink-0 {{ $aktif ? 'text-white' : 'text-slate-400 group-hover:text-[#0c2340]' }}"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         viewBox="0 0 24 24">
                        {!! $menu['ikon'] !!}
                    </svg>

                    {{ $menu['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- INFORMASI --}}
        <div class="mt-9">
            <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Informasi</p>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex items-center gap-2">
                    <div class="h-2 w-2 rounded-full bg-emerald-500"></div>
                    <span class="text-xs font-semibold text-slate-700">Akun Pengawas Aktif</span>
                </div>
                <p class="mt-2 text-[11px] leading-5 text-slate-500">
                    Pastikan laporan absensi dan progress proyek selalu diperbarui sesuai kondisi lapangan.
                </p>
            </div>
        </div>
    </div>

    {{-- SIDEBAR PROFILE --}}
    <div class="border-t border-slate-100 p-4">
        <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#0c2340] text-sm font-bold text-white">
                {{ strtoupper(substr($pegawaiSidebar?->nama ?? 'P', 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-bold text-slate-800">
                    {{ $pegawaiSidebar?->nama ?? auth()->user()?->name ?? 'Pengawas' }}
                </p>
                <p class="mt-0.5 truncate text-[10px] text-slate-500">
                    {{ $pegawaiSidebar?->jabatan?->nama_jabatan ?? 'Pengawas' }}
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        title="Keluar"
                        class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
