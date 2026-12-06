<x-layouts.tutor title="Dashboard Tutor">
    <div class="space-y-6">
        <div class="rounded-xl border border-border bg-surface p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-text">Halo, {{ auth()->user()->name }}</h2>
                    <p class="mt-1 text-sm text-muted">
                        Ringkasan aktivitas les privat Anda hari ini, {{ now()->translatedFormat('l, j F Y') }}.
                    </p>
                </div>
                <x-ui.badge :variant="auth()->user()->status->badgeVariant()" icon="fa-solid fa-circle-check">
                    Akun {{ auth()->user()->status->label() }}
                </x-ui.badge>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-border bg-surface p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-muted">Siswa Aktif</span>
                    <i class="fa-solid fa-user-graduate text-brand-600" aria-hidden="true"></i>
                </div>
                <p class="mt-2 text-2xl font-bold text-text">0</p>
                <p class="mt-1 text-xs text-muted">Terhubung dengan Anda</p>
            </div>

            <div class="rounded-xl border border-border bg-surface p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-muted">Jadwal Hari Ini</span>
                    <i class="fa-regular fa-calendar text-brand-600" aria-hidden="true"></i>
                </div>
                <p class="mt-2 text-2xl font-bold text-text">0</p>
                <p class="mt-1 text-xs text-muted">Belum ada jadwal</p>
            </div>

            <div class="rounded-xl border border-border bg-surface p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-muted">Menunggu Aktivasi</span>
                    <i class="fa-solid fa-user-clock text-warning" aria-hidden="true"></i>
                </div>
                <p class="mt-2 text-2xl font-bold text-text">0</p>
                <p class="mt-1 text-xs text-muted">Akun wali murid</p>
            </div>

            <div class="rounded-xl border border-border bg-surface p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-muted">Tagihan Belum Lunas</span>
                    <i class="fa-solid fa-file-invoice text-brand-600" aria-hidden="true"></i>
                </div>
                <p class="mt-2 text-2xl font-bold text-text">Rp0</p>
                <p class="mt-1 text-xs text-muted">Periode berjalan</p>
            </div>
        </div>

        <x-ui.empty-state
            icon="fa-solid fa-users"
            title="Belum ada data siswa dan wali murid"
            description="Fondasi akun Tutor Anda sudah siap. Pada tahap berikutnya, Anda dapat menambahkan wali murid, mendaftarkan siswa, dan mulai menyusun jadwal les."
        />
    </div>
</x-layouts.tutor>
