<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller untuk menangani autentikasi pengguna (login, validasi status aktif, dan logout).
 */
class AuthController extends Controller
{
    /**
     * Tampilkan halaman form login.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Proses percobaan login dan pastikan akun berstatus aktif sebelum masuk ke sistem.
     */
    public function login(Request $request)
    {
        // Validasi format input username dan password
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Coba autentikasi dan regenerasi session ID untuk mencegah session fixation
        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            $user = Auth::user();

            // Tolak akses jika akun dinonaktifkan oleh Admin meskipun kredensial benar
            if (! $user->is_active) {
                // Hapus sesi pengguna dan regenerasi token CSRF saat logout
        Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                // Kembalikan ke form login dengan pesan error jika username/password salah
        return back()->withErrors([
                    'username' => 'Akun Anda tidak aktif.',
                ]);
            }

            // Arahkan ke halaman tujuan sebelumnya (atau '/' jika tidak ada)
        return redirect()->intended('/');
        }

        // Kembalikan ke form login dengan pesan error jika username/password salah
        return back()->withErrors([
            'username' => 'Username atau password salah.',
        ])->onlyInput('username');
    }

    /**
     * Keluarkan pengguna dari sesi aktif dan reset token CSRF.
     */
    public function logout(Request $request)
    {
        // Hapus sesi pengguna dan regenerasi token CSRF saat logout
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
