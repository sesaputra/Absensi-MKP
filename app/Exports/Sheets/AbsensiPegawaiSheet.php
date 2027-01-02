<?php

namespace App\Exports\Sheets;

use App\Models\AbsensiKaryawan;
use App\Models\KalenderKerjaTanggal;
use App\Models\Pegawai;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AbsensiPegawaiSheet implements
    FromArray,
    WithTitle,
    WithStyles,
    WithColumnWidths,
    WithStrictNullComparison // agar angka 0 tetap tampil, tidak jadi sel kosong
{
    private const ZONA = 'Asia/Makassar';
    private const NAVY = '0C2340';
    private const ABU = 'F1F5F9';
    private const GARIS = '808080';

    // Posisi baris (diisi di array(), dipakai di styles()).
    private const BARIS_HEADER = 6;
    private const BARIS_AWAL = 7;
    private int $barisAkhir;
    private int $barisTotal;
    private int $barisRekap;
    private int $barisTtd;

    /** @var array<int, string> nomor baris => warna latar */
    private array $warnaBaris = [];

    public function __construct(
        protected Pegawai $pegawai,
        protected string $bulan
    ) {
    }

    private function namaPegawai(): string
    {
        return $this->pegawai->nama
            ?? $this->pegawai->nama_lengkap
            ?? 'Karyawan';
    }

    public function title(): string
    {
        $nama = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $this->namaPegawai());

        return mb_substr($nama ?: 'Karyawan', 0, 31);
    }

    public function array(): array
    {
        $awalBulan = Carbon::createFromFormat('!Y-m', $this->bulan, self::ZONA)
            ->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $hariIni = Carbon::today(self::ZONA);
        $rentang = [$awalBulan->toDateString(), $akhirBulan->toDateString()];
        $kunci = fn ($item) => Carbon::parse($item->tanggal, self::ZONA)->format('Y-m-d');

        $absensi = AbsensiKaryawan::with(['sesiAbsensi', 'statusIzin'])
            ->where('pegawai_id', $this->pegawai->id)
            ->whereBetween('tanggal', $rentang)
            ->get()
            ->keyBy($kunci);

        $kalender = KalenderKerjaTanggal::with('kalenderBulanan')
            ->whereBetween('tanggal', $rentang)
            ->whereHas('kalenderBulanan', fn ($q) => $q->where('status', 'published'))
            ->get()
            ->keyBy($kunci);

        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $rekap = [
            'hadir_full' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0,
            'overtime' => 0,
            'terlambat' => 0,
            'menit_terlambat' => 0,
            'menit_lembur' => 0,
        ];

        $this->warnaBaris = [];

        // ---------- Kepala laporan (baris 1-6) ----------
        $data = [
            ['LAPORAN ABSENSI KARYAWAN'],
            ['Nama Karyawan', '', $this->namaPegawai()],
            ['Periode', '', $awalBulan->copy()->locale('id')->translatedFormat('F Y')],
            ['Tanggal Cetak', '', Carbon::now(self::ZONA)->format('d/m/Y H:i') . ' WITA'],
            [''],
            [
                'No', 'Tanggal', 'Hari', 'Jenis Hari',
                'Absen Pagi', 'Validasi Pagi', 'Terlambat (Menit)',
                'Absen Sore', 'Validasi Sore', 'Lembur (Menit)',
                'Status Harian', 'Jenis Izin/Sakit', 'Status Pengajuan',
                'Keterangan',
            ],
        ];

        // ---------- Detail harian ----------
        $nomor = 1;

        foreach (CarbonPeriod::create($awalBulan, $akhirBulan) as $tanggal) {
            $key = $tanggal->format('Y-m-d');
            $catatan = $absensi->get($key);
            $hariKalender = $kalender->get($key);
            $sesi = $catatan?->sesiAbsensi ?? collect();
            $izin = $catatan?->statusIzin ?? collect();

            $pagi = $sesi->firstWhere('sesi', 'pagi');
            $sore = $sesi->firstWhere('sesi', 'sore');
            $pagiOk = $pagi?->status_validasi === 'Disetujui';
            $soreOk = $sore?->status_validasi === 'Disetujui';

            $izinOk = $izin->where('status_pengajuan', 'Disetujui');

            $jenisHari = match ($hariKalender?->jenis_hari) {
                'kerja' => 'Hari Kerja',
                'libur' => 'Libur',
                'belum_ditentukan' => 'Belum Ditentukan',
                default => 'Belum Diatur',
            };

            $status = $catatan?->status_harian ?? '-';

            if (!$catatan) {
                if ($hariKalender?->jenis_hari === 'libur') {
                    $status = 'Libur';
                } elseif ($hariKalender?->jenis_hari === 'kerja' && $tanggal->lt($hariIni)) {
                    $status = 'Alpha';
                } elseif ($tanggal->gt($hariIni)) {
                    $status = 'Belum Tiba';
                } elseif ($tanggal->isSameDay($hariIni)) {
                    $status = 'Belum Absen';
                }
            }

            // Hadir Full: kedua sesi disetujui dan absen sore minimal 17.00.
            if (
                $pagiOk && $soreOk && $sore->waktu_absen
                && Carbon::parse($sore->waktu_absen, self::ZONA)->format('H:i:s') >= '17:00:00'
            ) {
                $rekap['hadir_full']++;
            }

            if ($izinOk->contains('jenis', 'Izin')) {
                $rekap['izin']++;
            }

            if ($izinOk->contains('jenis', 'Sakit')) {
                $rekap['sakit']++;
            }

            if ($status === 'Alpha' || $status === 'Alfa') {
                $rekap['alpha']++;
            }

            // Lembur dari semua sesi yang disetujui.
            $lembur = $sesi
                ->where('status_validasi', 'Disetujui')
                ->filter(fn ($s) => (int) $s->durasi_lembur_menit > 0);

            $rekap['overtime'] += $lembur->count();
            $rekap['menit_lembur'] += (int) $lembur->sum('durasi_lembur_menit');

            // Keterlambatan: hanya sesi pagi yang sudah disetujui.
            $menitTerlambat = $pagiOk ? (int) $pagi->terlambat_menit : 0;

            if ($menitTerlambat > 0) {
                $rekap['terlambat']++;
                $rekap['menit_terlambat'] += $menitTerlambat;
            }

            $keterangan = collect([
                $hariKalender?->keterangan,
                $izin->pluck('alasan')->filter()->implode('; '),
                $pagi?->catatan_validasi,
                $sore?->catatan_validasi,
            ])->filter()->implode(' | ');

            $baris = count($data) + 1;

            if ($status === 'Alpha' || $status === 'Alfa') {
                $this->warnaBaris[$baris] = 'FEE2E2'; // merah muda
            } elseif ($izinOk->isNotEmpty()) {
                $this->warnaBaris[$baris] = 'FEF9C3'; // kuning muda
            } elseif ($jenisHari === 'Libur') {
                $this->warnaBaris[$baris] = 'E2E8F0'; // abu-abu
            }

            $data[] = [
                $nomor++,
                Date::PHPToExcel($tanggal), // tanggal asli Excel (bisa disortir/difilter)
                $namaHari[$tanggal->dayOfWeek],
                $jenisHari,
                $pagi?->waktu_absen ? Carbon::parse($pagi->waktu_absen)->format('H:i') : '-',
                $pagi?->status_validasi ?? '-',
                $menitTerlambat,
                $sore?->waktu_absen ? Carbon::parse($sore->waktu_absen)->format('H:i') : '-',
                $sore?->status_validasi ?? '-',
                (int) $lembur->sum('durasi_lembur_menit'),
                $status,
                $izin->pluck('jenis')->unique()->implode(', ') ?: '-',
                $izin->pluck('status_pengajuan')->unique()->implode(', ') ?: '-',
                $keterangan ?: '-',
            ];
        }

        $awal = self::BARIS_AWAL;
        $this->barisAkhir = count($data);

        // ---------- Baris total ----------
        $this->barisTotal = $this->barisAkhir + 1;
        $data[] = [
            'TOTAL', '', '', '', '', '',
            $rekap['menit_terlambat'],
            '', '',
            $rekap['menit_lembur'],
            '', '', '', '',
        ];

        // ---------- Rekapitulasi di bagian bawah ----------
        $data[] = [''];
        $this->barisRekap = count($data) + 1;
        $data[] = ['REKAPITULASI KEHADIRAN'];
        $data[] = ['Keterangan', '', '', 'Jumlah', 'Satuan'];
        $data[] = ['Hadir Full', '', '', $rekap['hadir_full'], 'Hari'];
        $data[] = ['Izin', '', '', $rekap['izin'], 'Hari'];
        $data[] = ['Sakit', '', '', $rekap['sakit'], 'Hari'];
        $data[] = ['Alpha', '', '', $rekap['alpha'], 'Hari'];
        $data[] = ['Terlambat', '', '', $rekap['terlambat'], 'Kejadian'];
        $data[] = ['Total Keterlambatan', '', '', $rekap['menit_terlambat'], 'Menit'];
        $data[] = ['Overtime', '', '', $rekap['overtime'], 'Kejadian'];
        $data[] = ['Total Lembur', '', '', $rekap['menit_lembur'], 'Menit'];

        // ---------- Tanda tangan ----------
        $data[] = [''];
        $this->barisTtd = count($data) + 1;
        $data[] = ['', 'Karyawan,', '', '', '', '', '', '', '', '', '', '', 'Mengetahui,'];
        $data[] = [''];
        $data[] = [''];
        $data[] = [''];
        $data[] = ['', $this->namaPegawai(), '', '', '', '', '', '', '', '', '', '', '(........................)'];

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        $header = self::BARIS_HEADER;
        $awal = self::BARIS_AWAL;
        $akhir = $this->barisAkhir;
        $total = $this->barisTotal;
        $rekap = $this->barisRekap;
        $ttd = $this->barisTtd;

        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $sheet->setShowGridlines(true); // garis kolom & baris tetap terlihat

        $isi = fn (string $warna) => [
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $warna]],
        ];
        $garis = [
            'borders' => [
                'allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => self::GARIS]],
            ],
        ];
        $judulBiru = $isi(self::NAVY) + [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
        ];

        // Judul.
        $sheet->mergeCells('A1:N1');
        $sheet->getStyle('A1:N1')->applyFromArray($judulBiru);
        $sheet->getStyle('A1')->getFont()->setSize(16);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Identitas.
        foreach ([2, 3, 4] as $r) {
            $sheet->mergeCells("A{$r}:B{$r}");
            $sheet->mergeCells("C{$r}:F{$r}");
        }
        $sheet->getStyle('A2:A4')->getFont()->setBold(true);

        // Header tabel.
        $sheet->getStyle("A{$header}:N{$header}")->applyFromArray($judulBiru + $garis);
        $sheet->getRowDimension($header)->setRowHeight(32);

        // Isi tabel.
        $sheet->getStyle("A{$awal}:N{$akhir}")->applyFromArray($garis + [
            'alignment' => ['vertical' => 'center'],
        ]);
        $sheet->getStyle("A{$awal}:M{$akhir}")->getAlignment()->setHorizontal('center');
        $sheet->getStyle("N{$awal}:N{$akhir}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("B{$awal}:B{$akhir}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');

        foreach ($this->warnaBaris as $baris => $warna) {
            $sheet->getStyle("A{$baris}:N{$baris}")->applyFromArray($isi($warna));
        }

        // Total.
        $sheet->mergeCells("A{$total}:F{$total}");
        $sheet->getStyle("A{$total}:N{$total}")->applyFromArray($isi(self::ABU) + $garis + [
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => 'center'],
        ]);

        // Rekapitulasi.
        $kepala = $rekap + 1;
        $ujung = $rekap + 9;
        $sheet->mergeCells("A{$rekap}:E{$rekap}");
        $sheet->getStyle("A{$rekap}:E{$rekap}")->applyFromArray($judulBiru);
        $sheet->getRowDimension($rekap)->setRowHeight(22);

        for ($r = $kepala; $r <= $ujung; $r++) {
            $sheet->mergeCells("A{$r}:C{$r}");
        }
        $sheet->getStyle("A{$kepala}:E{$ujung}")->applyFromArray($garis);
        $sheet->getStyle("A{$kepala}:E{$kepala}")->applyFromArray($isi(self::ABU));
        $sheet->getStyle("A{$kepala}:E{$kepala}")->getFont()->setBold(true);
        $sheet->getStyle("D{$kepala}:E{$ujung}")->getAlignment()->setHorizontal('center');
        $sheet->getStyle("D{$kepala}:D{$ujung}")->getFont()->setBold(true);

        // Tanda tangan.
        foreach ([$ttd, $ttd + 4] as $r) {
            $sheet->mergeCells("B{$r}:D{$r}");
            $sheet->mergeCells("M{$r}:N{$r}");
            $sheet->getStyle("B{$r}:N{$r}")->getAlignment()->setHorizontal('center');
        }

        // Cegah teks dari input pengguna dibaca Excel sebagai rumus.
        $selTeks = ['C2', 'B' . ($ttd + 4)];
        for ($r = $awal; $r <= $akhir; $r++) {
            $selTeks[] = "N{$r}";
        }
        foreach ($selTeks as $sel) {
            $sheet->setCellValueExplicit(
                $sel,
                (string) $sheet->getCell($sel)->getValue(),
                DataType::TYPE_STRING
            );
        }

        // Garis tepi: tipis di setiap sel, agak tebal di bingkai luar tabel.
        $sheet->getStyle('A2:F4')->applyFromArray($garis);
        $sheet->getStyle("A{$rekap}:E{$rekap}")->applyFromArray($garis);

        $bingkai = [
            'borders' => [
                'outline' => ['borderStyle' => 'medium', 'color' => ['rgb' => '000000']],
            ],
        ];
        foreach (['A2:F4', "A{$header}:N{$total}", "A{$rekap}:E{$ujung}"] as $area) {
            $sheet->getStyle($area)->applyFromArray($bingkai);
        }

        // Filter hanya pada tabel harian (baris TOTAL tidak ikut).
        $sheet->setAutoFilter("A{$header}:N{$akhir}");

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 13,
            'C' => 11,
            'D' => 17,
            'E' => 12,
            'F' => 21,
            'G' => 12,
            'H' => 12,
            'I' => 21,
            'J' => 12,
            'K' => 16,
            'L' => 17,
            'M' => 21,
            'N' => 40,
        ];
    }
}