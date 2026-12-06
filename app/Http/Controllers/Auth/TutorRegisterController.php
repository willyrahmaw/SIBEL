<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TutorRegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TutorRegisterController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! $this->isRegistrationAllowed()) {
            return redirect()->route('login')
                ->with('status', 'Pendaftaran tutor publik dinonaktifkan. Silakan masuk dengan akun Anda.');
        }

        return view('auth.register-tutor');
    }

    public function store(TutorRegisterRequest $request): RedirectResponse
    {
        if (! $this->isRegistrationAllowed()) {
            abort(403, 'Pendaftaran tutor publik dinonaktifkan.');
        }

        $user = User::create([
            'name' => $request->string('name')->trim()->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->input('phone'),
            'role' => UserRole::Tutor,
            'status' => AccountStatus::Active,
            'activated_at' => now(),
            'password' => $request->string('password')->toString(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('tutor.dashboard')
            ->with('status', 'Akun tutor utama berhasil dibuat. Selamat datang di SIBEL!');
    }

    public static function isRegistrationAllowed(): bool
    {
        if (config('app.allow_public_tutor_registration', false)) {
            return true;
        }

        if (! Schema::hasTable('users')) {
            return false;
        }

        return ! User::query()->where('role', UserRole::Tutor->value)->exists();
    }
}
