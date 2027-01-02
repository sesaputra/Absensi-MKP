
@extends('layouts.mobile')

@section('title', 'Riwayat Pengajuan Izin / Sakit')

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-5 sm:px-6 lg:px-8">

    <div class="mx-auto max-w-5xl">

        {{-- Header --}}
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Riwayat Pengajuan
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Pantau status pengajuan izin dan sakit Anda.
                </p>
            </div>

            <a href="{{ route('izin.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0c2340] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#16365f]">

                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-4 w-4"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="2">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M12 4v16m8-8H4" />
                </svg>

                Buat Pengajuan
            </a>
        </div>

        {{-- Notifikasi --}}
        @if (session('success'))
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="mt-0.5 h-5 w-5 shrink-0"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="2">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M5 13l4 4L19 7" />
                </svg>
                <p>{{ session('success') }}</p>
            </div>
        @endif

        {{-- Ringkasan --}}
        @php
            $jumlahMenunggu = $pengajuan->getCollection()
                ->where('status_pengajuan', 'Menunggu Persetujuan')
                ->count();

            $jumlahDisetujui = $pengajuan->getCollection()
                ->where('status_pengajuan', 'Disetujui')
                ->count();

            $jumlahDitolak = $pengajuan->getCollection()
                ->where('status_pengajuan', 'Ditolak')
                ->count();
        @endphp

        <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">

            <div class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-500">
                            Menunggu Persetujuan
                        </p>
                        <p class="mt-2 text-2xl font-bold text-amber-600">
                            {{ $jumlahMenunggu }}
                        </p>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-5 w-5"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M12 7v5l3 2" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-500">
                            Disetujui
                        </p>
                        <p class="mt-2 text-2xl font-bold text-emerald-600">
                            {{ $jumlahDisetujui }}
                        </p>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-5 w-5"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-red-100 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-500">
                            Ditolak
                        </p>
                        <p class="mt-2 text-2xl font-bold text-red-600">
                            {{ $jumlahDitolak }}
                        </p>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-5 w-5"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.8">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </div>
                </div>
            </div>

        </div>

        {{-- Daftar Pengajuan --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-5 sm:px-6">
                <h2 class="text-base font-semibold text-slate-900">
                    Daftar Pengajuan
                </h2>
                <p class="text-xs text-slate-500">
                    Riwayat pengajuan izin dan sakit yang pernah Anda kirimkan.
                </p>
            </div>

            @forelse ($pengajuan as $item)

                @php
                    $status = $item->status_pengajuan;

                    $statusClass = match ($status) {
                        'Disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                        'Ditolak' => 'border-red-200 bg-red-50 text-red-700',
                        default => 'border-amber-200 bg-amber-50 text-amber-700',
                    };

                    $jenisClass = $item->jenis === 'Sakit'
                        ? 'bg-purple-50 text-purple-700'
                        : 'bg-blue-50 text-blue-700';

                    $tanggalAbsensi = $item->absensiKaryawan?->tanggal;

                    if ($tanggalAbsensi instanceof \DateTimeInterface) {
                        $tanggalAbsensi = $tanggalAbsensi->format('d M Y');
                    } elseif ($tanggalAbsensi) {
                        $tanggalAbsensi = \Illuminate\Support\Carbon::parse($tanggalAbsensi)->format('d M Y');
                    }

                    $tanggalPengajuan = $item->diajukan_pada
                        ? $item->diajukan_pada->format('d M Y, H:i')
                        : '-';

                    $tanggalValidasi = $item->divalidasi_pada
                        ? $item->divalidasi_pada->format('d M Y, H:i')
                        : null;
                @endphp

                <div class="border-b border-slate-100 px-5 py-5 last:border-b-0 sm:px-6">

                    {{-- Bagian Atas --}}
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-semibold {{ $jenisClass }}">
                                    {{ $item->jenis }}
                                </span>

                                <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ $status }}
                                </span>
                            </div>

                            <h3 class="mt-3 text-base font-semibold text-slate-900">
                                {{ $tanggalAbsensi ?? 'Tanggal tidak tersedia' }}
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                Sesi:
                                <span class="font-medium text-slate-700">
                                    {{ $item->sesi === null ? 'Sehari Penuh' : ucfirst($item->sesi) }}
                                </span>
                            </p>
                        </div>

                        <div class="text-left sm:text-right">
                            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">
                                Waktu Pengajuan
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-600">
                                {{ $tanggalPengajuan }}
                            </p>
                        </div>

                    </div>

                    {{-- Alasan --}}
                    <div class="mt-4 rounded-xl bg-slate-50 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                            Alasan Pengajuan
                        </p>

                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $item->alasan }}</p>
                    </div>

                    {{-- Bukti --}}
                    @if ($item->bukti)
                        <div class="mt-3">
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->bukti) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 text-xs font-semibold text-[#0c2340] transition hover:underline">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                     class="h-4 w-4"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.8">
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M15 12H9m6 0l-3-3m3 3l-3 3" />
                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M4 7V5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1v-2" />
                                </svg>

                                Lihat Bukti Pendukung
                            </a>
                        </div>
                    @endif

                    {{-- Informasi Validasi --}}
                    @if ($status !== 'Menunggu Persetujuan')
                        <div class="mt-4 border-t border-slate-100 pt-4">

                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                Informasi Validasi
                            </p>

                            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">

                                <div>
                                    <p class="text-xs text-slate-400">
                                        Validator
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-700">
                                        {{ $item->validator?->name ?? 'Tidak tersedia' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs text-slate-400">
                                        Waktu Validasi
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-700">
                                        {{ $tanggalValidasi ?? '-' }}
                                    </p>
                                </div>

                            </div>

                            @if ($item->catatan_validasi)
                                <div class="mt-3 rounded-xl {{ $status === 'Ditolak' ? 'bg-red-50' : 'bg-slate-50' }} p-3">
                                    <p class="text-xs font-semibold {{ $status === 'Ditolak' ? 'text-red-700' : 'text-slate-600' }}">
                                        Catatan Admin
                                    </p>
                                    <p class="mt-1 whitespace-pre-line text-sm {{ $status === 'Ditolak' ? 'text-red-600' : 'text-slate-600' }}">
                                        {{ $item->catatan_validasi }}
                                    </p>
                                </div>
                            @endif

                        </div>
                    @else
                        <div class="mt-4 flex items-start gap-2 rounded-xl border border-amber-100 bg-amber-50 p-3">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor"
                                 stroke-width="2">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      d="M12 7v5l3 2" />
                            </svg>

                            <p class="text-xs leading-relaxed text-amber-700">
                                Pengajuan Anda masih menunggu pemeriksaan dan persetujuan Admin.
                            </p>
                        </div>
                    @endif

                </div>

            @empty

                <div class="px-5 py-16 text-center sm:px-6">

                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="h-8 w-8"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="1.5">
                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z" />
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-semibold text-slate-800">
                        Belum Ada Pengajuan
                    </h3>

                    <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-slate-500">
                        Anda belum pernah mengirimkan pengajuan izin atau sakit.
                        Pengajuan yang dibuat nantinya akan muncul di halaman ini.
                    </p>

                    <a href="{{ route('izin.create') }}"
                       class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#0c2340] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#16365f]">
                        Buat Pengajuan
                    </a>

                </div>

            @endforelse

            {{-- Pagination --}}
            @if ($pengajuan->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $pengajuan->links() }}
                </div>
            @endif

        </div>

        <p class="mt-4 text-center text-xs text-slate-400">
            Seluruh riwayat pengajuan tetap tersimpan sebagai catatan administrasi absensi.
        </p>

    </div>
</div>
@endsection
