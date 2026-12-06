<x-layouts.guest title="Aktivasi Akun">
    @if (! $activationToken || ! $user)
        <div class="text-center py-2">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-danger">
                <i class="fa-solid fa-link-slash text-lg" aria-hidden="true"></i>
            </div>
            <h1 class="mt-4 text-lg font-bold text-text">Tautan Aktivasi Tidak Valid</h1>
            <p class="mt-1.5 text-sm text-muted">
                Tautan aktivasi ini sudah digunakan, tidak ditemukan, atau telah kedaluwarsa. Silakan hubungi tutor Anda untuk meminta tautan aktivasi baru.
            </p>
            <div class="mt-6">
                <x-ui.button :href="route('login')" variant="outline" class="w-full">
                    Kembali ke Halaman Masuk
                </x-ui.button>
            </div>
        </div>
    @else
        <div class="mb-6">
            <x-ui.badge variant="warning" icon="fa-solid fa-key" class="mb-3">
                Aktivasi Akun Wali Murid
            </x-ui.badge>
            <h1 class="text-xl font-bold text-text">Tetapkan Kata Sandi Anda</h1>
            <p class="mt-1 text-sm text-muted">
                Halo <span class="font-medium text-text">{{ $user->name }}</span>, buat kata sandi baru untuk mengaktifkan akun SIBEL Anda ({{ $user->email }}).
            </p>
        </div>

        @error('token')
            <x-ui.alert variant="danger" class="mb-4">
                {{ $message }}
            </x-ui.alert>
        @enderror

        <form method="POST" action="{{ route('account.activate.store', ['token' => $token]) }}" class="space-y-4">
            @csrf

            <x-ui.input
                id="password"
                label="Kata Sandi Baru"
                type="password"
                placeholder="Minimal 8 karakter"
                autocomplete="new-password"
                required
                autofocus
            />

            <x-ui.input
                id="password_confirmation"
                label="Konfirmasi Kata Sandi Baru"
                type="password"
                placeholder="Ulangi kata sandi baru"
                autocomplete="new-password"
                required
            />

            <x-ui.button type="submit" variant="primary" class="w-full mt-2">
                <span>Aktifkan Akun</span>
            </x-ui.button>
        </form>
    @endif
</x-layouts.guest>
