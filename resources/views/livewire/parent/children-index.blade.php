<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Anak Saya</h2>
        <p class="text-sm text-muted">Daftar anak yang terhubung dengan akun wali murid Anda beserta tutor yang mengajar.</p>
    </div>

    @if ($children->isEmpty())
        <x-ui.empty-state
            icon="fa-solid fa-child-reaching"
            title="Belum ada data anak"
            description="Hubungi tutor Anda apabila data anak belum muncul pada akun ini."
        />
    @else
        <div class="space-y-4">
            @foreach ($children as $child)
                <div class="rounded-xl border border-border bg-surface p-6 space-y-4">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-bold text-text">{{ $child->name }}</h3>
                            <p class="text-sm text-muted">
                                {{ $child->education_level->label() }} &middot; {{ $child->grade }}
                                @if ($child->school_name)
                                    &middot; {{ $child->school_name }}
                                @endif
                            </p>
                        </div>
                        <x-ui.button :href="route('parent.dashboard', ['anak' => $child->id])" variant="outline" size="sm">
                            Lihat Ringkasan
                        </x-ui.button>
                    </div>

                    <div class="border-t border-border pt-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-muted mb-2.5">Tutor Terhubung</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($child->tutorRelations as $rel)
                                <div class="rounded-lg border border-border p-3.5 flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-medium text-text">{{ $rel->tutor->name }}</p>
                                        <p class="text-xs text-muted">{{ $rel->subject_summary ?: 'Les Privat' }} &middot; {{ $rel->learning_mode->shortLabel() }}</p>
                                    </div>
                                    <x-ui.badge :variant="$rel->status->badgeVariant()">{{ $rel->status->label() }}</x-ui.badge>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
