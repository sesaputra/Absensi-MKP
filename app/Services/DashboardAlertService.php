<?php

namespace App\Services;

use App\Models\LaporanHarian;
use App\Models\Pegawai;
use App\Models\Proyek;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DashboardAlertService
{
    /**
     * Mengambil seluruh peringatan aktif sesuai role pengguna.
     */
    public function getWarnings(): Collection
    {
        $peringatan = collect();

        $role = Auth::user()?->role;

        /*
        |--------------------------------------------------------------------------
        | Peringatan Keuangan Proyek
        |--------------------------------------------------------------------------
        |
        | Hanya Super Admin yang dapat melihat informasi keuangan proyek.
        |
        */

        if ($role === 'super_admin') {
            $peringatan = $peringatan->merge(
                $this->getProjectWarnings()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Peringatan Administratif
        |--------------------------------------------------------------------------
        |
        | Super Admin dan Admin dapat melihat peringatan administratif.
        |
        */

        if (in_array($role, ['super_admin', 'admin'], true)) {
            $peringatan = $peringatan->merge(
                $this->getAdministrativeWarnings()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Urutkan Berdasarkan Prioritas
        |--------------------------------------------------------------------------
        */

        return $peringatan
            ->sortBy('prioritas')
            ->values();
    }

    /**
     * Mengambil peringatan kondisi keuangan proyek.
     */
    private function getProjectWarnings(): Collection
    {
        $batasKasKritis = 5_000_000;
        $batasKasMenipis = 20_000_000;

        $batasRABWaspada = 75;
        $batasRABKritis = 90;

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
            ->get();

        foreach ($proyekAktif as $proyek) {
            $totalPemasukan = (float) ($proyek->total_pemasukan ?? 0);
            $totalPengeluaran = (float) ($proyek->total_pengeluaran ?? 0);
            $anggaran = (float) ($proyek->anggaran ?? 0);

            $kasTersedia = $totalPemasukan - $totalPengeluaran;

            $persentasePengeluaran = $anggaran > 0
                ? ($totalPengeluaran / $anggaran) * 100
                : 0;

            /*
            |--------------------------------------------------------------------------
            | Tentukan Kondisi Keuangan
            |--------------------------------------------------------------------------
            */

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

            $proyek->health_status = $healthStatus;
            $proyek->health_level = $healthLevel;
        }

        /*
        |--------------------------------------------------------------------------
        | Urutan Peringatan
        |--------------------------------------------------------------------------
        */

        $urutanPeringatan = [
            'Kas Negatif' => 1,
            'Dana Kritis' => 2,
            'Pengeluaran Kritis' => 3,
            'Dana Menipis' => 4,
            'Awas Menipis' => 5,
        ];

        return $proyekAktif
            ->filter(function ($proyek) {
                return in_array($proyek->health_level, [
                    'danger',
                    'warning',
                ]);
            })
            ->sortBy(function ($proyek) use ($urutanPeringatan) {
                return $urutanPeringatan[$proyek->health_status] ?? 99;
            })
            ->map(function ($proyek) {
                $isDanger = $proyek->health_level === 'danger';

                return [
                    'jenis' => 'proyek',
                    'jumlah' => 1,
                    'judul' => $proyek->health_status,
                    'deskripsi' => $proyek->nama_proyek,
                    'url' => route('proyek.show', [
                        'proyek' => $proyek->id,
                    ]),
                    'prioritas' => $isDanger ? 1 : 2,
                    'hover' => $isDanger
                        ? 'hover:bg-rose-50/50'
                        : 'hover:bg-amber-50/50',
                    'warnaIkon' => $isDanger
                        ? 'bg-rose-50 text-rose-600'
                        : 'bg-amber-50 text-amber-600',
                    'warnaAksi' => $isDanger
                        ? 'text-rose-600'
                        : 'text-amber-600',
                    'aksi' => 'Lihat Detail',
                    'ikon' => 'M10.3 4.2a2 2 0 0 1 3.4 0l7 12.1A2 2 0 0 1 19 19.3H5a2 2 0 0 1-1.7-3l7-12.1ZM12 9v4M12 16.5h.01',
                ];
            })
            ->values();
    }

    /**
     * Mengambil peringatan administratif.
     */
    private function getAdministrativeWarnings(): Collection
    {
        $peringatan = collect();

        /*
        |--------------------------------------------------------------------------
        | Laporan Absensi Menunggu Validasi
        |--------------------------------------------------------------------------
        */

        $totalPendingValidasi = LaporanHarian::query()
            ->where('status_validasi', 'Menunggu Persetujuan')
            ->count();

        if ($totalPendingValidasi > 0) {
            $peringatan->push([
                'jenis' => 'administratif',
                'jumlah' => $totalPendingValidasi,
                'judul' => 'laporan absensi menunggu validasi',
                'deskripsi' => 'Periksa laporan absensi sebelum disetujui.',
                'url' => route('admin.absensi.index'),
                'prioritas' => 3,
                'hover' => 'hover:bg-blue-50/50',
                'warnaIkon' => 'bg-blue-50 text-blue-600',
                'warnaAksi' => 'text-blue-600',
                'aksi' => 'Periksa',
                'ikon' => 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1Z',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Pegawai Aktif Tanpa Akun
        |--------------------------------------------------------------------------
        */

        $totalPegawaiTanpaAkun = Pegawai::query()
            ->where('status', 'aktif')
            ->whereNull('user_id')
            ->count();

        if ($totalPegawaiTanpaAkun > 0) {
            $peringatan->push([
                'jenis' => 'administratif',
                'jumlah' => $totalPegawaiTanpaAkun,
                'judul' => 'pegawai belum memiliki akun',
                'deskripsi' => 'Buat akun jika pegawai tersebut membutuhkan akses sistem.',
                'url' => route('pegawai.index'),
                'prioritas' => 4,
                'hover' => 'hover:bg-amber-50/50',
                'warnaIkon' => 'bg-amber-50 text-amber-600',
                'warnaAksi' => 'text-amber-600',
                'aksi' => 'Kelola',
                'ikon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-3h6m-3-3v6',
            ]);
        }

        return $peringatan;
    }
}
