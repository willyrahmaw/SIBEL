<x-layouts.guest title="Reset Kata Sandi">
    <div class="mb-6">
        <h1 class="text-xl font-bold text-text">Atur Ulang Kata Sandi</h1>
        <p class="mt-1 text-sm text-muted">Masukkan kata sandi baru untuk akun SIBEL Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-ui.input
            id="email"
            label="Alamat Email"
            type="email"
            :value="$email"
            autocomplete="email"
            required
        />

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
            <span>Simpan Kata Sandi Baru</span>
        </x-ui.button>
    </form>
</x-layouts.guest>
