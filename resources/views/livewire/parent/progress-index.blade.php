<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Perkembangan Belajar</h2>
        <p class="text-sm text-muted">Grafik nilai evaluasi dan laporan perkembangan berkala dari tutor.</p>
    </div>

    @if ($children->count() > 1)
        <div class="flex flex-wrap gap-2">
            @foreach ($children as $child)
                <button
                    type="button"
                    wire:click="selectStudent({{ $child->id }})"
                    class="rounded-lg border px-3.5 py-2 text-sm font-medium cursor-pointer {{ $selectedStudent?->id === $child->id ? 'border-brand-600 bg-brand-100 text-brand-800' : 'border-border bg-surface text-text hover:bg-background' }}"
                >
                    {{ $child->name }}
                </button>
            @endforeach
        </div>
    @endif

    @if (! $selectedStudent)
        <x-ui.empty-state icon="fa-solid fa-chart-line" title="Belum ada data anak" description="Laporan perkembangan akan tampil setelah data anak Anda terhubung." />
    @else
        {{-- Grafik Nilai --}}
        @if (count($chartLabels) > 0)
            <div
                wire:key="progress-chart-{{ $selectedStudent->id }}-{{ count($chartLabels) }}"
                x-data="{
                    chart: null,
                    draw() {
                        if (!window.Chart || !this.$refs.canvas) return;
                        if (this.chart) this.chart.destroy();
                        this.chart = new window.Chart(this.$refs.canvas, {
                            type: 'line',
                            data: {
                                labels: @js($chartLabels),
                                datasets: [{
                                    label: 'Persentase Nilai (%)',
                                    data: @js($chartValues),
                                    borderColor: '#2D67B2',
                                    backgroundColor: 'rgba(45, 103, 178, 0.08)',
                                    borderWidth: 2,
                                    tension: 0.25,
                                    fill: true,
                                    pointRadius: 4,
                                    pointBackgroundColor: '#1E3A63',
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: { beginAtZero: true, max: 100 }
                                }
                            }
                        });
                    },
                    init() {
                        if (window.Chart) {
                            this.draw();
                        } else {
                            window.addEventListener('sibel:assets-ready', () => this.draw(), { once: true });
                        }
                    }
                }"
                class="rounded-xl border border-border bg-surface p-6"
            >
                <h3 class="text-sm font-bold text-text mb-4">Tren Nilai Evaluasi — {{ $selectedStudent->name }}</h3>
                <div class="h-64">
                    <canvas x-ref="canvas"></canvas>
                </div>
            </div>
        @endif

        {{-- Laporan Perkembangan --}}
        <section class="space-y-3">
            <h3 class="text-sm font-bold text-text">Laporan Perkembangan — {{ $selectedStudent->name }}</h3>
            @if (! $reports || $reports->isEmpty())
                <x-ui.empty-state icon="fa-solid fa-file-signature" title="Belum ada laporan perkembangan" description="Laporan perkembangan yang diterbitkan tutor akan muncul di sini." class="py-8" />
            @else
                @foreach ($reports as $rep)
                    <article class="rounded-xl border border-border bg-surface p-6 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                            <div>
                                <h4 class="text-base font-bold text-text">{{ $rep->title }}</h4>
                                <p class="text-xs text-muted">
                                    Periode {{ $rep->period_start->translatedFormat('j M Y') }} – {{ $rep->period_end->translatedFormat('j M Y') }} &middot; Tutor: {{ $rep->tutor->name }}
                                </p>
                            </div>
                            <x-ui.button :href="route('progress-reports.pdf', $rep)" variant="outline" size="sm">
                                <i class="fa-solid fa-file-pdf text-danger" aria-hidden="true"></i>
                                <span>Unduh PDF</span>
                            </x-ui.button>
                        </div>
                        <p class="text-sm text-text">{{ $rep->summary }}</p>
                        @if ($rep->strengths)
                            <div class="rounded-lg bg-emerald-50/70 border border-emerald-200 px-4 py-3 text-xs text-emerald-950">
                                <span class="font-semibold">Perkembangan Positif:</span> {{ $rep->strengths }}
                            </div>
                        @endif
                        @if ($rep->recommendations)
                            <div class="rounded-lg bg-brand-100/50 border border-brand-500/20 px-4 py-3 text-xs text-brand-950">
                                <span class="font-semibold">Saran Tindak Lanjut:</span> {{ $rep->recommendations }}
                            </div>
                        @endif
                    </article>
                @endforeach
                <div class="pt-1">{{ $reports->links() }}</div>
            @endif
        </section>

        {{-- Daftar Nilai --}}
        @if ($assessments && $assessments->isNotEmpty())
            <section class="space-y-3">
                <h3 class="text-sm font-bold text-text">Riwayat Nilai Evaluasi</h3>
                <div class="rounded-xl border border-border bg-surface divide-y divide-border">
                    @foreach ($assessments as $ass)
                        <div class="p-4 flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold text-text">{{ $ass->title }}</p>
                                <p class="text-xs text-muted">
                                    {{ $ass->assessed_at->translatedFormat('j M Y') }} &middot; {{ $ass->category->label() }}
                                    @if ($ass->subject) &middot; {{ $ass->subject->name }} @endif
                                </p>
                                @if ($ass->notes)
                                    <p class="mt-1 text-xs text-muted">{{ $ass->notes }}</p>
                                @endif
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-base font-bold text-brand-800">{{ $ass->score }}</span>
                                <span class="text-xs text-muted">/ {{ $ass->max_score }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="pt-1">{{ $assessments->links() }}</div>
            </section>
        @endif
    @endif
</div>
