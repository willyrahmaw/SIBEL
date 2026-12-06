<x-layouts.guest title="Lupa Kata Sandi">
    <div class="mb-6">
        <h1 class="text-xl font-bold text-text">Lupa Kata Sandi</h1>
        <p class="mt-1 text-sm text-muted">Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <x-ui.input
            id="email"
            label="Alamat Email"
            type="email"
            placeholder="nama@email.com"
            autocomplete="email"
            required
            autofocus
        />

        <x-ui.button type="submit" variant="primary" class="w-full mt-2">
            <span>Kirim Tautan Reset</span>
        </x-ui.button>
    </form>

    <div class="mt-6 border-t border-border pt-5 text-center text-sm text-muted">
        <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:text-brand-700">
            Kembali ke halaman masuk
        </a>
    </div>
</x-layouts.guest>
