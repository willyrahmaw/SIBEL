<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $user->isPendingActivation()
                ? 'Akun Anda belum diaktifkan. Silakan buka tautan aktivasi yang dikirimkan kepada Anda.'
                : 'Akun Anda sedang dinonaktifkan.';

            return redirect()->route('login')->withErrors(['identifier' => $message]);
        }

        $expectedRole = UserRole::tryFrom($role);

        if (! $expectedRole || $user->role !== $expectedRole) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
