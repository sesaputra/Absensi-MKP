<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Proses autentikasi pengguna.
     */

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()
                ->withErrors([
                    'email' => 'Email atau password yang Anda masukkan salah.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        // Periksa apakah akun masih memiliki hak akses.
        if (!$user->canAccessSystem()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun Anda tidak memiliki akses ke sistem. Silakan hubungi administrator.',
            ])->onlyInput('email');
        }

        // Super Admin dan Admin.
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return redirect()->intended('/dashboard');
        }

        // Pengawas.
        if ($user->isPengawas()) {
            return redirect()->intended('/pengawas/dashboard');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()->withErrors([
            'email' => 'Akun Anda tidak memiliki akses ke sistem.',
        ]);
    }


    /**
     * Logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        // Hapus session login.
        $request->session()->invalidate();

        // Regenerasi CSRF token.
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
