<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') - CV Mahesa Karya Perdana</title>

    @vite([
    'resources/css/app.css',
    'resources/js/app.js'
    ])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>

    @stack('styles')
</head>

<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">

    @php
    $pengawas = $pegawai ?? auth()->user();
    @endphp

    <div class="min-h-screen">

        {{-- Sidebar Desktop --}}
        @include('layouts.mobile.sidebar')

        {{-- Area Konten --}}
        {{-- Area Konten --}}
        <div class="min-h-screen lg:pl-72">

            {{-- Navbar --}}
            @include('layouts.mobile.navbar')

            {{-- Main Content --}}
            <main class="min-h-screen w-full px-3 pb-24 pt-5 sm:px-4 lg:px-5 lg:pb-8">

                <div class="w-full">
                    @yield('content')
                </div>

            </main>

        </div>

        {{-- Bottom Navigation Mobile --}}
        @include('layouts.mobile.bottom-navigation')

    </div>

    {{-- ========================================= --}}
    {{-- NOTIFIKASI GLOBAL SWEETALERT2 --}}
    {{-- ========================================= --}}

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: @json(session('success')),
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#111827'
            });
            @elseif(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan!',
                text: @json(session('error')),
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#111827'
            });
            @elseif($errors -> any())
            Swal.fire({
                icon: 'warning',
                title: 'Periksa Kembali Data!',
                text: @json($errors -> first()),
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#111827'
            });
            @endif

        });
    </script>

    @stack('scripts')

</body>

</html>