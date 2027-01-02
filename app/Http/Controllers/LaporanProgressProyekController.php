<?php

namespace App\Http\Controllers;

use App\Models\LaporanProgressProyek;
use App\Models\Proyek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LaporanProgressProyekController extends Controller
{
    /**
     * Memastikan pengguna adalah Pengawas.
     */
    private function authorizePengawas(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'pengawas',
            403
        );
    }

    /**
     * Memastikan pengguna adalah Owner / Super Admin.
     */
    private function authorizeOwner(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'super_admin',
            403,
            'Anda tidak memiliki akses untuk melihat laporan progress proyek.'
        );
    }

    /**
     * Menampilkan halaman daftar laporan progress proyek untuk Pengawas.
     */
    public function index(): View
    {
        $this->authorizePengawas();

        $proyeks = Proyek::query()
            ->with('progressAnggarans')
            ->withCount([
                'laporanProgress',
            ])
            ->latest()
            ->get();

        $jenisProgress = [
            'Struktur',
            'Arsitektur',
            'MEP',
        ];

        $totalProyek = $proyeks->count();

        $totalLengkap = $proyeks->filter(
            function ($proyek) use ($jenisProgress) {

                $alokasi = $proyek->progressAnggarans
                    ->keyBy('jenis_pekerjaan');

                foreach ($jenisProgress as $jenis) {
                    if (
                        !$alokasi->has($jenis) ||
                        (int) $alokasi[$jenis]->alokasi_anggaran <= 0
                    ) {
                        return false;
                    }
                }

                return true;
            }
        )->count();

        $totalBelumLengkap = $totalProyek - $totalLengkap;

        return view(
            'pengawas.laporan-progress-pengawas',
            compact(
                'proyeks',
                'jenisProgress',
                'totalProyek',
                'totalLengkap',
                'totalBelumLengkap'
            )
        );
    }

    /**
     * Menampilkan detail laporan progress untuk Pengawas.
     */
    public function showPengawas(Proyek $proyek): View
    {
        $this->authorizePengawas();

        $proyek->load('progressAnggarans');

        $alokasi = $proyek->progressAnggarans
            ->keyBy('jenis_pekerjaan');

        $laporans = $proyek->laporanProgress()
            ->with('pengawas')
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10);

        $totalPenggunaan = $proyek->laporanProgress()
            ->selectRaw('
                SUM(nominal_struktur) as struktur,
                SUM(nominal_arsitektur) as arsitektur,
                SUM(nominal_mep) as mep
            ')
            ->first();

        return view(
            'pengawas.detail-laporan-progress',
            compact(
                'proyek',
                'alokasi',
                'laporans',
                'totalPenggunaan'
            )
        );
    }

    /**
     * Menyimpan laporan progress baru.
     */
    public function store(
        Request $request,
        Proyek $proyek
    ): RedirectResponse {

        $this->authorizePengawas();

        $validated = $request->validate([
            'tanggal' => [
                'required',
                'date',
            ],
            'nominal_struktur' => [
                'required',
                'integer',
                'min:0',
            ],
            'nominal_arsitektur' => [
                'required',
                'integer',
                'min:0',
            ],
            'nominal_mep' => [
                'required',
                'integer',
                'min:0',
            ],
            'keterangan' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'lampiran' => [
                'nullable',
                'file',
                'mimes:pdf,xlsx,xls',
                'max:5120',
            ],
        ], [
            'tanggal.required' => 'Tanggal laporan wajib diisi.',
            'tanggal.date' => 'Tanggal laporan tidak valid.',

            'nominal_struktur.required' => 'Nominal Struktur wajib diisi.',
            'nominal_struktur.integer' => 'Nominal Struktur harus berupa angka bulat.',
            'nominal_struktur.min' => 'Nominal Struktur tidak boleh negatif.',

            'nominal_arsitektur.required' => 'Nominal Arsitektur wajib diisi.',
            'nominal_arsitektur.integer' => 'Nominal Arsitektur harus berupa angka bulat.',
            'nominal_arsitektur.min' => 'Nominal Arsitektur tidak boleh negatif.',

            'nominal_mep.required' => 'Nominal MEP wajib diisi.',
            'nominal_mep.integer' => 'Nominal MEP harus berupa angka bulat.',
            'nominal_mep.min' => 'Nominal MEP tidak boleh negatif.',

            'lampiran.mimes' => 'Lampiran harus berupa PDF atau Excel.',
            'lampiran.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $lampiran = null;

        if ($request->hasFile('lampiran')) {
            $lampiran = $request->file('lampiran')
                ->store('lampiran_progress', 'public');
        }

        try {

            DB::transaction(function () use (
                $proyek,
                $validated,
                $lampiran
            ) {

                // Kunci proyek agar laporan bersamaan tidak
                // menyebabkan penggunaan melewati alokasi.
                Proyek::query()
                    ->whereKey($proyek->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $alokasi = $proyek->progressAnggarans()
                    ->get()
                    ->keyBy('jenis_pekerjaan');

                $totalPenggunaan = $proyek->laporanProgress()
                    ->selectRaw('
                        COALESCE(SUM(nominal_struktur), 0) as struktur,
                        COALESCE(SUM(nominal_arsitektur), 0) as arsitektur,
                        COALESCE(SUM(nominal_mep), 0) as mep
                    ')
                    ->first();

                $unsur = [
                    'Struktur' => [
                        'input' => $validated['nominal_struktur'],
                        'terpakai' => (int) $totalPenggunaan->struktur,
                    ],
                    'Arsitektur' => [
                        'input' => $validated['nominal_arsitektur'],
                        'terpakai' => (int) $totalPenggunaan->arsitektur,
                    ],
                    'MEP' => [
                        'input' => $validated['nominal_mep'],
                        'terpakai' => (int) $totalPenggunaan->mep,
                    ],
                ];

                foreach ($unsur as $jenis => $data) {

                    $anggaran = $alokasi->get($jenis);

                    // Pastikan ketiga alokasi sudah tersedia
                    // dan nominal alokasinya lebih besar dari nol.
                    if (
                        !$anggaran ||
                        (int) $anggaran->alokasi_anggaran <= 0
                    ) {
                        throw new \DomainException(
                            'Alokasi anggaran belum ditentukan, silahkan hubungi admin terlebih dahulu.'
                        );
                    }

                    $totalBaru = $data['terpakai']
                        + (int) $data['input'];

                    if ($totalBaru > $anggaran->alokasi_anggaran) {

                        $sisaAnggaran = max(
                            0,
                            (int) $anggaran->alokasi_anggaran
                                - $data['terpakai']
                        );

                        throw new \DomainException(
                            "Penggunaan anggaran {$jenis} melebihi alokasi. "
                            . 'Sisa anggaran: Rp '
                            . number_format(
                                $sisaAnggaran,
                                0,
                                ',',
                                '.'
                            )
                            . '.'
                        );
                    }
                }

                LaporanProgressProyek::create([
                    'proyek_id' => $proyek->id,
                    'pengawas_id' => Auth::id(),
                    'tanggal' => $validated['tanggal'],
                    'nominal_struktur' => $validated['nominal_struktur'],
                    'nominal_arsitektur' => $validated['nominal_arsitektur'],
                    'nominal_mep' => $validated['nominal_mep'],
                    'keterangan' => $validated['keterangan'] ?? null,
                    'lampiran' => $lampiran,
                ]);
            });

        } catch (\DomainException $exception) {

            if ($lampiran) {
                Storage::disk('public')->delete($lampiran);
            }

            // Gunakan flash error agar ditampilkan oleh
            // SweetAlert global pada layouts.mobile.
            // Tidak menggunakan withErrors agar modal tidak terbuka lagi.
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());

        } catch (\Throwable $exception) {

            if ($lampiran) {
                Storage::disk('public')->delete($lampiran);
            }

            throw $exception;
        }

        return back()->with(
            'success',
            'Laporan progress proyek berhasil disimpan.'
        );
    }

    /**
     * Menampilkan daftar laporan progress untuk Owner.
     */
    public function indexOwner(Request $request): View
    {
        $this->authorizeOwner();

        $query = Proyek::query()
            ->with([
                'progressAnggarans',
                'laporanProgress:id,proyek_id,nominal_struktur,nominal_arsitektur,nominal_mep',
            ])
            ->withCount('laporanProgress');

        // Pencarian nama proyek.
        if ($request->filled('search')) {

            $keyword = trim($request->search);

            $query->where(
                'nama_proyek',
                'like',
                '%' . $keyword . '%'
            );
        }

        // Filter kelengkapan alokasi.
        $filterAlokasi = $request->input('alokasi', 'semua');

        if ($filterAlokasi === 'lengkap') {

            foreach (['Struktur', 'Arsitektur', 'MEP'] as $jenis) {

                $query->whereHas(
                    'progressAnggarans',
                    function ($q) use ($jenis) {
                        $q->where('jenis_pekerjaan', $jenis)
                            ->where('alokasi_anggaran', '>', 0);
                    }
                );
            }

        } elseif ($filterAlokasi === 'belum') {

            $query->where(function ($q) {

                foreach (['Struktur', 'Arsitektur', 'MEP'] as $jenis) {

                    $q->orWhereDoesntHave(
                        'progressAnggarans',
                        function ($subQuery) use ($jenis) {
                            $subQuery->where('jenis_pekerjaan', $jenis)
                                ->where('alokasi_anggaran', '>', 0);
                        }
                    );
                }
            });
        }

        $proyeks = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.manajemen-laporan-progress',
            compact('proyeks')
        );
    }

    /**
     * Menampilkan detail laporan progress untuk Owner.
     */
    public function show(Proyek $proyek): View
    {
        $this->authorizeOwner();

        $proyek->load('progressAnggarans');

        $penggunaan = $proyek->laporanProgress()
            ->selectRaw('
                COALESCE(SUM(nominal_struktur), 0) AS struktur,
                COALESCE(SUM(nominal_arsitektur), 0) AS arsitektur,
                COALESCE(SUM(nominal_mep), 0) AS mep
            ')
            ->first();

        $alokasi = $proyek->progressAnggarans
            ->keyBy('jenis_pekerjaan');

        $dataUnsur = [
            'Struktur' => (int) $penggunaan->struktur,
            'Arsitektur' => (int) $penggunaan->arsitektur,
            'MEP' => (int) $penggunaan->mep,
        ];

        $ringkasanProgress = collect($dataUnsur)->map(
            function ($terpakai, $jenis) use ($alokasi) {

                $alokasiAnggaran = (int) (
                    $alokasi->get($jenis)?->alokasi_anggaran ?? 0
                );

                $sisa = $alokasiAnggaran - $terpakai;

                return [
                    'jenis' => $jenis,
                    'alokasi' => $alokasiAnggaran,
                    'terpakai' => $terpakai,
                    'sisa' => $sisa,
                    'persentase' => $alokasiAnggaran > 0
                        ? round(($terpakai / $alokasiAnggaran) * 100, 2)
                        : 0,
                    'sudah_dialokasikan' => $alokasiAnggaran > 0,
                ];
            }
        )->values();

        // Ringkasan keseluruhan proyek.
        $totalRab = $ringkasanProgress->sum('alokasi');
        $totalTerpakai = $ringkasanProgress->sum('terpakai');
        $totalSisa = $totalRab - $totalTerpakai;

        $persentaseKeseluruhan = $totalRab > 0
            ? round(($totalTerpakai / $totalRab) * 100, 2)
            : 0;

        // Riwayat seluruh laporan dari semua Pengawas.
        $laporanProgress = $proyek->laporanProgress()
            ->with('pengawas')
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10);

        return view(
            'admin.detail-laporan-progress',
            compact(
                'proyek',
                'ringkasanProgress',
                'totalRab',
                'totalTerpakai',
                'totalSisa',
                'persentaseKeseluruhan',
                'laporanProgress'
            )
        );
    }
}
