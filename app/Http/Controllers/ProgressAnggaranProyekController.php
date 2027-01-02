<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Models\ProgressAnggaranProyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProgressAnggaranProyekController extends Controller
{
    /**
     * Memastikan hanya Super Admin yang dapat mengatur alokasi.
     */
    private function authorizeSuperAdmin(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->role === 'super_admin',
            403,
            'Anda tidak memiliki akses untuk mengatur alokasi anggaran progress.'
        );
    }

    /**
     * Memperbarui alokasi anggaran unsur progress proyek.
     */
    public function update(Request $request, Proyek $proyek)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'struktur' => ['required', 'integer', 'min:0'],
            'arsitektur' => ['required', 'integer', 'min:0'],
            'mep' => ['required', 'integer', 'min:0'],
        ], [
            'struktur.required' => 'Alokasi Struktur wajib diisi.',
            'struktur.integer' => 'Alokasi Struktur harus berupa angka bulat.',
            'struktur.min' => 'Alokasi Struktur tidak boleh kurang dari 0.',

            'arsitektur.required' => 'Alokasi Arsitektur wajib diisi.',
            'arsitektur.integer' => 'Alokasi Arsitektur harus berupa angka bulat.',
            'arsitektur.min' => 'Alokasi Arsitektur tidak boleh kurang dari 0.',

            'mep.required' => 'Alokasi MEP wajib diisi.',
            'mep.integer' => 'Alokasi MEP harus berupa angka bulat.',
            'mep.min' => 'Alokasi MEP tidak boleh kurang dari 0.',
        ]);

        $totalAlokasi =
            (int) $validated['struktur']
            + (int) $validated['arsitektur']
            + (int) $validated['mep'];

        $totalRab = (int) $proyek->anggaran;

        if ($totalAlokasi !== $totalRab) {
            throw ValidationException::withMessages([
                'struktur' => 'Total alokasi Struktur, Arsitektur, dan MEP harus sama dengan RAB proyek.',
            ]);
        }

        DB::transaction(function () use ($proyek, $validated) {
            // Mengunci data proyek selama proses pemeriksaan dan penyimpanan.
            $proyekTerkunci = Proyek::query()
                ->lockForUpdate()
                ->findOrFail($proyek->id);

            // Menghitung seluruh penggunaan yang telah dilaporkan Pengawas.
            $penggunaan = $proyekTerkunci->laporanProgress()
                ->selectRaw('
                    COALESCE(SUM(nominal_struktur), 0) AS struktur,
                    COALESCE(SUM(nominal_arsitektur), 0) AS arsitektur,
                    COALESCE(SUM(nominal_mep), 0) AS mep
                ')
                ->first();

            $daftarUnsur = [
                'Struktur' => [
                    'alokasi' => (int) $validated['struktur'],
                    'penggunaan' => (int) $penggunaan->struktur,
                ],
                'Arsitektur' => [
                    'alokasi' => (int) $validated['arsitektur'],
                    'penggunaan' => (int) $penggunaan->arsitektur,
                ],
                'MEP' => [
                    'alokasi' => (int) $validated['mep'],
                    'penggunaan' => (int) $penggunaan->mep,
                ],
            ];

            // Alokasi tidak boleh lebih kecil dari penggunaan yang sudah tercatat.
            foreach ($daftarUnsur as $unsur => $data) {
                if ($data['alokasi'] < $data['penggunaan']) {
                    throw ValidationException::withMessages([
                        strtolower($unsur) => sprintf(
                            'Alokasi %s tidak boleh lebih kecil dari penggunaan yang sudah tercatat sebesar Rp %s.',
                            $unsur,
                            number_format($data['penggunaan'], 0, ',', '.')
                        ),
                    ]);
                }
            }

            // Simpan alokasi untuk ketiga unsur.
            foreach ($daftarUnsur as $unsur => $data) {
                ProgressAnggaranProyek::updateOrCreate(
                    [
                        'proyek_id' => $proyekTerkunci->id,
                        'jenis_pekerjaan' => $unsur,
                    ],
                    [
                        'alokasi_anggaran' => $data['alokasi'],
                    ]
                );
            }
        });

        return redirect()
            ->back()
            ->with('success', 'Alokasi anggaran progress proyek berhasil diperbarui.');
    }
}
