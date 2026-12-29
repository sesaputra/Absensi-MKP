<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Models\LaporanHarian;
use App\Models\ItemPekerjaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class LaporanHarianController extends Controller
{
    // 1. Menampilkan Form Laporan di HP Pengawas
    public function create(Proyek $proyek)
    {
        $tanggalHariIni = Carbon::now()->format('Y-m-d');

        // Tarik semua daftar item pekerjaan yang harus digarap di proyek ini
        $proyek->load('itemPekerjaans');

        // Cek apakah Pengawas sudah pernah bikin laporan hari ini (untuk mode Edit)
        $laporanHariIni = LaporanHarian::where('proyek_id', $proyek->id)
            ->where('tanggal', $tanggalHariIni)
            ->first();

        return view('pengawas.laporan-harian', compact('proyek', 'laporanHariIni', 'tanggalHariIni'));
    }

    // 2. Menyimpan Laporan Teks dan Mengubah Progres Slider (Smart Change-Log)
    public function store(Request $request, Proyek $proyek)
    {
        $tanggalHariIni = Carbon::now()->format('Y-m-d');

        $request->validate([
            'kegiatan' => 'required|string',
            'progres' => 'array',
            'progres.*' => 'numeric|min:0|max:100'
        ]);

        $pegawai_id = $request->user()->pegawai->id;

        try {
            DB::transaction(function () use ($request, $proyek, $tanggalHariIni, $pegawai_id) {

                // 1. Deteksi PERUBAHAN Slider
                $catatanProgres = "";
                if ($request->has('progres')) {
                    foreach ($request->progres as $item_id => $nilai_progres) {
                        $item = ItemPekerjaan::find($item_id);
                        if ($item) {
                            // LOGIKA PINTAR: Hanya catat jika angkanya BERUBAH (Slider digeser)
                            if ($item->progres_sekarang != $nilai_progres) {
                                // Contoh output: 🔹 Pekerjaan Atap: 0% ➔ 20%
                                $catatanProgres .= "\n🔹 " . $item->nama_pekerjaan . " : " . $item->progres_sekarang . "% ➔ " . $nilai_progres . "%";

                                // Update database fisik
                                $item->update(['progres_sekarang' => $nilai_progres]);
                            }
                        }
                    }
                }

                $kegiatanFinal = $request->kegiatan;

                // Pisahkan teks kegiatan murni dengan blok progres (jika Pengawas sedang mengedit laporan)
                $bagianAtas = explode('📋 [PERGERAKAN PROGRES HARI INI]:', $kegiatanFinal)[0];

                // Jika hari ini ADA slider yang digeser, kita buat/perbarui blok laporannya
                if ($catatanProgres != "") {
                    $kegiatanFinal = trim($bagianAtas) . "\n\n📋 [PERGERAKAN PROGRES HARI INI]:" . $catatanProgres;
                }
                // Jika tidak ada slider yang digeser (mungkin Pengawas cuma ngedit teks cuaca), biarkan teks aslinya utuh
                else {
                    $kegiatanFinal = $request->kegiatan;
                }

                // 2. Simpan ke Database
                LaporanHarian::updateOrCreate(
                    [
                        'proyek_id' => $proyek->id,
                        'tanggal' => $tanggalHariIni
                    ],
                    [
                        'pegawai_id' => $pegawai_id,
                        'kegiatan' => $kegiatanFinal,
                        'status_validasi' => 'Menunggu Persetujuan',
                    ]
                );
            });

            return redirect()->route('pengawas.dashboard')->with('success', 'Laporan progres fisik harian berhasil dikirim!');
        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    // 3. Menampilkan Riwayat Laporan Harian untuk ADMIN
    // Hanya laporan yang sudah disetujui Admin
    public function indexAdmin(Request $request, Proyek $proyek)
    {
        // Validasi filter bulan
        $request->validate([
            'bulan' => 'nullable|date_format:Y-m',
        ]);

        // 1. Ambil daftar bulan yang memiliki laporan DISETUJUI
        $availableMonths = LaporanHarian::query()
            ->where('proyek_id', $proyek->id)
            ->where('status_validasi', 'Disetujui')
            ->orderByDesc('tanggal')
            ->pluck('tanggal')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m');
            })
            ->unique()
            ->values();

        // 2. Tentukan bulan yang ditampilkan
        // Default: bulan dari laporan disetujui terbaru
        $selectedMonth = $request->input('bulan');

        if (!$selectedMonth) {
            $selectedMonth = $availableMonths->first()
                ?? Carbon::now()->format('Y-m');
        }

        // 3. Pecah tahun dan bulan
        $year = substr($selectedMonth, 0, 4);
        $month = substr($selectedMonth, 5, 2);

        // 4. Ambil laporan hanya jika sudah disetujui Admin
        $riwayatLaporan = LaporanHarian::with([
            'pegawai.jabatan',
        ])
            ->where('proyek_id', $proyek->id)
            ->where('status_validasi', 'Disetujui')
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->orderByDesc('tanggal')
            ->get();

        return view('admin.riwayat-laporan-proyek', compact(
            'proyek',
            'riwayatLaporan',
            'availableMonths',
            'selectedMonth'
        ));
    }

    
public function indexGlobal(Request $request)
{
    $data = $request->validate([
        'proyek_id' => 'nullable|integer|exists:proyeks,id',
        'bulan' => 'nullable|date_format:Y-m',
        'search' => 'nullable|string|max:100',
    ]);

    // Daftar proyek untuk dropdown filter.
    $daftarProyek = Proyek::query()
        ->whereIn('id', function ($query) {
            $query->select('proyek_id')
                ->from('laporan_harians')
                ->whereNotNull('proyek_id')
                ->distinct();
        })
        ->orderBy('nama_proyek')
        ->get(['id', 'nama_proyek']);

    // Query laporan.
    $query = LaporanHarian::query();

    if (!empty($data['proyek_id'])) {
        $query->where('proyek_id', $data['proyek_id']);
    }

    if (!empty($data['bulan'])) {
        $awalBulan = Carbon::createFromFormat('Y-m', $data['bulan'])
            ->startOfMonth();

        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $query->whereBetween('tanggal', [
            $awalBulan->toDateString(),
            $akhirBulan->toDateString(),
        ]);
    }

    // Ringkasan laporan berdasarkan proyek.
    $ringkasanLaporan = $query
        ->select('proyek_id')
        ->selectRaw('COUNT(*) as total_laporan')
        ->selectRaw("
            SUM(
                CASE WHEN status_validasi = 'Menunggu Persetujuan'
                THEN 1 ELSE 0 END
            ) as jumlah_menunggu
        ")
        ->selectRaw("
            SUM(
                CASE WHEN status_validasi = 'Disetujui'
                THEN 1 ELSE 0 END
            ) as jumlah_disetujui
        ")
        ->selectRaw("
            SUM(
                CASE WHEN status_validasi = 'Ditolak'
                THEN 1 ELSE 0 END
            ) as jumlah_ditolak
        ")
        ->groupBy('proyek_id')
        ->get()
        ->keyBy('proyek_id');

    // Ambil proyek yang memiliki laporan sesuai filter.
    $proyeksQuery = Proyek::query()
        ->whereIn('id', $ringkasanLaporan->keys());

    // Pencarian nama proyek.
    if (!empty($data['search'])) {
        $proyeksQuery->where(
            'nama_proyek',
            'like',
            '%' . $data['search'] . '%'
        );
    }

    $proyeks = $proyeksQuery
        ->orderBy('nama_proyek')
        ->get(['id', 'nama_proyek'])
        ->map(function ($proyek) use ($ringkasanLaporan) {
            $statistik = $ringkasanLaporan->get($proyek->id);

            $proyek->total_laporan = (int) $statistik->total_laporan;
            $proyek->jumlah_menunggu = (int) $statistik->jumlah_menunggu;
            $proyek->jumlah_disetujui = (int) $statistik->jumlah_disetujui;
            $proyek->jumlah_ditolak = (int) $statistik->jumlah_ditolak;

            return $proyek;
        });

    return view('admin.laporan-harian-index', compact(
        'proyeks',
        'daftarProyek',
        'data'
    ));
}

}
