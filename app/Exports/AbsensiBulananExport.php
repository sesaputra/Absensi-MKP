<?php

namespace App\Exports;

use App\Exports\Sheets\AbsensiPegawaiSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AbsensiBulananExport implements Export, WithMultipleSheets
{
    protected Collection $pegawai;

    protected string $bulan;

    public function __construct(Collection $pegawai, string $bulan)
    {
        $this->pegawai = $pegawai;
        $this->bulan = $bulan;
    }

    public function sheets(): array
    {
        $sheets = [];

        foreach ($this->pegawai as $pegawai) {
            $sheets[] = new AbsensiPegawaiSheet(
                $pegawai,
                $this->bulan
            );
        }

        return $sheets;
    }
}