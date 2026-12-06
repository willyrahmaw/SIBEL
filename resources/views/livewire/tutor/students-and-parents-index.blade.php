<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-text">Siswa &amp; Wali Murid</h2>
            <p class="text-sm text-muted">Kelola data siswa yang Anda ajar serta akun wali murid yang terhubung.</p>
        </div>
        <x-ui.button :href="route('tutor.onboard')" variant="primary">
            <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
            <span>Tambah Wali Murid</span>
        </x-ui.button>
    </div>

    {{-- Tabs & Filters --}}
    <x-ui.card accent="brand" :flush="true">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-background/50 px-5 py-3.5">
            <div class="inline-flex rounded-lg bg-background p-1 border border-border">
                <button
                    type="button"
                    wire:click="setTab('students')"
                    class="rounded-md px-3.5 py-1.5 text-sm font-medium transition-colors cursor-pointer {{ $tab === 'students' ? 'bg-surface text-brand-700 shadow-xs' : 'text-muted hover:text-text' }}"
                >
                    Daftar Siswa
                </button>
                <button
                    type="button"
                    wire:click="setTab('parents')"
                    class="rounded-md px-3.5 py-1.5 text-sm font-medium transition-colors cursor-pointer {{ $tab === 'parents' ? 'bg-surface text-brand-700 shadow-xs' : 'text-muted hover:text-text' }}"
                >
                    Daftar Wali Murid
                </button>
            </div>

            <div class="flex flex-1 flex-wrap items-center justify-end gap-2">
                <div class="relative w-full sm:w-64">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-muted" aria-hidden="true"></i>
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="{{ $tab === 'students' ? 'Cari siswa, kelas, wali...' : 'Cari nama, email, telepon...' }}"
                        aria-label="Pencarian"
                        class="w-full rounded-lg border border-border bg-surface pl-8 pr-3 py-2 text-sm text-text placeholder:text-muted/70 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                </div>

                @if ($tab === 'students')
                    <x-ui.searchable-select
                        id="filter-edu-level"
                        wire:model.live="educationLevel"
                        placeholder="Semua Jenjang"
                        search-placeholder="Cari jenjang..."
                        empty-value=""
                        size="sm"
                        class="w-40"
                        :options="collect($educationLevels)->map(fn ($level) => ['value' => $level->value, 'label' => $level->label()])->all()"
                    />

                    <x-ui.searchable-select
                        id="filter-rel-status"
                        wire:model.live="relationStatus"
                        placeholder="Semua Status"
                        search-placeholder="Cari status..."
                        empty-value=""
                        size="sm"
                        class="w-40"
                        :options="collect($relationStatuses)->map(fn ($status) => ['value' => $status->value, 'label' => $status->label()])->all()"
                    />
                @endif
            </div>
        </div>

        @if ($tab === 'students')
            @if ($students->isEmpty())
                <x-ui.empty-state
                    icon="fa-solid fa-user-graduate"
                    title="Belum ada data siswa"
                    description="Tambahkan wali murid beserta data anak untuk mulai mengelola jadwal dan pembelajaran."
                    class="border-0 py-8"
                >
                    <x-ui.button :href="route('tutor.onboard')" variant="primary" size="sm">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        <span>Tambah Wali Murid &amp; Siswa</span>
                    </x-ui.button>
                </x-ui.empty-state>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="sibel-table">
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>Jenjang / Kelas</th>
                                <th>Wali Murid</th>
                                <th>Mode &amp; Mapel</th>
                                <th>Status Relasi</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $student)
                                @php
                                    $relation = $student->tutorRelations->first();
                                    $parent = $student->parents->first();
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('tutor.students.show', $student) }}" class="font-semibold text-brand-950 hover:text-brand-600">
                                            {{ $student->name }}
                                        </a>
                                        @if ($student->school_name)
                                            <p class="text-xs text-muted">{{ $student->school_name }}</p>
                                        @endif
                                    </td>
                                    <td class="text-text">
                                        {{ $student->education_level->label() }} &middot; {{ $student->grade }}
                                    </td>
                                    <td>
                                        @if ($parent)
                                            <a href="{{ route('tutor.parents.show', $parent) }}" class="text-brand-700 hover:underline font-medium">
                                                {{ $parent->name }}
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($relation)
                                            <x-ui.badge variant="brand">{{ $relation->learning_mode->shortLabel() }}</x-ui.badge>
                                            @if ($relation->subject_summary)
                                                <p class="mt-1 text-xs text-muted">{{ $relation->subject_summary }}</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if ($relation)
                                            <x-ui.badge :variant="$relation->status->badgeVariant()">
                                                {{ $relation->status->label() }}
                                            </x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <x-ui.button :href="route('tutor.students.show', $student)" variant="outline" size="sm">
                                            Detail
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile list --}}
                <div class="space-y-3 p-4 md:hidden">
                    @foreach ($students as $student)
                        @php
                            $relation = $student->tutorRelations->first();
                            $parent = $student->parents->first();
                        @endphp
                        <div class="rounded-lg border border-border p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <a href="{{ route('tutor.students.show', $student) }}" class="font-semibold text-text">
                                        {{ $student->name }}
                                    </a>
                                    <p class="text-xs text-muted">{{ $student->education_level->label() }} &middot; {{ $student->grade }}</p>
                                </div>
                                @if ($relation)
                                    <x-ui.badge :variant="$relation->status->badgeVariant()">{{ $relation->status->label() }}</x-ui.badge>
                                @endif
                            </div>
                            @if ($parent)
                                <p class="text-xs text-muted">Wali Murid: <span class="text-text font-medium">{{ $parent->name }}</span></p>
                            @endif
                            <div class="pt-2 flex justify-end">
                                <x-ui.button :href="route('tutor.students.show', $student)" variant="outline" size="sm">
                                    Lihat Detail
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-border bg-background/40 px-5 py-3">
                    {{ $students->links() }}
                </div>
            @endif
        @else
            @if ($parents->isEmpty())
                <x-ui.empty-state
                    icon="fa-solid fa-people-roof"
                    title="Belum ada akun wali murid"
                    description="Buat akun wali murid pertama agar orang tua dapat memantau perkembangan belajar anak."
                    class="border-0 py-8"
                >
                    <x-ui.button :href="route('tutor.onboard')" variant="primary" size="sm">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        <span>Tambah Wali Murid</span>
                    </x-ui.button>
                </x-ui.empty-state>
            @else
                <div class="divide-y divide-border px-5">
                    @foreach ($parents as $parent)
                        <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('tutor.parents.show', $parent) }}" class="text-sm font-semibold text-brand-950 hover:text-brand-600">
                                        {{ $parent->name }}
                                    </a>
                                    <x-ui.badge :variant="$parent->status->badgeVariant()">
                                        {{ $parent->status->label() }}
                                    </x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $parent->email }}
                                    @if ($parent->phone)
                                        &middot; {{ $parent->phone }}
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    Anak terhubung:
                                    <span class="text-text font-medium">
                                        {{ $parent->children->pluck('name')->join(', ') ?: 'Belum ada' }}
                                    </span>
                                </p>
                            </div>
                            <div class="shrink-0">
                                <x-ui.button :href="route('tutor.parents.show', $parent)" variant="outline" size="sm">
                                    Detail Wali Murid
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-border bg-background/40 px-5 py-3">
                    {{ $parents->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</div>
