<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kasbon;
use App\Models\KeuanganProyek;
use App\Models\Pegawai;
use App\Models\PembayaranPiutang;
use App\Models\Piutang;
use App\Models\Proyek;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use App\Exports\LaporanKeuanganExport;
use Maatwebsite\Excel\Facades\Excel;

class KeuanganProyekController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    private function authorizeAdmin(): void
    {
        abort_unless(
            Auth::check() &&
                in_array(
                    Auth::user()->role,
                    ['admin', 'super_admin'],
                    true
                ),
            403
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI PROYEK
    |--------------------------------------------------------------------------
    */

    private function ensureProyekAktif(Proyek $proyek): void
    {
        abort_unless(
            in_array(
                $proyek->status,
                ['Akan Dimulai', 'Berjalan'],
                true
            ),
            422,
            'Proyek sudah tidak aktif.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI PERIODE PAYROLL
    |--------------------------------------------------------------------------
    */

    private function validatePayrollPeriod(
        Proyek $proyek,
        string $startDate,
        string $endDate
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Tanggal awal tidak boleh setelah tanggal akhir
        |--------------------------------------------------------------------------
        */

        if ($startDate > $endDate) {
            abort(
                422,
                'Tanggal awal periode tidak boleh setelah tanggal akhir.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Periode tidak boleh sebelum proyek dimulai
        |--------------------------------------------------------------------------
        */

        if (
            $proyek->tanggal_mulai &&
            $startDate < $proyek->tanggal_mulai->format('Y-m-d')
        ) {
            abort(
                422,
                'Tanggal awal periode upah tidak boleh sebelum tanggal mulai proyek.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Periode tidak boleh menggunakan tanggal masa depan
        |--------------------------------------------------------------------------
        */

        if ($endDate > now()->format('Y-m-d')) {
            abort(
                422,
                'Periode upah tidak boleh menggunakan tanggal yang akan datang.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PEGAWAI PROYEK
    |--------------------------------------------------------------------------
    */

    private function getPegawaiUntukProyek(
        Proyek $proyek,
        int $pegawaiId
    ): Pegawai {
        $pegawai = Pegawai::query()
            ->with('jabatan')
            ->whereKey($pegawaiId)
            ->where('status', 'aktif')
            ->first();

        abort_unless(
            $pegawai,
            422,
            'Pegawai tidak ditemukan atau sudah tidak aktif.'
        );

        /*
        |--------------------------------------------------------------------------
        | Pastikan pegawai terdaftar pada proyek
        |--------------------------------------------------------------------------
        */

        $terdaftarDiProyek = $proyek
            ->pegawais()
            ->whereKey($pegawai->id)
            ->exists();

        abort_unless(
            $terdaftarDiProyek,
            422,
            "Pegawai {$pegawai->nama} tidak terdaftar pada proyek ini."
        );

        /*
        |--------------------------------------------------------------------------
        | Pastikan memiliki jabatan
        |--------------------------------------------------------------------------
        */

        abort_unless(
            $pegawai->jabatan,
            422,
            "Pegawai {$pegawai->nama} belum memiliki jabatan."
        );

        return $pegawai;
    }

    /*
    |--------------------------------------------------------------------------
    | HITUNG PAYROLL
    |--------------------------------------------------------------------------
    |
    | Semua perhitungan dasar payroll dilakukan melalui method ini.
    |
    */

    private function hitungPayroll(
        Proyek $proyek,
        Pegawai $pegawai,
        string $startDate,
        string $endDate
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Ambil absensi yang memenuhi syarat pembayaran
        |--------------------------------------------------------------------------
        */

        $absensis = Absensi::query()
            ->where('proyek_id', $proyek->id)
            ->where('pegawai_id', $pegawai->id)
            ->whereBetween(
                'tanggal',
                [$startDate, $endDate]
            )
            ->where('status', 'Hadir')
            ->where('status_validasi', 'Disetujui')
            ->where('status_pembayaran', 'Belum Dibayar')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Hitung hari kerja
        |--------------------------------------------------------------------------
        */

        $hariFull = $absensis
            ->where('durasi', 'Full')
            ->count();

        $hariSetengah = $absensis
            ->where('durasi', 'Setengah Hari')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Ambil gaji harian
        |--------------------------------------------------------------------------
        */

        $gajiHarian = round(
            (float) ($pegawai->jabatan?->gaji_harian ?? 0),
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Hitung upah kotor
        |--------------------------------------------------------------------------
        */

        $upahKotor = round(
            ($hariFull * $gajiHarian) +
                ($hariSetengah * ($gajiHarian / 2)),
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Hitung total kasbon aktif
        |--------------------------------------------------------------------------
        */

        $totalKasbonAktif = round(
            (float) Kasbon::query()
                ->where('pegawai_id', $pegawai->id)
                ->where('proyek_id', $proyek->id)
                ->where('status', 'Belum Lunas')
                ->where('sisa_nominal', '>', 0)
                ->sum('sisa_nominal'),
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Potongan kasbon maksimal sebesar upah kotor
        |--------------------------------------------------------------------------
        */

        $potonganKasbon = round(
            min(
                $totalKasbonAktif,
                $upahKotor
            ),
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Upah bersih
        |--------------------------------------------------------------------------
        */

        $upahBersih = round(
            $upahKotor - $potonganKasbon,
            2
        );

        return [
            'pegawai' => $pegawai,

            'absensis' => $absensis,

            'hari_full' => $hariFull,

            'hari_setengah' => $hariSetengah,

            'gaji_harian' => $gajiHarian,

            'upah_kotor' => $upahKotor,

            'total_kasbon_aktif' => $totalKasbonAktif,

            'potongan_kasbon' => $potonganKasbon,

            'upah_bersih' => $upahBersih,

            'attendance_ids' => $absensis
                ->pluck('id')
                ->values(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | BAYAR KASBON FIFO
    |--------------------------------------------------------------------------
    |
    | Kasbon terlama dibayar terlebih dahulu.
    |
    */

    private function bayarKasbonFIFO(
        Proyek $proyek,
        Pegawai $pegawai,
        float $nominal
    ): void {
        if ($nominal <= 0) {
            return;
        }

        $sisaPotongan = round($nominal, 2);

        /*
        |--------------------------------------------------------------------------
        | Lock kasbon agar tidak diproses bersamaan oleh transaksi lain
        |--------------------------------------------------------------------------
        */

        $kasbons = Kasbon::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('proyek_id', $proyek->id)
            ->where('status', 'Belum Lunas')
            ->where('sisa_nominal', '>', 0)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($kasbons as $kasbon) {
            if ($sisaPotongan <= 0) {
                break;
            }

            $sisaKasbon = round(
                (float) $kasbon->sisa_nominal,
                2
            );

            $potongan = min(
                $sisaKasbon,
                $sisaPotongan
            );

            $sisaKasbonBaru = round(
                $sisaKasbon - $potongan,
                2
            );

            $kasbon->update([
                'sisa_nominal' => $sisaKasbonBaru,

                'status' => $sisaKasbonBaru <= 0
                    ? 'Lunas'
                    : 'Belum Lunas',
            ]);

            $sisaPotongan = round(
                $sisaPotongan - $potongan,
                2
            );
        }

        abort_unless(
            $sisaPotongan <= 0,
            422,
            'Potongan kasbon tidak dapat diproses secara penuh.'
        );
    }




    public function indexGlobal(Request $request): View
    {
        $this->authorizeAdmin();

        // =====================================================
        // FILTER PENCARIAN, STATUS, DAN KONDISI DANA
        // =====================================================

        $keyword = trim($request->query('search', ''));
        $status = $request->query('status');
        $kondisiDana = $request->query('kondisi_dana');

        $statusValid = [
            'Akan Dimulai',
            'Berjalan',
            'Ditunda',
            'Selesai',
        ];

        if (!in_array($status, $statusValid, true)) {
            $status = null;
        }

        $kondisiDanaValid = [
            'Kritis',
            'Menipis',
            'Aman',
        ];

        if (!in_array($kondisiDana, $kondisiDanaValid, true)) {
            $kondisiDana = null;
        }

        // =====================================================
        // QUERY PROYEK DAN TOTAL TRANSAKSI
        // =====================================================

        $query = Proyek::query()
            ->withSum([
                'keuangans as total_pemasukan' => function ($query) {
                    $query->where('tipe', 'Pemasukan');
                },
            ], 'nominal')
            ->withSum([
                'keuangans as total_pengeluaran' => function ($query) {
                    $query->where('tipe', 'Pengeluaran');
                },
            ], 'nominal');

        if ($keyword !== '') {
            $query->where('nama_proyek', 'like', "%{$keyword}%");
        }

        if ($status) {
            $query->where('status', $status);
        }

        $proyeks = $query
            ->orderByRaw("
            CASE status
                WHEN 'Berjalan' THEN 1
                WHEN 'Akan Dimulai' THEN 2
                WHEN 'Ditunda' THEN 3
                WHEN 'Selesai' THEN 4
                ELSE 5
            END
        ")
            ->orderBy('nama_proyek')
            ->get();

        // =====================================================
        // PERHITUNGAN DAN ANALISIS KEUANGAN SETIAP PROYEK
        // =====================================================

        foreach ($proyeks as $proyek) {
            $rab = max(0, (float) $proyek->anggaran);
            $pemasukan = (float) ($proyek->total_pemasukan ?? 0);
            $pengeluaran = (float) ($proyek->total_pengeluaran ?? 0);

            // -------------------------------------------------
            // PERHITUNGAN DANA
            // -------------------------------------------------

            $sisaDana = round($pemasukan - $pengeluaran, 2);

            $danaBelumDiterima = max(0, $rab - $pemasukan);

            // -------------------------------------------------
            // PERSENTASE KEUANGAN
            // -------------------------------------------------

            $persentasePencairan = $rab > 0
                ? ($pemasukan / $rab) * 100
                : 0;

            $persentasePengeluaran = $rab > 0
                ? ($pengeluaran / $rab) * 100
                : 0;

            // Persentase sisa dana dibandingkan dana yang masuk.
            $persentaseSisaDana = $pemasukan > 0
                ? ($sisaDana / $pemasukan) * 100
                : 0;

            // -------------------------------------------------
            // STATUS KONDISI KAS
            // -------------------------------------------------

            if ($sisaDana <= 0 || $pemasukan <= 0) {
                $statusDana = 'Kritis';
            } elseif ($persentaseSisaDana <= 15) {
                $statusDana = 'Kritis';
            } elseif ($persentaseSisaDana <= 30) {
                $statusDana = 'Menipis';
            } else {
                $statusDana = 'Aman';
            }

            // -------------------------------------------------
            // STATUS PENCAIRAN DANA
            // -------------------------------------------------

            if ($rab <= 0) {
                $statusPencairan = 'Belum Ditentukan';
            } elseif ($pemasukan < $rab) {
                $statusPencairan = 'Belum Penuh';
            } elseif ($pemasukan > $rab) {
                $statusPencairan = 'Melebihi RAB';
            } else {
                $statusPencairan = 'Sudah Diterima';
            }

            // -------------------------------------------------
            // SIMPAN HASIL PERHITUNGAN KE MODEL
            // -------------------------------------------------

            $proyek->total_anggaran = $rab;
            $proyek->total_pemasukan = $pemasukan;
            $proyek->total_pengeluaran = $pengeluaran;

            $proyek->sisa_dana_tersedia = $sisaDana;
            $proyek->dana_belum_diterima = $danaBelumDiterima;

            $proyek->persentase_pencairan = $persentasePencairan;
            $proyek->persentase_pengeluaran = $persentasePengeluaran;
            $proyek->persentase_sisa_dana = $persentaseSisaDana;

            $proyek->progress_pencairan = min(
                max($persentasePencairan, 0),
                100
            );

            $proyek->progress_pengeluaran = min(
                max($persentasePengeluaran, 0),
                100
            );

            $proyek->progress_sisa_dana = min(
                max($persentaseSisaDana, 0),
                100
            );

            $proyek->status_dana = $statusDana;
            $proyek->status_pencairan = $statusPencairan;
        }

        // =====================================================
        // RINGKASAN SELURUH PROYEK
        // =====================================================

        // Dihitung sebelum filter kondisi dana agar statistik
        // tetap mencakup seluruh proyek.

        $ringkasan = [
            'total_proyek' => $proyeks->count(),

            'total_anggaran' => $proyeks->sum('total_anggaran'),

            'total_pemasukan' => $proyeks->sum('total_pemasukan'),

            'total_pengeluaran' => $proyeks->sum('total_pengeluaran'),

            'sisa_dana' => $proyeks->sum('sisa_dana_tersedia'),

            'dana_belum_diterima' => $proyeks->sum('dana_belum_diterima'),

            'jumlah_dana_kritis' => $proyeks
                ->where('status_dana', 'Kritis')
                ->count(),

            'jumlah_dana_menipis' => $proyeks
                ->where('status_dana', 'Menipis')
                ->count(),

            'jumlah_dana_aman' => $proyeks
                ->where('status_dana', 'Aman')
                ->count(),

            'jumlah_pencairan_belum_penuh' => $proyeks
                ->where('status_pencairan', 'Belum Penuh')
                ->count(),
        ];

        // =====================================================
        // FILTER KONDISI DANA
        // =====================================================

        if ($kondisiDana !== null) {
            $proyeks = $proyeks
                ->where('status_dana', $kondisiDana)
                ->values();
        }

        // =====================================================
        // PRIORITAS URUTAN KONDISI KEUANGAN
        // =====================================================

        $prioritasDana = [
            'Kritis' => 1,
            'Menipis' => 2,
            'Aman' => 3,
        ];

        $proyeks = $proyeks
            ->sortBy(function ($proyek) use ($prioritasDana) {
                return $prioritasDana[$proyek->status_dana] ?? 4;
            })
            ->values();

        // =====================================================
        // JUMLAH PROYEK BERDASARKAN STATUS
        // =====================================================

        $jumlahStatus = Proyek::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // =====================================================
        // RETURN VIEW
        // =====================================================

        return view('admin.keuangan-proyek-index', compact(
            'proyeks',
            'ringkasan',
            'keyword',
            'jumlahStatus',
            'kondisiDana'
        ));
    }



    /*
    |--------------------------------------------------------------------------
    | KEUANGAN PROYEK
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request,
        Proyek $proyek
    ): View {
        $this->authorizeAdmin();

        // =====================================================
        // VALIDASI FILTER
        // =====================================================

        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:255'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
            'tipe' => [
                'nullable',
                'in:Pemasukan,Pengeluaran',
            ],
            'kategori' => ['nullable', 'string', 'max:100'],
            'metode_pembayaran' => [
                'nullable',
                'in:Cash,Transfer',
            ],
        ]);

        // =====================================================
        // AMBIL SELURUH TRANSAKSI
        // =====================================================

        $queryKeuangan = $proyek->keuangans()
            ->with([
                'kasbon.pegawai',
                'pembayaranPiutang',
            ]);

        // Data lengkap untuk perhitungan keuangan.
        $keuanganSemua = (clone $queryKeuangan)
            ->latest('tanggal')
            ->latest('id')
            ->get();

        // =====================================================
        // FILTER TRANSAKSI
        // =====================================================

        $queryFilter = clone $queryKeuangan;

        if (!empty($filters['cari'])) {
            $cari = $filters['cari'];

            $queryFilter->where(function ($query) use ($cari) {
                $query->where('keterangan', 'like', "%{$cari}%")
                    ->orWhere('kategori', 'like', "%{$cari}%");
            });
        }

        if (!empty($filters['tanggal_mulai'])) {
            $queryFilter->whereDate(
                'tanggal',
                '>=',
                $filters['tanggal_mulai']
            );
        }

        if (!empty($filters['tanggal_akhir'])) {
            $queryFilter->whereDate(
                'tanggal',
                '<=',
                $filters['tanggal_akhir']
            );
        }

        if (!empty($filters['tipe'])) {
            $queryFilter->where('tipe', $filters['tipe']);
        }

        if (!empty($filters['kategori'])) {
            $queryFilter->where('kategori', $filters['kategori']);
        }

        if (!empty($filters['metode_pembayaran'])) {
            $queryFilter->where(
                'metode_pembayaran',
                $filters['metode_pembayaran']
            );
        }

        $keuangans = $queryFilter
            ->latest('tanggal')
            ->latest('id')
            ->get();

        // Kategori diambil dari seluruh transaksi proyek,
        // bukan hanya transaksi yang sedang difilter.
        $daftarKategori = $keuanganSemua
            ->pluck('kategori')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $adaTransaksi = $keuanganSemua->isNotEmpty();

        // =====================================================
        // AMBIL DATA PIUTANG
        // =====================================================

        $piutangs = $proyek
            ->piutangs()
            ->with([
                'pembayaranPiutangs.keuanganProyek',
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $totalPiutang = round(
            (float) $piutangs->sum('nominal'),
            2
        );

        $sisaPiutang = round(
            (float) $piutangs->sum('sisa_piutang'),
            2
        );

        $piutangTerbayar = max(
            0,
            round($totalPiutang - $sisaPiutang, 2)
        );

        // =====================================================
        // 1. TOTAL ANGGARAN RAB
        // =====================================================

        $totalAnggaran = max(
            0,
            (float) $proyek->anggaran
        );

        // =====================================================
        // 2. TOTAL PEMASUKAN AKTUAL
        // =====================================================

        $totalPemasukan = (float) $keuanganSemua
            ->where('tipe', 'Pemasukan')
            ->sum('nominal');

        // =====================================================
        // 3. TOTAL PENGELUARAN AKTUAL
        // =====================================================

        $totalPengeluaran = (float) $keuanganSemua
            ->where('tipe', 'Pengeluaran')
            ->sum('nominal');

        // =====================================================
        // 4. KAS TERSEDIA
        // =====================================================

        $kasTersedia = round(
            $totalPemasukan - $totalPengeluaran,
            2
        );

        // =====================================================
        // 5. SISA PIUTANG
        // =====================================================

        $totalPiutangDibayar = round(
            $totalPiutang - $sisaPiutang,
            2
        );

        // =====================================================
        // 6. PERSENTASE PENCAIRAN DANA RAB
        // =====================================================

        $persentasePencairan = $totalAnggaran > 0
            ? round(
                ($totalPemasukan / $totalAnggaran) * 100,
                2
            )
            : 0;

        // =====================================================
        // 7. PERSENTASE PENGGUNAAN DANA RAB
        // =====================================================

        $persentasePenggunaan = $totalAnggaran > 0
            ? round(
                ($totalPengeluaran / $totalAnggaran) * 100,
                2
            )
            : 0;

        // =====================================================
        // 8. PROGRESS BAR
        // =====================================================

        $progressPencairan = min(
            max($persentasePencairan, 0),
            100
        );

        $progressPenggunaan = min(
            max($persentasePenggunaan, 0),
            100
        );

        // =====================================================
        // 9. PERSENTASE SISA DANA
        // =====================================================

        $persentaseSisaDana = $totalPemasukan > 0
            ? round(
                ($kasTersedia / $totalPemasukan) * 100,
                2
            )
            : 0;

        // =====================================================
        // 10. STATUS KAS
        // =====================================================

        if ($kasTersedia <= 0 || $totalPemasukan <= 0) {
            $statusKas = 'Kritis';
        } elseif ($persentaseSisaDana <= 15) {
            $statusKas = 'Kritis';
        } elseif ($persentaseSisaDana <= 30) {
            $statusKas = 'Waspada';
        } else {
            $statusKas = 'Aman';
        }

        // =====================================================
        // RETURN VIEW
        // =====================================================

        return view('admin.laporan-keuangan', compact(
            'proyek',
            'keuangans',
            'keuanganSemua',
            'adaTransaksi',
            'daftarKategori',
            'filters',
            'piutangs',
            'totalAnggaran',
            'totalPemasukan',
            'totalPengeluaran',
            'kasTersedia',
            'persentasePencairan',
            'persentasePenggunaan',
            'persentaseSisaDana',
            'progressPencairan',
            'progressPenggunaan',
            'totalPiutang',
            'sisaPiutang',
            'piutangTerbayar',
            'statusKas'
        ));
    }



    /*
    |--------------------------------------------------------------------------
    | STORE TRANSAKSI KEUANGAN UMUM
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        Proyek $proyek
    ): RedirectResponse {
        $this->authorizeAdmin();
        $this->ensureProyekAktif($proyek);

        /*
    |--------------------------------------------------------------------------
    | TENTUKAN JENIS AKSI
    |--------------------------------------------------------------------------
    */

        $aksi = $request->input('aksi');

        if (!in_array($aksi, [
            'termin',
            'piutang',
            'pengeluaran',
            'bayar_piutang',
        ], true)) {
            return back()
                ->withInput()
                ->with('error', 'Jenis transaksi tidak valid.');
        }

        /*
    |--------------------------------------------------------------------------
    | VALIDASI DATA BERDASARKAN JENIS AKSI
    |--------------------------------------------------------------------------
    */

        $rules = [
            'tanggal' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'nominal' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'keterangan' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];

        if (in_array($aksi, [
            'termin',
            'pengeluaran',
            'bayar_piutang',
        ], true)) {
            $rules['metode_pembayaran'] = [
                'required',
                'in:Cash,Transfer',
            ];

            $rules['nama_pihak'] = [
                'required_if:metode_pembayaran,Transfer',
                'nullable',
                'string',
                'max:150',
            ];
        }

        if ($aksi === 'pengeluaran') {
            $rules['kategori'] = [
                'required',
                'in:Belanja Bahan,Ongkos Tukang,Operasional Pegawai,Operasional Kantor,Lain-lain',
            ];

            $rules['keterangan'] = [
                'required',
                'string',
                'max:2000',
            ];
        }

        if ($aksi === 'bayar_piutang') {
            $rules['piutang_id'] = [
                'required',
                'integer',
                'exists:piutangs,id',
            ];
        }

        if (in_array($aksi, ['termin', 'pengeluaran'], true)) {
            $rules['bukti_file'] = [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ];
        }

        $data = $request->validate($rules);

        /*
    |--------------------------------------------------------------------------
    | VALIDASI TANGGAL
    |--------------------------------------------------------------------------
    */

        $tanggalTransaksi = \Carbon\Carbon::parse(
            $data['tanggal']
        )->format('Y-m-d');

        $tanggalMulaiProyek = $proyek->tanggal_mulai
            ? \Carbon\Carbon::parse(
                $proyek->tanggal_mulai
            )->format('Y-m-d')
            : null;

        // Pengeluaran tidak boleh mendahului tanggal mulai proyek.
        if (
            $aksi === 'pengeluaran' &&
            $tanggalMulaiProyek &&
            $tanggalTransaksi < $tanggalMulaiProyek
        ) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Tanggal pengeluaran tidak boleh sebelum tanggal mulai proyek.'
                );
        }

        /*
    |--------------------------------------------------------------------------
    | PERSIAPAN KETERANGAN DAN METODE PEMBAYARAN
    |--------------------------------------------------------------------------
    */

        $metodePembayaran = $data['metode_pembayaran'] ?? null;

        $keterangan = trim($data['keterangan'] ?? '');

        if ($aksi === 'termin') {
            $kategori = 'Termin';
            $labelPihak = 'Pengirim';
        } elseif ($aksi === 'pengeluaran') {
            $kategori = $data['kategori'];
            $labelPihak = 'Penerima';
        } elseif ($aksi === 'bayar_piutang') {
            $kategori = 'Pembayaran Piutang';
            $labelPihak = 'Pengirim';
        } else {
            $kategori = 'Piutang';
            $labelPihak = null;
        }

        // Nama pengirim/penerima digabungkan ke keterangan.
        if (
            $metodePembayaran === 'Transfer' &&
            !empty($data['nama_pihak'])
        ) {
            $keterangan = trim(
                $labelPihak . ': ' .
                    $data['nama_pihak'] .
                    ($keterangan !== '' ? ' | ' . $keterangan : '')
            );
        }

        // Kolom keterangan transaksi keuangan tidak boleh kosong.
        if (
            in_array($aksi, [
                'termin',
                'pengeluaran',
                'bayar_piutang',
            ], true) &&
            $keterangan === ''
        ) {
            $keterangan = $kategori;
        }

        /*
    |--------------------------------------------------------------------------
    | PROSES PENYIMPANAN
    |--------------------------------------------------------------------------
    */

        $buktiPath = null;

        try {
            DB::transaction(function () use (
                $request,
                $data,
                $aksi,
                $proyek,
                $kategori,
                $metodePembayaran,
                $keterangan,
                &$buktiPath
            ) {
                /*
            |--------------------------------------------------------------------------
            | 1. TAMBAH TERMIN
            |--------------------------------------------------------------------------
            */

                if ($aksi === 'termin') {
                    if ($request->hasFile('bukti_file')) {
                        $buktiPath = $request
                            ->file('bukti_file')
                            ->store(
                                'bukti-keuangan',
                                'public'
                            );

                        if ($buktiPath === false) {
                            throw new \RuntimeException(
                                'Bukti transaksi gagal diunggah.'
                            );
                        }
                    }

                    KeuanganProyek::create([
                        'proyek_id' => $proyek->id,
                        'kasbon_id' => null,
                        'tipe' => 'Pemasukan',
                        'kategori' => 'Termin',
                        'nominal' => $data['nominal'],
                        'tanggal' => $data['tanggal'],
                        'keterangan' => $keterangan,
                        'bukti_file' => $buktiPath,
                        'metode_pembayaran' => $metodePembayaran,
                    ]);

                    return;
                }

                /*
            |--------------------------------------------------------------------------
            | 2. TAMBAH PIUTANG
            |--------------------------------------------------------------------------
            |
            | Tidak membuat transaksi Pemasukan.
            | Piutang belum dianggap sebagai uang yang diterima.
            |
            */

                if ($aksi === 'piutang') {
                    Piutang::create([
                        'proyek_id' => $proyek->id,
                        'tanggal' => $data['tanggal'],
                        'nominal' => $data['nominal'],
                        'sisa_piutang' => $data['nominal'],
                        'status' => 'Belum Dibayar',
                        'keterangan' => $data['keterangan'] ?? null,
                    ]);

                    return;
                }

                /*
            |--------------------------------------------------------------------------
            | 3. TAMBAH PENGELUARAN
            |--------------------------------------------------------------------------
            */

                if ($aksi === 'pengeluaran') {
                    if ($request->hasFile('bukti_file')) {
                        $buktiPath = $request
                            ->file('bukti_file')
                            ->store(
                                'bukti-keuangan',
                                'public'
                            );

                        if ($buktiPath === false) {
                            throw new \RuntimeException(
                                'Bukti transaksi gagal diunggah.'
                            );
                        }
                    }

                    KeuanganProyek::create([
                        'proyek_id' => $proyek->id,
                        'kasbon_id' => null,
                        'tipe' => 'Pengeluaran',
                        'kategori' => $kategori,
                        'nominal' => $data['nominal'],
                        'tanggal' => $data['tanggal'],
                        'keterangan' => $keterangan,
                        'bukti_file' => $buktiPath,
                        'metode_pembayaran' => $metodePembayaran,
                    ]);

                    return;
                }

                /*
            |--------------------------------------------------------------------------
            | 4. CATAT PEMBAYARAN PIUTANG
            |--------------------------------------------------------------------------
            |
            | Lock data Piutang agar pembayaran bersamaan tidak
            | menyebabkan sisa piutang menjadi negatif.
            |
            */

                if ($aksi === 'bayar_piutang') {
                    $piutang = Piutang::query()
                        ->where('proyek_id', $proyek->id)
                        ->whereKey($data['piutang_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    $nominalPembayaran = round(
                        (float) $data['nominal'],
                        2
                    );

                    $sisaPiutang = round(
                        (float) $piutang->sisa_piutang,
                        2
                    );

                    abort_if(
                        $sisaPiutang <= 0,
                        422,
                        'Piutang ini sudah lunas.'
                    );

                    abort_if(
                        $nominalPembayaran > $sisaPiutang,
                        422,
                        'Nominal pembayaran melebihi sisa piutang sebesar Rp' .
                            number_format(
                                $sisaPiutang,
                                0,
                                ',',
                                '.'
                            ) . '.'
                    );

                    /*
                |--------------------------------------------------------------------------
                | Buat transaksi pemasukan aktual
                |--------------------------------------------------------------------------
                */

                    $keuangan = KeuanganProyek::create([
                        'proyek_id' => $proyek->id,
                        'kasbon_id' => null,
                        'tipe' => 'Pemasukan',
                        'kategori' => 'Pembayaran Piutang',
                        'nominal' => $nominalPembayaran,
                        'tanggal' => $data['tanggal'],
                        'keterangan' => $keterangan,
                        'bukti_file' => null,
                        'metode_pembayaran' => $metodePembayaran,
                    ]);

                    /*
                |--------------------------------------------------------------------------
                | Hubungkan pembayaran dengan Piutang
                |--------------------------------------------------------------------------
                */

                    PembayaranPiutang::create([
                        'piutang_id' => $piutang->id,
                        'keuangan_proyek_id' => $keuangan->id,
                    ]);

                    /*
                |--------------------------------------------------------------------------
                | Perbarui sisa Piutang
                |--------------------------------------------------------------------------
                */

                    $sisaBaru = round(
                        $sisaPiutang - $nominalPembayaran,
                        2
                    );

                    // Hindari angka negatif akibat pembulatan desimal.
                    $sisaBaru = max(0, $sisaBaru);

                    $piutang->update([
                        'sisa_piutang' => $sisaBaru,

                        'status' => $sisaBaru <= 0
                            ? 'Lunas'
                            : 'Dibayar Sebagian',
                    ]);
                }
            });

            /*
        |--------------------------------------------------------------------------
        | PESAN BERHASIL
        |--------------------------------------------------------------------------
        */

            $pesan = match ($aksi) {
                'termin' => 'Termin berhasil dicatat.',
                'piutang' => 'Piutang berhasil dicatat.',
                'pengeluaran' => 'Pengeluaran berhasil dicatat.',
                'bayar_piutang' => 'Pembayaran piutang berhasil dicatat.',
            };

            return redirect()
                ->route('proyek.keuangan', $proyek->id)
                ->with('success', $pesan);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($buktiPath) {
                Storage::disk('public')->delete($buktiPath);
            }

            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            if ($buktiPath) {
                Storage::disk('public')->delete($buktiPath);
            }

            throw $e;
        } catch (\Throwable $e) {
            if ($buktiPath) {
                Storage::disk('public')->delete($buktiPath);
            }

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Transaksi gagal disimpan. Silakan coba kembali.'
                );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW GAJI
    |--------------------------------------------------------------------------
    */

    public function previewGaji(
        Request $request,
        Proyek $proyek
    ) {
        $this->authorizeAdmin();
        $this->ensureProyekAktif($proyek);

        $data = $request->validate([
            'pegawai_id' => [
                'required',
                'integer',
                'exists:pegawais,id',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],
        ]);

        $this->validatePayrollPeriod(
            $proyek,
            $data['start_date'],
            $data['end_date']
        );

        $pegawai = $this->getPegawaiUntukProyek(
            $proyek,
            (int) $data['pegawai_id']
        );

        $hasil = $this->hitungPayroll(
            $proyek,
            $pegawai,
            $data['start_date'],
            $data['end_date']
        );

        return response()->json([
            'success' => true,

            'data' => [
                'pegawai_id' =>
                $pegawai->id,

                'nama' =>
                $pegawai->nama,

                'jabatan' =>
                $pegawai->jabatan->nama_jabatan,

                'gaji_harian' =>
                $hasil['gaji_harian'],

                'hari_full' =>
                $hasil['hari_full'],

                'hari_setengah' =>
                $hasil['hari_setengah'],

                'upah_kotor' =>
                $hasil['upah_kotor'],

                'total_kasbon_aktif' =>
                $hasil['total_kasbon_aktif'],

                'potongan_kasbon' =>
                $hasil['potongan_kasbon'],

                'upah_bersih' =>
                $hasil['upah_bersih'],

                'attendance_ids' =>
                $hasil['attendance_ids'],
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | BAYAR GAJI SATU PEGAWAI
    |--------------------------------------------------------------------------
    */

    public function bayarGaji(
        Request $request,
        Proyek $proyek
    ): RedirectResponse {
        $this->authorizeAdmin();
        $this->ensureProyekAktif($proyek);

        $data = $request->validate([
            'pegawai_id' => [
                'required',
                'integer',
                'exists:pegawais,id',
            ],

            'nominal' => [
                'required',
                'numeric',
                'min:0',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],

            'bukti_file' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        $this->validatePayrollPeriod(
            $proyek,
            $data['start_date'],
            $data['end_date']
        );

        $pegawai = $this->getPegawaiUntukProyek(
            $proyek,
            (int) $data['pegawai_id']
        );

        $buktiPath = null;

        try {
            DB::transaction(function () use (
                $request,
                $data,
                $proyek,
                $pegawai,
                &$buktiPath
            ) {
                /*
                |--------------------------------------------------------------------------
                | LOCK ABSENSI
                |--------------------------------------------------------------------------
                */

                $absensis = Absensi::query()
                    ->where('proyek_id', $proyek->id)
                    ->where('pegawai_id', $pegawai->id)
                    ->whereBetween(
                        'tanggal',
                        [
                            $data['start_date'],
                            $data['end_date'],
                        ]
                    )
                    ->where('status', 'Hadir')
                    ->where('status_validasi', 'Disetujui')
                    ->where('status_pembayaran', 'Belum Dibayar')
                    ->orderBy('tanggal')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                abort_if(
                    $absensis->isEmpty(),
                    422,
                    'Tidak ada absensi yang dapat dibayarkan pada periode tersebut.'
                );

                /*
                |--------------------------------------------------------------------------
                | Hitung ulang payroll
                |--------------------------------------------------------------------------
                */

                $hariFull = $absensis
                    ->where('durasi', 'Full')
                    ->count();

                $hariSetengah = $absensis
                    ->where('durasi', 'Setengah Hari')
                    ->count();

                $gajiHarian = round(
                    (float) $pegawai->jabatan->gaji_harian,
                    2
                );

                $upahKotor = round(
                    ($hariFull * $gajiHarian) +
                        ($hariSetengah * ($gajiHarian / 2)),
                    2
                );

                /*
                |--------------------------------------------------------------------------
                | LOCK KASBON
                |--------------------------------------------------------------------------
                */

                $kasbons = Kasbon::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where('proyek_id', $proyek->id)
                    ->where('status', 'Belum Lunas')
                    ->where('sisa_nominal', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $totalKasbonAktif = round(
                    (float) $kasbons->sum('sisa_nominal'),
                    2
                );

                $potonganKasbon = round(
                    min(
                        $totalKasbonAktif,
                        $upahKotor
                    ),
                    2
                );

                $upahBersih = round(
                    $upahKotor - $potonganKasbon,
                    2
                );

                $nominalDibayar = round(
                    (float) $data['nominal'],
                    2
                );

                /*
                |--------------------------------------------------------------------------
                | Tidak boleh membayar di bawah hak bersih
                |--------------------------------------------------------------------------
                */

                abort_if(
                    $nominalDibayar < $upahBersih,
                    422,
                    'Nominal pembayaran tidak boleh lebih kecil dari hak bersih pegawai.'
                );

                /*
                |--------------------------------------------------------------------------
                | Tandai absensi sudah dibayar
                |--------------------------------------------------------------------------
                |
                | PENTING:
                | Migration menggunakan "Dibayar", bukan "Sudah Dibayar".
                |
                */

                Absensi::query()
                    ->whereIn(
                        'id',
                        $absensis->pluck('id')
                    )
                    ->update([
                        'status_pembayaran' => 'Dibayar',
                    ]);

                /*
                |--------------------------------------------------------------------------
                | Bayar kasbon FIFO
                |--------------------------------------------------------------------------
                */

                $this->bayarKasbonFIFO(
                    $proyek,
                    $pegawai,
                    $potonganKasbon
                );

                /*
                |--------------------------------------------------------------------------
                | Kelebihan pembayaran menjadi kasbon baru
                |--------------------------------------------------------------------------
                */

                $kasbonBaru = round(
                    $nominalDibayar - $upahBersih,
                    2
                );

                if ($kasbonBaru > 0) {
                    Kasbon::create([
                        'pegawai_id' =>
                        $pegawai->id,

                        'proyek_id' =>
                        $proyek->id,

                        'tanggal' =>
                        now()->format('Y-m-d'),

                        'nominal' =>
                        $kasbonBaru,

                        'sisa_nominal' =>
                        $kasbonBaru,

                        'keterangan' =>
                        'Selisih pembayaran upah periode ' .
                            $data['start_date'] .
                            ' s.d. ' .
                            $data['end_date'],

                        'status' =>
                        'Belum Lunas',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Upload bukti pembayaran
                |--------------------------------------------------------------------------
                */

                if ($request->hasFile('bukti_file')) {
                    $buktiPath = $request
                        ->file('bukti_file')
                        ->store(
                            'bukti-keuangan',
                            'public'
                        );
                }

                /*
                |--------------------------------------------------------------------------
                | Catat CASH OUT aktual
                |--------------------------------------------------------------------------
                */

                KeuanganProyek::create([
                    'proyek_id' =>
                    $proyek->id,

                    'kasbon_id' =>
                    null,

                    'tipe' =>
                    'Pengeluaran',

                    'kategori' =>
                    'Upah Tukang',

                    'nominal' =>
                    $nominalDibayar,

                    'tanggal' =>
                    now()->format('Y-m-d'),

                    'keterangan' =>
                    'Pembayaran upah a.n ' .
                        $pegawai->nama .
                        ' periode ' .
                        $data['start_date'] .
                        ' s.d. ' .
                        $data['end_date'],

                    'bukti_file' =>
                    $buktiPath,
                ]);
            });

            return redirect()
                ->route(
                    'proyek.keuangan',
                    $proyek->id
                )
                ->with(
                    'success',
                    "Upah {$pegawai->nama} berhasil dibayarkan."
                );
        } catch (\Throwable $e) {
            if ($buktiPath) {
                Storage::disk('public')->delete($buktiPath);
            }

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage() ?: 'Pembayaran upah gagal diproses.'
                );
        }
    }

    /*
|--------------------------------------------------------------------------
| DAFTAR PROYEK PAYROLL
|--------------------------------------------------------------------------
*/
    public function payrollProjectIndex(): View
    {
        $proyekIds = Absensi::query()
            ->where('status', 'Hadir')
            ->where('status_validasi', 'Disetujui')
            ->where('status_pembayaran', 'Belum Dibayar')
            ->distinct()
            ->pluck('proyek_id');

        $proyeks = Proyek::query()
            ->whereIn('id', $proyekIds)
            ->whereIn('status', [
                'Akan Dimulai',
                'Berjalan',
            ])
            ->orderBy('nama_proyek')
            ->get();

        return view('admin.payroll-index', compact('proyeks'));
    }
    /*
    |--------------------------------------------------------------------------
    | HALAMAN REKAP / RINCIAN UPAH
    |--------------------------------------------------------------------------
    */


    public function payrollIndex(
        Request $request,
        Proyek $proyek
    ): View {
        $this->authorizeAdmin();
        $this->ensureProyekAktif($proyek);

        $data = $request->validate([
            'start_date' => [
                'nullable',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | Default periode = 7 hari terakhir
    |--------------------------------------------------------------------------
    |
    | Tetapi tidak boleh mundur melewati tanggal mulai proyek.
    |
    */

        $defaultStartDate = now()
            ->subDays(6)
            ->startOfDay();

        if ($proyek->tanggal_mulai) {
            $tanggalMulaiProyek = $proyek
                ->tanggal_mulai
                ->copy()
                ->startOfDay();

            if (
                $tanggalMulaiProyek
                ->greaterThan($defaultStartDate)
            ) {
                $defaultStartDate = $tanggalMulaiProyek;
            }
        }

        $startDate = $data['start_date']
            ?? $defaultStartDate->format('Y-m-d');

        $endDate = $data['end_date']
            ?? now()->format('Y-m-d');

        $this->validatePayrollPeriod(
            $proyek,
            $startDate,
            $endDate
        );

        /*
    |--------------------------------------------------------------------------
    | Cari pegawai berdasarkan absensi yang memenuhi syarat
    |--------------------------------------------------------------------------
    */

        $absensis = Absensi::query()
            ->with('pegawai.jabatan')
            ->where('proyek_id', $proyek->id)
            ->whereBetween(
                'tanggal',
                [
                    $startDate,
                    $endDate,
                ]
            )
            ->where('status', 'Hadir')
            ->where('status_validasi', 'Disetujui')
            ->where('status_pembayaran', 'Belum Dibayar')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        /*
    |--------------------------------------------------------------------------
    | Ambil pegawai unik
    |--------------------------------------------------------------------------
    */

        $pegawaiIds = $absensis
            ->pluck('pegawai_id')
            ->unique()
            ->values();

        $rekapGaji = [];

        foreach ($pegawaiIds as $pegawaiId) {
            $pegawai = $absensis
                ->firstWhere(
                    'pegawai_id',
                    $pegawaiId
                )
                ?->pegawai;

            if (!$pegawai || !$pegawai->jabatan) {
                continue;
            }

            $hasil = $this->hitungPayroll(
                $proyek,
                $pegawai,
                $startDate,
                $endDate
            );

            if (
                $hasil['attendance_ids']->isEmpty()
            ) {
                continue;
            }

            $rekapGaji[$pegawaiId] = [
                'pegawai' =>
                $pegawai,

                'hari_full' =>
                $hasil['hari_full'],

                'hari_setengah' =>
                $hasil['hari_setengah'],

                'gaji_harian' =>
                $hasil['gaji_harian'],

                'upah_kotor' =>
                $hasil['upah_kotor'],

                'total_kasbon_aktif' =>
                $hasil['total_kasbon_aktif'],

                'potongan_kasbon' =>
                $hasil['potongan_kasbon'],

                'upah_bersih' =>
                $hasil['upah_bersih'],

                'id_absensi' =>
                $hasil['attendance_ids']->all(),
            ];
        }

        /*
    |--------------------------------------------------------------------------
    | Tentukan halaman asal Payroll
    |--------------------------------------------------------------------------
    |
    | from=keuangan : kembali ke halaman Keuangan Proyek
    | from=sidebar   : kembali ke daftar Payroll
    |
    */

        $source = $request->query('from') === 'keuangan'
            ? 'keuangan'
            : 'sidebar';

        $returnUrl = $source === 'keuangan'
            ? route('proyek.keuangan', $proyek->id)
            : route('payroll.index');

        /*
    |--------------------------------------------------------------------------
    | Tampilkan halaman Payroll
    |--------------------------------------------------------------------------
    */

        return view(
            'admin.payroll',
            compact(
                'proyek',
                'rekapGaji',
                'startDate',
                'endDate',
                'source',
                'returnUrl'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | SIMPAN PEMBAYARAN GAJI MASSAL
    |--------------------------------------------------------------------------
    */

    public function payrollStore(
        Request $request,
        Proyek $proyek
    ): RedirectResponse {
        $this->authorizeAdmin();
        $this->ensureProyekAktif($proyek);

        $data = $request->validate([
            'periode_start' => [
                'required',
                'date',
            ],

            'periode_end' => [
                'required',
                'date',
                'after_or_equal:periode_start',
            ],

            'pembayaran' => [
                'required',
                'array',
                'min:1',
            ],

            'pembayaran.*.pegawai_id' => [
                'required',
                'integer',
                'exists:pegawais,id',
            ],

            'pembayaran.*.nominal' => [
                'required',
                'numeric',
                'min:0',
            ],

            'bukti_file' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        $this->validatePayrollPeriod(
            $proyek,
            $data['periode_start'],
            $data['periode_end']
        );

        $buktiPath = null;

        try {
            DB::transaction(function () use (
                $request,
                $data,
                $proyek,
                &$buktiPath
            ) {
                $pegawaiIdsDiproses = [];

                $totalCashOut = 0;

                foreach (
                    $data['pembayaran']
                    as $pembayaran
                ) {
                    $pegawaiId =
                        (int) $pembayaran['pegawai_id'];

                    /*
                    |--------------------------------------------------------------------------
                    | Cegah pegawai diproses dua kali
                    |--------------------------------------------------------------------------
                    */

                    abort_if(
                        in_array(
                            $pegawaiId,
                            $pegawaiIdsDiproses,
                            true
                        ),
                        422,
                        'Pegawai yang sama tidak boleh diproses lebih dari satu kali.'
                    );

                    $pegawaiIdsDiproses[] =
                        $pegawaiId;

                    /*
                    |--------------------------------------------------------------------------
                    | Validasi pegawai
                    |--------------------------------------------------------------------------
                    */

                    $pegawai =
                        $this->getPegawaiUntukProyek(
                            $proyek,
                            $pegawaiId
                        );

                    /*
                    |--------------------------------------------------------------------------
                    | LOCK ABSENSI
                    |--------------------------------------------------------------------------
                    */

                    $absensis = Absensi::query()
                        ->where('proyek_id', $proyek->id)
                        ->where('pegawai_id', $pegawai->id)
                        ->whereBetween(
                            'tanggal',
                            [
                                $data['periode_start'],
                                $data['periode_end'],
                            ]
                        )
                        ->where('status', 'Hadir')
                        ->where('status_validasi', 'Disetujui')
                        ->where('status_pembayaran', 'Belum Dibayar')
                        ->orderBy('tanggal')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    abort_if(
                        $absensis->isEmpty(),
                        422,
                        "Tidak ada absensi yang dapat dibayarkan untuk {$pegawai->nama}."
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Hitung ulang payroll
                    |--------------------------------------------------------------------------
                    */

                    $hariFull = $absensis
                        ->where('durasi', 'Full')
                        ->count();

                    $hariSetengah = $absensis
                        ->where('durasi', 'Setengah Hari')
                        ->count();

                    $gajiHarian = round(
                        (float) $pegawai
                            ->jabatan
                            ->gaji_harian,
                        2
                    );

                    $upahKotor = round(
                        ($hariFull * $gajiHarian) +
                            (
                                $hariSetengah *
                                ($gajiHarian / 2)
                            ),
                        2
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | LOCK KASBON
                    |--------------------------------------------------------------------------
                    */

                    $kasbons = Kasbon::query()
                        ->where('pegawai_id', $pegawai->id)
                        ->where('proyek_id', $proyek->id)
                        ->where('status', 'Belum Lunas')
                        ->where('sisa_nominal', '>', 0)
                        ->orderBy('tanggal')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $totalKasbonAktif = round(
                        (float) $kasbons->sum(
                            'sisa_nominal'
                        ),
                        2
                    );

                    $potonganKasbon = round(
                        min(
                            $totalKasbonAktif,
                            $upahKotor
                        ),
                        2
                    );

                    $upahBersih = round(
                        $upahKotor -
                            $potonganKasbon,
                        2
                    );

                    $nominalDibayar = round(
                        (float) $pembayaran['nominal'],
                        2
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Tidak boleh membayar di bawah hak bersih
                    |--------------------------------------------------------------------------
                    */

                    abort_if(
                        $nominalDibayar < $upahBersih,
                        422,
                        "Nominal pembayaran untuk {$pegawai->nama} tidak boleh lebih kecil dari hak bersih."
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Tandai absensi sebagai DIBAYAR
                    |--------------------------------------------------------------------------
                    */

                    Absensi::query()
                        ->whereIn(
                            'id',
                            $absensis->pluck('id')
                        )
                        ->update([
                            'status_pembayaran' =>
                            'Dibayar',
                        ]);

                    /*
                    |--------------------------------------------------------------------------
                    | Potong kasbon FIFO
                    |--------------------------------------------------------------------------
                    */

                    $this->bayarKasbonFIFO(
                        $proyek,
                        $pegawai,
                        $potonganKasbon
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Kelebihan pembayaran menjadi kasbon baru
                    |--------------------------------------------------------------------------
                    */

                    $kasbonBaru = round(
                        $nominalDibayar -
                            $upahBersih,
                        2
                    );

                    if ($kasbonBaru > 0) {
                        Kasbon::create([
                            'pegawai_id' =>
                            $pegawai->id,

                            'proyek_id' =>
                            $proyek->id,

                            'tanggal' =>
                            now()->format('Y-m-d'),

                            'nominal' =>
                            $kasbonBaru,

                            'sisa_nominal' =>
                            $kasbonBaru,

                            'keterangan' =>
                            'Selisih pembayaran upah periode ' .
                                $data['periode_start'] .
                                ' s.d. ' .
                                $data['periode_end'],

                            'status' =>
                            'Belum Lunas',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Akumulasi cash out aktual
                    |--------------------------------------------------------------------------
                    */

                    $totalCashOut = round(
                        $totalCashOut +
                            $nominalDibayar,
                        2
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Upload satu bukti pembayaran massal
                |--------------------------------------------------------------------------
                */

                if ($request->hasFile('bukti_file')) {
                    $buktiPath = $request
                        ->file('bukti_file')
                        ->store(
                            'bukti-keuangan',
                            'public'
                        );
                }

                /*
                |--------------------------------------------------------------------------
                | Catat satu transaksi keuangan
                |--------------------------------------------------------------------------
                */

                KeuanganProyek::create([
                    'proyek_id' =>
                    $proyek->id,

                    'kasbon_id' =>
                    null,

                    'tipe' =>
                    'Pengeluaran',

                    'kategori' =>
                    'Upah Tukang',

                    'nominal' =>
                    $totalCashOut,

                    'tanggal' =>
                    now()->format('Y-m-d'),

                    'keterangan' =>
                    'Pembayaran upah massal periode ' .
                        $data['periode_start'] .
                        ' s.d. ' .
                        $data['periode_end'],

                    'bukti_file' =>
                    $buktiPath,
                ]);
            });

            return redirect()
                ->route(
                    'proyek.keuangan',
                    $proyek->id
                )
                ->with(
                    'success',
                    'Pembayaran upah berhasil diproses dan saldo kas proyek telah diperbarui.'
                );
        } catch (\Throwable $e) {
            if ($buktiPath) {
                Storage::disk('public')->delete(
                    $buktiPath
                );
            }

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage() ?: 'Pembayaran upah gagal diproses.'
                );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UNDUH PDF LAPORAN KEUANGAN
    |--------------------------------------------------------------------------
    */


    /*
|--------------------------------------------------------------------------
| UNDUH PDF LAPORAN KEUANGAN
|--------------------------------------------------------------------------
*/

    public function unduhPdf(Proyek $proyek)
    {
        $this->authorizeAdmin();

        $keuangans = $proyek
            ->keuangans()
            ->with('kasbon.pegawai')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $totalAnggaran = (float) ($proyek->anggaran ?? 0);

        $totalPemasukan = (float) $keuangans
            ->where('tipe', 'Pemasukan')
            ->sum('nominal');

        $totalPengeluaran = (float) $keuangans
            ->where('tipe', 'Pengeluaran')
            ->sum('nominal');

        $kasTersedia = round(
            $totalPemasukan - $totalPengeluaran,
            2
        );

        $tanggal = now()
            ->locale('id')
            ->translatedFormat('d F Y');

        $pdf = Pdf::loadView(
            'pdf.laporan-keuangan',
            compact(
                'proyek',
                'keuangans',
                'totalAnggaran',
                'totalPemasukan',
                'totalPengeluaran',
                'kasTersedia',
                'tanggal'
            )
        );

        return $pdf->download(
            'laporan-keuangan-' .
                \Illuminate\Support\Str::slug($proyek->nama_proyek) .
                '.pdf'
        );
    }


    /**
     * Memperbarui transaksi pemasukan atau pengeluaran biasa.
     *
     * Pembayaran upah dan transaksi kasbon tidak dapat diedit
     * melalui method ini karena memiliki dampak pada proses lain.
     */

    public function update(
        Request $request,
        Proyek $proyek,
        int $transaksi
    ): RedirectResponse {
        $this->authorizeAdmin();
        $this->ensureProyekAktif($proyek);

        /*
    |--------------------------------------------------------------------------
    | AMBIL TRANSAKSI YANG BOLEH DIEDIT
    |--------------------------------------------------------------------------
    */

        $keuangan = $proyek->keuangans()
            ->whereNull('kasbon_id')
            ->whereNotIn('kategori', [
                'Upah Tukang',
                'Kasbon Tukang',
            ])
            ->whereDoesntHave('pembayaranPiutang')
            ->whereKey($transaksi)
            ->firstOrFail();

        /*
    |--------------------------------------------------------------------------
    | NORMALISASI INPUT
    |--------------------------------------------------------------------------
    */

        $request->merge([
            'nominal' => $request->input('nominal') === ''
                ? null
                : $request->input('nominal'),

            'nama_pihak' => trim(
                (string) $request->input('nama_pihak', '')
            ),

            'keterangan' => trim(
                (string) $request->input('keterangan', '')
            ),
        ]);

        /*
    |--------------------------------------------------------------------------
    | VALIDASI INPUT
    |--------------------------------------------------------------------------
    */

        $tanggalRules = [
            'required',
            'date',
            'before_or_equal:' . now()->toDateString(),
        ];

        if ($proyek->tanggal_mulai) {
            $tanggalRules[] = 'after_or_equal:' .
                \Carbon\Carbon::parse(
                    $proyek->tanggal_mulai
                )->format('Y-m-d');
        }

        $rules = [
            'nominal' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'tanggal' => $tanggalRules,

            'keterangan' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'metode_pembayaran' => [
                'required',
                'in:Cash,Transfer',
            ],

            'nama_pihak' => [
                'required_if:metode_pembayaran,Transfer',
                'nullable',
                'string',
                'max:150',
            ],

            'bukti_file' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ];

        if ($keuangan->tipe === 'Pengeluaran') {
            $rules['kategori'] = [
                'required',
                'in:Belanja Bahan,Ongkos Tukang,Operasional Pegawai,Operasional Kantor,Lain-lain',
            ];
        }

        $validated = $request->validate($rules);

        /*
    |--------------------------------------------------------------------------
    | TENTUKAN KATEGORI DAN LABEL PIHAK
    |--------------------------------------------------------------------------
    */

        if ($keuangan->tipe === 'Pemasukan') {
            $kategori = 'Termin';
            $labelPihak = 'Pengirim';
        } else {
            $kategori = $validated['kategori'];
            $labelPihak = 'Penerima';
        }

        /*
    |--------------------------------------------------------------------------
    | SUSUN KETERANGAN
    |--------------------------------------------------------------------------
    |
    | Nama pihak tetap disimpan dalam kolom keterangan.
    | Contoh:
    | Pengirim: PT ABC | Pembayaran termin pertama
    | Penerima: Toko Bangunan XYZ | Pembelian material
    |
    */

        $keterangan = trim(
            $validated['keterangan'] ?? ''
        );

        // Bersihkan prefix nama pihak lama jika ikut terkirim.
        $keterangan = preg_replace(
            '/^(Pengirim|Penerima):\s*[^|]*(\s*\|\s*)?/i',
            '',
            $keterangan
        );

        $keterangan = trim($keterangan);

        if ($validated['metode_pembayaran'] === 'Transfer') {
            $namaPihak = trim(
                $validated['nama_pihak']
            );

            $keterangan = $labelPihak . ': ' . $namaPihak .
                ($keterangan !== '' ? ' | ' . $keterangan : '');
        }

        if ($keterangan === '') {
            $keterangan = $kategori;
        }

        /*
    |--------------------------------------------------------------------------
    | SIMPAN PERUBAHAN
    |--------------------------------------------------------------------------
    */

        $fileLama = $keuangan->bukti_file;
        $fileBaru = null;

        try {
            DB::transaction(function () use (
                $request,
                $validated,
                $keuangan,
                $kategori,
                $keterangan,
                &$fileBaru
            ) {
                /*
            |--------------------------------------------------------------------------
            | UPLOAD BUKTI BARU
            |--------------------------------------------------------------------------
            */

                if ($request->hasFile('bukti_file')) {
                    $fileBaru = $request
                        ->file('bukti_file')
                        ->store(
                            'bukti-keuangan',
                            'public'
                        );

                    if ($fileBaru === false) {
                        throw new \RuntimeException(
                            'Bukti transaksi gagal diunggah.'
                        );
                    }
                }

                /*
            |--------------------------------------------------------------------------
            | PERBARUI DATA TRANSAKSI
            |--------------------------------------------------------------------------
            */

                $keuangan->kategori = $kategori;

                $keuangan->nominal = $validated['nominal'];

                $keuangan->tanggal = $validated['tanggal'];

                $keuangan->keterangan = $keterangan;

                $keuangan->metode_pembayaran =
                    $validated['metode_pembayaran'];

                if ($fileBaru !== null) {
                    $keuangan->bukti_file = $fileBaru;
                }

                $keuangan->save();
            });
        } catch (\Throwable $e) {
            /*
        |--------------------------------------------------------------------------
        | HAPUS FILE BARU JIKA PENYIMPANAN GAGAL
        |--------------------------------------------------------------------------
        */

            if ($fileBaru !== null) {
                Storage::disk('public')->delete($fileBaru);
            }

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Transaksi gagal diperbarui. Silakan coba kembali.'
                );
        }

        /*
    |--------------------------------------------------------------------------
    | HAPUS BUKTI LAMA SETELAH BERHASIL
    |--------------------------------------------------------------------------
    */

        if ($fileBaru !== null && $fileLama) {
            Storage::disk('public')->delete($fileLama);
        }

        /*
    |--------------------------------------------------------------------------
    | REDIRECT
    |--------------------------------------------------------------------------
    */

        return redirect()
            ->route('proyek.keuangan', $proyek->id)
            ->with(
                'success',
                'Transaksi berhasil diperbarui.'
            );
    }

    public function unduhExcel(Proyek $proyek)
    {
        $namaFile = 'Laporan_Keuangan_' . str_replace(
            [' ', '/', '\\'],
            '_',
            $proyek->nama_proyek
        ) . '.xlsx';

        return Excel::download(
            new LaporanKeuanganExport($proyek),
            $namaFile
        );
    }
}
