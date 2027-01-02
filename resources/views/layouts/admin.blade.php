<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <title>@yield('title', 'Admin Panel') - {{ config('app.name', 'MKP') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --mkp-background: #F3F0E9;
            --mkp-surface: #FFFFFF;
            --mkp-surface-soft: #FAF8F4;
            --mkp-border: #E7E1D6;
            --mkp-text: #292524;
            --mkp-muted: #78716C;
            --mkp-amber: #B77932;
            --mkp-amber-hover: #996127;
            --mkp-charcoal: #292524;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--mkp-background);
            color: var(--mkp-text);
        }

        .mkp-page-background {
            background-color: var(--mkp-background);
        }

        .mkp-surface {
            background-color: var(--mkp-surface);
            border: 1px solid var(--mkp-border);
            border-radius: 1rem;
            box-shadow: 0 2px 8px rgb(41 37 36 / 3%);
        }

        .mkp-surface-soft {
            background-color: var(--mkp-surface-soft);
            border: 1px solid var(--mkp-border);
            border-radius: 0.875rem;
        }

        * {
            scrollbar-width: thin;
            scrollbar-color: #D6D0C5 transparent;
        }

        *::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }

        *::-webkit-scrollbar-track {
            background: transparent;
        }

        *::-webkit-scrollbar-thumb {
            background-color: #D6D0C5;
            border-radius: 999px;
        }

        *::-webkit-scrollbar-thumb:hover {
            background-color: #B8AEA0;
        }

        ::selection {
            background-color: #E9D5B5;
            color: #292524;
        }

        button:focus-visible,
        a:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 2px solid var(--mkp-amber);
            outline-offset: 3px;
        }

        .swal2-popup {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            border-radius: 1.25rem !important;
        }

        .swal2-title {
            color: var(--mkp-text) !important;
            font-size: 1.2rem !important;
            font-weight: 700 !important;
        }

        .swal2-html-container {
            color: var(--mkp-muted) !important;
            font-size: 0.875rem !important;
        }

        .swal2-confirm,
        .swal2-cancel {
            border-radius: 0.75rem !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 0.875rem !important;
            font-weight: 600 !important;
            padding: 0.75rem 1.25rem !important;
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-slate-100 font-sans antialiased text-slate-900">

    <div class="flex h-dvh overflow-hidden">

        {{-- SIDEBAR --}}
        @include('layouts.sidebar')

        {{-- OVERLAY MOBILE --}}
        <div
            id="sidebar-overlay"
            class="fixed inset-0 z-[55] hidden bg-black/50 opacity-0 transition-opacity duration-300 md:hidden"
            aria-hidden="true">
        </div>

        {{-- KONTEN UTAMA --}}
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden bg-slate-100">

            @include('layouts.navbar')

            <main class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto bg-slate-100 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>

        </div>
    </div>

    {{-- MODAL GLOBAL --}}
    @stack('modals')

    {{-- SCRIPT GLOBAL --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            /*
            |--------------------------------------------------------------------------
            | RESPONSIVE SIDEBAR
            |--------------------------------------------------------------------------
            */

            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const openButton = document.getElementById('sidebar-open-button');
            const closeButton = document.getElementById('sidebar-close-button');

            function openSidebar() {
                if (!sidebar || !overlay) return;

                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');

                requestAnimationFrame(() => {
                    overlay.classList.remove('opacity-0');
                    overlay.classList.add('opacity-100');
                });

                document.body.classList.add('overflow-hidden');

                if (openButton) {
                    openButton.setAttribute('aria-expanded', 'true');
                }
            }

            function closeSidebar() {
                if (!sidebar || !overlay) return;

                sidebar.classList.add('-translate-x-full');
                overlay.classList.remove('opacity-100');
                overlay.classList.add('opacity-0');

                document.body.classList.remove('overflow-hidden');

                if (openButton) {
                    openButton.setAttribute('aria-expanded', 'false');
                }

                window.setTimeout(() => {
                    if (window.innerWidth < 768) {
                        overlay.classList.add('hidden');
                    }
                }, 300);
            }

            if (openButton) {
                openButton.addEventListener('click', openSidebar);
            }

            if (closeButton) {
                closeButton.addEventListener('click', closeSidebar);
            }

            if (overlay) {
                overlay.addEventListener('click', closeSidebar);
            }

            if (sidebar) {
                sidebar.querySelectorAll('nav a').forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth < 768) {
                            closeSidebar();
                        }
                    });
                });
            }

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeSidebar();
                }
            });

            /*
            |--------------------------------------------------------------------------
            | RESPONSIVE RESET
            |--------------------------------------------------------------------------
            */

            window.addEventListener('resize', function() {
                if (window.innerWidth >= 768) {
                    if (sidebar) {
                        sidebar.classList.remove('-translate-x-full');
                    }

                    if (overlay) {
                        overlay.classList.add('hidden');
                        overlay.classList.remove('opacity-100');
                        overlay.classList.add('opacity-0');
                    }

                    document.body.classList.remove('overflow-hidden');

                    if (openButton) {
                        openButton.setAttribute('aria-expanded', 'false');
                    }
                } else if (sidebar) {
                    sidebar.classList.add('-translate-x-full');
                }
            });

            /*
            |--------------------------------------------------------------------------
            | DROPDOWN PROFIL
            |--------------------------------------------------------------------------
            */

            const profileButton = document.getElementById('profil-button');
            const profileMenu = document.getElementById('profil-menu');

            if (profileButton && profileMenu) {

                profileButton.addEventListener('click', function(event) {
                    event.stopPropagation();
                    profileMenu.classList.toggle('hidden');
                });

                profileMenu.addEventListener('click', function(event) {
                    event.stopPropagation();
                });

                document.addEventListener('click', function() {
                    profileMenu.classList.add('hidden');
                });

                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') {
                        profileMenu.classList.add('hidden');
                    }
                });
            }
        });

        /*
        |--------------------------------------------------------------------------
        | KOMPATIBILITAS DROPDOWN
        |--------------------------------------------------------------------------
        */

        function toggleDropdown() {
            const menu = document.getElementById('profil-menu');

            if (menu) {
                menu.classList.toggle('hidden');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | KONFIRMASI PENGHAPUSAN
        |--------------------------------------------------------------------------
        */

        function konfirmasiHapus(formId, namaData) {
            const form = document.getElementById(formId);

            if (!form) {
                console.error('Form penghapusan tidak ditemukan:', formId);
                return;
            }

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: `${namaData} akan dihapus secara permanen!`,
                icon: 'warning',

                showCancelButton: true,
                confirmButtonColor: '#B91C1C',
                cancelButtonColor: '#78716C',

                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',

                reverseButtons: true,
                focusCancel: true,

                customClass: {
                    confirmButton: 'rounded-xl',
                    cancelButton: 'rounded-xl'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>

    @stack('scripts')

</body>

</html>