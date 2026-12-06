<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function showPasswordForm(Request $request): View
    {
        return view('profile.password', [
            'user' => auth()->user(),
            'isCashier' => $request->routeIs('kasir.*'),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        /** @var User $user */
        $user = auth()->user();
        $user->update([
            'password' => $validated['password'],
        ]);

        $redirectRoute = $request->routeIs('kasir.*') ? 'kasir.password' : 'admin.password';

        return redirect()->route($redirectRoute)
            ->with('success', 'Password akun Anda berhasil diperbarui!');
    }
}
