<x-layouts.parent title="Ringkasan">
    <div class="space-y-6">
        <div class="rounded-xl border border-border bg-surface p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-text">Selamat datang, {{ auth()->user()->name }}</h2>
                    <p class="mt-1 text-sm text-muted">
                        Pantau jadwal les, kehadiran, materi, tugas, dan perkembangan belajar anak Anda di sini.
                    </p>
                </div>
                <x-ui.badge :variant="auth()->user()->status->badgeVariant()" icon="fa-solid fa-circle-check">
                    Akun {{ auth()->user()->status->label() }}
                </x-ui.badge>
            </div>
        </div>

        <x-ui.empty-state
            icon="fa-solid fa-child-reaching"
            title="Belum ada data anak yang terhubung"
            description="Setelah tutor menghubungkan data anak Anda, jadwal les terdekat, kehadiran, laporan perkembangan, dan tagihan akan tampil di halaman ini."
        />
    </div>
</x-layouts.parent>
