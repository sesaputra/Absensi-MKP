<?php

namespace App\Http\Controllers;

use App\Models\AbsensiKaryawan;
use App\Models\AbsensiKaryawanSesi;
use App\Models\KalenderKerjaTanggal;
use App\Models\Pegawai;
use App\Models\Proyek;
use App\Models\User;
use App\Services\WatermarkService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\StatusIzinAbsensi;
use App\Exports\AbsensiBulananExport;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class AbsensiKaryawanController extends Controller
{
    /**
     * Memastikan pengguna merupakan Pengawas atau Karyawan
     * dan memiliki data pegawai aktif.
     */
    private function getPegawaiAktif(): Pegawai
    {
        $user = Auth::user();

        if (!$user instanceof User) {
            abort(401);
        }

        abort_unless(
            $user->isPengawas() || $user->isKaryawan(),
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );

        $pegawai = $user->pegawai()->with('jabatan')->first();

        abort_unless(
            $pegawai && $pegawai->status === 'aktif',
            403,
            'Data pegawai tidak ditemukan atau akun tidak aktif.'
        );

        return $pegawai;
    }

    /**
     * Memastikan pengguna merupakan Admin atau Super Admin.
     */
    private function authorizeAdmin(): void
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && in_array($user->role, ['admin', 'super_admin'], true),
            403,
            'Anda tidak memiliki akses sebagai Admin.'
        );
    }

    private function getJadwalKerjaTanggal(string $tanggal): ?KalenderKerjaTanggal
    {
        return KalenderKerjaTanggal::query()
            ->with('kalenderBulanan')
            ->whereDate('tanggal', $tanggal)
            ->whereHas('kalenderBulanan', function ($query) {
                $query->where('status', 'published');
            })
            ->first();
    }

    /**
     * Halaman utama absensi pribadi hari ini.
     */
    public function index()
    {
        $pegawai = $this->getPegawaiAktif();

        $tanggalHariIni = now('Asia/Makassar')->toDateString();
        $jadwalHariIni = $this->getJadwalKerjaTanggal($tanggalHariIni);

        $absensiHariIni = AbsensiKaryawan::with([
            'sesiAbsensi.proyek',
            'statusIzin',
        ])
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $tanggalHariIni)
            ->first();

        return view('pengawas.absensi-karyawan', [
            'pegawai' => $pegawai,
            'absensiHariIni' => $absensiHariIni,
            'jadwalHariIni' => $jadwalHariIni,
        ]);
    }

    /**
     * Menampilkan formulir absensi pagi atau sore.
     */
    public function create(string $sesi)
    {
        $pegawai = $this->getPegawaiAktif();

        abort_unless(
            in_array($sesi, ['pagi', 'sore'], true),
            404
        );

        $tanggalHariIni = now('Asia/Makassar')->toDateString();
        $jadwalHariIni = $this->getJadwalKerjaTanggal($tanggalHariIni);

        $absensiHariIni = AbsensiKaryawan::with('sesiAbsensi')
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $tanggalHariIni)
            ->first();

        $sesiSudahAda = $absensiHariIni?->sesiAbsensi
            ->contains('sesi', $sesi) ?? false;

        abort_if(
            $sesiSudahAda,
            403,
            'Absensi sesi ini sudah diajukan dan tidak dapat diajukan ulang.'
        );

        // Proyek aktif hanya digunakan untuk pilihan Pengawas.
        $proyeks = collect();

        /** @var User $user */
        $user = Auth::user();

        if ($user->isPengawas()) {
            $proyeks = Proyek::whereIn('status', [
                'Akan Dimulai',
                'Berjalan',
            ])
                ->orderBy('nama_proyek')
                ->get();
        }

        return view('pengawas.form-absensi-karyawan', [
            'pegawai' => $pegawai,
            'sesi' => $sesi,
            'proyeks' => $proyeks,
            'jadwalHariIni' => $jadwalHariIni,
        ]);
    }

    /**
     * Menyimpan pengajuan absensi pagi atau sore.
     */

    public function store(Request $request, string $sesi)
    {
        $pegawai = $this->getPegawaiAktif();

        /** @var User $user */
        $user = Auth::user();

        abort_unless(
            in_array($sesi, ['pagi', 'sore'], true),
            404
        );

        $waktuAbsen = now('Asia/Makassar');
        $tanggalHariIni = $waktuAbsen->toDateString();

        $validated = $request->validate([
            'foto' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],

            'status_gps' => [
                'required',
                Rule::in(['tersedia', 'tidak_tersedia']),
            ],

            'latitude' => [
                'nullable',
                'required_if:status_gps,tersedia',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'nullable',
                'required_if:status_gps,tersedia',
                'numeric',
                'between:-180,180',
            ],

            'akurasi_gps' => [
                'nullable',
                'required_if:status_gps,tersedia',
                'numeric',
                'min:0',
            ],

            'alasan_gps_gagal' => [
                'nullable',
                'required_if:status_gps,tidak_tersedia',
                'string',
                'max:2000',
            ],

            'keterangan_tugas' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'proyek_id' => [
                Rule::requiredIf($user->isPengawas()),
                'nullable',
                'integer',
                'exists:proyeks,id',
            ],

            'keterangan_lembur' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'foto.required' => 'Foto absensi wajib diambil.',
            'foto.image' => 'File yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',

            'status_gps.required' => 'Status GPS wajib ditentukan.',
            'status_gps.in' => 'Status GPS tidak valid.',

            'latitude.required_if' => 'Koordinat latitude belum tersedia.',
            'longitude.required_if' => 'Koordinat longitude belum tersedia.',
            'akurasi_gps.required_if' => 'Akurasi GPS belum tersedia.',

            'alasan_gps_gagal.required_if' =>
            'Alasan GPS tidak tersedia wajib diisi.',

            'proyek_id.required' =>
            'Pengawas wajib memilih proyek untuk absensi.',

            'proyek_id.exists' =>
            'Proyek yang dipilih tidak ditemukan.',
        ]);

        // Pengawas hanya boleh memilih proyek yang masih aktif.
        if ($user->isPengawas()) {
            $proyekAktif = Proyek::where('id', $validated['proyek_id'])
                ->whereIn('status', ['Akan Dimulai', 'Berjalan'])
                ->exists();

            if (!$proyekAktif) {
                throw ValidationException::withMessages([
                    'proyek_id' => 'Pilih proyek yang masih aktif.',
                ]);
            }
        }

        // Hitung keterlambatan berdasarkan waktu server.
        $terlambatMenit = 0;

        if ($sesi === 'pagi') {
            $batasMasuk = $waktuAbsen->copy()->setTime(9, 0, 0);

            if ($waktuAbsen->greaterThan($batasMasuk)) {
                $terlambatMenit = (int) floor(
                    $batasMasuk->diffInSeconds($waktuAbsen) / 60
                );
            }
        }

        // Hitung lembur untuk sesi sore.
        $durasiLemburMenit = 0;

        if ($sesi === 'sore') {
            $batasLembur = $waktuAbsen->copy()->setTime(18, 0, 0);

            if ($waktuAbsen->greaterThan($batasLembur)) {
                $durasiLemburMenit = (int) floor(
                    $batasLembur->diffInSeconds($waktuAbsen) / 60
                );

                if (empty($validated['keterangan_lembur'])) {
                    throw ValidationException::withMessages([
                        'keterangan_lembur' =>
                        'Keterangan pekerjaan selama lembur wajib diisi.',
                    ]);
                }
            }
        }

        // Simpan foto asli.
        $pathFoto = $request->file('foto')->store(
            'absensi-karyawan',
            'public'
        );

        $pathFotoWatermark = null;

        try {
            // Buat foto watermark di server.
            $pathFotoWatermark = app(WatermarkService::class)->generate(
                $request->file('foto'),
                $waktuAbsen,
                $validated
            );

            DB::transaction(function () use (
                $pegawai,
                $validated,
                $sesi,
                $tanggalHariIni,
                $waktuAbsen,
                $pathFoto,
                $pathFotoWatermark,
                $terlambatMenit,
                $durasiLemburMenit
            ) {
                // Satu catatan harian untuk satu pegawai per tanggal.
                $absensiHarian = AbsensiKaryawan::firstOrCreate(
                    [
                        'pegawai_id' => $pegawai->id,
                        'tanggal' => $tanggalHariIni,
                    ],
                    [
                        'status_harian' => 'Belum Lengkap',
                    ]
                );

                // Cegah pengajuan sesi yang sama lebih dari satu kali.
                $sudahAda = AbsensiKaryawanSesi::where(
                    'absensi_karyawan_id',
                    $absensiHarian->id
                )
                    ->where('sesi', $sesi)
                    ->exists();

                if ($sudahAda) {
                    throw ValidationException::withMessages([
                        'sesi' => 'Absensi sesi ini sudah pernah diajukan.',
                    ]);
                }

                AbsensiKaryawanSesi::create([
                    'absensi_karyawan_id' => $absensiHarian->id,
                    'sesi' => $sesi,
                    'waktu_absen' => $waktuAbsen,

                    // Foto asli dan hasil watermark disimpan terpisah.
                    'foto' => $pathFoto,
                    'foto_watermark' => $pathFotoWatermark,

                    'latitude' => $validated['status_gps'] === 'tersedia'
                        ? $validated['latitude']
                        : null,

                    'longitude' => $validated['status_gps'] === 'tersedia'
                        ? $validated['longitude']
                        : null,

                    'akurasi_gps' => $validated['status_gps'] === 'tersedia'
                        ? $validated['akurasi_gps']
                        : null,

                    'status_gps' => $validated['status_gps'],

                    'alasan_gps_gagal' =>
                    $validated['status_gps'] === 'tidak_tersedia'
                        ? $validated['alasan_gps_gagal']
                        : null,

                    'keterangan_tugas' =>
                    $validated['keterangan_tugas'] ?? null,

                    'proyek_id' => $validated['proyek_id'] ?? null,

                    'keterangan_lembur' =>
                    $sesi === 'sore' && $durasiLemburMenit > 0
                        ? $validated['keterangan_lembur']
                        : null,

                    'terlambat_menit' => $terlambatMenit,
                    'durasi_lembur_menit' => $durasiLemburMenit,

                    'status_validasi' => 'Menunggu Persetujuan',
                ]);
            });
        } catch (Throwable $exception) {
            // Jika proses watermark atau database gagal,
            // hapus kedua file agar tidak meninggalkan file yatim.
            Storage::disk('public')->delete($pathFoto);

            if ($pathFotoWatermark) {
                Storage::disk('public')->delete($pathFotoWatermark);
            }

            throw $exception;
        }

        return redirect()
            ->route('pengawas.absensi-karyawan')
            ->with(
                'success',
                'Absensi berhasil diajukan dan menunggu persetujuan Admin.'
            );
    }

    /**
     * Menampilkan form pengajuan Izin/Sakit.
     */
    public function formPengajuanIzin()
    {
        $pegawai = $this->getPegawaiAktif();

        return view('pengawas.form-pengajuan-izin', [
            'pegawai' => $pegawai,
            'tanggalHariIni' => now('Asia/Makassar')->toDateString(),
        ]);
    }

    /**
     * Menyimpan pengajuan Izin/Sakit.
     */
    public function storePengajuanIzin(Request $request)
    {
        $pegawai = $this->getPegawaiAktif();

        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', Rule::in(['Izin', 'Sakit'])],
            'sesi' => ['nullable', Rule::in(['pagi', 'sore'])],
            'alasan' => ['required', 'string', 'max:3000'],
            'bukti' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ], [
            'tanggal.required' => 'Tanggal Izin/Sakit wajib dipilih.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'jenis.required' => 'Jenis pengajuan wajib dipilih.',
            'jenis.in' => 'Jenis pengajuan tidak valid.',
            'sesi.in' => 'Sesi pengajuan tidak valid.',
            'alasan.required' => 'Alasan pengajuan wajib diisi.',
            'bukti.mimes' => 'Bukti harus berupa JPG, JPEG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 5 MB.',
        ]);

        $tanggal = $validated['tanggal'];
        $sesi = $validated['sesi'] ?? null;

        /*
    |--------------------------------------------------------------------------
    | Cegah pengajuan yang bertabrakan
    |--------------------------------------------------------------------------
    |
    | Pengajuan Menunggu Persetujuan dan Disetujui dianggap aktif.
    | Pengajuan Ditolak tidak menghalangi pengajuan baru.
    */

        $pengajuanAktif = StatusIzinAbsensi::query()
            ->whereHas('absensiKaryawan', function ($query) use (
                $pegawai,
                $tanggal
            ) {
                $query->where('pegawai_id', $pegawai->id)
                    ->whereDate('tanggal', $tanggal);
            })
            ->whereIn('status_pengajuan', [
                'Menunggu Persetujuan',
                'Disetujui',
            ])
            ->get();

        $adaBentrok = $pengajuanAktif->contains(function ($pengajuan) use ($sesi) {
            // Pengajuan sehari penuh bertabrakan dengan semua sesi.
            if ($sesi === null || $pengajuan->sesi === null) {
                return true;
            }

            return $pengajuan->sesi === $sesi;
        });

        if ($adaBentrok) {
            throw ValidationException::withMessages([
                'sesi' => 'Sudah ada pengajuan Izin/Sakit aktif untuk tanggal atau sesi tersebut.',
            ]);
        }

        /*
    |--------------------------------------------------------------------------
    | Cegah pengajuan yang bertabrakan dengan absensi
    |--------------------------------------------------------------------------
    */

        $absensiTanggal = AbsensiKaryawan::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $tanggal)
            ->with('sesiAbsensi')
            ->first();

        if ($absensiTanggal) {
            $adaAbsensiBentrok = $absensiTanggal->sesiAbsensi->contains(
                fn($item) => $sesi === null || $item->sesi === $sesi
            );

            if ($adaAbsensiBentrok) {
                throw ValidationException::withMessages([
                    'sesi' => 'Sudah terdapat pengajuan absensi pada tanggal atau sesi tersebut.',
                ]);
            }
        }

        $pathBukti = null;

        if ($request->hasFile('bukti')) {
            $pathBukti = $request->file('bukti')->store(
                'bukti-izin-sakit',
                'public'
            );
        }

        try {
            DB::transaction(function () use (
                $pegawai,
                $validated,
                $tanggal,
                $sesi,
                $pathBukti
            ) {
                $absensiHarian = AbsensiKaryawan::firstOrCreate(
                    [
                        'pegawai_id' => $pegawai->id,
                        'tanggal' => $tanggal,
                    ],
                    [
                        'status_harian' => 'Belum Lengkap',
                    ]
                );

                StatusIzinAbsensi::create([
                    'absensi_karyawan_id' => $absensiHarian->id,
                    'jenis' => $validated['jenis'],
                    'sesi' => $sesi,
                    'alasan' => $validated['alasan'],
                    'bukti' => $pathBukti,

                    'diajukan_oleh' => $pegawai->id,
                    'diajukan_pada' => now('Asia/Makassar'),

                    'status_pengajuan' => 'Menunggu Persetujuan',

                    // Kolom pencatatan manual tidak digunakan
                    // untuk pengajuan dari karyawan.
                    'dicatat_oleh' => null,
                    'dicatat_pada' => null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($pathBukti) {
                Storage::disk('public')->delete($pathBukti);
            }

            throw $exception;
        }

        return redirect()
            ->route('izin.riwayat')
            ->with(
                'success',
                'Pengajuan Izin/Sakit berhasil dikirim dan menunggu persetujuan Admin.'
            );
    }

    /**
     * Menampilkan riwayat pengajuan milik pegawai yang sedang login.
     */
    public function riwayatPengajuanIzin()
    {
        $pegawai = $this->getPegawaiAktif();

        $pengajuan = StatusIzinAbsensi::with([
            'absensiKaryawan',
            'validator',
        ])
            ->where('diajukan_oleh', $pegawai->id)
            ->whereHas('absensiKaryawan', function ($query) use ($pegawai) {
                $query->where('pegawai_id', $pegawai->id);
            })
            ->orderByDesc('diajukan_pada')
            ->paginate(10);

        return view('pengawas.riwayat-pengajuan-izin', [
            'pegawai' => $pegawai,
            'pengajuan' => $pengajuan,
        ]);
    }

    /**
     * Menampilkan daftar pengajuan Izin/Sakit untuk Admin.
     */
    public function indexPengajuanIzin(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'status' => [
                'nullable',
                Rule::in([
                    'Menunggu Persetujuan',
                    'Disetujui',
                    'Ditolak',
                ]),
            ],
            'jenis' => ['nullable', Rule::in(['Izin', 'Sakit'])],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $pengajuan = StatusIzinAbsensi::with([
            'absensiKaryawan.pegawai.jabatan',
            'pengaju.user',
            'validator',
        ])
            ->when(
                $validated['status'] ?? null,
                fn($query, $status) => $query->where(
                    'status_pengajuan',
                    $status
                )
            )
            ->when(
                $validated['jenis'] ?? null,
                fn($query, $jenis) => $query->where('jenis', $jenis)
            )
            ->when(
                $validated['tanggal'] ?? null,
                function ($query, $tanggal) {
                    $query->whereHas('absensiKaryawan', function ($subQuery) use ($tanggal) {
                        $subQuery->whereDate('tanggal', $tanggal);
                    });
                }
            )
            ->orderByRaw("
            CASE
                WHEN status_pengajuan = 'Menunggu Persetujuan' THEN 0
                ELSE 1
            END
        ")
            ->orderByDesc('diajukan_pada')
            ->paginate(15)
            ->withQueryString();

        return view('admin.manajemen-pengajuan-izin', [
            'pengajuan' => $pengajuan,
            'filter' => $validated,
        ]);
    }

    /**
     * Memastikan Admin/Super Admin berwenang memvalidasi pengajuan.
     */
    private function pastikanBolehValidasiPengajuanIzin(
        StatusIzinAbsensi $izin
    ): void {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && in_array($user->role, ['admin', 'super_admin'], true),
            403,
            'Anda tidak memiliki akses untuk memvalidasi pengajuan.'
        );

        $izin->loadMissing('pengaju.user');

        $pemilikUser = $izin->pengaju?->user;

        // Tidak boleh memvalidasi pengajuan sendiri.
        abort_if(
            $pemilikUser && (int) $pemilikUser->id === (int) $user->id,
            403,
            'Anda tidak dapat memvalidasi pengajuan milik sendiri.'
        );

        // Pengajuan milik Super Admin hanya dapat divalidasi Super Admin lain.
        if ($pemilikUser?->role === 'super_admin') {
            abort_unless(
                $user->role === 'super_admin',
                403,
                'Pengajuan Super Admin hanya dapat divalidasi oleh Super Admin lain.'
            );
        }
    }

    /**
     * Menyetujui pengajuan Izin/Sakit.
     */
    public function setujuiPengajuanIzin(
        Request $request,
        StatusIzinAbsensi $izin
    ) {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'catatan_validasi' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($izin, $validated) {
            $izin = StatusIzinAbsensi::whereKey($izin->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanBolehValidasiPengajuanIzin($izin);

            abort_unless(
                $izin->status_pengajuan === 'Menunggu Persetujuan',
                422,
                'Pengajuan ini sudah diproses sebelumnya.'
            );

            $izin->update([
                'status_pengajuan' => 'Disetujui',
                'divalidasi_oleh' => Auth::id(),
                'divalidasi_pada' => now('Asia/Makassar'),
                'catatan_validasi' => $validated['catatan_validasi'] ?? null,
            ]);
            $absensi = AbsensiKaryawan::findOrFail(
                $izin->absensi_karyawan_id
            );

            $this->hitungUlangStatusHarian($absensi);
        });

        return redirect()
            ->route('admin.izin.index')
            ->with('success', 'Pengajuan Izin/Sakit berhasil disetujui.');
    }


    /**
     * Menolak pengajuan Izin/Sakit.
     */
    public function tolakPengajuanIzin(
        Request $request,
        StatusIzinAbsensi $izin
    ) {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'catatan_validasi' => ['required', 'string', 'max:1000'],
        ], [
            'catatan_validasi.required' => 'Alasan penolakan wajib diisi.',
        ]);

        DB::transaction(function () use ($izin, $validated) {
            $izin = StatusIzinAbsensi::whereKey($izin->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Pastikan pengguna berhak memvalidasi pengajuan.
            $this->pastikanBolehValidasiPengajuanIzin($izin);

            // Pengajuan hanya dapat diproses satu kali.
            abort_unless(
                $izin->status_pengajuan === 'Menunggu Persetujuan',
                422,
                'Pengajuan ini sudah diproses sebelumnya.'
            );

            // Simpan keputusan penolakan.
            $izin->update([
                'status_pengajuan' => 'Ditolak',
                'divalidasi_oleh' => Auth::id(),
                'divalidasi_pada' => now('Asia/Makassar'),
                'catatan_validasi' => $validated['catatan_validasi'],
            ]);

            // Hitung ulang status absensi harian setelah penolakan.
            $absensi = AbsensiKaryawan::findOrFail(
                $izin->absensi_karyawan_id
            );

            $this->hitungUlangStatusHarian($absensi);
        });

        return redirect()
            ->route('admin.izin.index')
            ->with('success', 'Pengajuan Izin/Sakit berhasil ditolak.');
    }




    public function riwayatAbsensiPegawai(Request $request, Pegawai $pegawai)
    {
        // Pastikan hanya Admin dan Super Admin yang dapat mengakses.
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && in_array($user->role, ['admin', 'super_admin'], true),
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );

        // Validasi bulan yang dipilih.
        $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
        ]);

        $bulan = $request->input(
            'bulan',
            now('Asia/Makassar')->format('Y-m')
        );

        $tanggalAwal = Carbon::createFromFormat(
            'Y-m',
            $bulan,
            'Asia/Makassar'
        )->startOfMonth();

        $tanggalAkhir = $tanggalAwal->copy()->endOfMonth();

        $hariIni = now('Asia/Makassar')->toDateString();
        $hariIniCarbon = Carbon::parse($hariIni, 'Asia/Makassar')->startOfDay();

        // Ambil identitas pegawai.
        $pegawai->load([
            'jabatan',
            'user',
        ]);

        // Ambil kalender kerja yang sudah dipublikasikan.
        $kalenderTanggal = KalenderKerjaTanggal::with([
            'kalenderBulanan',
            'riwayatPerubahan',
        ])
            ->whereBetween('tanggal', [
                $tanggalAwal->toDateString(),
                $tanggalAkhir->toDateString(),
            ])
            ->whereHas('kalenderBulanan', function ($query) {
                $query->where('status', 'published');
            })
            ->orderBy('tanggal')
            ->get();

        // Ambil data absensi pegawai pada bulan tersebut.
        $absensiHarian = AbsensiKaryawan::with([
            'sesiAbsensi.proyek',
            'sesiAbsensi.validator',
            'sesiAbsensi.riwayatValidasi.validator',
            'sesiAbsensi.riwayatKoreksi',
            'statusIzin.pencatat',
            'statusIzin.pengaju.user',
            'statusIzin.validator',
        ])
            ->where('pegawai_id', $pegawai->id)
            ->whereBetween('tanggal', [
                $tanggalAwal->toDateString(),
                $tanggalAkhir->toDateString(),
            ])
            ->orderBy('tanggal')
            ->get();

        /*
    |--------------------------------------------------------------------------
    | Persiapan data berdasarkan tanggal
    |--------------------------------------------------------------------------
    */

        $kalenderByDate = $kalenderTanggal->keyBy(
            fn($item) => $item->tanggal->format('Y-m-d')
        );

        $absensiByDate = $absensiHarian->keyBy(
            fn($item) => $item->tanggal->format('Y-m-d')
        );

        // Kalender dianggap tersedia jika terdapat kalender terpublikasi
        // yang memiliki data tanggal pada bulan yang dipilih.
        $kalenderTersedia = $kalenderTanggal->isNotEmpty();

        /*
    |--------------------------------------------------------------------------
    | Inisialisasi statistik
    |--------------------------------------------------------------------------
    */

        $jumlahHariKerja = $kalenderTersedia
            ? $kalenderTanggal->where('jenis_hari', 'kerja')->count()
            : null;

        $jumlahHadir = 0;
        $jumlahAlpha = 0;
        $jumlahIzin = 0;
        $jumlahSakit = 0;
        $jumlahTerlambat = 0;
        $totalTerlambatMenit = 0;
        $totalLemburMenit = 0;
        $jumlahMenunggu = 0;
        $jumlahDitolak = 0;

        $kalenderHari = [];

        /*
    |--------------------------------------------------------------------------
    | Proses setiap tanggal dalam bulan
    |--------------------------------------------------------------------------
    */

        for (
            $tanggal = $tanggalAwal->copy()->startOfMonth();
            $tanggal->lte($tanggalAkhir);
            $tanggal->addDay()
        ) {
            $tanggalString = $tanggal->toDateString();

            $jadwal = $kalenderByDate->get($tanggalString);
            $absensi = $absensiByDate->get($tanggalString);

            $sesi = $absensi?->sesiAbsensi ?? collect();
            $semuaPengajuanIzin = $absensi?->statusIzin ?? collect();

            $izin = $semuaPengajuanIzin->where(
                'status_pengajuan',
                'Disetujui'
            );

            $izinMenunggu = $semuaPengajuanIzin->where(
                'status_pengajuan',
                'Menunggu Persetujuan'
            );

            $izinDitolak = $semuaPengajuanIzin->where(
                'status_pengajuan',
                'Ditolak'
            );

            // Kelompokkan sesi berdasarkan status validasi.
            $sesiDisetujui = $sesi->where(
                'status_validasi',
                'Disetujui'
            );

            $sesiMenunggu = $sesi->where(
                'status_validasi',
                'Menunggu Persetujuan'
            );

            $sesiDitolak = $sesi->where(
                'status_validasi',
                'Ditolak'
            );

            $adaHadir = $sesiDisetujui->isNotEmpty();
            $adaMenunggu = $sesiMenunggu->isNotEmpty()
                || $izinMenunggu->isNotEmpty();

            $adaDitolak = $sesiDitolak->isNotEmpty()
                || $izinDitolak->isNotEmpty();

            /*
        |--------------------------------------------------------------------------
        | Periksa izin dan sakit
        |--------------------------------------------------------------------------
        |
        | sesi = null berarti berlaku satu hari penuh.
        | Izin pagi dan sore untuk jenis yang sama juga dianggap satu hari penuh.
        | Izin hanya pada satu sesi tidak dianggap izin satu hari penuh.
        */

            $izinPenuh = $izin->contains(
                fn($item) => $item->jenis === 'Izin'
                    && $item->sesi === null
            );

            $sakitPenuh = $izin->contains(
                fn($item) => $item->jenis === 'Sakit'
                    && $item->sesi === null
            );

            $sesiIzin = $izin
                ->where('jenis', 'Izin')
                ->pluck('sesi')
                ->filter()
                ->unique();

            $sesiSakit = $izin
                ->where('jenis', 'Sakit')
                ->pluck('sesi')
                ->filter()
                ->unique();

            if (
                $sesiIzin->contains('pagi')
                && $sesiIzin->contains('sore')
            ) {
                $izinPenuh = true;
            }

            if (
                $sesiSakit->contains('pagi')
                && $sesiSakit->contains('sore')
            ) {
                $sakitPenuh = true;
            }

            $adaIzinSesi = $izin->contains(
                fn($item) => $item->jenis === 'Izin'
            );

            $adaSakitSesi = $izin->contains(
                fn($item) => $item->jenis === 'Sakit'
            );

            /*
        |--------------------------------------------------------------------------
        | Tentukan status kalender
        |--------------------------------------------------------------------------
        */

            $status = 'hari_kerja';
            $labelStatus = 'Hari Kerja';

            if ($adaHadir) {
                // Minimal satu sesi disetujui berarti tanggal dihitung hadir.
                $status = 'hadir';
                $labelStatus = 'Hadir';
            } elseif ($adaMenunggu) {
                $status = 'menunggu';
                $labelStatus = 'Menunggu Validasi';
            } elseif ($izinPenuh && $sakitPenuh) {
                $status = 'izin_sakit';
                $labelStatus = 'Izin / Sakit';
            } elseif ($izinPenuh) {
                $status = 'izin';
                $labelStatus = 'Izin';
            } elseif ($sakitPenuh) {
                $status = 'sakit';
                $labelStatus = 'Sakit';
            } elseif ($adaDitolak) {
                $status = 'ditolak';
                $labelStatus = 'Ditolak';
            } elseif ($adaIzinSesi && $adaSakitSesi) {
                $status = 'izin_sakit_sesi';
                $labelStatus = 'Izin / Sakit Sesi';
            } elseif ($adaIzinSesi) {
                $status = 'izin_sesi';
                $labelStatus = 'Izin Sesi';
            } elseif ($adaSakitSesi) {
                $status = 'sakit_sesi';
                $labelStatus = 'Sakit Sesi';
            } elseif (
                $jadwal
                && $jadwal->jenis_hari === 'libur'
            ) {
                $status = 'libur';
                $labelStatus = 'Libur';
            } elseif (
                $jadwal
                && $jadwal->jenis_hari === 'kerja'
                && $tanggal->lt($hariIniCarbon)
            ) {
                $status = 'alpha';
                $labelStatus = 'Alpha';
            }

            /*
        |--------------------------------------------------------------------------
        | Hitung statistik kehadiran
        |--------------------------------------------------------------------------
        */

            if ($kalenderTersedia && $jadwal) {
                if ($jadwal->jenis_hari === 'kerja') {
                    if ($adaHadir) {
                        $jumlahHadir++;
                    } elseif (
                        $tanggal->lt($hariIniCarbon)
                        && !$izinPenuh
                        && !$sakitPenuh
                        && !$adaMenunggu
                    ) {
                        /*
                     * Tanggal kerja yang telah lewat tanpa sesi disetujui,
                     * tanpa izin/sakit satu hari penuh, dan tanpa pengajuan
                     * yang masih menunggu dihitung Alpha.
                     *
                     * Absensi yang ditolak tetap dapat dihitung Alpha.
                     * Izin hanya satu sesi juga tidak menutup satu hari penuh.
                     */
                        $jumlahAlpha++;
                    }
                }

                // Izin dan sakit dihitung per tanggal, bukan per catatan.
                if ($izinPenuh) {
                    $jumlahIzin++;
                }

                if ($sakitPenuh) {
                    $jumlahSakit++;
                }
            }

            // Hitung tanggal yang masih menunggu validasi.
            if (!$adaHadir && $adaMenunggu) {
                $jumlahMenunggu++;
            }

            // Hitung tanggal dengan sesi yang ditolak dan tidak memiliki sesi disetujui.
            if (!$adaHadir && $adaDitolak) {
                $jumlahDitolak++;
            }

            /*
        |--------------------------------------------------------------------------
        | Hitung keterlambatan
        |--------------------------------------------------------------------------
        |
        | Hanya sesi pagi yang telah disetujui.
        */

            $sesiPagiDisetujui = $sesiDisetujui->where(
                'sesi',
                'pagi'
            );

            foreach ($sesiPagiDisetujui as $sesiPagi) {
                $menitTerlambat = (int) (
                    $sesiPagi->terlambat_menit ?? 0
                );

                if ($menitTerlambat > 0) {
                    $jumlahTerlambat++;
                    $totalTerlambatMenit += $menitTerlambat;
                }
            }

            /*
        |--------------------------------------------------------------------------
        | Hitung durasi lembur
        |--------------------------------------------------------------------------
        |
        | Hanya lembur dari sesi yang telah disetujui.
        */

            foreach ($sesiDisetujui as $sesiDisetujuiItem) {
                $totalLemburMenit += (int) (
                    $sesiDisetujuiItem->durasi_lembur_menit ?? 0
                );
            }

            /*
        |--------------------------------------------------------------------------
        | Simpan data kalender harian untuk Blade
        |--------------------------------------------------------------------------
        */

            $kalenderHari[] = [
                'tanggal' => $tanggal->copy(),
                'tanggal_string' => $tanggalString,

                'jenis_hari' => $jadwal?->jenis_hari,
                'keterangan_hari' => $jadwal?->keterangan,

                'status' => $status,
                'label_status' => $labelStatus,

                'absensi' => $absensi,
                'sesi' => $sesi,
                'izin' => $izin,

                'ada_hadir' => $adaHadir,
                'ada_menunggu' => $adaMenunggu,
                'ada_ditolak' => $adaDitolak,

                'izin_penuh' => $izinPenuh,
                'sakit_penuh' => $sakitPenuh,
            ];
        }

        /*
    |--------------------------------------------------------------------------
    | Susun statistik untuk tampilan
    |--------------------------------------------------------------------------
    */

        $statistik = [
            'hari_kerja' => $jumlahHariKerja,
            'hadir' => $kalenderTersedia ? $jumlahHadir : null,
            'alpha' => $kalenderTersedia ? $jumlahAlpha : null,
            'izin' => $kalenderTersedia ? $jumlahIzin : null,
            'sakit' => $kalenderTersedia ? $jumlahSakit : null,

            'terlambat' => $jumlahTerlambat,
            'total_terlambat_menit' => $totalTerlambatMenit,
            'total_lembur_menit' => $totalLemburMenit,

            'menunggu' => $jumlahMenunggu,
            'ditolak' => $jumlahDitolak,
        ];

        return view('admin.riwayat-absensi-pegawai', [
            'pegawai' => $pegawai,
            'bulan' => $bulan,
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'kalenderTanggal' => $kalenderTanggal,
            'absensiHarian' => $absensiHarian,
            'kalenderTersedia' => $kalenderTersedia,
            'hariIni' => $hariIni,
            'kalenderHari' => $kalenderHari,
            'statistik' => $statistik,
        ]);
    }

    //fungsi dari controller Absensi Sebelumnya (validasi absensi)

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

    private function pastikanBolehValidasiSesi(
        AbsensiKaryawanSesi $sesi
    ): void {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && in_array($user->role, ['admin', 'super_admin'], true),
            403,
            'Anda tidak memiliki akses untuk memvalidasi absensi.'
        );

        $sesi->loadMissing('absensiKaryawan.pegawai.user');

        $pemilikUser = $sesi->absensiKaryawan
            ->pegawai
            ->user;

        // Tidak boleh memvalidasi absensi milik sendiri.
        abort_if(
            $pemilikUser && (int) $pemilikUser->id === (int) $user->id,
            403,
            'Anda tidak dapat memvalidasi absensi milik sendiri.'
        );

        // Absensi Super Admin hanya dapat divalidasi Super Admin lain.
        if ($pemilikUser?->role === 'super_admin') {
            abort_unless(
                $user->role === 'super_admin',
                403,
                'Absensi Super Admin hanya dapat divalidasi oleh Super Admin lain.'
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


    private function hitungUlangStatusHarian(
        AbsensiKaryawan $absensi
    ): void {
        $absensi->load([
            'sesiAbsensi',
            'statusIzin',
        ]);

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
    | 2. AMBIL SESI ABSENSI YANG DISETUJUI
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
    | 3. AMBIL PENGAJUAN IZIN DAN SAKIT
    |--------------------------------------------------------------------------
    */

        $pengajuanDisetujui = $absensi->statusIzin
            ->where('status_pengajuan', 'Disetujui');

        $pengajuanMenunggu = $absensi->statusIzin
            ->where('status_pengajuan', 'Menunggu Persetujuan');

        $adaPengajuanMenunggu = $pengajuanMenunggu->isNotEmpty();

        $pengajuanIzin = $pengajuanDisetujui
            ->where('jenis', 'Izin');

        $pengajuanSakit = $pengajuanDisetujui
            ->where('jenis', 'Sakit');

        /*
    |--------------------------------------------------------------------------
    | 4. PERIKSA IZIN / SAKIT SEHARI PENUH
    |--------------------------------------------------------------------------
    */

        $cekPenuh = function ($pengajuan) {
            $izinSehariPenuh = $pengajuan->contains(
                fn($item) => $item->sesi === null
            );

            $sesi = $pengajuan
                ->pluck('sesi')
                ->filter()
                ->unique();

            $keduaSesiDisetujui = $sesi->contains('pagi')
                && $sesi->contains('sore');

            return $izinSehariPenuh || $keduaSesiDisetujui;
        };

        $izinPenuh = $cekPenuh($pengajuanIzin);
        $sakitPenuh = $cekPenuh($pengajuanSakit);

        /*
    |--------------------------------------------------------------------------
    | 5. PERIKSA SESI IZIN / SAKIT
    |--------------------------------------------------------------------------
    */

        $sesiIzinPagi = $pengajuanIzin->contains(
            fn($item) => $item->sesi === 'pagi'
        );

        $sesiIzinSore = $pengajuanIzin->contains(
            fn($item) => $item->sesi === 'sore'
        );

        $sesiSakitPagi = $pengajuanSakit->contains(
            fn($item) => $item->sesi === 'pagi'
        );

        $sesiSakitSore = $pengajuanSakit->contains(
            fn($item) => $item->sesi === 'sore'
        );

        $izinPagiDisetujui = $sesiIzinPagi || $sesiSakitPagi;
        $izinSoreDisetujui = $sesiIzinSore || $sesiSakitSore;

        /*
    |--------------------------------------------------------------------------
    | 6. TENTUKAN STATUS HARIAN
    |--------------------------------------------------------------------------
    */

        if ($izinPenuh) {
            $status = 'Izin';
        } elseif ($sakitPenuh) {
            $status = 'Sakit';
        } elseif ($adaPengajuanMenunggu) {
            $status = 'Belum Lengkap';
        } elseif ($jumlahSesiDisetujui === 2) {
            // Full hanya jika kedua sesi benar-benar melakukan absensi.
            $status = $sesiSore->waktu_absen->format('H:i:s') >= '17:00:00'
                ? 'Full'
                : 'Setengah Hari';
        } elseif ($jumlahSesiDisetujui === 1) {
            // Satu sesi hadir dan sesi lainnya Izin/Sakit.
            if ($izinPagiDisetujui || $izinSoreDisetujui) {
                $status = 'Setengah Hari';
            } else {
                $status = $sudahDitutup
                    ? 'Setengah Hari'
                    : 'Belum Lengkap';
            }
        } elseif (
            $izinPagiDisetujui || $izinSoreDisetujui
        ) {
            // Hanya satu sesi Izin/Sakit tanpa kehadiran.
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

        $absensi->update([
            'status_harian' => $status,
        ]);
    }

    /**
     * Mengekspor rekap absensi bulanan seluruh pegawai ke Excel.
     */
    public function exportAbsensiBulanan(Request $request)
    {
        $this->authorizeAdmin();

        // Validasi periode bulan yang akan diekspor.
        $validated = $request->validate([
            'filter_bulan' => [
                'required',
                'date_format:Y-m',
            ],
        ], [
            'filter_bulan.required' => 'Periode bulan wajib dipilih.',
            'filter_bulan.date_format' => 'Format periode bulan tidak valid.',
        ]);

        $bulan = $validated['filter_bulan'];

        // Ambil pegawai aktif yang wajib melakukan absensi.
        // Mengikuti ketentuan pada indexAbsensiGlobal().
        $pegawai = Pegawai::query()
            ->where('status', 'aktif')
            ->whereHas('jabatan')
            ->whereDoesntHave('user', function ($query) {
                $query->where('role', 'super_admin');
            })
            ->orderBy('nama')
            ->get();

        // Pastikan terdapat pegawai yang dapat diekspor.
        if ($pegawai->isEmpty()) {
            return redirect()
                ->route('admin.absensi.index', [
                    'mode' => 'bulanan',
                    'filter_bulan' => $bulan,
                ])
                ->with('error', 'Tidak ada data pegawai aktif yang dapat diekspor.');
        }

        // Nama file berdasarkan periode yang dipilih.
        $namaFile = 'Rekap-Absensi-Karyawan-' . $bulan . '.xlsx';

        // Buat dan unduh file Excel.
        return Excel::download(
            new AbsensiBulananExport($pegawai, $bulan),
            $namaFile
        );
    }
}
