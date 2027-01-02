
@extends('layouts.mobile')

@section('title', 'Pengajuan Izin / Sakit')

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-5 sm:px-6 lg:px-8">

    <div class="mx-auto max-w-3xl">

        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ route('izin.riwayat') }}"
               class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-[#0c2340]">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-4 w-4"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="2">
                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Riwayat Pengajuan
            </a>

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Pengajuan Izin / Sakit
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Ajukan izin atau sakit untuk keperluan pencatatan absensi.
                </p>
            </div>
        </div>

        {{-- Informasi --}}
        <div class="mb-5 rounded-2xl border border-blue-100 bg-blue-50 p-4">
            <div class="flex gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#0c2340]">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-5 w-5"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.8">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M12 9v3.75m0 3h.008v.008H12v-.008z" />
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-[#0c2340]">
                        Informasi Pengajuan
                    </h2>
                    <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
                        <li>• Pengajuan harus mendapatkan persetujuan Admin.</li>
                        <li>• Pengajuan dapat dilakukan untuk tanggal sebelumnya (pengajuan susulan).</li>
                        <li>• Pengajuan sehari penuh berlaku untuk sesi pagi dan sore.</li>
                        <li>• Waktu pengajuan akan dicatat otomatis oleh sistem.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Notifikasi sukses --}}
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

        {{-- Notifikasi error --}}
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4">
                <div class="flex items-center gap-2 text-sm font-semibold text-red-700">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-5 w-5"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M12 9v3.75m0 3h.008v.008H12v-.008z" />
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    Pengajuan belum dapat dikirim
                </div>

                <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-red-600 sm:text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form --}}
        <form action="{{ route('izin.store') }}"
              method="POST"
              enctype="multipart/form-data"
              class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            @csrf

            <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                <h2 class="text-base font-semibold text-slate-900">
                    Formulir Pengajuan
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Lengkapi informasi berikut dengan benar.
                </p>
            </div>

            <div class="space-y-5 px-5 py-6 sm:px-6">

                {{-- Tanggal --}}
                <div>
                    <label for="tanggal" class="mb-2 block text-sm font-medium text-slate-700">
                        Tanggal Absensi
                        <span class="text-red-500">*</span>
                    </label>

                    <input type="date"
                           id="tanggal"
                           name="tanggal"
                           value="{{ old('tanggal', $tanggalHariIni ?? now()->toDateString()) }}"
                           required
                           class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">

                    @error('tanggal')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <p class="mt-1.5 text-xs text-slate-400">
                        Pilih tanggal yang ingin diajukan. Tanggal sebelumnya juga diperbolehkan.
                    </p>
                </div>

                {{-- Jenis Pengajuan --}}
                <div>
                    <label for="jenis" class="mb-2 block text-sm font-medium text-slate-700">
                        Jenis Pengajuan
                        <span class="text-red-500">*</span>
                    </label>

                    <select id="jenis"
                            name="jenis"
                            required
                            class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">

                        <option value="">Pilih jenis pengajuan</option>
                        <option value="Izin" @selected(old('jenis') === 'Izin')>
                            Izin
                        </option>
                        <option value="Sakit" @selected(old('jenis') === 'Sakit')>
                            Sakit
                        </option>
                    </select>

                    @error('jenis')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Sesi --}}
                <div>
                    <label for="sesi" class="mb-2 block text-sm font-medium text-slate-700">
                        Sesi Pengajuan
                        <span class="text-red-500">*</span>
                    </label>

                    <select id="sesi"
                            name="sesi"
                            required
                            class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">

                        <option value="">Pilih sesi pengajuan</option>
                        <option value="pagi" @selected(old('sesi') === 'pagi')>
                            Sesi Pagi
                        </option>
                        <option value="sore" @selected(old('sesi') === 'sore')>
                            Sesi Sore
                        </option>
                        <option value="" @selected(old('sesi') === 'sehari_penuh')>
                            Sehari Penuh (Pagi dan Sore)
                        </option>
                    </select>

                    @error('sesi')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <p class="mt-1.5 text-xs text-slate-400">
                        Pilih sehari penuh jika pengajuan berlaku untuk kedua sesi absensi.
                    </p>
                </div>

                {{-- Alasan --}}
                <div>
                    <label for="alasan" class="mb-2 block text-sm font-medium text-slate-700">
                        Alasan Pengajuan
                        <span class="text-red-500">*</span>
                    </label>

                    <textarea id="alasan"
                              name="alasan"
                              rows="4"
                              required
                              maxlength="2000"
                              placeholder="Jelaskan alasan pengajuan izin atau sakit..."
                              class="block w-full resize-y rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#0c2340] focus:ring-2 focus:ring-[#0c2340]/10">{{ old('alasan') }}</textarea>

                    @error('alasan')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Bukti --}}
                <div>
                    <label for="bukti" class="mb-2 block text-sm font-medium text-slate-700">
                        Bukti Pendukung
                        <span class="font-normal text-slate-400">(Opsional)</span>
                    </label>

                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                        <input type="file"
                               id="bukti"
                               name="bukti"
                               accept=".jpg,.jpeg,.png,.pdf"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0c2340] file:px-4 file:py-2 file:text-xs file:font-medium file:text-white hover:file:bg-[#16365f]">

                        <p class="mt-3 text-xs leading-relaxed text-slate-400">
                            Format yang diperbolehkan: JPG, JPEG, PNG, atau PDF.
                            Maksimal ukuran file 5 MB.
                        </p>
                    </div>

                    @error('bukti')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Footer Form --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-5 py-5 sm:flex-row sm:justify-end sm:px-6">

                <a href="{{ route('izin.riwayat') }}"
                   class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100">
                    Batal
                </a>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0c2340] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#16365f] focus:outline-none focus:ring-2 focus:ring-[#0c2340] focus:ring-offset-2">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-4 w-4"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M5 13l4 4L19 7" />
                    </svg>

                    Kirim Pengajuan
                </button>

            </div>
        </form>

        <p class="mt-4 text-center text-xs text-slate-400">
            Pengajuan akan tercatat setelah berhasil dikirim dan menunggu validasi Admin.
        </p>

    </div>
</div>
@endsection
