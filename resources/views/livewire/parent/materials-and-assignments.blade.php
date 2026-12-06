<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Materi &amp; Tugas</h2>
        <p class="text-sm text-muted">Unduh materi belajar dan pantau tugas yang diberikan tutor untuk anak Anda.</p>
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
        <x-ui.empty-state icon="fa-solid fa-book-open" title="Belum ada data anak" description="Materi dan tugas akan muncul setelah data anak Anda terhubung." />
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="space-y-3">
                <h3 class="text-sm font-bold text-text">Materi Belajar — {{ $selectedStudent->name }}</h3>
                @if (! $materials || $materials->isEmpty())
                    <x-ui.empty-state icon="fa-solid fa-file-lines" title="Belum ada materi" description="Materi dari tutor akan muncul di sini." class="py-8" />
                @else
                    @foreach ($materials as $mat)
                        <div class="rounded-xl border border-border bg-surface p-4 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-text">{{ $mat->title }}</span>
                                @if ($mat->subject)
                                    <x-ui.badge variant="brand">{{ $mat->subject->name }}</x-ui.badge>
                                @endif
                            </div>
                            <p class="text-xs text-muted">Tutor: {{ $mat->tutor->name }}</p>
                            @if ($mat->description)
                                <p class="text-xs text-muted">{{ $mat->description }}</p>
                            @endif
                            <div class="pt-1 flex flex-wrap gap-3 text-xs">
                                @if ($mat->file_path)
                                    <a href="{{ route('attachments.materials.download', $mat) }}" class="font-medium text-brand-600 hover:underline">
                                        <i class="fa-solid fa-download mr-1" aria-hidden="true"></i>Unduh {{ $mat->file_name }}
                                    </a>
                                @endif
                                @if ($mat->external_url)
                                    <a href="{{ $mat->external_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-600 hover:underline">
                                        <i class="fa-solid fa-arrow-up-right-from-square mr-1" aria-hidden="true"></i>Buka Tautan
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                    <div class="pt-1">{{ $materials->links() }}</div>
                @endif
            </section>

            <section class="space-y-3">
                <h3 class="text-sm font-bold text-text">Tugas — {{ $selectedStudent->name }}</h3>
                @if (! $assignments || $assignments->isEmpty())
                    <x-ui.empty-state icon="fa-solid fa-list-check" title="Belum ada tugas" description="Tugas dari tutor akan muncul di sini." class="py-8" />
                @else
                    @foreach ($assignments as $asg)
                        <div class="rounded-xl border border-border bg-surface p-4 space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-sm font-semibold text-text">{{ $asg->title }}</span>
                                <x-ui.badge :variant="$asg->status->badgeVariant()">{{ $asg->status->label() }}</x-ui.badge>
                            </div>
                            <p class="text-xs text-muted">{{ $asg->instructions }}</p>
                            <div class="flex flex-wrap items-center gap-3 text-xs text-muted pt-1">
                                @if ($asg->due_date)
                                    <span>Tenggat: <strong class="text-text">{{ $asg->due_date->translatedFormat('j M Y') }}</strong></span>
                                @endif
                                @if ($asg->score !== null)
                                    <span>Nilai: <strong class="text-brand-700">{{ $asg->score }}</strong></span>
                                @endif
                                @if ($asg->file_path)
                                    <a href="{{ route('attachments.assignments.download', $asg) }}" class="font-medium text-brand-600 hover:underline">
                                        <i class="fa-solid fa-download mr-1" aria-hidden="true"></i>Unduh Soal
                                    </a>
                                @endif
                                @if ($asg->submission_file_path)
                                    <a href="{{ route('attachments.assignments.submission', $asg) }}" class="font-medium text-success hover:underline">
                                        <i class="fa-solid fa-file-circle-check mr-1" aria-hidden="true"></i>Bukti Terkirim ({{ $asg->submission_file_name }})
                                    </a>
                                @endif
                            </div>

                            @if ($asg->submission_notes)
                                <p class="text-xs text-muted"><strong class="text-text">Catatan Anda:</strong> {{ $asg->submission_notes }}</p>
                            @endif

                            @if ($asg->feedback)
                                <p class="text-xs text-muted border-t border-border pt-2"><strong class="text-text">Catatan Tutor:</strong> {{ $asg->feedback }}</p>
                            @endif

                            @if ($asg->status !== \App\Enums\AssignmentStatus::Completed)
                                <div class="pt-2 border-t border-border flex justify-end">
                                    <x-ui.button type="button" variant="outline" size="sm" wire:click="openSubmissionForm({{ $asg->id }})">
                                        <i class="fa-solid fa-upload" aria-hidden="true"></i>
                                        <span>{{ $asg->submission_file_path ? 'Perbarui Bukti Tugas' : 'Unggah Bukti Pengerjaan' }}</span>
                                    </x-ui.button>
                                </div>
                            @endif

                            @if ($submittingAssignmentId === $asg->id)
                                <form wire:submit="submitAssignmentProof" class="mt-2 rounded-lg border border-brand-600/40 bg-brand-100/20 p-3.5 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-text">Unggah Foto / PDF Hasil Tugas</span>
                                        <button type="button" wire:click="$set('submittingAssignmentId', null)" class="text-xs text-muted hover:text-text cursor-pointer">Tutup</button>
                                    </div>
                                    <div>
                                        <input type="file" wire:model="submissionFile" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="block w-full text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-700">
                                        @error('submissionFile') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <input type="text" wire:model="submissionNotes" placeholder="Catatan singkat untuk tutor (opsional)..." class="block w-full rounded-lg border border-border bg-surface px-3 py-1.5 text-xs text-text">
                                    </div>
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button type="button" variant="ghost" size="sm" wire:click="$set('submittingAssignmentId', null)">Batal</x-ui.button>
                                        <x-ui.button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">Kirim ke Tutor</x-ui.button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                    <div class="pt-1">{{ $assignments->links() }}</div>
                @endif
            </section>
        </div>
    @endif
</div>
