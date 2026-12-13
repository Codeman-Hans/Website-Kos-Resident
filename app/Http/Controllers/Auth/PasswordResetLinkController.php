<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $genericMessage = 'Jika email Anda terdaftar, aktif, dan memenuhi syarat pemulihan mandiri, tautan reset password akan dikirimkan. Jika belum menerima email atau menggunakan akun sementara, silakan hubungi Admin atau pengelola kos.';

        // Jangan menerbitkan/mencatat token reset ke log saat mailer masih 'log'
        if (config('mail.default') === 'log') {
            return back()->with('status', $genericMessage);
        }

        $email = strtolower(trim((string) $request->input('email')));
        $user = User::where('email', $email)->first();

        if (! $user || ! $user->isEligibleForSelfPasswordReset()) {
            return back()->with('status', $genericMessage);
        }

        Password::sendResetLink(['email' => $user->email]);

        return back()->with('status', $genericMessage);
    }
}
