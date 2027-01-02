<?php

namespace App\Exports;

use App\Models\Proyek;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class LaporanKeuanganExport implements FromView, WithEvents
{
    protected Proyek $proyek;

    public function __construct(Proyek $proyek)
    {
        $this->proyek = $proyek;
    }

    public function view(): View
    {
        $proyek = $this->proyek;

        $keuangans = $proyek->keuangans()
            ->latest('tanggal')
            ->latest('id')
            ->get();

        $totalPemasukan = (float) $keuangans
            ->where('tipe', 'Pemasukan')
            ->sum('nominal');

        $totalPengeluaran = (float) $keuangans
            ->where('tipe', 'Pengeluaran')
            ->sum('nominal');

        $sisaDana = $totalPemasukan - $totalPengeluaran;

        return view('exports.laporan-keuangan', [
            'proyek' => $proyek,
            'keuangans' => $keuangans,
            'totalAnggaran' => (float) $proyek->anggaran,
            'totalPemasukan' => $totalPemasukan,
            'totalPengeluaran' => $totalPengeluaran,
            'sisaDana' => $sisaDana,
        ]);
    }


    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Lebar kolom
                $widths = [
                    'A' => 7,
                    'B' => 15,
                    'C' => 16,
                    'D' => 19,
                    'E' => 22,
                    'F' => 38,
                    'G' => 20,
                    'H' => 20,
                ];

                foreach ($widths as $column => $width) {
                    $sheet->getColumnDimension($column)
                        ->setWidth($width);
                }

                // Format mata uang Rupiah
                $currencyFormat = '"Rp" #,##0;[Red]-"Rp" #,##0';

                $sheet->getStyle('B8:B9')
                    ->getNumberFormat()
                    ->setFormatCode($currencyFormat);

                $sheet->getStyle('F8:F9')
                    ->getNumberFormat()
                    ->setFormatCode($currencyFormat);

                $sheet->getStyle('G13:H' . $sheet->getHighestRow())
                    ->getNumberFormat()
                    ->setFormatCode($currencyFormat);

                // Perataan isi
                $sheet->getStyle('A1:H' . $sheet->getHighestRow())
                    ->getAlignment()
                    ->setVertical('center');

                $sheet->getStyle('A12:H' . $sheet->getHighestRow())
                    ->getAlignment()
                    ->setWrapText(true);

                // Tinggi baris
                $sheet->getRowDimension(1)->setRowHeight(25);
                $sheet->getRowDimension(2)->setRowHeight(22);
                $sheet->getRowDimension(12)->setRowHeight(32);

                // Border sederhana untuk tabel transaksi
                $sheet->getStyle('A12:H' . $sheet->getHighestRow())
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(
                        \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
                    );

                // Pengaturan cetak
                $sheet->getPageSetup()->setOrientation(
                    \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
                );

                $sheet->getPageSetup()->setPaperSize(
                    \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4
                );

                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
                $sheet->getPageSetup()->setFitToPage(true);

                $sheet->getPageMargins()->setTop(0.5);
                $sheet->getPageMargins()->setBottom(0.5);
                $sheet->getPageMargins()->setLeft(0.3);
                $sheet->getPageMargins()->setRight(0.3);
            },
        ];
    }
}
