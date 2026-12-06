<div wire:poll.3s class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Pesan dengan Wali Murid</h2>
        <p class="text-sm text-muted">Berkomunikasi langsung dengan wali murid yang terhubung dengan siswa Anda.</p>
    </div>

    @if ($parents->isEmpty())
        <x-ui.empty-state icon="fa-regular fa-comments" title="Belum ada wali murid terhubung" description="Tambahkan wali murid terlebih dahulu untuk memulai percakapan." />
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <aside class="rounded-xl border border-border bg-surface divide-y divide-border self-start">
                <div class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-muted">Daftar Wali Murid</div>
                @foreach ($parents as $p)
                    <button
                        type="button"
                        wire:click="selectParent({{ $p->id }})"
                        class="flex w-full items-center justify-between px-4 py-3 text-left text-sm transition-colors cursor-pointer {{ $selectedParent?->id === $p->id ? 'bg-brand-100/70 text-brand-900 font-semibold' : 'text-text hover:bg-background' }}"
                    >
                        <span class="truncate">{{ $p->name }}</span>
                    </button>
                @endforeach
            </aside>

            <section class="lg:col-span-2 rounded-xl border border-border bg-surface flex flex-col min-h-[26rem]">
                @if ($selectedParent)
                    <div class="border-b border-border px-5 py-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-text">{{ $selectedParent->name }}</h3>
                            <p class="text-xs text-muted">{{ $selectedParent->email }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] text-muted">
                            <span class="h-2 w-2 rounded-full bg-success"></span>
                            <span>Pembaruan otomatis</span>
                        </span>
                    </div>

                    <div
                        x-data="{ count: {{ $messages->count() }} }"
                        x-init="$el.scrollTop = $el.scrollHeight"
                        x-effect="if ({{ $messages->count() }} !== count) { count = {{ $messages->count() }}; $nextTick(() => { $el.scrollTop = $el.scrollHeight; }); }"
                        class="flex-1 p-5 space-y-3 overflow-y-auto max-h-96"
                    >
                        @forelse ($messages as $msg)
                            @php $isMine = $msg->sender_id === auth()->id(); @endphp
                            <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-md rounded-xl px-4 py-2.5 text-sm {{ $isMine ? 'bg-brand-600 text-white' : 'bg-background text-text border border-border' }}">
                                    <p class="whitespace-pre-line">{{ $msg->body }}</p>
                                    <p class="mt-1 text-[10px] {{ $isMine ? 'text-white/75' : 'text-muted' }}">
                                        {{ $msg->created_at->translatedFormat('j M H:i') }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="text-center text-xs text-muted py-12">Belum ada pesan. Mulai percakapan di bawah ini.</p>
                        @endforelse
                    </div>

                    <form wire:submit="send" class="border-t border-border p-4 flex gap-2">
                        <input
                            type="text"
                            wire:model="body"
                            placeholder="Tulis pesan untuk {{ $selectedParent->name }}..."
                            required
                            class="flex-1 rounded-lg border border-border bg-surface px-3.5 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"
                        >
                        <x-ui.button type="submit" variant="primary" size="md">Kirim</x-ui.button>
                    </form>
                @endif
            </section>
        </div>
    @endif
</div>
