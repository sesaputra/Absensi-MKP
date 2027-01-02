<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\ItemPekerjaan;
use App\Models\LaporanHarian;
use App\Models\AbsensiKaryawan;
use App\Models\AbsensiKaryawanSesi;
use App\Models\Pegawai;
use App\Models\RiwayatValidasiAbsensi;
use App\Models\Proyek;
use App\Models\KalenderKerjaTanggal;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AbsensiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    /**
     * Pastikan user adalah Pengawas.
     */
    private function authorizePengawas(): void
    {
        abort_unless(
            Auth::check()
                && Auth::user()->role === 'pengawas',
            403,
            'Anda tidak memiliki akses sebagai Pengawas.'
        );
    }

    /**
     * Pastikan user adalah Admin atau Super Admin.
     */
    private function authorizeAdmin(): void
    {
        abort_unless(
            Auth::check()
                && in_array(
                    Auth::user()->role,
                    ['admin', 'super_admin'],
                    true
                ),
            403,
            'Anda tidak memiliki akses sebagai Admin.'
        );
    }

    /**
     * Mengambil jadwal Kalender Kerja yang sudah dipublikasikan.
     */
    private function getJadwalKerjaTanggal(
        string $tanggal
    ): ?KalenderKerjaTanggal {
        return KalenderKerjaTanggal::query()
            ->with('kalenderBulanan')
            ->whereDate('tanggal', $tanggal)
            ->whereHas('kalenderBulanan', function ($query) {
                $query->where('status', 'published');
            })
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | PROJECT VALIDATION
    |--------------------------------------------------------------------------
    */

    /**
     * Pastikan proyek masih aktif.
     */
    private function ensureProyekAktif(Proyek $proyek): void
    {
        abort_unless(
            in_array($proyek->status, ['Akan Dimulai', 'Berjalan'], true),
            422,
            'Proyek sudah tidak aktif.'
        );
    }

    /**
     * Pastikan hari ini berada dalam periode proyek.
     */
    private function ensureTanggalProyekAktif(Proyek $proyek): void
    {
        $hariIni = Carbon::today();

        if ($proyek->tanggal_mulai) {
            $tanggalMulai = Carbon::parse($proyek->tanggal_mulai)->startOfDay();

            abort_if(
                $hariIni->lt($tanggalMulai),
                422,
                'Proyek ini baru akan dimulai pada '
                    . $tanggalMulai->translatedFormat('d F Y')
                    . '.'
            );
        }

        if ($proyek->tanggal_selesai) {
            $tanggalSelesai = Carbon::parse($proyek->tanggal_selesai)->startOfDay();

            abort_if(
                $hariIni->gt($tanggalSelesai),
                422,
                'Periode proyek ini sudah berakhir pada '
                    . $tanggalSelesai->translatedFormat('d F Y')
                    . '.'
            );
        }
    }

    /**
     * Pastikan user yang sedang login memiliki data Pegawai.
     */
    private function getPegawaiPengawas()
    {
        $user = Auth::user();

        abort_unless(
            $user && $user->pegawai,
            422,
            'Akun Pengawas belum terhubung dengan data Pegawai.'
        );

        return $user->pegawai;
    }

    /**
     * Pastikan Pengawas merupakan anggota proyek.
     */
    private function ensurePengawasDalamProyek(Proyek $proyek): void
    {
        $pegawai = $this->getPegawaiPengawas();

        $terdaftar = $proyek->pegawais()
            ->where('pegawais.id', $pegawai->id)
            ->exists();

        abort_unless(
            $terdaftar,
            403,
            'Anda tidak terdaftar sebagai anggota proyek ini.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | EMPLOYEE VALIDATION
    |--------------------------------------------------------------------------
    */

    /**
     * Ambil seluruh pegawai aktif yang terdaftar pada proyek.
     */
    private function getPegawaiAktifProyek(Proyek $proyek)
    {
        return $proyek->pegawais()
            ->where('pegawais.status', 'aktif')
            ->whereHas('jabatan')
            ->get();
    }

    /**
     * Validasi ID pegawai yang dikirim dari form.
     */
    private function validatePegawaiAbsensi(
        Proyek $proyek,
        array $absensi
    ): void {
        $pegawaiProyek = $this->getPegawaiAktifProyek($proyek);

        $allowedIds = $pegawaiProyek
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->values();

        $submittedIds = collect(array_keys($absensi))
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $invalidIds = $submittedIds->diff($allowedIds);

        abort_if(
            $invalidIds->isNotEmpty(),
            422,
            'Terdapat pegawai yang tidak terdaftar atau sudah tidak aktif pada proyek ini.'
        );

        $missingIds = $allowedIds->diff($submittedIds);

        abort_if(
            $missingIds->isNotEmpty(),
            422,
            'Data absensi belum lengkap. Pastikan seluruh pegawai aktif proyek sudah diisi.'
        );
    }

    /**
     * Validasi bahwa absensi sore berasal dari data absensi pagi.
     */
    private function ensureAbsensiSesuaiLaporan(
        LaporanHarian $laporan,
        array $absensi
    ): void {
        $existingIds = $laporan->absensis()
            ->pluck('pegawai_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $submittedIds = collect(array_keys($absensi))
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $missingFromReport = $submittedIds->diff($existingIds);
        $missingFromRequest = $existingIds->diff($submittedIds);

        abort_if(
            $missingFromReport->isNotEmpty()
                || $missingFromRequest->isNotEmpty(),
            422,
            'Data absensi sore tidak sesuai dengan data absensi pagi.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE / ABSENSI PAGI & SORE
    |--------------------------------------------------------------------------
    */

    /**
     * Form absensi.
     */
    public function create(Proyek $proyek)
    {
        $this->authorizePengawas();

        $this->ensureProyekAktif($proyek);
        $this->ensureTanggalProyekAktif($proyek);
        $this->ensurePengawasDalamProyek($proyek);

        $tanggalHariIni = Carbon::today()->format('Y-m-d');

        $proyek->load([
            'pegawais' => function ($query) {
                $query
                    ->where('pegawais.status', 'aktif')
                    ->with('jabatan');
            },
            'itemPekerjaans',
        ]);

        $laporanHariIni = LaporanHarian::with('absensis')
            ->where('proyek_id', $proyek->id)
            ->where('tanggal', $tanggalHariIni)
            ->first();

        if (!$laporanHariIni) {
            return view(
                'pengawas.absensi',
                compact('proyek')
            );
        }

        if ($laporanHariIni->status_validasi === 'Draft Pagi') {
            $dataAbsen = $laporanHariIni
                ->absensis
                ->keyBy('pegawai_id');

            return view(
                'pengawas.absensi-sore',
                compact(
                    'proyek',
                    'laporanHariIni',
                    'dataAbsen'
                )
            );
        }

        if ($laporanHariIni->status_validasi === 'Ditolak') {
            $dataAbsen = $laporanHariIni
                ->absensis
                ->keyBy('pegawai_id');

            return view(
                'pengawas.absensi-sore',
                compact(
                    'proyek',
                    'laporanHariIni',
                    'dataAbsen'
                )
            );
        }

        if ($laporanHariIni->status_validasi === 'Menunggu Persetujuan') {
            return redirect()
                ->route('pengawas.dashboard')
                ->with(
                    'success',
                    'Laporan hari ini sedang menunggu persetujuan Admin.'
                );
        }

        return redirect()
            ->route('pengawas.dashboard')
            ->with(
                'success',
                'Laporan & Absensi hari ini sudah disetujui Admin.'
            );
    }

    /**
     * Simpan absensi pagi.
     */
    public function store(Request $request, Proyek $proyek)
    {
        $this->authorizePengawas();

        $this->ensureProyekAktif($proyek);
        $this->ensureTanggalProyekAktif($proyek);
        $this->ensurePengawasDalamProyek($proyek);

        $tanggalHariIni = Carbon::today()->format('Y-m-d');

        $validated = $request->validate([
            'foto_pagi' => [
                'required',
                'image',
                'max:5120',
            ],

            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'waktu_absen' => [
                'required',
                'date',
            ],

            'absensi' => [
                'required',
                'array',
                'min:1',
            ],

            'absensi.*.status' => [
                'required',
                'in:Hadir,Sakit,Izin,Alfa',
            ],

            'absensi.*.keterangan' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $this->validatePegawaiAbsensi(
            $proyek,
            $validated['absensi']
        );

        if (
            LaporanHarian::where('proyek_id', $proyek->id)
            ->where('tanggal', $tanggalHariIni)
            ->exists()
        ) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Tim di proyek ini sudah memiliki laporan hari ini.'
                );
        }

        $pathFotoPagi = null;

        try {
            $pathFotoPagi = $request
                ->file('foto_pagi')
                ->store(
                    'bukti_lapangan',
                    'public'
                );

            DB::transaction(function () use (
                $validated,
                $proyek,
                $tanggalHariIni,
                $pathFotoPagi
            ) {
                $pegawaiPengawas = $this->getPegawaiPengawas();

                $laporan = LaporanHarian::create([
                    'proyek_id' => $proyek->id,
                    'pegawai_id' => $pegawaiPengawas->id,
                    'tanggal' => $tanggalHariIni,
                    'foto_pagi' => $pathFotoPagi,
                    'foto_sore' => null,
                    'kegiatan' => null,
                    'progres_snapshot' => null,
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'waktu_absen' => $validated['waktu_absen'],
                    'status_validasi' => 'Draft Pagi',
                ]);

                foreach ($validated['absensi'] as $pegawaiId => $data) {
                    Absensi::create([
                        'laporan_harian_id' => $laporan->id,
                        'proyek_id' => $proyek->id,
                        'pegawai_id' => (int) $pegawaiId,
                        'tanggal' => $tanggalHariIni,

                        'status' => $data['status'],

                        'durasi' => $data['status'] === 'Hadir'
                            ? 'Full'
                            : null,

                        'keterangan' => $data['keterangan'] ?? null,

                        'status_validasi' => 'Draft Pagi',

                        'status_pembayaran' => 'Belum Dibayar',
                    ]);
                }
            });
        } catch (QueryException $e) {
            if ($pathFotoPagi) {
                Storage::disk('public')->delete($pathFotoPagi);
            }

            if ($e->getCode() === '23000') {
                return back()
                    ->withInput()
                    ->with(
                        'error',
                        'Laporan absensi hari ini sudah dibuat oleh pengguna lain.'
                    );
            }

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Gagal menyimpan absensi pagi.'
                );
        } catch (Throwable $e) {
            if ($pathFotoPagi) {
                Storage::disk('public')->delete($pathFotoPagi);
            }

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Terjadi kesalahan saat menyimpan absensi pagi.'
                );
        }

        return redirect()
            ->route('pengawas.dashboard')
            ->with(
                'success',
                'Absen Pagi + Foto GPS berhasil! Lanjutkan progres nanti sore.'
            );
    }

    /**
     * Simpan laporan sore + progres + absensi final.
     */
    public function storeSore(
        Request $request,
        Proyek $proyek,
        ?LaporanHarian $laporan = null
    ) {
        $this->authorizePengawas();

        $isSusulan = $laporan !== null;

        /*
        |--------------------------------------------------------------------------
        | 1. VALIDASI AKSES DAN LAPORAN
        |--------------------------------------------------------------------------
        */

        if ($isSusulan) {
            $pegawai = $this->getPegawaiPengawas();

            abort_unless(
                (int) $laporan->proyek_id === (int) $proyek->id
                    && (int) $laporan->pegawai_id === (int) $pegawai->id
                    && $proyek->pegawais()
                    ->where('pegawais.id', $pegawai->id)
                    ->exists(),
                403,
                'Anda tidak memiliki akses ke laporan ini.'
            );

            abort_unless(
                Carbon::parse($laporan->tanggal)->lt(Carbon::today()),
                422,
                'Laporan ini bukan laporan susulan.'
            );

            $laporan->load('absensis');

            abort_unless(
                in_array(
                    $laporan->status_validasi,
                    ['Draft Pagi', 'Ditolak'],
                    true
                ),
                422,
                'Laporan ini sudah dikirim atau tidak dapat diubah.'
            );
        } else {
            $this->ensureProyekAktif($proyek);
            $this->ensureTanggalProyekAktif($proyek);
            $this->ensurePengawasDalamProyek($proyek);

            $tanggalHariIni = Carbon::today()->format('Y-m-d');

            $laporan = LaporanHarian::with('absensis')
                ->where('proyek_id', $proyek->id)
                ->whereDate('tanggal', $tanggalHariIni)
                ->first();

            abort_if(
                !$laporan,
                404,
                'Laporan absensi pagi hari ini belum dibuat.'
            );

            abort_unless(
                in_array(
                    $laporan->status_validasi,
                    ['Draft Pagi', 'Ditolak'],
                    true
                ),
                422,
                'Laporan sore sudah dikirim atau tidak dapat diubah.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 2. VALIDASI INPUT
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'foto_sore' => [
                'required',
                'image',
                'max:5120',
            ],

            'kegiatan' => [
                'required',
                'string',
            ],

            'progres' => [
                'nullable',
                'array',
            ],

            'progres.*' => [
                'numeric',
                'min:0',
                'max:100',
            ],

            'absensi' => [
                'required',
                'array',
                'min:1',
            ],

            'absensi.*.status' => [
                'required',
                'in:Hadir,Sakit,Izin,Alfa',
            ],

            'absensi.*.durasi' => [
                'nullable',
                'in:Full,Setengah Hari',
            ],

            'absensi.*.keterangan' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | 3. VALIDASI KESESUAIAN PEGAWAI
        |--------------------------------------------------------------------------
        */

        if (!$isSusulan) {
            $this->validatePegawaiAbsensi(
                $proyek,
                $validated['absensi']
            );
        }

        $this->ensureAbsensiSesuaiLaporan(
            $laporan,
            $validated['absensi']
        );

        /*
        |--------------------------------------------------------------------------
        | 4. VALIDASI ITEM PEKERJAAN
        |--------------------------------------------------------------------------
        */

        $semuaItemPekerjaan = ItemPekerjaan::where(
            'proyek_id',
            $proyek->id
        )->get();

        $allowedItemIds = $semuaItemPekerjaan
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->values();

        $submittedProgressIds = collect(
            array_keys($validated['progres'] ?? [])
        )
            ->map(fn($id) => (string) $id)
            ->unique()
            ->values();

        $invalidProgressIds = $submittedProgressIds
            ->diff($allowedItemIds);

        abort_if(
            $invalidProgressIds->isNotEmpty(),
            422,
            'Terdapat item pekerjaan yang tidak terdaftar pada proyek ini.'
        );

        /*
        |--------------------------------------------------------------------------
        | 5. SIMPAN FOTO SORE
        |--------------------------------------------------------------------------
        */

        $pathFotoSore = null;

        try {
            $pathFotoSore = $request
                ->file('foto_sore')
                ->store('bukti_lapangan', 'public');

            if (!$pathFotoSore) {
                throw new \RuntimeException(
                    'Foto sore gagal disimpan.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 6. SIMPAN LAPORAN DALAM TRANSAKSI
            |--------------------------------------------------------------------------
            */

            DB::transaction(function () use (
                $validated,
                $proyek,
                $laporan,
                $pathFotoSore,
                $semuaItemPekerjaan,
                $isSusulan
            ) {
                $kegiatanFinal = $validated['kegiatan'];

                if (!$isSusulan) {
                    $catatanProgres = '';
                    $snapshotRiwayat = [];

                    foreach ($semuaItemPekerjaan as $item) {
                        $progresSebelumnya = (float) $item->progres_sekarang;

                        $nilaiProgresBaru = (float) (
                            $validated['progres'][$item->id]
                            ?? $progresSebelumnya
                        );

                        if ($progresSebelumnya !== $nilaiProgresBaru) {
                            $catatanProgres .=
                                "\n- "
                                . $item->nama_pekerjaan
                                . ' : '
                                . $progresSebelumnya
                                . '% -> '
                                . $nilaiProgresBaru
                                . '%';
                        }

                        $snapshotRiwayat[] = [
                            'item_pekerjaan_id' => $item->id,
                            'nama_pekerjaan' => $item->nama_pekerjaan,
                            'progres' => $nilaiProgresBaru,
                        ];
                    }

                    $bagianAtas = explode(
                        'PENCAPAIAN PROGRES HARIAN:',
                        $kegiatanFinal
                    )[0];

                    if ($catatanProgres !== '') {
                        $kegiatanFinal =
                            trim($bagianAtas)
                            . "\n\nPENCAPAIAN PROGRES HARIAN:"
                            . $catatanProgres;
                    }

                    $laporan->update([
                        'foto_sore' => $pathFotoSore,
                        'kegiatan' => $kegiatanFinal,
                        'progres_snapshot' => $snapshotRiwayat,
                        'status_validasi' => 'Menunggu Persetujuan',
                    ]);
                } else {
                    $laporan->update([
                        'foto_sore' => $pathFotoSore,
                        'kegiatan' => $kegiatanFinal,
                        'status_validasi' => 'Menunggu Persetujuan',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | 7. PERBARUI ABSENSI PEGAWAI
                |--------------------------------------------------------------------------
                */

                foreach ($validated['absensi'] as $pegawaiId => $data) {
                    $durasiFinal = $data['status'] === 'Hadir'
                        ? ($data['durasi'] ?? 'Full')
                        : null;

                    $jumlahDiubah = $laporan->absensis()
                        ->where('pegawai_id', (int) $pegawaiId)
                        ->update([
                            'status' => $data['status'],
                            'durasi' => $durasiFinal,
                            'keterangan' => $data['keterangan'] ?? null,
                            'status_validasi' => 'Menunggu Persetujuan',
                        ]);

                    if ($jumlahDiubah === 0) {
                        throw new \RuntimeException(
                            'Data absensi pegawai tidak ditemukan dalam laporan.'
                        );
                    }
                }
            });
        } catch (Throwable $e) {
            if ($pathFotoSore) {
                Storage::disk('public')->delete($pathFotoSore);
            }

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Terjadi kesalahan saat menyimpan laporan sore. Silakan periksa kembali data Anda.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | 8. REDIRECT SETELAH BERHASIL
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route(
                $isSusulan
                    ? 'pengawas.absensi-tertunda'
                    : 'pengawas.dashboard'
            )
            ->with(
                'success',
                $isSusulan
                    ? 'Absensi sore susulan berhasil dikirim ke Admin.'
                    : 'Laporan final, foto sore, dan absensi berhasil dikirim ke Admin.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN - GLOBAL ATTENDANCE
    |--------------------------------------------------------------------------
    */

    /**
     * Halaman utama Manajemen Absensi Karyawan.
     */
    public function indexAbsensiGlobal(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'mode' => ['nullable', 'in:harian,bulanan'],
            'filter_tanggal' => ['nullable', 'date'],
            'filter_bulan' => ['nullable', 'date_format:Y-m'],
            'filter_pegawai' => ['nullable', 'integer', 'exists:pegawais,id'],
            'filter_status' => [
                'nullable',
                'in:Belum Lengkap,Full,Setengah Hari,Alfa',
            ],
        ]);

        $mode = $validated['mode'] ?? 'harian';

        $tanggalFilter = $validated['filter_tanggal']
            ?? Carbon::now('Asia/Makassar')->format('Y-m-d');

        $bulanFilter = $validated['filter_bulan']
            ?? Carbon::now('Asia/Makassar')->format('Y-m');

        $tanggalAwal = Carbon::createFromFormat('Y-m', $bulanFilter)
            ->startOfMonth()
            ->format('Y-m-d');

        $tanggalAkhir = Carbon::createFromFormat('Y-m', $bulanFilter)
            ->endOfMonth()
            ->format('Y-m-d');

        /*
        |--------------------------------------------------------------------------
        | PEGAWAI YANG WAJIB ABSENSI
        |--------------------------------------------------------------------------
        */

        $pegawaiWajib = Pegawai::query()
            ->where('status', 'aktif')
            ->whereHas('jabatan')
            ->whereDoesntHave('user', function ($query) {
                $query->where('role', 'super_admin');
            });

        $totalPegawaiWajib = $pegawaiWajib->count();

        /*
        |--------------------------------------------------------------------------
        | DATA ABSENSI HARIAN
        |--------------------------------------------------------------------------
        */

        $absensiHarian = AbsensiKaryawan::with([
            'pegawai.jabatan',
            'pegawai.user',
            'sesiAbsensi.proyek',
            'sesiAbsensi.validator',
            'sesiAbsensi.riwayatValidasi.validator',
            'statusIzin.pencatat',
        ])
            ->whereDate('tanggal', $tanggalFilter)
            ->when(
                $validated['filter_pegawai'] ?? null,
                fn($query, $pegawaiId) => $query->where(
                    'pegawai_id',
                    $pegawaiId
                )
            )
            ->when(
                $validated['filter_status'] ?? null,
                fn($query, $status) => $query->where(
                    'status_harian',
                    $status
                )
            )
            ->whereHas('pegawai', function ($query) {
                $query->where('status', 'aktif')
                    ->whereDoesntHave('user', function ($userQuery) {
                        $userQuery->where('role', 'super_admin');
                    });
            })
            ->orderBy('tanggal', 'desc')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | SESI YANG MENUNGGU VALIDASI
        |--------------------------------------------------------------------------
        */

        $sesiMenunggu = AbsensiKaryawanSesi::with([
            'absensiKaryawan.pegawai.jabatan',
            'absensiKaryawan.pegawai.user',
            'proyek',
        ])
            ->where('status_validasi', 'Menunggu Persetujuan')
            ->whereHas('absensiKaryawan', function ($query) use ($tanggalFilter) {
                $query->whereDate('tanggal', $tanggalFilter)
                    ->whereHas('pegawai', function ($pegawaiQuery) {
                        $pegawaiQuery->where('status', 'aktif')
                            ->whereDoesntHave('user', function ($userQuery) {
                                $userQuery->where('role', 'super_admin');
                            });
                    });
            })
            ->orderBy('waktu_absen')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN ABSENSI HARIAN
        |--------------------------------------------------------------------------
        */

        $totalFull = $absensiHarian
            ->where('status_harian', 'Full')
            ->count();

        $totalSetengahHari = $absensiHarian
            ->where('status_harian', 'Setengah Hari')
            ->count();

        $totalAlfa = $absensiHarian
            ->where('status_harian', 'Alfa')
            ->count();

        $totalBelumLengkap = $absensiHarian
            ->where('status_harian', 'Belum Lengkap')
            ->count();

        $totalTerlambat = AbsensiKaryawanSesi::whereHas(
            'absensiKaryawan',
            function ($query) use ($tanggalFilter) {
                $query->whereDate('tanggal', $tanggalFilter);
            }
        )
            ->where('terlambat_menit', '>', 0)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | DATA ABSENSI BULANAN
        |--------------------------------------------------------------------------
        */

        $absensiBulanan = AbsensiKaryawan::with([
            'pegawai.jabatan',
            'pegawai.user',
            'sesiAbsensi.proyek',
        ])
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->whereHas('pegawai', function ($query) {
                $query->where('status', 'aktif')
                    ->whereDoesntHave('user', function ($userQuery) {
                        $userQuery->where('role', 'super_admin');
                    });
            })
            ->when(
                $validated['filter_pegawai'] ?? null,
                fn($query, $pegawaiId) => $query->where(
                    'pegawai_id',
                    $pegawaiId
                )
            )
            ->orderBy('tanggal', 'desc')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | DATA FILTER PEGAWAI
        |--------------------------------------------------------------------------
        */

        $daftarPegawai = (clone $pegawaiWajib)
            ->with('jabatan')
            ->orderBy('nama')
            ->get();

        /*
|--------------------------------------------------------------------------
| REKAPITULASI ABSENSI BULANAN PER PEGAWAI
|--------------------------------------------------------------------------
*/

        $rekapAbsensiBulanan = $daftarPegawai->map(function ($pegawai) use ($absensiBulanan) {
            $riwayatPegawai = $absensiBulanan
                ->where('pegawai_id', $pegawai->id);

            // Jumlah hari hadir:
            // Minimal memiliki satu sesi yang sudah disetujui.
            $totalHadir = $riwayatPegawai
                ->filter(function ($absensi) {
                    return $absensi->sesiAbsensi->contains(function ($sesi) {
                        return $sesi->status_validasi === 'Disetujui';
                    });
                })
                ->pluck('tanggal')
                ->map(fn($tanggal) => Carbon::parse($tanggal)->toDateString())
                ->unique()
                ->count();

            // Jumlah kejadian terlambat:
            // Hanya menghitung sesi pagi yang sudah disetujui.
            $jumlahTerlambat = $riwayatPegawai
                ->flatMap(fn($absensi) => $absensi->sesiAbsensi)
                ->filter(function ($sesi) {
                    return $sesi->sesi === 'pagi'
                        && $sesi->status_validasi === 'Disetujui'
                        && (int) $sesi->terlambat_menit > 0;
                })
                ->count();

            // Total durasi lembur:
            // Hanya menghitung sesi sore yang sudah disetujui.
            $totalLemburMenit = $riwayatPegawai
                ->flatMap(fn($absensi) => $absensi->sesiAbsensi)
                ->filter(function ($sesi) {
                    return $sesi->sesi === 'sore'
                        && $sesi->status_validasi === 'Disetujui';
                })
                ->sum('durasi_lembur_menit');

            return (object) [
                'pegawai' => $pegawai,
                'total_hadir' => $totalHadir,
                'jumlah_terlambat' => $jumlahTerlambat,
                'total_lembur_menit' => (int) $totalLemburMenit,
            ];
        });

        /*
        |--------------------------------------------------------------------------
        | KOMPATIBILITAS SEMENTARA DENGAN BLADE LAMA
        |--------------------------------------------------------------------------
        */

        $draftLaporan = collect();
        $laporanValid = collect();
        $proyekBulanan = collect();

        return view(
            'admin.manajemen-absensi',
            compact(
                'mode',
                'tanggalFilter',
                'bulanFilter',
                'draftLaporan',
                'laporanValid',
                'proyekBulanan',
                'absensiHarian',
                'absensiBulanan',
                'rekapAbsensiBulanan',
                'sesiMenunggu',
                'daftarPegawai',
                'totalPegawaiWajib',
                'totalFull',
                'totalSetengahHari',
                'totalAlfa',
                'totalBelumLengkap',
                'totalTerlambat'
            )
        );
    }

    /**
     * Memastikan Admin tidak memvalidasi absensinya sendiri.
     */
    private function pastikanBolehValidasiSesi(
        AbsensiKaryawanSesi $sesi
    ): void {
        $user = Auth::user();

        abort_unless(
            $user && in_array(
                $user->role,
                ['admin', 'super_admin'],
                true
            ),
            403,
            'Anda tidak memiliki akses untuk memvalidasi absensi.'
        );

        $sesi->loadMissing('absensiKaryawan.pegawai.user');

        if ($user->role === 'admin') {
            $pemilikUserId = $sesi->absensiKaryawan
                ->pegawai
                ->user_id;

            abort_if(
                $pemilikUserId !== null
                    && (int) $pemilikUserId === (int) $user->id,
                403,
                'Admin tidak dapat memvalidasi absensinya sendiri.'
            );
        }
    }

    /**
     * Menyetujui satu sesi absensi karyawan.
     */
    public function setujuiAbsensi(
        Request $request,
        AbsensiKaryawanSesi $sesi
    ) {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($sesi, $validated) {
            $sesi = AbsensiKaryawanSesi::whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanBolehValidasiSesi($sesi);

            abort_unless(
                $sesi->status_validasi === 'Menunggu Persetujuan',
                422,
                'Sesi absensi ini sudah diproses sebelumnya.'
            );

            $waktuValidasi = Carbon::now('Asia/Makassar');

            $sesi->update([
                'status_validasi' => 'Disetujui',
                'divalidasi_oleh' => Auth::id(),
                'divalidasi_pada' => $waktuValidasi,
                'catatan_validasi' => $validated['catatan'] ?? null,
            ]);

            $sesi->riwayatValidasi()->create([
                'validator_id' => Auth::id(),
                'aksi' => 'Disetujui',
                'catatan' => $validated['catatan'] ?? null,
                'divalidasi_pada' => $waktuValidasi,
            ]);

            $absensi = AbsensiKaryawan::findOrFail(
                $sesi->absensi_karyawan_id
            );

            $this->hitungUlangStatusHarian($absensi);
        });

        return redirect()
            ->route('admin.absensi.index')
            ->with('success', 'Sesi absensi berhasil disetujui.');
    }

    /**
     * Menolak satu sesi absensi karyawan.
     */
    public function tolakAbsensi(
        Request $request,
        AbsensiKaryawanSesi $sesi
    ) {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        DB::transaction(function () use ($sesi, $validated) {
            $sesi = AbsensiKaryawanSesi::whereKey($sesi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanBolehValidasiSesi($sesi);

            abort_unless(
                $sesi->status_validasi === 'Menunggu Persetujuan',
                422,
                'Sesi absensi ini sudah diproses sebelumnya.'
            );

            $waktuValidasi = Carbon::now('Asia/Makassar');

            $sesi->update([
                'status_validasi' => 'Ditolak',
                'divalidasi_oleh' => Auth::id(),
                'divalidasi_pada' => $waktuValidasi,
                'catatan_validasi' => $validated['catatan'],
            ]);

            $sesi->riwayatValidasi()->create([
                'validator_id' => Auth::id(),
                'aksi' => 'Ditolak',
                'catatan' => $validated['catatan'],
                'divalidasi_pada' => $waktuValidasi,
            ]);

            $absensi = AbsensiKaryawan::findOrFail(
                $sesi->absensi_karyawan_id
            );

            $this->hitungUlangStatusHarian($absensi);
        });

        return redirect()
            ->route('admin.absensi.index')
            ->with('success', 'Sesi absensi berhasil ditolak.');
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN - DETAIL ABSENSI PROYEK
    |--------------------------------------------------------------------------
    */

    /**
     * Detail riwayat absensi sebuah proyek.
     */
    public function detailAbsensi(
        Request $request,
        Proyek $proyek
    ) {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'filter_bulan' => [
                'nullable',
                'date_format:Y-m',
            ],
        ]);

        $bulanFilter = $validated['filter_bulan']
            ?? Carbon::now()->format('Y-m');

        $tanggalAwal = Carbon::createFromFormat(
            'Y-m',
            $bulanFilter
        )->startOfMonth();

        $tanggalAkhir = $tanggalAwal->copy()->endOfMonth();

        $riwayatLaporan = LaporanHarian::with([
            'pegawai.user',
            'absensis' => function ($query) {
                $query
                    ->where('status_validasi', 'Disetujui')
                    ->with('pegawai');
            },
        ])
            ->where('proyek_id', $proyek->id)
            ->whereBetween('tanggal', [
                $tanggalAwal->format('Y-m-d'),
                $tanggalAkhir->format('Y-m-d'),
            ])
            ->where('status_validasi', 'Disetujui')
            ->orderBy('tanggal', 'desc')
            ->get();

        return view(
            'admin.detail-absensi-proyek',
            compact(
                'proyek',
                'riwayatLaporan',
                'bulanFilter'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DAILY ATTENDANCE STATUS
    |--------------------------------------------------------------------------
    */

    /**
     * Menghitung ulang status harian berdasarkan sesi yang disetujui
     * dan jadwal Kalender Kerja yang sudah dipublikasikan.
     */
    private function hitungUlangStatusHarian(
        AbsensiKaryawan $absensi
    ): void {
        $absensi->load('sesiAbsensi');

        $tanggal = $absensi->tanggal->toDateString();

        $sekarang = Carbon::now('Asia/Makassar');

        $sudahDitutup = $sekarang->toDateString() > $tanggal;

        /*
        |--------------------------------------------------------------------------
        | 1. AMBIL JADWAL KERJA
        |--------------------------------------------------------------------------
        */

        $jadwal = $this->getJadwalKerjaTanggal($tanggal);

        $kalenderSudahDipublikasikan = $jadwal !== null;

        $hariLibur = $kalenderSudahDipublikasikan
            && $jadwal->jenis_hari === 'libur';

        $hariKerja = $kalenderSudahDipublikasikan
            && $jadwal->jenis_hari === 'kerja';

        /*
        |--------------------------------------------------------------------------
        | 2. AMBIL SESI YANG SUDAH DISETUJUI
        |--------------------------------------------------------------------------
        */

        $sesiDisetujui = $absensi->sesiAbsensi
            ->where('status_validasi', 'Disetujui');

        $sesiPagi = $sesiDisetujui
            ->firstWhere('sesi', 'pagi');

        $sesiSore = $sesiDisetujui
            ->firstWhere('sesi', 'sore');

        $jumlahSesiDisetujui = $sesiDisetujui->count();

        /*
        |--------------------------------------------------------------------------
        | 3. TENTUKAN STATUS HARIAN
        |--------------------------------------------------------------------------
        */

        if ($jumlahSesiDisetujui >= 2) {
            $status = $sesiSore->waktu_absen->format('H:i:s') >= '17:00:00'
                ? 'Full'
                : 'Setengah Hari';
        } elseif ($jumlahSesiDisetujui === 1) {
            $status = $sudahDitutup
                ? 'Setengah Hari'
                : 'Belum Lengkap';
        } else {
            $status = (
                $sudahDitutup
                && $kalenderSudahDipublikasikan
                && $hariKerja
                && !$hariLibur
            )
                ? 'Alfa'
                : 'Belum Lengkap';
        }

        /*
        |--------------------------------------------------------------------------
        | 4. SIMPAN STATUS
        |--------------------------------------------------------------------------
        */

        $absensi->update([
            'status_harian' => $status,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGAWAS - ABSENSI TERTUNDA
    |--------------------------------------------------------------------------
    */

    /**
     * Daftar absensi sore yang belum diselesaikan.
     */
    public function indexAbsensiTertunda()
    {
        $this->authorizePengawas();

        $pegawai = $this->getPegawaiPengawas();

        $proyekIds = $pegawai->proyeks()
            ->pluck('proyeks.id');

        $laporanTertunda = LaporanHarian::with([
            'proyek',
            'absensis.pegawai',
        ])
            ->whereIn('proyek_id', $proyekIds)
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', '<', Carbon::today())
            ->whereIn('status_validasi', [
                'Draft Pagi',
                'Ditolak',
            ])
            ->orderBy('tanggal')
            ->get();

        return view(
            'pengawas.absensi-tertunda',
            compact('laporanTertunda')
        );
    }

    /**
     * Membuka form absensi sore susulan.
     */
    public function editSoreSusulan(
        Proyek $proyek,
        LaporanHarian $laporan
    ) {
        $this->authorizePengawas();

        $pegawai = $this->getPegawaiPengawas();

        abort_unless(
            $laporan->proyek_id === $proyek->id
                && $laporan->pegawai_id === $pegawai->id
                && $proyek->pegawais()
                ->where('pegawais.id', $pegawai->id)
                ->exists(),
            403,
            'Anda tidak memiliki akses ke laporan ini.'
        );

        abort_unless(
            Carbon::parse($laporan->tanggal)->lt(Carbon::today()),
            422,
            'Laporan ini bukan laporan dari hari sebelumnya.'
        );

        abort_unless(
            in_array(
                $laporan->status_validasi,
                ['Draft Pagi', 'Ditolak'],
                true
            ),
            422,
            'Laporan ini tidak dapat dilengkapi.'
        );

        $laporan->load([
            'absensis.pegawai.jabatan',
        ]);

        $dataAbsen = $laporan->absensis
            ->keyBy('pegawai_id');

        $laporanHariIni = $laporan;

        $proyek->load('itemPekerjaans');

        $isSusulan = true;

        return view(
            'pengawas.absensi-sore',
            compact(
                'proyek',
                'laporanHariIni',
                'dataAbsen',
                'isSusulan'
            )
        );
    }
}
