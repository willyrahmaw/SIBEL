<x-layouts.guest title="Daftar Tutor">
    <div class="mb-6">
        <h1 class="text-xl font-bold text-text">Daftar sebagai Tutor</h1>
        <p class="mt-1 text-sm text-muted">Buat akun tutor mandiri untuk mengelola siswa, jadwal, sesi belajar, dan tagihan les privat Anda.</p>
    </div>

    <form method="POST" action="{{ route('register.tutor.store') }}" class="space-y-4">
        @csrf

        <x-ui.input
            id="name"
            label="Nama Lengkap"
            type="text"
            placeholder="Contoh: Budi Santoso"
            autocomplete="name"
            required
            autofocus
        />

        <x-ui.input
            id="email"
            label="Alamat Email"
            type="email"
            placeholder="nama@email.com"
            autocomplete="email"
            required
        />

        <x-ui.input
            id="phone"
            label="Nomor Telepon (Opsional)"
            type="tel"
            placeholder="08123456789"
            autocomplete="tel"
        />

        <x-ui.input
            id="password"
            label="Kata Sandi"
            type="password"
            placeholder="Minimal 8 karakter"
            autocomplete="new-password"
            required
        />

        <x-ui.input
            id="password_confirmation"
            label="Konfirmasi Kata Sandi"
            type="password"
            placeholder="Ulangi kata sandi"
            autocomplete="new-password"
            required
        />

        <x-ui.button type="submit" variant="primary" class="w-full mt-2">
            <span>Buat Akun Tutor</span>
        </x-ui.button>
    </form>

    <div class="mt-6 border-t border-border pt-5 text-center text-sm text-muted">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:text-brand-700">
            Masuk di sini
        </a>
    </div>
</x-layouts.guest>
