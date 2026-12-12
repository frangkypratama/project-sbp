<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * User dengan password awal (dibuat/di-reset admin) diarahkan ke halaman
 * profil sampai ia mengganti password-nya sendiri.
 */
class EnsurePasswordChanged
{
    /** Route yang tetap boleh dibuka sebelum password diganti. */
    private const BOLEH = [
        'profile.edit',
        'profile.update-password',
        'logout',
        'profil-kantor.logo',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->must_change_password || $request->routeIs(...self::BOLEH)) {
            return $next($request);
        }

        $pesan = 'Anda masih memakai password awal. Silakan ganti password terlebih dahulu.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $pesan], 403);
        }

        return redirect()->route('profile.edit')->with('warning', $pesan);
    }
}
