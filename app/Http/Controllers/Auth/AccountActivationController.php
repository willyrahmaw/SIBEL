<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateAccountRequest;
use App\Services\AccountActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountActivationController extends Controller
{
    public function __construct(
        private readonly AccountActivationService $activationService,
    ) {}

    public function show(string $token): View
    {
        $activationToken = $this->activationService->findValidToken($token);

        return view('auth.activate', [
            'token' => $token,
            'activationToken' => $activationToken,
            'user' => $activationToken?->user,
        ]);
    }

    public function store(ActivateAccountRequest $request, string $token): RedirectResponse
    {
        $user = $this->activationService->activate(
            plainToken: $token,
            password: $request->string('password')->toString(),
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute())
            ->with('status', 'Akun Anda berhasil diaktifkan. Selamat datang di SIBEL!');
    }
}
