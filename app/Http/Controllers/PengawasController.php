<?php

namespace App\Http\Controllers;

use App\Models\LaporanHarian;
use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengawasController extends Controller
{
    /**
     * Dashboard Pengawas.
     */
    public function dashboard()
    {
        $user = Auth::user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            abort(403, 'Data pegawai untuk akun pengawas tidak ditemukan.');
        }

        // Semua proyek aktif perusahaan dapat dilihat pengawas.
        $proyeks = Proyek::query()
            ->whereIn('status', [
                'Akan Dimulai',
                'Berjalan',
            ])
            ->latest()
            ->get();

        return view(
            'pengawas.dashboard',
            compact('pegawai', 'proyeks')
        );
    }

    /**
     * Menampilkan riwayat absensi seluruh proyek.
     */
    public function riwayatAbsensi(Request $request)
    {
        $user = Auth::user();
        $pegawai = $user->pegawai;

        if (!$pegawai) {
            abort(403, 'Data pegawai untuk akun pengawas tidak ditemukan.');
        }

        // Ambil seluruh proyek perusahaan.
        $proyeks = Proyek::query()
            ->orderBy('nama_proyek')
            ->get();

        // Query laporan harian dari seluruh proyek.
        $query = LaporanHarian::query()
            ->with([
                'proyek',
                'pegawai.jabatan',
                'absensis.pegawai.jabatan',
            ]);

        // Filter tanggal.
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        // Filter bulan.
        if ($request->filled('bulan')) {
            $tanggalBulan = \Carbon\Carbon::createFromFormat(
                'Y-m',
                $request->bulan
            );

            $query->whereYear('tanggal', $tanggalBulan->year)
                ->whereMonth('tanggal', $tanggalBulan->month);
        }

        // Filter proyek dari seluruh proyek perusahaan.
        if ($request->filled('proyek_id')) {
            $query->where('proyek_id', $request->proyek_id);
        }

        // Pagination.
        $laporan = $query
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view(
            'pengawas.riwayat-absensi',
            compact('pegawai', 'laporan', 'proyeks')
        );
    }
}
