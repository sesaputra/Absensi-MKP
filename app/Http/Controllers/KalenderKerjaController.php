<?php

namespace App\Http\Controllers;

use App\Models\KalenderKerjaBulanan;
use App\Models\KalenderKerjaTanggal;
use App\Models\RiwayatPerubahanKalender;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class KalenderKerjaController extends Controller
{
    /**
     * Memastikan pengguna adalah Admin atau Super Admin.
     */
    private function authorizeAdmin(): void
    {
        $user = Auth::user();

        abort_unless(
            $user && in_array($user->role, ['admin', 'super_admin']),
            403,
            'Anda tidak memiliki akses untuk mengelola kalender kerja.'
        );
    }

    /**
     * Halaman daftar kalender dan detail kalender.
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $daftarKalender = KalenderKerjaBulanan::with([
            'pembuat',
            'penerbit',
        ])
            ->withCount([
                'tanggalKalender',
                'tanggalKalender as total_hari_kerja' => function ($query) {
                    $query->where('jenis_hari', 'kerja');
                },
                'tanggalKalender as total_hari_libur' => function ($query) {
                    $query->where('jenis_hari', 'libur');
                },
                'tanggalKalender as total_belum_ditentukan' => function ($query) {
                    $query->where('jenis_hari', 'belum_ditentukan');
                },
            ])
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->paginate(12)
            ->withQueryString();

        $totalKalender = KalenderKerjaBulanan::count();
        $totalDraft = KalenderKerjaBulanan::where('status', 'draft')->count();
        $totalPublished = KalenderKerjaBulanan::where('status', 'published')->count();

        $kalenderAktif = null;

        if ($request->filled('kalender')) {
            $kalenderAktif = KalenderKerjaBulanan::with([
                'pembuat',
                'penerbit',
                'tanggalKalender' => function ($query) {
                    $query->orderBy('tanggal');
                },
            ])->findOrFail($request->integer('kalender'));
        }

        return view('admin.kalender-kerja', compact(
            'daftarKalender',
            'kalenderAktif',
            'totalKalender',
            'totalDraft',
            'totalPublished'
        ));
    }

    public function previewLiburNasional(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];

        try {
            $dataLibur = $this->ambilDataLiburApi($tahun);

            $daftarLibur = [];

            foreach ($dataLibur as $tanggal => $data) {
                $tanggalCarbon = Carbon::createFromFormat('!Y-m-d', $tanggal);

                if ((int) $tanggalCarbon->month !== $bulan) {
                    continue;
                }

                $daftarLibur[] = [
                    'tanggal' => $tanggal,
                    'hari' => $tanggalCarbon->locale('id')->translatedFormat('l'),
                    'jenis_libur' => $data['jenis_libur'],
                    'keterangan' => $data['keterangan'],
                ];
            }

            usort(
                $daftarLibur,
                fn($a, $b) => strcmp($a['tanggal'], $b['tanggal'])
            );

            $token = Crypt::encryptString(json_encode([
                'bulan' => $bulan,
                'tahun' => $tahun,
                'data_libur' => $dataLibur,
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Data libur berhasil diambil.',
                'data' => $daftarLibur,
                'token' => $token,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Data libur nasional gagal diambil. Kalender tetap dapat dibuat menggunakan aturan default.',
                'data' => [],
                'token' => null,
            ]);
        }
    }

    /**
     * Membuat kalender bulanan berdasarkan tanggal libur yang dipilih Admin.
     *
     * - Minggu otomatis menjadi hari libur.
     * - Senin sampai Sabtu otomatis menjadi hari kerja.
     * - Hanya tanggal yang dipilih Admin dari hasil preview API yang diterapkan.
     * - Cuti Bersama tetap belum ditentukan.
     * - Kalender tetap dapat dibuat meskipun API gagal.
     */
    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'tanggal_libur' => ['nullable', 'array'],
            'tanggal_libur.*' => ['required', 'date_format:Y-m-d'],
            'preview_token' => ['nullable', 'string'],
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];

        // Pastikan kalender untuk bulan dan tahun tersebut belum tersedia.
        $kalenderSudahAda = KalenderKerjaBulanan::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->exists();

        if ($kalenderSudahAda) {
            throw ValidationException::withMessages([
                'bulan' => 'Kalender untuk bulan dan tahun tersebut sudah tersedia.',
            ]);
        }

        /*
     * Baca hasil preview yang sudah dienkripsi.
     * Browser hanya mengirim tanggal yang dipilih, bukan menentukan
     * jenis libur atau keterangannya.
     */
        $dataLiburTerpilih = [];

        if (!empty($validated['tanggal_libur'])) {
            if (empty($validated['preview_token'])) {
                throw ValidationException::withMessages([
                    'tanggal_libur' => 'Silakan lakukan sinkronisasi libur terlebih dahulu.',
                ]);
            }

            try {
                $payload = json_decode(
                    Crypt::decryptString($validated['preview_token']),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (Throwable $e) {
                throw ValidationException::withMessages([
                    'tanggal_libur' => 'Data preview tidak valid atau sudah kedaluwarsa. Silakan lakukan sinkronisasi kembali.',
                ]);
            }

            if (
                !is_array($payload) ||
                (int) ($payload['bulan'] ?? 0) !== $bulan ||
                (int) ($payload['tahun'] ?? 0) !== $tahun ||
                !is_array($payload['data_libur'] ?? null)
            ) {
                throw ValidationException::withMessages([
                    'tanggal_libur' => 'Data preview tidak sesuai dengan bulan dan tahun kalender.',
                ]);
            }

            foreach ($validated['tanggal_libur'] as $tanggalDipilih) {
                $data = $payload['data_libur'][$tanggalDipilih] ?? null;

                if (!$data) {
                    throw ValidationException::withMessages([
                        'tanggal_libur' => "Tanggal {$tanggalDipilih} tidak ditemukan dalam hasil sinkronisasi.",
                    ]);
                }

                $tanggalCarbon = Carbon::createFromFormat(
                    '!Y-m-d',
                    $tanggalDipilih
                );

                if (
                    (int) $tanggalCarbon->year !== $tahun ||
                    (int) $tanggalCarbon->month !== $bulan
                ) {
                    throw ValidationException::withMessages([
                        'tanggal_libur' => 'Terdapat tanggal libur di luar bulan kalender yang dipilih.',
                    ]);
                }

                $dataLiburTerpilih[$tanggalDipilih] = $data;
            }
        }

        // Cegah pembuatan kalender ganda melalui transaksi database.
        $kalender = DB::transaction(function () use (
            $bulan,
            $tahun,
            $dataLiburTerpilih
        ) {
            $kalenderSudahAda = KalenderKerjaBulanan::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->exists();

            if ($kalenderSudahAda) {
                throw ValidationException::withMessages([
                    'bulan' => 'Kalender untuk bulan dan tahun tersebut sudah tersedia.',
                ]);
            }

            $kalender = KalenderKerjaBulanan::create([
                'bulan' => $bulan,
                'tahun' => $tahun,
                'status' => 'draft',
                'dibuat_oleh' => Auth::id(),
            ]);

            $tanggalAwal = Carbon::create(
                $tahun,
                $bulan,
                1,
                0,
                0,
                0,
                'Asia/Makassar'
            );

            $jumlahLiburNasional = 0;
            $jumlahCutiBersama = 0;

            for ($hari = 1; $hari <= $tanggalAwal->daysInMonth; $hari++) {
                $tanggal = $tanggalAwal->copy()->day($hari);
                $tanggalString = $tanggal->toDateString();

                // Aturan default kalender.
                $jenisHari = $tanggal->isSunday() ? 'libur' : 'kerja';
                $jenisLibur = null;
                $keterangan = null;
                $sumberData = 'default';

                // Terapkan hanya tanggal yang dipilih Admin.
                if (isset($dataLiburTerpilih[$tanggalString])) {
                    $data = $dataLiburTerpilih[$tanggalString];

                    $jenisLibur = $data['jenis_libur'];
                    $keterangan = $data['keterangan'] ?? null;
                    $sumberData = 'api';

                    if ($jenisLibur === 'libur_nasional') {
                        $jenisHari = 'libur';
                        $jumlahLiburNasional++;
                    } elseif ($jenisLibur === 'cuti_bersama') {
                        $jenisHari = 'belum_ditentukan';
                        $jumlahCutiBersama++;
                    }
                }

                KalenderKerjaTanggal::create([
                    'kalender_kerja_id' => $kalender->id,
                    'tanggal' => $tanggalString,
                    'jenis_hari' => $jenisHari,
                    'jenis_libur' => $jenisLibur,
                    'sumber_data' => $sumberData,
                    'keterangan' => $keterangan,
                ]);
            }

            return [
                'kalender' => $kalender,
                'libur_nasional' => $jumlahLiburNasional,
                'cuti_bersama' => $jumlahCutiBersama,
            ];
        });

        $pesan = sprintf(
            'Kalender berhasil dibuat. %d libur nasional dan %d tanggal Cuti Bersama diterapkan.',
            $kalender['libur_nasional'],
            $kalender['cuti_bersama']
        );

        return redirect()
            ->route('admin.kalender-kerja.index', [
                'kalender' => $kalender['kalender']->id,
            ])
            ->with('success', $pesan);
    }

    /**
     * Mengambil dan mengimpor data libur dari API.
     *
     * Hanya kalender Draft yang dapat diimpor.
     */
    public function importLibur(KalenderKerjaBulanan $kalender)
    {
        $this->authorizeAdmin();

        if ($kalender->status !== 'draft') {
            throw ValidationException::withMessages([
                'kalender' => 'Import libur hanya dapat dilakukan pada kalender Draft.',
            ]);
        }

        try {
            $hasilImport = $this->prosesImportLibur($kalender);

            return redirect()
                ->route('admin.kalender-kerja.index', [
                    'kalender' => $kalender->id,
                ])
                ->with(
                    'success',
                    sprintf(
                        'Import selesai. %d libur nasional dan %d Cuti Bersama berhasil diperbarui. %d tanggal manual dilewati.',
                        $hasilImport['libur_nasional'],
                        $hasilImport['cuti_bersama'],
                        $hasilImport['manual_dilewati']
                    )
                );
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('admin.kalender-kerja.index', [
                    'kalender' => $kalender->id,
                ])
                ->with(
                    'warning',
                    'Import data libur gagal. Data kalender yang sudah ada tidak diubah.'
                );
        }
    }

    /**
     * Mengambil dan memvalidasi data libur dari API berdasarkan tahun.
     */
    private function ambilDataLiburApi(int $tahun): array
    {
        $response = Http::acceptJson()
            ->timeout(15)
            ->get('https://app.opica.id/api-libur/api', [
                'year' => $tahun,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException(
                'API libur memberikan HTTP status ' . $response->status()
            );
        }

        $hasil = $response->json();

        if (
            !is_array($hasil) ||
            ($hasil['status'] ?? null) !== 'success' ||
            !isset($hasil['data']) ||
            !is_array($hasil['data'])
        ) {
            throw new \RuntimeException('Format respons API libur tidak valid.');
        }

        $dataLibur = [];

        foreach ($hasil['data'] as $item) {
            $tanggalApi = $item['holiday_date'] ?? null;
            $jenisApi = $item['holiday_type'] ?? null;

            if (
                !$tanggalApi ||
                !in_array($jenisApi, ['libur_nasional', 'cuti_bersama'])
            ) {
                continue;
            }

            try {
                $tanggalValid = Carbon::createFromFormat('!Y-m-d', $tanggalApi);

                if (
                    $tanggalValid->format('Y-m-d') !== $tanggalApi ||
                    (int) $tanggalValid->year !== $tahun
                ) {
                    continue;
                }
            } catch (Throwable $e) {
                continue;
            }

            $deskripsi = $item['description'] ?? null;

            if (
                !isset($dataLibur[$tanggalApi]) ||
                $jenisApi === 'libur_nasional'
            ) {
                $dataLibur[$tanggalApi] = [
                    'jenis_libur' => $jenisApi,
                    'keterangan' => $deskripsi,
                ];
            }
        }

        return $dataLibur;
    }

    /**
     * Proses pengambilan dan penyimpanan data libur.
     */
    private function prosesImportLibur(KalenderKerjaBulanan $kalender): array
    {
        $response = Http::acceptJson()
            ->timeout(15)
            ->get('https://app.opica.id/api-libur/api', [
                'year' => $kalender->tahun,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException(
                'API libur memberikan HTTP status ' . $response->status()
            );
        }

        $hasil = $response->json();

        if (
            !is_array($hasil) ||
            ($hasil['status'] ?? null) !== 'success' ||
            !isset($hasil['data']) ||
            !is_array($hasil['data'])
        ) {
            throw new \RuntimeException('Format respons API libur tidak valid.');
        }

        /*
         * Mengelompokkan data berdasarkan tanggal.
         * Jika satu tanggal memiliki lebih dari satu kategori,
         * libur nasional diprioritaskan daripada Cuti Bersama.
         */
        $dataLibur = [];

        foreach ($hasil['data'] as $item) {
            $tanggalApi = $item['holiday_date'] ?? null;
            $jenisApi = $item['holiday_type'] ?? null;
            $deskripsi = $item['description'] ?? null;

            if (!$tanggalApi || !in_array($jenisApi, [
                'libur_nasional',
                'cuti_bersama',
            ])) {
                continue;
            }

            try {
                $tanggalValid = Carbon::createFromFormat(
                    '!Y-m-d',
                    $tanggalApi
                );

                if ($tanggalValid->format('Y-m-d') !== $tanggalApi) {
                    continue;
                }
            } catch (Throwable $e) {
                continue;
            }

            if (
                (int) $tanggalValid->year !== (int) $kalender->tahun ||
                (int) $tanggalValid->month !== (int) $kalender->bulan
            ) {
                continue;
            }

            $dataLibur[$tanggalApi] ??= [
                'jenis_libur' => $jenisApi,
                'keterangan' => $deskripsi,
            ];

            if ($jenisApi === 'libur_nasional') {
                $dataLibur[$tanggalApi] = [
                    'jenis_libur' => 'libur_nasional',
                    'keterangan' => $deskripsi,
                ];
            }
        }

        $hasilImport = [
            'libur_nasional' => 0,
            'cuti_bersama' => 0,
            'manual_dilewati' => 0,
        ];

        DB::transaction(function () use (
            $kalender,
            $dataLibur,
            &$hasilImport
        ) {
            $kalenderTerkunci = KalenderKerjaBulanan::whereKey($kalender->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($kalenderTerkunci->status !== 'draft') {
                throw new \RuntimeException(
                    'Kalender sudah dipublikasikan dan tidak dapat diimpor.'
                );
            }

            $tanggalKalender = KalenderKerjaTanggal::where(
                'kalender_kerja_id',
                $kalenderTerkunci->id
            )
                ->lockForUpdate()
                ->get()
                ->keyBy(fn($item) => $item->tanggal->toDateString());

            foreach ($dataLibur as $tanggalApi => $data) {
                $tanggal = $tanggalKalender->get($tanggalApi);

                if (!$tanggal) {
                    continue;
                }

                // Jangan menimpa perubahan yang sudah dilakukan manual.
                if ($tanggal->sumber_data === 'manual') {
                    $hasilImport['manual_dilewati']++;
                    continue;
                }

                $jenisLibur = $data['jenis_libur'];

                $tanggal->update([
                    'jenis_hari' => $jenisLibur === 'libur_nasional'
                        ? 'libur'
                        : 'belum_ditentukan',

                    'jenis_libur' => $jenisLibur,
                    'sumber_data' => 'api',
                    'keterangan' => $data['keterangan'],
                ]);

                if ($jenisLibur === 'libur_nasional') {
                    $hasilImport['libur_nasional']++;
                } else {
                    $hasilImport['cuti_bersama']++;
                }
            }
        });

        return $hasilImport;
    }

    /**
     * Mengubah jenis hari dan keterangan tanggal.
     *
     * Draft:
     * - Dapat diubah tanpa alasan.
     * - Tidak membuat riwayat perubahan.
     *
     * Published:
     * - Wajib menyertakan alasan.
     * - Setiap perubahan dicatat dalam riwayat.
     *
     * Semua perubahan manual ditandai sebagai sumber_data manual.
     * Kategori libur dari API tetap dipertahankan.
     */
    public function updateTanggal(
        Request $request,
        KalenderKerjaBulanan $kalender,
        KalenderKerjaTanggal $tanggal
    ) {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'jenis_hari' => [
                'required',
                'in:kerja,libur',
            ],
            'keterangan' => [
                'nullable',
                'string',
                'max:255',
            ],
            'alasan_perubahan' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use (
            $kalender,
            $tanggal,
            $validated
        ) {
            $kalenderTerkunci = KalenderKerjaBulanan::whereKey($kalender->id)
                ->lockForUpdate()
                ->firstOrFail();

            $tanggalTerkunci = KalenderKerjaTanggal::whereKey($tanggal->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $tanggalTerkunci->kalender_kerja_id ===
                    (int) $kalenderTerkunci->id,
                404
            );

            if (!in_array($kalenderTerkunci->status, [
                'draft',
                'published',
            ])) {
                abort(403, 'Status kalender tidak valid.');
            }

            $jenisHariLama = $tanggalTerkunci->jenis_hari;
            $jenisLiburLama = $tanggalTerkunci->jenis_libur;
            $keteranganLama = $tanggalTerkunci->keterangan;

            $jenisHariBaru = $validated['jenis_hari'];
            $jenisLiburBaru = $jenisLiburLama;
            $keteranganBaru = $validated['keterangan'] ?? null;

            // Tidak perlu menyimpan perubahan jika datanya sama.
            if (
                $jenisHariLama === $jenisHariBaru &&
                $jenisLiburLama === $jenisLiburBaru &&
                $keteranganLama === $keteranganBaru
            ) {
                return;
            }

            // Kalender Published wajib memiliki alasan perubahan.
            if ($kalenderTerkunci->status === 'published') {
                $alasan = trim($validated['alasan_perubahan'] ?? '');

                if ($alasan === '') {
                    throw ValidationException::withMessages([
                        'alasan_perubahan' =>
                        'Alasan perubahan wajib diisi untuk kalender yang sudah dipublikasikan.',
                    ]);
                }

                // Simpan riwayat sebelum memperbarui data tanggal.
                $tanggalTerkunci->riwayatPerubahan()->create([
                    'jenis_hari_sebelumnya' => $jenisHariLama,
                    'jenis_hari_baru' => $jenisHariBaru,
                    'jenis_libur_sebelumnya' => $jenisLiburLama,
                    'jenis_libur_baru' => $jenisLiburBaru,
                    'keterangan_sebelumnya' => $keteranganLama,
                    'keterangan_baru' => $keteranganBaru,
                    'alasan_perubahan' => $alasan,
                    'diubah_oleh' => Auth::id(),
                ]);
            }

            // Perubahan manual tidak boleh ditimpa oleh import API berikutnya.
            $tanggalTerkunci->update([
                'jenis_hari' => $jenisHariBaru,
                'jenis_libur' => $jenisLiburBaru,
                'sumber_data' => 'manual',
                'keterangan' => $keteranganBaru,
            ]);
        });

        return redirect()
            ->route('admin.kalender-kerja.index', [
                'kalender' => $kalender->id,
            ])
            ->with('success', 'Tanggal kalender kerja berhasil diperbarui.');
    }

    /**
     * Menampilkan usulan perubahan hari libur dari API
     * untuk kalender yang sudah dipublikasikan.
     */
    public function previewSinkronisasiLibur(KalenderKerjaBulanan $kalender)
    {
        $this->authorizeAdmin();

        if ($kalender->status !== 'published') {
            throw ValidationException::withMessages([
                'kalender' => 'Sinkronisasi hanya dapat dilakukan pada kalender Published.',
            ]);
        }

        try {
            $dataLibur = $this->ambilDataLiburApi($kalender->tahun);

            $tanggalKalender = $kalender->tanggalKalender()
                ->get()
                ->keyBy(fn($item) => $item->tanggal->toDateString());

            $usulan = [];
            $manualDilewati = 0;

            foreach ($dataLibur as $tanggalApi => $data) {
                $tanggal = $tanggalKalender->get($tanggalApi);

                if (!$tanggal) {
                    continue;
                }

                if ($tanggal->sumber_data === 'manual') {
                    $manualDilewati++;
                    continue;
                }

                $jenisHariBaru = $data['jenis_libur'] === 'libur_nasional'
                    ? 'libur'
                    : 'belum_ditentukan';

                $berubah =
                    $tanggal->jenis_hari !== $jenisHariBaru ||
                    $tanggal->jenis_libur !== $data['jenis_libur'] ||
                    $tanggal->keterangan !== $data['keterangan'];

                if (!$berubah) {
                    continue;
                }

                $usulan[] = [
                    'tanggal' => $tanggalApi,
                    'jenis_hari_lama' => $tanggal->jenis_hari,
                    'jenis_libur_lama' => $tanggal->jenis_libur,
                    'keterangan_lama' => $tanggal->keterangan,
                    'jenis_hari_baru' => $jenisHariBaru,
                    'jenis_libur_baru' => $data['jenis_libur'],
                    'keterangan_baru' => $data['keterangan'],
                ];
            }

            return redirect()
                ->route('admin.kalender-kerja.index', [
                    'kalender' => $kalender->id,
                ])
                ->with('sinkronisasi_preview', [
                    'usulan' => $usulan,
                    'manual_dilewati' => $manualDilewati,
                ]);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('admin.kalender-kerja.index', [
                    'kalender' => $kalender->id,
                ])
                ->with(
                    'warning',
                    'Gagal mengambil data terbaru dari API. Kalender tidak mengalami perubahan.'
                );
        }
    }

    /**
     * Menerapkan perubahan hari libur yang dipilih Admin.
     */
    public function terapkanSinkronisasiLibur(
        Request $request,
        KalenderKerjaBulanan $kalender
    ) {
        $this->authorizeAdmin();

        if ($kalender->status !== 'published') {
            throw ValidationException::withMessages([
                'kalender' => 'Sinkronisasi ini hanya berlaku untuk kalender Published.',
            ]);
        }

        $validated = $request->validate([
            'tanggal' => ['required', 'array', 'min:1'],
            'tanggal.*' => ['required', 'date_format:Y-m-d'],
            'alasan_perubahan' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $dataLibur = $this->ambilDataLiburApi($kalender->tahun);

            $jumlahDiterapkan = 0;
            $jumlahDilewati = 0;

            DB::transaction(function () use (
                $kalender,
                $validated,
                $dataLibur,
                &$jumlahDiterapkan,
                &$jumlahDilewati
            ) {
                $kalenderTerkunci = KalenderKerjaBulanan::whereKey($kalender->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($kalenderTerkunci->status !== 'published') {
                    throw ValidationException::withMessages([
                        'kalender' => 'Kalender tidak lagi berstatus Published.',
                    ]);
                }

                foreach ($validated['tanggal'] as $tanggalApi) {
                    $data = $dataLibur[$tanggalApi] ?? null;

                    if (!$data) {
                        $jumlahDilewati++;
                        continue;
                    }

                    $tanggal = KalenderKerjaTanggal::where(
                        'kalender_kerja_id',
                        $kalenderTerkunci->id
                    )
                        ->whereDate('tanggal', $tanggalApi)
                        ->lockForUpdate()
                        ->first();

                    if (!$tanggal || $tanggal->sumber_data === 'manual') {
                        $jumlahDilewati++;
                        continue;
                    }

                    $jenisHariBaru = $data['jenis_libur'] === 'libur_nasional'
                        ? 'libur'
                        : 'belum_ditentukan';

                    $berubah =
                        $tanggal->jenis_hari !== $jenisHariBaru ||
                        $tanggal->jenis_libur !== $data['jenis_libur'] ||
                        $tanggal->keterangan !== $data['keterangan'];

                    if (!$berubah) {
                        $jumlahDilewati++;
                        continue;
                    }

                    $tanggal->riwayatPerubahan()->create([
                        'jenis_hari_sebelumnya' => $tanggal->jenis_hari,
                        'jenis_hari_baru' => $jenisHariBaru,
                        'jenis_libur_sebelumnya' => $tanggal->jenis_libur,
                        'jenis_libur_baru' => $data['jenis_libur'],
                        'keterangan_sebelumnya' => $tanggal->keterangan,
                        'keterangan_baru' => $data['keterangan'],
                        'alasan_perubahan' => $validated['alasan_perubahan'],
                        'diubah_oleh' => Auth::id(),
                    ]);

                    $tanggal->update([
                        'jenis_hari' => $jenisHariBaru,
                        'jenis_libur' => $data['jenis_libur'],
                        'sumber_data' => 'api',
                        'keterangan' => $data['keterangan'],
                    ]);

                    $jumlahDiterapkan++;
                }
            });

            return redirect()
                ->route('admin.kalender-kerja.index', [
                    'kalender' => $kalender->id,
                ])
                ->with(
                    'success',
                    "Sinkronisasi selesai. {$jumlahDiterapkan} perubahan diterapkan dan {$jumlahDilewati} tanggal dilewati."
                );
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('admin.kalender-kerja.index', [
                    'kalender' => $kalender->id,
                ])
                ->with(
                    'warning',
                    'Sinkronisasi gagal diterapkan. Silakan periksa kembali data kalender.'
                );
        }
    }

    /**
     * Mempublikasikan kalender.
     */
    public function publish(KalenderKerjaBulanan $kalender)
    {
        $this->authorizeAdmin();

        DB::transaction(function () use ($kalender) {
            $kalenderTerkunci = KalenderKerjaBulanan::whereKey($kalender->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($kalenderTerkunci->status !== 'draft') {
                throw ValidationException::withMessages([
                    'kalender' => 'Kalender ini sudah dipublikasikan.',
                ]);
            }

            $tanggalAwal = Carbon::create(
                $kalenderTerkunci->tahun,
                $kalenderTerkunci->bulan,
                1,
                0,
                0,
                0,
                'Asia/Makassar'
            );

            $tanggalSeharusnya = [];

            for ($hari = 1; $hari <= $tanggalAwal->daysInMonth; $hari++) {
                $tanggalSeharusnya[] = $tanggalAwal
                    ->copy()
                    ->day($hari)
                    ->toDateString();
            }

            $tanggalTersedia = $kalenderTerkunci
                ->tanggalKalender()
                ->orderBy('tanggal')
                ->pluck('tanggal')
                ->map(fn($tanggal) => Carbon::parse($tanggal)->toDateString())
                ->all();

            sort($tanggalTersedia);

            if ($tanggalTersedia !== $tanggalSeharusnya) {
                throw ValidationException::withMessages([
                    'kalender' => 'Kalender belum memiliki seluruh tanggal dalam bulan tersebut.',
                ]);
            }

            $jumlahBelumDitentukan = $kalenderTerkunci
                ->tanggalKalender()
                ->where('jenis_hari', 'belum_ditentukan')
                ->count();

            if ($jumlahBelumDitentukan > 0) {
                throw ValidationException::withMessages([
                    'kalender' => "Masih terdapat {$jumlahBelumDitentukan} tanggal yang belum ditentukan. Tentukan seluruh Cuti Bersama sebelum memublikasikan kalender.",
                ]);
            }

            $kalenderTerkunci->update([
                'status' => 'published',
                'dipublikasikan_oleh' => Auth::id(),
                'dipublikasikan_pada' => now('Asia/Makassar'),
            ]);
        });

        return redirect()
            ->route('admin.kalender-kerja.index', [
                'kalender' => $kalender->id,
            ])
            ->with('success', 'Kalender kerja berhasil dipublikasikan.');
    }

    /**
     * Menampilkan riwayat perubahan menggunakan Blade yang sama.
     */
    public function riwayat(KalenderKerjaBulanan $kalender)
    {
        $this->authorizeAdmin();

        $kalender->load([
            'pembuat',
            'penerbit',
        ]);

        $riwayatPerubahan = RiwayatPerubahanKalender::whereHas(
            'tanggalKalender',
            function ($query) use ($kalender) {
                $query->where('kalender_kerja_id', $kalender->id);
            }
        )
            ->with([
                'tanggalKalender',
                'pengubah',
            ])
            ->latest()
            ->paginate(30);

        return view('admin.kalender-kerja', [
            'modeHalaman' => 'riwayat',
            'kalender' => $kalender,
            'riwayatPerubahan' => $riwayatPerubahan,
        ]);
    }
}
