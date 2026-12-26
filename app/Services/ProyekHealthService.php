<?php

namespace App\Services;

use Illuminate\Support\Collection;

class ProyekHealthService
{
    public function hitung(Collection $proyeks): Collection
    {
        // Batas kondisi kesehatan keuangan.
        $batasKasKritis = 5_000_000;
        $batasKasMenipis = 20_000_000;

        $batasRABWaspada = 75;
        $batasRABKritis = 90;

        foreach ($proyeks as $proyek) {
            $totalPemasukan = (float) ($proyek->total_pemasukan ?? 0);

            $totalPengeluaran = (float) ($proyek->total_pengeluaran ?? 0);

            $anggaran = (float) ($proyek->anggaran ?? 0);

            // Menghitung kas tersedia.
            $kasTersedia = $totalPemasukan - $totalPengeluaran;

            // Menghitung persentase penggunaan anggaran.
            $persentasePengeluaran = $anggaran > 0
                ? ($totalPengeluaran / $anggaran) * 100
                : 0;

            // Nilai default.
            $healthStatus = 'Anggaran Belum Diatur';
            $healthLevel = 'neutral';

            // Kesehatan keuangan hanya dinilai untuk proyek berjalan.
            if ($proyek->status === 'Berjalan') {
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
            }

            // Menyimpan hasil perhitungan ke objek proyek.
            $proyek->kas_tersedia = $kasTersedia;

            $proyek->persentase_pengeluaran = round(
                $persentasePengeluaran,
                1
            );

            $proyek->health_status = $healthStatus;
            $proyek->health_level = $healthLevel;
        }

        return $proyeks;
    }
}

