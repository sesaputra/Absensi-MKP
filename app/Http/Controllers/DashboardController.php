<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\Proyek;
use App\Services\DashboardAlertService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(
        DashboardAlertService $alertService
    ): View {
        /*
        |--------------------------------------------------------------------------
        | Statistik Utama
        |--------------------------------------------------------------------------
        */

        $totalProyekAktif = Proyek::query()
            ->where('status', 'Berjalan')
            ->count();

        $totalProyekSelesai = Proyek::query()
            ->where('status', 'Selesai')
            ->count();

        $totalPegawai = Pegawai::query()
            ->where('status', 'aktif')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Konfigurasi Kesehatan Keuangan
        |--------------------------------------------------------------------------
        */

        $batasKasKritis = 5_000_000;
        $batasKasMenipis = 20_000_000;

        $batasRABWaspada = 75;
        $batasRABKritis = 90;

        /*
        |--------------------------------------------------------------------------
        | Proyek Aktif + Ringkasan Keuangan
        |--------------------------------------------------------------------------
        */

        $proyekAktif = Proyek::query()
            ->where('status', 'Berjalan')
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

        /*
        |--------------------------------------------------------------------------
        | Hitung Kondisi Keuangan Setiap Proyek
        |--------------------------------------------------------------------------
        */

        foreach ($proyekAktif as $proyek) {
            $totalPemasukan = (float) ($proyek->total_pemasukan ?? 0);
            $totalPengeluaran = (float) ($proyek->total_pengeluaran ?? 0);
            $anggaran = (float) ($proyek->anggaran ?? 0);

            $kasTersedia = $totalPemasukan - $totalPengeluaran;

            $persentasePengeluaran = $anggaran > 0
                ? ($totalPengeluaran / $anggaran) * 100
                : 0;

            if ($anggaran <= 0) {
                $healthStatus = 'Anggaran Belum Diatur';
                $healthLevel = 'neutral';
            } elseif ($kasTersedia < 0) {
                $healthStatus = 'Kas Negatif';
                $healthLevel = 'danger';
            } elseif ($kasTersedia <= $batasKasKritis) {
                $healthStatus = 'Dana Kritis';
                $healthLevel = 'danger';
            } elseif ($kasTersedia <= $batasKasMenipis) {
                $healthStatus = 'Dana Menipis';
                $healthLevel = 'warning';
            } elseif ($persentasePengeluaran >= $batasRABKritis) {
                $healthStatus = 'Pengeluaran Kritis';
                $healthLevel = 'danger';
            } elseif ($persentasePengeluaran >= $batasRABWaspada) {
                $healthStatus = 'Awas Menipis';
                $healthLevel = 'warning';
            } else {
                $healthStatus = 'Kas Aman';
                $healthLevel = 'safe';
            }

            $proyek->kas_tersedia = $kasTersedia;

            $proyek->persentase_pengeluaran = round(
                $persentasePengeluaran,
                1
            );

            $proyek->health_status = $healthStatus;
            $proyek->health_level = $healthLevel;
        }

        /*
        |--------------------------------------------------------------------------
        | Urutan Kesehatan Proyek
        |--------------------------------------------------------------------------
        */

        $urutanKesehatan = [
            'danger' => 1,
            'warning' => 2,
            'safe' => 3,
            'neutral' => 4,
        ];

        $proyekAktif = $proyekAktif
            ->sortBy(function ($proyek) use ($urutanKesehatan) {
                return $urutanKesehatan[$proyek->health_level] ?? 5;
            })
            ->values();

        $proyekKesehatan = $proyekAktif->take(6);

        /*
        |--------------------------------------------------------------------------
        | Statistik Kesehatan Proyek
        |--------------------------------------------------------------------------
        */

        $totalProyekKritis = $proyekAktif
            ->where('health_level', 'danger')
            ->count();

        $totalProyekDanaMenipis = $proyekAktif
            ->where('health_level', 'warning')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Data Peringatan
        |--------------------------------------------------------------------------
        |
        | Menggunakan DashboardAlertService sebagai sumber peringatan.
        |
        */

        $peringatan = $alertService->getWarnings();

        $peringatanProyek = $peringatan
            ->where('jenis', 'proyek')
            ->values();

        $totalPendingValidasi = $peringatan
            ->where('judul', 'laporan absensi menunggu validasi')
            ->sum('jumlah');

        $totalPegawaiTanpaAkun = $peringatan
            ->where('judul', 'pegawai belum memiliki akun')
            ->sum('jumlah');

        /*
        |--------------------------------------------------------------------------
        | Pegawai Terbaru
        |--------------------------------------------------------------------------
        */

        $pegawais = Pegawai::query()
            ->with('jabatan')
            ->latest()
            ->take(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Aktivitas Terbaru
        |--------------------------------------------------------------------------
        */

        $recentActivities = collect();

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return view('admin.dashboard', compact(
            'totalProyekAktif',
            'totalProyekSelesai',
            'totalPegawai',
            'totalPendingValidasi',
            'totalProyekKritis',
            'totalProyekDanaMenipis',
            'totalPegawaiTanpaAkun',
            'proyekKesehatan',
            'pegawais',
            'recentActivities',
            'peringatanProyek',
            'peringatan',
        ));
    }
}
