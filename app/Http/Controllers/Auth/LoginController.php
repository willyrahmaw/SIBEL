<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $identifier = trim($request->string('identifier')->toString());
        $throttleKey = $this->throttleKey($identifier, $request->ip() ?? 'unknown');

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = str_contains($identifier, '@')
            ? User::query()->where('email', mb_strtolower($identifier))->first()
            : User::query()->where('phone', $identifier)->first();

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'identifier' => 'Email/nomor telepon atau kata sandi tidak sesuai.',
            ]);
        }

        if ($user->isPendingActivation()) {
            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda belum diaktifkan. Silakan buka tautan aktivasi yang dikirim oleh tutor Anda.',
            ]);
        }

        if ($user->isInactive()) {
            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda sedang dinonaktifkan. Hubungi tutor Anda untuk informasi lebih lanjut.',
            ]);
        }

        if (! $user->password || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'identifier' => 'Email/nomor telepon atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route($user->dashboardRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari akun.');
    }

    protected function throttleKey(string $identifier, string $ip): string
    {
        return 'login:'.Str::transliterate(mb_strtolower($identifier).'|'.$ip);
    }
}
