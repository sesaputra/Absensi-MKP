<nav class="fixed inset-x-0 bottom-0 z-50 border-t border-slate-200 bg-white/95 px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-2 backdrop-blur lg:hidden">

    <div class="mx-auto grid max-w-lg grid-cols-4 gap-1">

        {{-- DASHBOARD --}}
        <a href="{{ route('pengawas.dashboard') }}"
            class="flex flex-col items-center gap-1 rounded-xl px-2 py-2 transition
            {{ request()->routeIs('pengawas.dashboard')
                ? 'bg-[#0c2340]/5 text-[#0c2340]'
                : 'text-slate-500 hover:bg-slate-50 hover:text-[#0c2340]' }}">

            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="m3 10 9-7 9 7v10a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z" />
            </svg>

            <span class="text-[9px] font-bold">Dashboard</span>
        </a>

        {{-- RIWAYAT --}}
        <a href="{{ route('pengawas.riwayat.absensi') }}"
            class="flex flex-col items-center gap-1 rounded-xl px-2 py-2 transition
            {{ request()->routeIs('pengawas.riwayat.absensi')
                ? 'bg-[#0c2340]/5 text-[#0c2340]'
                : 'text-slate-500 hover:bg-slate-50 hover:text-[#0c2340]' }}">

            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01" />
            </svg>

            <span class="text-[9px] font-semibold">Riwayat</span>
        </a>

        {{-- LAPORAN PROGRESS --}}
        <a href="{{ route('pengawas.laporan-progress.index') }}"
            class="flex flex-col items-center gap-1 rounded-xl px-2 py-2 transition
            {{ request()->routeIs('pengawas.laporan-progress.*')
                ? 'bg-[#0c2340]/5 text-[#0c2340]'
                : 'text-slate-500 hover:bg-slate-50 hover:text-[#0c2340]' }}">

            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h6l6 6v10a2 2 0 01-2 2z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M13 3v6h6" />
            </svg>

            <span class="text-[9px] font-semibold">Progress</span>
        </a>

        {{-- ABSENSI TERTUNDA --}}
        <a href="{{ route('pengawas.absensi-tertunda') }}"
            class="flex flex-col items-center gap-1 rounded-xl px-2 py-2 transition
            {{ request()->routeIs('pengawas.absensi-tertunda')
                ? 'bg-amber-50 text-amber-700'
                : 'text-slate-500 hover:bg-slate-50 hover:text-amber-700' }}">

            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>

            <span class="text-[9px] font-semibold">Tertunda</span>
        </a>

    </div>
</nav>