<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware untuk membatasi akses rute berdasarkan peran (role) pengguna yang sedang login.
 */
class CheckRole
{
    /**
     * Handle an incoming request.
     * Memastikan pengguna sudah login dan memiliki salah satu role yang diizinkan.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Tolak permintaan dengan HTTP 403 jika user belum login atau rolenya tidak termasuk daftar izin
        if (! auth()->check() || ! in_array(auth()->user()->role?->name, $roles, true)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.');
        }

        // Teruskan request ke controller tujuan jika lolos pengecekan role
        return $next($request);
    }
}
