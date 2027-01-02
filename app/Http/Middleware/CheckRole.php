<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Membatasi akses berdasarkan role user.
     */
    public function handle(
        Request $request,
        Closure $next,
        ...$roles
    ): Response {
        $user = $request->user();

        if (!$user) {
            abort(401, 'Anda harus login terlebih dahulu.');
        }

        // Periksa kembali kelayakan akun Pengawas dan Karyawan.
        if (
            ($user->isPengawas() || $user->isKaryawan())
            && !$user->canAccessSystem()
        ) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => 'Akses akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
                ]);
        }

        // Periksa hak akses berdasarkan role.
        if (!in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        return $next($request);
    }
}
