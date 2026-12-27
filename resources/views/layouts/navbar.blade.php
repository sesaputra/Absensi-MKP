<header
    id="admin-navbar"
    class="sticky top-0 z-50 flex h-16 shrink-0 items-center justify-between
           border-b border-slate-200/80 bg-white/90 px-3
           backdrop-blur-xl transition-all duration-300
           sm:px-6 lg:px-8">

    {{-- LEFT : HAMBURGER + BREADCRUMB --}}
    <div class="flex min-w-0 items-center gap-2 sm:gap-3">

        <button
            type="button"
            id="sidebar-open-button"
            aria-label="Buka menu navigasi"
            aria-controls="admin-sidebar"
            aria-expanded="false"
            class="flex h-10 w-10 shrink-0 items-center justify-center
                   rounded-xl border border-slate-200 bg-white
                   text-slate-600 shadow-sm transition-all
                   hover:border-slate-300 hover:bg-slate-50
                   hover:text-slate-900
                   focus:outline-none focus:ring-2 focus:ring-slate-400/30
                   md:hidden">

            <svg class="h-5 w-5" fill="none" stroke="currentColor"
                viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        {{-- BREADCRUMB --}}
        <nav aria-label="Breadcrumb"
            class="flex min-w-0 items-center gap-2 text-sm">

            @php
            $currentTitle = trim($__env->yieldContent('title'));

            $currentTitle = html_entity_decode(
            $currentTitle,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
            );
            @endphp

            @if($currentTitle && strtolower($currentTitle) !== 'dashboard')
            <a href="{{ url('/dashboard') }}"
                class="hidden items-center gap-2 rounded-lg px-2 py-1.5
                           text-slate-500 transition-colors
                           hover:bg-slate-100 hover:text-blue-600 sm:inline-flex">

                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8"
                        d="m3 10 9-7 9 7M5 9v11h14V9M9 20v-6h6v6" />
                </svg>

                <span class="font-medium">Dashboard</span>
            </a>

            <svg class="hidden h-4 w-4 shrink-0 text-slate-300 sm:block"
                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="1.8" d="m9 18 6-6-6-6" />
            </svg>
            @endif

            <span class="max-w-[130px] truncate font-semibold
                         tracking-tight text-slate-800 sm:max-w-none">
                {{ $currentTitle ?: 'Dashboard' }}
            </span>
        </nav>
    </div>

    {{-- RIGHT --}}
    <div class="ml-2 flex shrink-0 items-center gap-1.5 sm:gap-3">

        {{-- NOTIFICATION --}}
        @php
        $notifications = collect($peringatanNavbar ?? []);

        $notificationCount = $notifications->count();
        @endphp

        <div class="relative" id="notification-wrapper">

            <button
                type="button"
                id="notification-button"
                aria-label="Notifikasi"
                aria-expanded="false"
                aria-controls="notification-dropdown"
                class="relative flex h-10 w-10 items-center justify-center
                       rounded-xl border border-transparent text-slate-500
                       transition-all duration-200
                       hover:border-slate-200 hover:bg-slate-50
                       hover:text-slate-900
                       focus:outline-none focus:ring-2
                       focus:ring-slate-400/30">

                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.7"
                        d="M15 17h5l-1.405-1.405A2.032
                           2.032 0 0118 14.158V11a6.002
                           6.002 0 00-4-5.659V5a2 2
                           0 10-4 0v.341C7.67 6.165
                           6 8.388 6 11v3.159c0
                           .538-.214 1.055-.595
                           1.436L4 17h5m6 0v1a3
                           3 0 11-6 0v-1m6 0H9" />
                </svg>

                @if($notificationCount > 0)
                <span class="absolute right-1.5 top-1.5 flex
                                 h-4 min-w-4 items-center justify-center
                                 rounded-full bg-rose-500 px-1
                                 text-[9px] font-bold text-white
                                 ring-2 ring-white">
                    {{ $notificationCount > 9 ? '9+' : $notificationCount }}
                </span>
                @endif
            </button>

            {{-- DROPDOWN --}}
            <div
    id="notification-dropdown"
    class="fixed right-3 top-20 z-[9999] hidden
           w-[calc(100vw-24px)] max-w-[360px]
           overflow-hidden rounded-2xl border
           border-slate-200 bg-white shadow-xl
           shadow-slate-900/10">

                {{-- HEADER --}}
                <div class="flex items-center justify-between
                            border-b border-slate-100 px-4 py-4">

                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            Notifikasi
                        </h3>

                        <p class="mt-0.5 text-[11px] text-slate-500">
                            Informasi dan peringatan sistem
                        </p>
                    </div>

                    <span class="rounded-lg bg-slate-100 px-2 py-1
                                 text-[10px] font-semibold text-slate-600">
                        {{ $notificationCount }} Peringatan
                    </span>
                </div>

                {{-- NOTIFICATION LIST --}}
                <div class="max-h-[360px] overflow-y-auto">

                    @forelse($notifications as $notification)

                    @php
                    $isDanger = ($notification['prioritas'] ?? 99) === 1;

                    $iconColor = $notification['warnaIkon']
                    ?? ($isDanger
                    ? 'bg-rose-50 text-rose-600'
                    : 'bg-amber-50 text-amber-600');

                    $hoverColor = $notification['hover']
                    ?? 'hover:bg-slate-50';

                    $actionColor = $notification['warnaAksi']
                    ?? 'text-slate-600';
                    @endphp

                    <a href="{{ $notification['url'] }}"
                        class="group flex gap-3 border-b border-slate-100
                                   px-4 py-3.5 transition-colors
                                   {{ $hoverColor }}">

                        {{-- ICON --}}
                        <div class="flex h-9 w-9 shrink-0 items-center
                                        justify-center rounded-xl
                                        {{ $iconColor }}">

                            <svg class="h-4 w-4" fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="{{ $notification['ikon'] }}" />
                            </svg>
                        </div>

                        {{-- CONTENT --}}
                        <div class="min-w-0 flex-1">

                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold text-slate-800">
                                    {{ ucfirst($notification['judul']) }}
                                </p>

                                <span class="mt-1 h-1.5 w-1.5 shrink-0
                                                 rounded-full
                                                 {{ $isDanger
                                                    ? 'bg-rose-500'
                                                    : 'bg-amber-500' }}">
                                </span>
                            </div>

                            <p class="mt-1 text-[11px] leading-relaxed
                                          text-slate-500">
                                {{ $notification['deskripsi'] }}
                            </p>

                            <div class="mt-2 flex items-center justify-between gap-2">

                                @if(($notification['jumlah'] ?? 0) > 1)
                                <span class="text-[10px] text-slate-400">
                                    {{ $notification['jumlah'] }} data terkait
                                </span>
                                @else
                                <span></span>
                                @endif

                                <span class="text-[10px] font-semibold
                                                 {{ $actionColor }}
                                                 group-hover:underline">
                                    {{ $notification['aksi'] }}
                                    &rarr;
                                </span>
                            </div>
                        </div>
                    </a>

                    @empty

                    <div class="px-5 py-10 text-center">

                        <div class="mx-auto flex h-12 w-12
                                        items-center justify-center
                                        rounded-full bg-slate-100">

                            <svg class="h-5 w-5 text-slate-400"
                                fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.7"
                                    d="M15 17h5l-1.405-1.405A2.032
                                           2.032 0 0118 14.158V11a6.002
                                           6.002 0 00-4-5.659V5a2 2
                                           0 10-4 0v.341C7.67 6.165
                                           6 8.388 6 11v3.159c0
                                           .538-.214 1.055-.595
                                           1.436L4 17h5m6 0v1a3
                                           3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>

                        <p class="mt-3 text-xs font-semibold
                                      text-slate-700">
                            Tidak ada peringatan
                        </p>

                        <p class="mt-1 text-[11px] text-slate-400">
                            Belum ada informasi untuk ditampilkan.
                        </p>
                    </div>

                    @endforelse

                </div>

                {{-- FOOTER --}}
                <div class="border-t border-slate-100 bg-slate-50/70
                            px-4 py-3">
                    <p class="text-center text-[10px] text-slate-400">
                        Notifikasi Sistem MKP
                    </p>
                </div>
            </div>
        </div>

        {{-- SEPARATOR --}}
        <div class="hidden h-7 w-px bg-slate-200 sm:block"></div>

        {{-- USER DATA --}}
        @php
        $name = auth()->user()->name ?? 'Administrator';

        $initials = collect(explode(' ', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => strtoupper(substr($word, 0, 1)))
        ->implode('');

        $initials = $initials ?: 'A';
        @endphp

        {{-- PROFILE --}}
        <div class="flex min-w-0 items-center gap-2.5 rounded-xl
                    px-1 py-1 transition-colors sm:px-2">

            <div class="flex h-9 w-9 shrink-0 items-center
                        justify-center rounded-xl border
                        border-blue-100 bg-blue-50 text-xs
                        font-bold tracking-wide text-blue-700">
                {{ $initials }}
            </div>

            <div class="hidden min-w-0 md:block">
                <p class="max-w-[140px] truncate text-sm
                          font-semibold leading-5 text-slate-800">
                    {{ $name }}
                </p>

                <p class="mt-0.5 max-w-[140px] truncate
                          text-[11px] font-medium text-slate-500">
                    {{ auth()->user()->role === 'super_admin'
                        ? 'Super Administrator'
                        : (auth()->user()->role === 'admin'
                            ? 'Admin Proyek'
                            : 'Pengawas') }}
                </p>
            </div>
        </div>

        {{-- SEPARATOR --}}
        <div class="mx-0.5 hidden h-7 w-px bg-slate-200 sm:block"></div>

        {{-- LOGOUT --}}
        <form action="{{ url('/logout') }}" method="POST"
            class="flex items-center">
            @csrf

            <button type="submit"
                aria-label="Keluar Sistem"
                title="Keluar Sistem"
                class="group flex h-10 items-center justify-center
                       gap-2 rounded-xl border border-transparent
                       px-2 text-slate-500 transition-all duration-200
                       hover:border-rose-100 hover:bg-rose-50
                       hover:text-rose-600
                       focus:outline-none focus:ring-2
                       focus:ring-rose-500/30 sm:px-3">

                <svg class="h-[18px] w-[18px] shrink-0
                            transition-transform duration-200
                            group-hover:translate-x-0.5"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M17 16l4-4m0 0-4-4m4 4H7
                           m6 4v1a3 3 0 01-3 3H6
                           a3 3 0 01-3-3V7a3 3
                           0 013-3h4a3 3 0 013 3v1" />
                </svg>

                <span class="hidden text-xs font-semibold sm:inline">
                    Keluar
                </span>
            </button>
        </form>

    </div>
</header>

{{-- NAVBAR SCRIPTS --}}
<script>
    
document.addEventListener('DOMContentLoaded', function () {

    // Navbar scroll effect
    const navbar = document.getElementById('admin-navbar');

    if (navbar) {
        const updateNavbar = () => {
            if (window.scrollY > 8) {
                navbar.classList.add(
                    'bg-white/95',
                    'shadow-sm',
                    'border-slate-200'
                );

                navbar.classList.remove('bg-white/90');
            } else {
                navbar.classList.remove(
                    'bg-white/95',
                    'shadow-sm',
                    'border-slate-200'
                );

                navbar.classList.add('bg-white/90');
            }
        };

        updateNavbar();

        window.addEventListener('scroll', updateNavbar, {
            passive: true
        });
    }

    // Notification dropdown
    const notificationButton = document.getElementById(
        'notification-button'
    );

    const notificationDropdown = document.getElementById(
        'notification-dropdown'
    );

    if (!notificationButton || !notificationDropdown) {
        return;
    }

    // Pindahkan dropdown ke body agar tidak terpotong
    // oleh container navbar.
    document.body.appendChild(notificationDropdown);

    function positionNotification() {
        const buttonRect = notificationButton.getBoundingClientRect();

        const viewportWidth = window.innerWidth;
        const dropdownWidth = Math.min(360, viewportWidth - 24);

        const left = Math.max(
            12,
            Math.min(
                buttonRect.right - dropdownWidth,
                viewportWidth - dropdownWidth - 12
            )
        );

        notificationDropdown.style.width = dropdownWidth + 'px';
        notificationDropdown.style.left = left + 'px';
        notificationDropdown.style.right = 'auto';
        notificationDropdown.style.top = (buttonRect.bottom + 12) + 'px';

        notificationDropdown.style.maxHeight =
            Math.max(150, window.innerHeight - buttonRect.bottom - 28) + 'px';
    }

    function closeNotification() {
        notificationDropdown.classList.add('hidden');

        notificationButton.setAttribute('aria-expanded', 'false');
    }

    notificationButton.addEventListener('click', function (event) {
        event.stopPropagation();

        const isOpen = !notificationDropdown.classList.contains('hidden');

        if (isOpen) {
            closeNotification();
        } else {
            positionNotification();

            notificationDropdown.classList.remove('hidden');

            notificationButton.setAttribute('aria-expanded', 'true');
        }
    });

    // Tutup ketika klik di luar dropdown dan tombol lonceng.
    document.addEventListener('click', function (event) {
        if (
            !notificationButton.contains(event.target) &&
            !notificationDropdown.contains(event.target)
        ) {
            closeNotification();
        }
    });

    // Tutup dengan tombol Escape.
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeNotification();
        }
    });

    // Sesuaikan posisi ketika ukuran layar berubah.
    window.addEventListener('resize', function () {
        if (!notificationDropdown.classList.contains('hidden')) {
            positionNotification();
        }
    });

    // Sesuaikan posisi ketika halaman di-scroll.
    window.addEventListener('scroll', function () {
        if (!notificationDropdown.classList.contains('hidden')) {
            positionNotification();
        }
    }, true);

});

</script>