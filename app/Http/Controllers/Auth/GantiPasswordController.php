<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GantiPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GantiPasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.ganti-password');
    }

    public function update(GantiPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
            'harus_ganti_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('portal')->with('status', 'Kata sandi berhasil diganti.');
    }
}
