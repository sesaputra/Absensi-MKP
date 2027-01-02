@extends('layouts.mobile')

@section('title', 'Detail Laporan Progress')

@section('content')

@php
$formatRupiah = fn ($nominal) => 'Rp ' . number_format(
(float) $nominal,
0,
',',
'.'
);

$jenisProgress = [
'Struktur' => [
'field' => 'nominal_struktur',
'used' => (int) ($totalPenggunaan->struktur ?? 0),
'icon' => 'fa-solid fa-building',
],
'Arsitektur' => [
'field' => 'nominal_arsitektur',
'used' => (int) ($totalPenggunaan->arsitektur ?? 0),
'icon' => 'fa-solid fa-house',
],
'MEP' => [
'field' => 'nominal_mep',
'used' => (int) ($totalPenggunaan->mep ?? 0),
'icon' => 'fa-solid fa-gears',
],
];

$totalAlokasi = 0;
$totalTerpakai = 0;
$alokasiLengkap = true;

foreach ($jenisProgress as $jenis => $data) {
$nominalAlokasi = (int) (
$alokasi->get($jenis)?->alokasi_anggaran ?? 0
);

$totalAlokasi += $nominalAlokasi;
$totalTerpakai += $data['used'];

if ($nominalAlokasi <= 0) {
    $alokasiLengkap=false;
    }
    }

    $totalSisa=$totalAlokasi - $totalTerpakai;
    @endphp

    <div class="mx-auto max-w-[1600px] space-y-6 px-4 py-6 pb-28 sm:px-6 lg:px-8 lg:py-8">

    {{-- HEADER --}}
    <div class="space-y-3">

        <a
            href="{{ route('pengawas.laporan-progress.index') }}"
            class="inline-flex items-center gap-2 text-xs font-semibold text-gray-500 transition hover:text-gray-950">

            <i class="fa-solid fa-arrow-left"></i>
            Kembali ke daftar proyek

        </a>

        <div class="space-y-1">

            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-gray-400">
                <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                Manajemen Proyek
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl">
                Detail Laporan Progress
            </h1>

            <p class="text-sm leading-relaxed text-gray-500">
                Kelola dan buat laporan progress pekerjaan berdasarkan
                penggunaan anggaran proyek.
            </p>

        </div>

    </div>

    {{-- INFORMASI PROYEK --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">

        <div class="flex items-start gap-3">

            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100">
                <i class="fa-solid fa-building text-lg text-gray-700"></i>
            </div>

            <div class="min-w-0 flex-1">

                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                    Informasi Proyek
                </p>

                <h2 class="mt-1 text-lg font-bold leading-snug text-gray-950">
                    {{ $proyek->nama_proyek }}
                </h2>

                <p class="mt-2 flex items-center gap-1.5 text-xs text-gray-500">
                    <i class="fa-solid fa-location-dot"></i>
                    {{ $proyek->lokasi ?: 'Lokasi belum tersedia' }}
                </p>

            </div>

        </div>

    </div>

    {{-- RINGKASAN ANGGARAN --}}
    <section class="space-y-3">

        <div>
            <h2 class="text-base font-bold text-gray-950">
                Ringkasan Anggaran
            </h2>

            <p class="mt-0.5 text-xs text-gray-500">
                Alokasi dan penggunaan anggaran setiap unsur pekerjaan.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

            @foreach ($jenisProgress as $jenis => $data)

            @php
            $nominalAlokasi = (int) (
            $alokasi->get($jenis)?->alokasi_anggaran ?? 0
            );

            $terpakai = $data['used'];
            $sisa = max(0, $nominalAlokasi - $terpakai);

            $persentase = $nominalAlokasi > 0
            ? min(100, round(($terpakai / $nominalAlokasi) * 100, 1))
            : 0;
            @endphp

            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">

                <div class="flex items-center justify-between">

                    <span class="text-xs font-semibold text-gray-600">
                        {{ $jenis }}
                    </span>

                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-gray-100">
                        <i class="{{ $data['icon'] }} text-sm text-gray-700"></i>
                    </div>

                </div>

                <p class="mt-4 text-[10px] font-medium uppercase tracking-wider text-gray-400">
                    Total Alokasi
                </p>

                <p class="mt-1 text-lg font-bold tracking-tight text-gray-950">
                    {{ $formatRupiah($nominalAlokasi) }}
                </p>

                <div class="mt-4 space-y-2">

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-500">Terpakai</span>

                        <span class="font-semibold text-gray-900">
                            {{ $formatRupiah($terpakai) }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-500">Sisa Anggaran</span>

                        <span class="font-semibold text-emerald-700">
                            {{ $formatRupiah($sisa) }}
                        </span>
                    </div>

                </div>

                <div class="mt-4">

                    <div class="mb-1.5 flex items-center justify-between">
                        <span class="text-[10px] text-gray-400">
                            Penggunaan anggaran
                        </span>

                        <span class="text-[10px] font-bold text-gray-700">
                            {{ $persentase }}%
                        </span>
                    </div>

                    <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">

                        <div
                            class="h-full rounded-full bg-gray-900 transition-all"
                            style="width: {{ $persentase }}%">
                        </div>

                    </div>

                </div>

            </div>

            @endforeach

        </div>

        {{-- TOTAL ANGGARAN --}}
        <div class="grid grid-cols-2 gap-3">

            <div class="rounded-2xl border border-gray-200 bg-white p-4">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">
                    Total Alokasi
                </p>

                <p class="mt-2 text-base font-bold text-gray-950 sm:text-lg">
                    {{ $formatRupiah($totalAlokasi) }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">
                    Total Terpakai
                </p>

                <p class="mt-2 text-base font-bold text-gray-950 sm:text-lg">
                    {{ $formatRupiah($totalTerpakai) }}
                </p>
            </div>

        </div>

    </section>

    {{-- TOMBOL TAMBAH LAPORAN --}}
    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="text-base font-bold text-gray-950">
                    Laporan Progress
                </h2>

                <p class="mt-1 text-xs leading-relaxed text-gray-500">
                    Tambahkan laporan penggunaan anggaran dan unggah
                    dokumen detail pekerjaan proyek ini.
                </p>
            </div>

            <button
                type="button"
                id="btn-buka-modal"
                class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl px-5 py-3 text-xs font-semibold transition sm:w-auto
                    {{ $alokasiLengkap
                        ? 'bg-gray-950 text-white hover:bg-gray-800'
                        : 'cursor-not-allowed border border-gray-200 bg-gray-100 text-gray-400' }}">

                <i class="fa-solid {{ $alokasiLengkap ? 'fa-plus' : 'fa-lock' }}"></i>

                Tambah Laporan Progress

            </button>

        </div>

        @unless ($alokasiLengkap)

        <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3">

            <i class="fa-solid fa-circle-exclamation mt-0.5 text-amber-600"></i>

            <p class="text-xs leading-relaxed text-amber-800">
                Alokasi anggaran belum lengkap. Silakan hubungi Admin
                terlebih dahulu sebelum membuat laporan progress.
            </p>

        </div>

        @endunless

    </section>

    {{-- RIWAYAT LAPORAN --}}
    <section class="space-y-4">

        <div class="flex items-center justify-between gap-3">

            <div>
                <h2 class="text-base font-bold text-gray-950">
                    Riwayat Laporan Progress
                </h2>

                <p class="mt-0.5 text-xs text-gray-500">
                    Daftar laporan progress yang telah dibuat.
                </p>
            </div>

            <span class="shrink-0 rounded-full bg-gray-200 px-3 py-1 text-xs font-semibold text-gray-700">
                {{ $laporans->total() }} Laporan
            </span>

        </div>

        @forelse ($laporans as $laporan)

        <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

            <div class="p-4 sm:p-5">

                <div class="flex items-start justify-between gap-3">

                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">
                            Tanggal Laporan
                        </p>

                        <h3 class="mt-1 text-sm font-bold text-gray-950">
                            {{ \Carbon\Carbon::parse($laporan->tanggal)->translatedFormat('d F Y') }}
                        </h3>

                        <p class="mt-1 text-xs text-gray-500">
                            Oleh {{ $laporan->pengawas->name ?? 'Pengawas' }}
                        </p>
                    </div>

                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">
                        Tersimpan
                    </span>

                </div>

                {{-- NOMINAL LAPORAN --}}
                <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">

                    <div class="rounded-xl bg-gray-50 p-3">
                        <p class="text-[10px] text-gray-400">Struktur</p>
                        <p class="mt-1 text-xs font-bold text-gray-900">
                            {{ $formatRupiah($laporan->nominal_struktur) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-gray-50 p-3">
                        <p class="text-[10px] text-gray-400">Arsitektur</p>
                        <p class="mt-1 text-xs font-bold text-gray-900">
                            {{ $formatRupiah($laporan->nominal_arsitektur) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-gray-50 p-3">
                        <p class="text-[10px] text-gray-400">MEP</p>
                        <p class="mt-1 text-xs font-bold text-gray-900">
                            {{ $formatRupiah($laporan->nominal_mep) }}
                        </p>
                    </div>

                </div>

                {{-- KETERANGAN --}}
                @if ($laporan->keterangan)

                <div class="mt-4">

                    <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">
                        Keterangan
                    </p>

                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-gray-600">{{ $laporan->keterangan }}</p>

                </div>

                @endif

                {{-- LAMPIRAN --}}
                @if ($laporan->lampiran)

                <div class="mt-4 border-t border-gray-100 pt-4">

                    <a
                        href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($laporan->lampiran) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">

                        <i class="fa-solid fa-file-arrow-down"></i>
                        Lihat Dokumen Laporan

                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-gray-400"></i>

                    </a>

                </div>

                @endif

            </div>

        </article>

        @empty

        <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-5 py-12 text-center">

            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100">
                <i class="fa-solid fa-file-circle-plus text-xl text-gray-400"></i>
            </div>

            <h3 class="mt-4 text-sm font-bold text-gray-900">
                Belum Ada Laporan
            </h3>

            <p class="mx-auto mt-1 max-w-xs text-xs leading-relaxed text-gray-500">
                Belum ada laporan progress untuk proyek ini.
                Silakan buat laporan progress pertama.
            </p>

        </div>

        @endforelse

        {{-- PAGINATION --}}
        @if ($laporans->hasPages())

        <div class="pt-2">
            {{ $laporans->links() }}
        </div>

        @endif

    </section>

    </div>

    </div>

    {{-- =====================================================
    MODAL TAMBAH LAPORAN PROGRESS
===================================================== --}}
    <div
        id="modal-laporan"
        class="{{ ($errors->any() && !$errors->has('progress')) ? 'flex' : 'hidden' }} fixed inset-0 z-[100] items-center justify-center bg-black/50 px-4 py-6 backdrop-blur-sm">

        <
            id="modal-content"
            class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">

            {{-- MODAL HEADER --}}
            <div class="flex shrink-0 items-start justify-between border-b border-gray-100 px-5 py-4 sm:px-6">

                <div>
                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-gray-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-black"></span>
                        {{ $proyek->nama_proyek }}
                    </div>

                    <h2 class="mt-1 text-lg font-bold text-gray-950">
                        Tambah Laporan Progress
                    </h2>

                    <p class="mt-1 text-xs text-gray-500">
                        Lengkapi informasi laporan di bawah ini.
                    </p>
                </div>

                <button
                    type="button"
                    id="btn-tutup-modal"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-500 transition hover:bg-gray-200 hover:text-gray-900"
                    aria-label="Tutup modal">

                    <i class="fa-solid fa-xmark"></i>

                </button>

            </div>

            {{-- MODAL BODY --}}
            <div class="overflow-y-auto">

                <form
                    action="{{ route('pengawas.laporan-progress.store', $proyek->id) }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="space-y-5 p-5 sm:p-6">

                    @csrf

                    {{-- TANGGAL --}}
                    <div>

                        <label for="tanggal" class="mb-2 block text-xs font-semibold text-gray-700">
                            Tanggal Laporan
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="date"
                            name="tanggal"
                            id="tanggal"
                            value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                            required
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-gray-500 focus:bg-white focus:ring-2 focus:ring-gray-100">

                        @error('tanggal')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                    </div>

                    {{-- PENGGUNAAN ANGGARAN --}}
                    <div class="space-y-4">

                        <div>
                            <h3 class="text-sm font-bold text-gray-900">
                                Penggunaan Anggaran
                            </h3>

                            <p class="mt-1 text-xs text-gray-500">
                                Isi nominal pengeluaran untuk masing-masing unsur pekerjaan.
                            </p>
                        </div>

                        @foreach ($jenisProgress as $jenis => $data)

                        @php
                        $nominalAlokasi = (int) (
                        $alokasi->get($jenis)?->alokasi_anggaran ?? 0
                        );

                        $sisaAnggaran = max(
                        0,
                        $nominalAlokasi - $data['used']
                        );
                        @endphp

                        <div class="rounded-xl border border-gray-200 p-4">

                            <div class="mb-3 flex items-center justify-between gap-2">

                                <label
                                    for="{{ $data['field'] }}"
                                    class="text-sm font-bold text-gray-900">

                                    {{ $jenis }}

                                </label>

                                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-semibold text-gray-600">
                                    Sisa: {{ $formatRupiah($sisaAnggaran) }}
                                </span>

                            </div>

                            <div class="relative">

                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-400">
                                    Rp
                                </span>

                                <input
                                    type="number"
                                    name="{{ $data['field'] }}"
                                    id="{{ $data['field'] }}"
                                    value="{{ old($data['field']) }}"
                                    min="0"
                                    max="{{ $sisaAnggaran }}"
                                    step="1"
                                    required
                                    placeholder="Masukkan nominal"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-11 pr-4 text-sm font-semibold text-gray-900 outline-none transition focus:border-gray-500 focus:bg-white focus:ring-2 focus:ring-gray-100">

                            </div>

                            @error($data['field'])
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            <p class="mt-2 text-[10px] text-gray-400">
                                Maksimal nominal sesuai sisa alokasi anggaran {{ $jenis }}.
                            </p>

                        </div>

                        @endforeach

                    </div>

                    {{-- KETERANGAN --}}
                    <div>

                        <label for="keterangan" class="mb-2 block text-xs font-semibold text-gray-700">
                            Keterangan Tambahan
                        </label>

                        <textarea
                            name="keterangan"
                            id="keterangan"
                            rows="4"
                            maxlength="2000"
                            placeholder="Tuliskan keterangan tambahan mengenai progress pekerjaan..."
                            class="w-full resize-y rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-gray-500 focus:bg-white focus:ring-2 focus:ring-gray-100">{{ old('keterangan') }}</textarea>

                        @error('keterangan')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                    </div>

                    {{-- LAMPIRAN --}}
                    <div>

                        <label for="lampiran" class="mb-2 block text-xs font-semibold text-gray-700">
                            Dokumen Laporan Detail
                        </label>

                        <label
                            for="lampiran"
                            class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 px-4 py-7 text-center transition hover:border-gray-400 hover:bg-gray-100">

                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white shadow-sm">
                                <i class="fa-solid fa-cloud-arrow-up text-lg text-gray-700"></i>
                            </div>

                            <p class="mt-3 text-sm font-semibold text-gray-800">
                                Pilih dokumen laporan
                            </p>

                            <p class="mt-1 text-xs text-gray-400">
                                Format PDF, XLS, atau XLSX. Maksimal 5 MB.
                            </p>

                            <span
                                id="nama-file"
                                class="mt-3 max-w-full break-all text-xs font-semibold text-gray-700">
                                Belum ada file dipilih
                            </span>

                        </label>

                        <input
                            type="file"
                            name="lampiran"
                            id="lampiran"
                            accept=".pdf,.xls,.xlsx"
                            class="hidden">

                        @error('lampiran')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <p class="mt-2 text-[10px] text-gray-400">
                            Dokumen digunakan sebagai laporan detail pekerjaan
                            dan dapat diperiksa kembali oleh Owner.
                        </p>

                    </div>

                    {{-- TOMBOL FORM --}}
                    <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">

                        <button
                            type="button"
                            id="btn-batal-modal"
                            class="w-full rounded-xl border border-gray-200 px-5 py-3 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 sm:w-auto">

                            Batal

                        </button>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gray-950 px-5 py-3 text-xs font-semibold text-white transition hover:bg-gray-800 sm:w-auto">

                            <i class="fa-solid fa-paper-plane"></i>
                            Simpan Laporan Progress

                        </button>

                    </div>

                    <p class="text-center text-[10px] text-gray-400">
                        Pastikan nominal dan dokumen laporan sudah benar sebelum disimpan.
                    </p>

                </form>

            </div>

    </div>

    {{-- JAVASCRIPT MODAL DAN UPLOAD --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const modal = document.getElementById('modal-laporan');

            const btnBuka = document.getElementById('btn-buka-modal');
            const btnTutup = document.getElementById('btn-tutup-modal');
            const btnBatal = document.getElementById('btn-batal-modal');

            const inputFile = document.getElementById('lampiran');
            const namaFile = document.getElementById('nama-file');

            const alokasiLengkap = @json($alokasiLengkap);

            function bukaModal() {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }

            function tutupModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }

            // Validasi alokasi sebelum membuka modal.
            if (btnBuka) {
                btnBuka.addEventListener('click', function() {

                    if (!alokasiLengkap) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Alokasi Anggaran Belum Ditentukan',
                            text: 'Alokasi anggaran belum ditentukan, silahkan hubungi admin terlebih dahulu.',
                            confirmButtonText: 'Mengerti',
                            confirmButtonColor: '#111827',
                            customClass: {
                                popup: 'rounded-2xl',
                                confirmButton: 'rounded-lg px-5 py-2.5'
                            }
                        });

                        return;
                    }

                    bukaModal();
                });
            }

            if (btnTutup) {
                btnTutup.addEventListener('click', tutupModal);
            }

            if (btnBatal) {
                btnBatal.addEventListener('click', tutupModal);
            }

            // Tutup modal ketika area luar modal ditekan.
            if (modal) {
                modal.addEventListener('click', function(event) {
                    if (event.target === modal) {
                        tutupModal();
                    }
                });
            }

            // Tutup modal menggunakan tombol Escape.
            document.addEventListener('keydown', function(event) {
                if (
                    event.key === 'Escape' &&
                    modal &&
                    !modal.classList.contains('hidden')
                ) {
                    tutupModal();
                }
            });

            // Tampilkan nama dokumen yang dipilih.
            if (inputFile && namaFile) {
                inputFile.addEventListener('change', function() {
                    namaFile.textContent = this.files.length ?
                        this.files[0].name :
                        'Belum ada file dipilih';
                });
            }

            // Jika modal terbuka otomatis akibat validasi,
            // kunci scroll halaman.
            if (modal && !modal.classList.contains('hidden')) {
                document.body.classList.add('overflow-hidden');
            }

        });
    </script>

    @endsection