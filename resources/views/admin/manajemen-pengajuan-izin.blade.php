@extends('layouts.admin')

@section('title', 'Validasi Pengajuan Izin/Sakit')

@section('content')
<div class="min-h-screen px-4 py-6 sm:px-6 lg:px-8">

    {{-- HEADER --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            {{-- Informasi Halaman --}}
            <div>
                <div class="mb-2 flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Manajemen Absensi
                    </p>
                </div>

                <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                    Validasi Pengajuan Izin/Sakit
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Kelola dan verifikasi pengajuan izin atau sakit karyawan.
                </p>
            </div>

            {{-- Total Pengajuan --}}
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:min-w-44">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-slate-700 shadow-sm ring-1 ring-slate-200">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>

                <div>
                    <p class="text-xs font-medium text-slate-500">
                        Total Pengajuan
                    </p>
                    <p class="text-xl font-bold tabular-nums text-slate-900">
                        {{ $pengajuan->total() }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M5 13l4 4L19 7" />
        </svg>
        <p>{{ session('success') }}</p>
    </div>
    @endif

    @if(session('error'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M6 18L18 6M6 6l12 12" />
        </svg>
        <p>{{ session('error') }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4">
        <p class="text-sm font-semibold text-rose-800">
            Terdapat kesalahan pada proses pengajuan.
        </p>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-700">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- FILTER --}}
    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M3 4h18M6 12h12m-9 8h6" />
                    </svg>
                    <h2 class="text-sm font-semibold text-slate-900">
                        Filter Pengajuan
                    </h2>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Saring data berdasarkan status, jenis, atau tanggal.
                </p>
            </div>
        </div>

        <form action="{{ route('admin.izin.index') }}" method="GET"
            class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <label for="filter-status" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Status Pengajuan
                </label>
                <select name="status" id="filter-status"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-900/5">
                    <option value="">Semua Status</option>
                    <option value="Menunggu Persetujuan" @selected(($filter['status'] ?? '' )==='Menunggu Persetujuan' )>
                        Menunggu Persetujuan
                    </option>
                    <option value="Disetujui" @selected(($filter['status'] ?? '' )==='Disetujui' )>
                        Disetujui
                    </option>
                    <option value="Ditolak" @selected(($filter['status'] ?? '' )==='Ditolak' )>
                        Ditolak
                    </option>
                </select>
            </div>

            <div>
                <label for="filter-jenis" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Jenis Pengajuan
                </label>
                <select name="jenis" id="filter-jenis"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-900/5">
                    <option value="">Semua Jenis</option>
                    <option value="Izin" @selected(($filter['jenis'] ?? '' )==='Izin' )>
                        Izin
                    </option>
                    <option value="Sakit" @selected(($filter['jenis'] ?? '' )==='Sakit' )>
                        Sakit
                    </option>
                </select>
            </div>

            <div>
                <label for="filter-tanggal" class="mb-1.5 block text-xs font-semibold text-slate-600">
                    Tanggal Absensi
                </label>
                <input type="date" name="tanggal" id="filter-tanggal"
                    value="{{ $filter['tanggal'] ?? '' }}"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none transition focus:border-slate-400 focus:ring-2 focus:ring-slate-900/5">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-4.5-4.5m2-5.5a7.5 7.5 0 11-15 0 7.5 7.5 0 0115 0z" />
                    </svg>
                    Terapkan
                </button>

                <a href="{{ route('admin.izin.index') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- DAFTAR PENGAJUAN --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    <h2 class="text-sm font-semibold text-slate-900">
                        Daftar Pengajuan
                    </h2>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Pengajuan yang menunggu persetujuan ditampilkan lebih dahulu.
                </p>
            </div>

            <span class="text-xs font-medium text-slate-500">
                Halaman {{ $pengajuan->currentPage() }} dari {{ max($pengajuan->lastPage(), 1) }}
            </span>
        </div>

        @forelse($pengajuan as $item)

        @php
        $pegawai = $item->absensiKaryawan?->pegawai;
        $tanggalAbsensi = $item->absensiKaryawan?->tanggal;
        $status = $item->status_pengajuan;

        $statusClass = match($status) {
        'Menunggu Persetujuan' => 'border-amber-200 bg-amber-50 text-amber-700',
        'Disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'Ditolak' => 'border-rose-200 bg-rose-50 text-rose-700',
        default => 'border-slate-200 bg-slate-50 text-slate-600',
        };

        $jenisClass = $item->jenis === 'Sakit'
        ? 'border-sky-200 bg-sky-50 text-sky-700'
        : 'border-violet-200 bg-violet-50 text-violet-700';
        @endphp

        <div class="border-b border-slate-100 p-5 last:border-b-0">

            {{-- IDENTITAS PEGAWAI --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex min-w-0 items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold text-slate-700">
                        {{ strtoupper(substr($pegawai?->nama ?? 'P', 0, 1)) }}
                    </div>

                    <div class="min-w-0">
                        <h3 class="truncate text-sm font-semibold text-slate-900">
                            {{ $pegawai?->nama ?? 'Pegawai tidak ditemukan' }}
                        </h3>

                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $pegawai?->jabatan?->nama_jabatan ?? 'Jabatan tidak tersedia' }}
                        </p>

                        <p class="mt-1 text-xs text-slate-400">
                            Pengaju:
                            <span class="font-medium text-slate-600">
                                {{ $item->pengaju?->nama ?? $pegawai?->nama ?? '-' }}
                            </span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $jenisClass }}">
                        {{ $item->jenis }}
                    </span>

                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                        {{ $status }}
                    </span>
                </div>
            </div>

            {{-- INFORMASI PENGAJUAN --}}
            <div class="mt-5 grid grid-cols-2 gap-3 rounded-xl border border-slate-100 bg-slate-50/70 p-4 sm:grid-cols-4">

                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Tanggal Absensi
                    </p>
                    <p class="mt-1.5 text-sm font-semibold text-slate-800">
                        {{ $tanggalAbsensi
                                ? \Carbon\Carbon::parse($tanggalAbsensi)->translatedFormat('d F Y')
                                : '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Sesi
                    </p>
                    <p class="mt-1.5 text-sm font-semibold text-slate-800">
                        {{ $item->sesi ? ucfirst($item->sesi) : 'Sehari Penuh' }}
                    </p>
                </div>

                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Waktu Pengajuan
                    </p>
                    <p class="mt-1.5 text-sm font-semibold text-slate-800">
                        {{ $item->diajukan_pada
                                ? $item->diajukan_pada->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i')
                                : '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Waktu Validasi
                    </p>
                    <p class="mt-1.5 text-sm font-semibold text-slate-800">
                        {{ $item->divalidasi_pada
                                ? $item->divalidasi_pada->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i')
                                : 'Belum divalidasi' }}
                    </p>
                </div>
            </div>

            {{-- ALASAN --}}
            <div class="mt-4">
                <p class="mb-1.5 text-xs font-semibold text-slate-500">
                    Alasan Pengajuan
                </p>

                <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $item->alasan }}</p>
            </div>

            {{-- BUKTI --}}
            <div class="mt-4">
                @if($item->bukti)
                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->bukti) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M12 16V4m0 0L8 8m4-4l4 4M4 16v4h16v-4" />
                    </svg>
                    Lihat Bukti Lampiran
                </a>
                @else
                <p class="text-xs text-slate-400">
                    Tidak ada bukti lampiran.
                </p>
                @endif
            </div>

            {{-- INFORMASI VALIDASI --}}
            @if($status !== 'Menunggu Persetujuan')
            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <p class="text-xs font-semibold text-slate-700">
                    Informasi Validasi
                </p>

                <p class="mt-2 text-xs text-slate-500">
                    Divalidasi oleh:
                    <span class="font-semibold text-slate-700">
                        {{ $item->validator?->name ?? '-' }}
                    </span>
                </p>

                @if($item->catatan_validasi)
                <div class="mt-3 border-t border-slate-200 pt-3">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Catatan Validasi
                    </p>
                    <p class="mt-1 text-sm leading-relaxed text-slate-700">
                        {{ $item->catatan_validasi }}
                    </p>
                </div>
                @endif
            </div>
            @endif

            {{-- TINDAKAN --}}
            @if($status === 'Menunggu Persetujuan')
            <div class="mt-5 border-t border-slate-100 pt-4">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">
                            Tindakan Validasi
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Periksa alasan dan bukti pengajuan sebelum memberikan keputusan.
                        </p>
                    </div>

                    <div class="flex w-full flex-col gap-3 lg:max-w-sm">

                        {{-- FORM SETUJUI --}}
                        <form action="{{ route('admin.izin.setujui', $item->id) }}"
                            method="POST" class="space-y-2">
                            @csrf

                            <input type="text"
                                name="catatan_validasi"
                                maxlength="1000"
                                placeholder="Catatan persetujuan (opsional)"
                                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-slate-400 focus:ring-2 focus:ring-slate-900/5">

                            <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Setujui Pengajuan
                            </button>
                        </form>

                        {{-- FORM TOLAK --}}
                        <details class="group overflow-hidden rounded-xl border border-rose-200 bg-white">
                            <summary class="flex cursor-pointer list-none items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Tolak Pengajuan
                                <svg class="h-4 w-4 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>

                            <div class="border-t border-rose-100 bg-rose-50/40 p-3">
                                <form action="{{ route('admin.izin.tolak', $item->id) }}"
                                    method="POST" class="space-y-2">
                                    @csrf

                                    <label class="block text-xs font-semibold text-slate-700">
                                        Alasan Penolakan
                                        <span class="text-rose-500">*</span>
                                    </label>

                                    <textarea name="catatan_validasi"
                                        rows="3"
                                        maxlength="1000"
                                        required
                                        placeholder="Tuliskan alasan penolakan..."
                                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-rose-400 focus:ring-2 focus:ring-rose-400/10"></textarea>

                                    <button type="submit"
                                        class="w-full rounded-lg bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-rose-700">
                                        Konfirmasi Penolakan
                                    </button>
                                </form>
                            </div>
                        </details>
                    </div>
                </div>
            </div>
            @endif

        </div>

        @empty

        {{-- EMPTY STATE --}}
        <div class="px-5 py-16 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                <svg class="h-7 w-7 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>

            <h3 class="mt-4 text-sm font-semibold text-slate-800">
                Belum Ada Pengajuan
            </h3>

            <p class="mx-auto mt-1 max-w-sm text-xs leading-relaxed text-slate-500">
                Tidak ditemukan pengajuan Izin/Sakit yang sesuai dengan filter yang dipilih.
            </p>

            @if(request()->hasAny(['status', 'jenis', 'tanggal']))
            <a href="{{ route('admin.izin.index') }}"
                class="mt-4 inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                Reset Filter
            </a>
            @endif
        </div>

        @endforelse

        {{-- PAGINATION --}}
        @if($pengajuan->hasPages())
        <div class="border-t border-slate-100 px-5 py-4">
            {{ $pengajuan->links() }}
        </div>
        @endif

    </div>
</div>
@endsection