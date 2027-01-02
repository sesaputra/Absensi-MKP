<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Services\ProyekHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProyekController extends Controller
{
    /**
     * Memastikan user memiliki hak akses admin.
     */
    private function authorizeAdmin(): void
    {
        abort_unless(
            Auth::check() &&
                in_array(Auth::user()->role, ['admin', 'super_admin']),
            403
        );
    }

    /**
     * Menampilkan daftar proyek.
     */
    public function index(
        ProyekHealthService $proyekHealthService
    ): View {
        $this->authorizeAdmin();

        $proyeks = Proyek::query()
            ->withSum([
                'keuangans as total_pemasukan' => function ($query) {
                    $query->where('tipe', 'Pemasukan');
                },
            ], 'nominal')
            ->withSum([
                'keuangans as total_pengeluaran' => function ($query) {
                    $query->where('tipe', 'Pengeluaran');
                },
            ], 'nominal')
            ->latest()
            ->get();

        // Menghitung kesehatan keuangan setiap proyek.
        $proyeks = $proyekHealthService->hitung($proyeks);

        return view(
            'admin.manajemen-proyek',
            compact('proyeks')
        );
    }

    /**
     * Menyimpan proyek baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $dataProyek = $request->validate([
            'nama_proyek' => [
                'required',
                'string',
                'max:255',
            ],

            'nama_pemilik' => [
                'nullable',
                'string',
                'max:255',
            ],

            'kontak_pemilik' => [
                'nullable',
                'string',
                'max:255',
            ],

            'lokasi' => [
                'required',
                'string',
                'max:255',
            ],

            'tanggal_mulai' => [
                'required',
                'date',
            ],

            'estimasi_selesai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],

            'anggaran' => [
                'required',
                'numeric',
                'min:0',
            ],

            'status' => [
                'required',
                'in:Akan Dimulai,Berjalan,Ditunda,Selesai',
            ],

            'gambar' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg',
                'max:2048',
            ],
        ]);

        if ($request->hasFile('gambar')) {
            $dataProyek['gambar'] = $request
                ->file('gambar')
                ->store('gambar_proyek', 'public');
        }

        Proyek::create($dataProyek);

        return back()->with(
            'success',
            'Proyek baru berhasil ditambahkan.'
        );
    }

    /**
     * Menampilkan detail proyek.
     */
    public function show(Proyek $proyek): View
    {
        $this->authorizeAdmin();

        $proyek->load([
            'itemPekerjaans',
        ]);

        return view(
            'admin.detail-manajemen-proyek',
            compact('proyek')
        );
    }

    /**
     * Memperbarui data proyek.
     */
    public function update(
        Request $request,
        Proyek $proyek
    ): RedirectResponse {
        $this->authorizeAdmin();

        $dataUpdate = $request->validate([
            'nama_proyek' => [
                'required',
                'string',
                'max:255',
            ],

            'nama_pemilik' => [
                'nullable',
                'string',
                'max:255',
            ],

            'kontak_pemilik' => [
                'nullable',
                'string',
                'max:255',
            ],

            'lokasi' => [
                'required',
                'string',
                'max:255',
            ],

            'tanggal_mulai' => [
                'required',
                'date',
            ],

            'estimasi_selesai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],

            'anggaran' => [
                'required',
                'numeric',
                'min:0',
            ],

            'status' => [
                'required',
                'in:Akan Dimulai,Berjalan,Ditunda,Selesai',
            ],

            'gambar' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg',
                'max:2048',
            ],
        ]);

        if ($request->hasFile('gambar')) {
            // Hapus gambar lama jika tersedia.
            if (
                $proyek->gambar &&
                Storage::disk('public')->exists($proyek->gambar)
            ) {
                Storage::disk('public')->delete(
                    $proyek->gambar
                );
            }

            // Simpan gambar baru.
            $dataUpdate['gambar'] = $request
                ->file('gambar')
                ->store('gambar_proyek', 'public');
        }

        $proyek->update($dataUpdate);

        return back()->with(
            'success',
            'Data proyek berhasil diperbarui.'
        );
    }

    /**
     * Menghapus proyek.
     */
    public function destroy(
        Proyek $proyek
    ): RedirectResponse {
        $this->authorizeAdmin();

        // Hapus gambar proyek jika tersedia.
        if (
            $proyek->gambar &&
            Storage::disk('public')->exists($proyek->gambar)
        ) {
            Storage::disk('public')->delete(
                $proyek->gambar
            );
        }

        $proyek->delete();

        return redirect()
            ->route('proyek.index')
            ->with(
                'success',
                'Proyek berhasil dihapus.'
            );
    }
}
