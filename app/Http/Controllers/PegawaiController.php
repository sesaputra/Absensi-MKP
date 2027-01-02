<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PegawaiController extends Controller
{
    /**
     * Role yang boleh mengelola pegawai.
     */
    private const ALLOWED_ROLES = ['admin', 'super_admin'];

    /**
     * Role pegawai yang ditentukan berdasarkan jabatan.
     */
    private const EMPLOYEE_ROLES = ['pengawas', 'karyawan'];

    private function authorizeManage(): void
    {
        if (
            !Auth::check() ||
            !in_array(Auth::user()->role, self::ALLOWED_ROLES, true)
        ) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }
    }

    /**
     * Menentukan role berdasarkan nama jabatan.
     */
    private function determineEmployeeRole(Jabatan $jabatan): string
    {
        return strtolower(trim($jabatan->nama_jabatan)) === 'pengawas'
            ? 'pengawas'
            : 'karyawan';
    }

    public function index()
    {
        $pegawais = Pegawai::with(['user', 'jabatan'])
            ->latest()
            ->get();

        $jabatans = Jabatan::latest()->get();

        // Statistik Pegawai.
        $totalPegawai = $pegawais->count();

        $pegawaiAktif = $pegawais
            ->where('status', 'aktif')
            ->count();

        $pegawaiNonaktif = $pegawais
            ->where('status', 'nonaktif')
            ->count();

        // Statistik Jabatan.
        $totalJabatan = $jabatans->count();

        return view(
            'admin.manajemen-pegawai',
            compact(
                'pegawais',
                'jabatans',
                'totalPegawai',
                'pegawaiAktif',
                'pegawaiNonaktif',
                'totalJabatan'
            )
        );
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'nama'       => ['required', 'string', 'max:255'],
            'jabatan_id' => ['required', 'exists:jabatans,id'],
            'no_telp'    => ['nullable', 'string', 'max:20'],
            'status'     => ['required', 'in:aktif,nonaktif'],
        ]);

        $jabatan = Jabatan::findOrFail($validated['jabatan_id']);

        // Email dan password wajib jika jabatan mengizinkan login.
        if ($jabatan->allowsLogin()) {
            $request->validate([
                'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ]);
        }

        DB::transaction(function () use ($request, $validated, $jabatan) {
            $userId = null;

            if ($jabatan->allowsLogin()) {
                $user = User::create([
                    'name'     => $validated['nama'],
                    'email'    => $request->email,
                    'password' => Hash::make($request->password),
                    'role'     => $this->determineEmployeeRole($jabatan),
                ]);

                $userId = $user->id;
            }

            Pegawai::create([
                'user_id'    => $userId,
                'nama'       => $validated['nama'],
                'jabatan_id' => $validated['jabatan_id'],
                'no_telp'    => $validated['no_telp'] ?? null,
                'status'     => $validated['status'],
            ]);
        });

        return back()->with('success', 'Pegawai berhasil ditambahkan!');
    }

    public function update(Request $request, Pegawai $pegawai)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'nama'       => ['required', 'string', 'max:255'],
            'jabatan_id' => ['required', 'exists:jabatans,id'],
            'no_telp'    => ['nullable', 'string', 'max:20'],
            'status'     => ['required', 'in:aktif,nonaktif'],
        ]);

        $jabatan = Jabatan::findOrFail($validated['jabatan_id']);

        $hasAccount = !empty($pegawai->user_id);

        // Validasi akun sebelum transaksi.
        if ($hasAccount) {
            $request->validate([
                'email' => [
                    'required',
                    'email',
                    'max:255',
                    'unique:users,email,' . $pegawai->user_id,
                ],
                'password' => ['nullable', 'string', 'min:8'],
            ]);
        } elseif ($jabatan->allowsLogin()) {
            $request->validate([
                'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ]);
        }

        DB::transaction(function () use (
            $request,
            $pegawai,
            $jabatan,
            $validated,
            $hasAccount
        ) {
            if ($hasAccount) {
                // Memperbarui akun yang sudah tersedia.
                $user = User::findOrFail($pegawai->user_id);

                $user->name = $validated['nama'];
                $user->email = $request->email;

                if ($request->filled('password')) {
                    $user->password = Hash::make($request->password);
                }

                // Role Admin dan Super Admin tidak boleh tertimpa.
                // Role Pengawas dan Karyawan mengikuti jabatan terbaru.
                if (
                    in_array(
                        $user->role,
                        self::EMPLOYEE_ROLES,
                        true
                    )
                    && $jabatan->allowsLogin()
                ) {
                    $user->role = $this->determineEmployeeRole($jabatan);
                }

                $user->save();
            } elseif ($jabatan->allowsLogin()) {
                // Membuat akun jika sebelumnya belum tersedia.
                $user = User::create([
                    'name'     => $validated['nama'],
                    'email'    => $request->email,
                    'password' => Hash::make($request->password),
                    'role'     => $this->determineEmployeeRole($jabatan),
                ]);

                $pegawai->user_id = $user->id;
            }

            // Menyimpan perubahan data pegawai.
            $pegawai->nama = $validated['nama'];
            $pegawai->jabatan_id = $validated['jabatan_id'];
            $pegawai->no_telp = $validated['no_telp'] ?? null;
            $pegawai->status = $validated['status'];

            $pegawai->save();
        });

        return back()->with('success', 'Data pegawai berhasil diperbarui!');
    }

    public function destroy(Pegawai $pegawai)
    {
        $this->authorizeManage();

        DB::transaction(function () use ($pegawai) {
            // Akun dihapus hanya ketika data pegawai dihapus.
            if ($pegawai->user_id) {
                User::find($pegawai->user_id)?->delete();
            }

            $pegawai->delete();
        });

        return back()->with('success', 'Pegawai berhasil dihapus!');
    }
}
