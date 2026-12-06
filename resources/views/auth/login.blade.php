<x-layouts.guest title="Masuk">
    <div class="mb-6">
        <h1 class="text-xl font-bold text-text">Masuk ke SIBEL</h1>
        <p class="mt-1 text-sm text-muted">Masuk sebagai Tutor atau Wali Murid menggunakan email atau nomor telepon Anda.</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <x-ui.input
            id="identifier"
            label="Email atau Nomor Telepon"
            type="text"
            placeholder="nama@email.com atau 08123456789"
            autocomplete="username"
            required
            autofocus
        />

        <x-ui.input
            id="password"
            label="Kata Sandi"
            type="password"
            placeholder="Masukkan kata sandi"
            autocomplete="current-password"
            required
        />

        <div class="flex items-center justify-between pt-1">
            <label for="remember" class="inline-flex items-center gap-2 text-sm text-muted cursor-pointer">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    value="1"
                    @checked(old('remember'))
                    class="h-4 w-4 rounded border-border text-brand-600 focus:ring-brand-500"
                >
                <span>Ingat saya</span>
            </label>

            <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">
                Lupa kata sandi?
            </a>
        </div>

        <x-ui.button type="submit" variant="primary" class="w-full mt-2">
            <span>Masuk</span>
        </x-ui.button>
    </form>

    <div class="mt-6 border-t border-border pt-5 text-center text-sm text-muted">
        @if (\App\Http\Controllers\Auth\TutorRegisterController::isRegistrationAllowed())
            <p class="mb-2">
                Belum ada akun tutor?
                <a href="{{ route('register.tutor') }}" class="font-medium text-brand-600 hover:text-brand-700">
                    Buat Akun Tutor Utama
                </a>
            </p>
        @endif
        <p class="text-xs text-muted">
            Akun Wali Murid dibuat oleh tutor Anda melalui tautan aktivasi.
        </p>
    </div>
</x-layouts.guest>
