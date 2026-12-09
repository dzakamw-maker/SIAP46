<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller untuk pengelolaan ubah password akun Admin maupun Kasir yang sedang login.
 */
class PasswordController extends Controller
{
    /**
     * Tampilkan form ubah password sesuai konteks rute (Admin atau Kasir).
     */
    public function showPasswordForm(Request $request): View
    {
        return view('profile.password', [
            'user' => auth()->user(),
            'isCashier' => $request->routeIs('kasir.*'),
        ]);
    }

    /**
     * Validasi dan simpan password baru pengguna yang sedang login.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        // Validasi panjang minimal dan konfirmasi password baru
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        // Simpan password baru (otomatis ter-hash oleh cast model User) lalu arahkan kembali
        /** @var User $user */
        $user = auth()->user();
        $user->update([
            'password' => $validated['password'],
        ]);

        // Tentukan rute redirect kembali sesuai peran (kasir atau admin)
        $redirectRoute = $request->routeIs('kasir.*') ? 'kasir.password' : 'admin.password';

        return redirect()->route($redirectRoute)
            ->with('success', 'Password akun Anda berhasil diperbarui!');
    }
}
