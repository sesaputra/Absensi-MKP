<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kasbon;
use App\Models\KeuanganProyek;
use App\Models\Pegawai;
use App\Models\Proyek;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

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

            $sisaDana = $pemasukan - $pengeluaran;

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

            // -------------------------------------------------
            // STATUS KONDISI KAS
            // -------------------------------------------------

            if ($sisaDana < 5000000) {
                $statusDana = 'Kritis';
            } elseif ($sisaDana < 20000000) {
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

            $proyek->progress_pencairan = min(
                max($persentasePencairan, 0),
                100
            );

            $proyek->progress_pengeluaran = min(
                max($persentasePengeluaran, 0),
                100
            );

            $proyek->status_dana = $statusDana;
            $proyek->status_pencairan = $statusPencairan;
        }

        // =====================================================
        // RINGKASAN SELURUH PROYEK
        // =====================================================

        // Ringkasan dihitung sebelum filter kondisi dana
        // agar nilainya tidak berubah ketika filter kondisi dipilih.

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

        $keuangans = $proyek
            ->keuangans()
            ->with('kasbon.pegawai')
            ->latest('tanggal')
            ->latest('id')
            ->get();

        $totalAnggaran = (float) $proyek->anggaran;

        $totalPemasukan = (float) $keuangans
            ->where('tipe', 'Pemasukan')
            ->sum('nominal');

        $totalPengeluaran = (float) $keuangans
            ->where('tipe', 'Pengeluaran')
            ->sum('nominal');

        /*
        |--------------------------------------------------------------------------
        | Saldo kas aktual
        |--------------------------------------------------------------------------
        */

        $kasTersedia = round(
            $totalPemasukan - $totalPengeluaran,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Persentase penggunaan berdasarkan pemasukan aktual
        |--------------------------------------------------------------------------
        */

        $persentasePenggunaan = $totalPemasukan > 0
            ? round(
                ($totalPengeluaran / $totalPemasukan) * 100,
                2
            )
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Status kondisi kas
        |--------------------------------------------------------------------------
        */

        if ($kasTersedia <= 5_000_000) {
            $statusKas = 'Kritis';
        } elseif ($kasTersedia <= 20_000_000) {
            $statusKas = 'Waspada';
        } else {
            $statusKas = 'Aman';
        }

        return view(
            'admin.laporan-keuangan',
            compact(
                'proyek',
                'keuangans',
                'totalAnggaran',
                'totalPemasukan',
                'totalPengeluaran',
                'kasTersedia',
                'persentasePenggunaan',
                'statusKas'
            )
        );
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

        $data = $request->validate([
            'tipe' => [
                'required',
                'in:Pemasukan,Pengeluaran',
            ],

            'kategori' => [
                'required',
                'string',
                'max:255',
            ],

            'nominal' => [
                'required',
                'numeric',
                'min:0.01',
            ],

            'tanggal' => [
                'required',
                'date',
            ],

            'keterangan' => [
                'required',
                'string',
                'max:2000',
            ],

            'bukti_file' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | Validasi tanggal transaksi
    |--------------------------------------------------------------------------
    |
    | Pemasukan termin boleh dicatat sebelum proyek dimulai.
    | Pengeluaran tidak boleh dicatat sebelum tanggal mulai proyek.
    | Semua transaksi dilarang menggunakan tanggal masa depan.
    |
    */

        $tanggalTransaksi = \Carbon\Carbon::parse(
            $data['tanggal']
        )->format('Y-m-d');

        $tanggalHariIni = now()->format('Y-m-d');

        $tanggalMulaiProyek = $proyek->tanggal_mulai
            ? \Carbon\Carbon::parse(
                $proyek->tanggal_mulai
            )->format('Y-m-d')
            : null;

        // Semua transaksi tidak boleh menggunakan tanggal masa depan.
        if ($tanggalTransaksi > $tanggalHariIni) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Tanggal transaksi tidak boleh menggunakan tanggal yang akan datang.'
                );
        }

        // Pengeluaran tidak boleh mendahului tanggal mulai proyek.
        if (
            $data['tipe'] === 'Pengeluaran' &&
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

        // Pemasukan selalu menggunakan kategori Termin Klien.
        if ($data['tipe'] === 'Pemasukan') {
            $data['kategori'] = 'Termin Klien';
        }

        $buktiPath = null;

        try {
            DB::transaction(function () use (
                $request,
                $data,
                $proyek,
                &$buktiPath
            ) {
                // Upload bukti transaksi jika tersedia.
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

                // Simpan transaksi keuangan.
                KeuanganProyek::create([
                    'proyek_id' => $proyek->id,
                    'kasbon_id' => null,
                    'tipe' => $data['tipe'],
                    'kategori' => $data['kategori'],
                    'nominal' => $data['nominal'],
                    'tanggal' => $data['tanggal'],
                    'keterangan' => $data['keterangan'],
                    'bukti_file' => $buktiPath,
                ]);
            });

            return redirect()
                ->route('proyek.keuangan', $proyek->id)
                ->with(
                    'success',
                    'Transaksi keuangan berhasil dicatat.'
                );
        } catch (\Throwable $e) {
            if ($buktiPath !== null) {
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
    ) {
        $this->authorizeAdmin();

        $this->ensureProyekAktif($proyek);

        // Pastikan transaksi milik proyek ini dan bukan transaksi sistem.
        $keuangan = $proyek->keuangans()
            ->whereNull('kasbon_id')
            ->whereNotIn('kategori', [
                'Upah Tukang',
                'Kasbon Tukang',
            ])
            ->whereKey($transaksi)
            ->firstOrFail();

        // Normalisasi nominal jika dikirim sebagai string angka.
        // Jangan menggunakan format seperti "Rp 1.500.000" pada input.
        $request->merge([
            'nominal' => $request->input('nominal') === ''
                ? null
                : $request->input('nominal'),
        ]);

        $validated = $request->validate([
            'kategori' => [
                \Illuminate\Validation\Rule::requiredIf(
                    $keuangan->tipe === 'Pengeluaran'
                ),
                'nullable',
                'string',
                'max:100',
                \Illuminate\Validation\Rule::notIn([
                    'Upah Tukang',
                    'Kasbon Tukang',
                ]),
            ],

            'nominal' => [
                'required',
                'integer',
                'min:1',
            ],

            'tanggal' => [
                'required',
                'date',
                'after_or_equal:' . \Carbon\Carbon::parse(
                    $proyek->tanggal_mulai
                )->format('Y-m-d'),
                'before_or_equal:' . now()->toDateString(),
            ],

            'keterangan' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'bukti_file' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        $fileLama = $keuangan->bukti_file;
        $fileBaru = null;

        try {
            // Simpan bukti baru jika pengguna memilih file pengganti.
            if ($request->hasFile('bukti_file')) {
                $fileBaru = $request->file('bukti_file')
                    ->store('bukti-keuangan', 'public');

                if ($fileBaru === false) {
                    throw new \RuntimeException(
                        'Bukti transaksi gagal diunggah.'
                    );
                }
            }

            // Pemasukan selalu menggunakan kategori Termin Klien.
            if ($keuangan->tipe === 'Pemasukan') {
                $keuangan->kategori = 'Termin Klien';
            } else {
                $keuangan->kategori = $validated['kategori'];
            }

            // Perbarui informasi transaksi.
            $keuangan->nominal = $validated['nominal'];
            $keuangan->tanggal = $validated['tanggal'];
            $keuangan->keterangan = $validated['keterangan'] ?? null;

            // Bukti lama tetap digunakan jika tidak ada file pengganti.
            if ($fileBaru !== null) {
                $keuangan->bukti_file = $fileBaru;
            }

            $keuangan->save();
        } catch (\Throwable $e) {
            // Hapus file baru jika penyimpanan transaksi gagal.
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

        // Hapus bukti lama hanya setelah transaksi berhasil disimpan.
        if ($fileBaru !== null && $fileLama) {
            Storage::disk('public')->delete($fileLama);
        }

        return redirect()
            ->route('proyek.keuangan', $proyek->id)
            ->with('success', 'Transaksi berhasil diperbarui.');
    }
}
