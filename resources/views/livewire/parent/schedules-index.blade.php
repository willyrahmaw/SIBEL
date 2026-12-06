<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Jadwal Les</h2>
        <p class="text-sm text-muted">Jadwal pertemuan les dalam 14 hari ke depan.</p>
    </div>

    @if ($children->count() > 1)
        <div class="flex flex-wrap gap-2">
            @foreach ($children as $child)
                <button
                    type="button"
                    wire:click="selectStudent({{ $child->id }})"
                    class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium cursor-pointer {{ $selectedStudent?->id === $child->id ? 'border-brand-600 bg-brand-100 text-brand-800' : 'border-border bg-surface text-text hover:bg-background' }}"
                >
                    <span>{{ $child->name }}</span>
                </button>
            @endforeach
        </div>
    @endif

    @if (! $selectedStudent)
        <x-ui.empty-state icon="fa-regular fa-calendar" title="Belum ada data anak" description="Jadwal akan tampil setelah tutor menghubungkan data anak Anda." />
    @elseif ($upcomingOccurrences->isEmpty())
        <x-ui.empty-state icon="fa-regular fa-calendar" title="Belum ada jadwal terdekat untuk {{ $selectedStudent->name }}" description="Belum ada jadwal les aktif dalam 14 hari ke depan." />
    @else
        <div class="rounded-xl border border-border bg-surface divide-y divide-border">
            <div class="px-5 py-3.5 bg-background/50">
                <p class="text-xs font-semibold text-brand-800">Jadwal untuk {{ $selectedStudent->name }}</p>
            </div>
            @foreach ($upcomingOccurrences as $occ)
                @php $sch = $occ['schedule']; @endphp
                <div class="p-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-brand-700">
                                {{ $occ['date']->translatedFormat('l, j F Y') }} &middot; {{ $sch->formattedTimeRange() }}
                            </span>
                            <x-ui.badge variant="brand">{{ $sch->learning_mode->shortLabel() }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-text">{{ $sch->title }}</p>
                        <p class="text-xs text-muted">Tutor: {{ $sch->tutor->name }}</p>
                        @if ($sch->location_or_link)
                            <p class="mt-0.5 text-xs text-muted">{{ $sch->location_or_link }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
