<div class="max-w-3xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('tutor.students-parents') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-brand-600 mb-2">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Siswa &amp; Wali Murid</span>
            </a>
            <h2 class="text-lg font-bold text-text">Tambah Wali Murid &amp; Siswa</h2>
            <p class="text-sm text-muted">Buat akun wali murid baru atau hubungkan ke akun yang sudah terdaftar, lalu tambahkan satu atau beberapa anak.</p>
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{-- Bagian 1: Data Wali Murid --}}
        <section class="rounded-xl border border-border bg-surface p-6 space-y-4">
            <div class="border-b border-border pb-3">
                <h3 class="text-sm font-semibold text-text">1. Informasi Wali Murid</h3>
                <p class="text-xs text-muted mt-0.5">Sistem mengirim tautan aktivasi aman tanpa kata sandi plaintext.</p>
            </div>

            @if ($existingParentFound)
                <x-ui.alert variant="info" title="Akun wali murid sudah terdaftar">
                    Email ini sudah terhubung dengan akun wali murid <strong>{{ $existingParentName }}</strong>. Siswa baru akan dihubungkan ke akun tersebut tanpa membuat akun duplikat.
                </x-ui.alert>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="parentEmail" class="block text-sm font-medium text-text mb-1.5">Email Wali Murid <span class="text-danger">*</span></label>
                    <input
                        id="parentEmail"
                        type="email"
                        wire:model.live.debounce.400ms="parentEmail"
                        placeholder="wali@email.com"
                        required
                        class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                    @error('parentEmail') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    @error('parent.email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="parentName" class="block text-sm font-medium text-text mb-1.5">Nama Lengkap Wali Murid <span class="text-danger">*</span></label>
                    <input
                        id="parentName"
                        type="text"
                        wire:model="parentName"
                        placeholder="Contoh: Ibu Dewi Lestari"
                        required
                        class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                    @error('parentName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="parentPhone" class="block text-sm font-medium text-text mb-1.5">Nomor Telepon / WhatsApp</label>
                    <input
                        id="parentPhone"
                        type="tel"
                        wire:model="parentPhone"
                        placeholder="081234567890"
                        class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                    @error('parentPhone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    @error('parent.phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="relationship" class="block text-sm font-medium text-text mb-1.5">Hubungan dengan Siswa</label>
                    <input
                        id="relationship"
                        type="text"
                        wire:model="relationship"
                        placeholder="Contoh: Ibu, Ayah, Wali"
                        class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                </div>
            </div>

            <div>
                <label for="parentAddress" class="block text-sm font-medium text-text mb-1.5">Alamat (Opsional)</label>
                <input
                    id="parentAddress"
                    type="text"
                    wire:model="parentAddress"
                    placeholder="Alamat rumah untuk keperluan les offline"
                    class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                >
            </div>
        </section>

        {{-- Bagian 2: Data Anak / Siswa --}}
        <section class="rounded-xl border border-border bg-surface p-6 space-y-5">
            <div class="flex items-center justify-between border-b border-border pb-3">
                <div>
                    <h3 class="text-sm font-semibold text-text">2. Data Siswa ({{ count($students) }})</h3>
                    <p class="text-xs text-muted mt-0.5">Satu akun wali murid dapat terhubung dengan beberapa anak sekaligus.</p>
                </div>
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="addStudentRow">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Tambah Anak</span>
                </x-ui.button>
            </div>

            <div class="space-y-5">
                @foreach ($students as $index => $student)
                    <div wire:key="student-row-{{ $index }}" class="rounded-lg border border-border bg-background/40 p-4 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-brand-700">Siswa #{{ $index + 1 }}</span>
                            @if (count($students) > 1)
                                <button
                                    type="button"
                                    wire:click="removeStudentRow({{ $index }})"
                                    class="text-xs font-medium text-danger hover:underline cursor-pointer"
                                >
                                    Hapus baris
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="student-name-{{ $index }}" class="block text-sm font-medium text-text mb-1">Nama Siswa <span class="text-danger">*</span></label>
                                <input
                                    id="student-name-{{ $index }}"
                                    type="text"
                                    wire:model="students.{{ $index }}.name"
                                    placeholder="Nama lengkap siswa"
                                    required
                                    class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"
                                >
                                @error("students.{$index}.name") <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <x-ui.searchable-select
                                        id="student-level-{{ $index }}"
                                        label="Jenjang"
                                        wire:model="students.{{ $index }}.education_level"
                                        placeholder="Pilih jenjang"
                                        search-placeholder="Cari jenjang..."
                                        :required="true"
                                        :options="collect($educationLevels)->map(fn ($level) => ['value' => $level->value, 'label' => $level->label()])->all()"
                                    />
                                </div>

                                <div>
                                    <label for="student-grade-{{ $index }}" class="block text-sm font-medium text-text mb-1">Kelas <span class="text-danger">*</span></label>
                                    <input
                                        id="student-grade-{{ $index }}"
                                        type="text"
                                        wire:model="students.{{ $index }}.grade"
                                        placeholder="Kelas 5"
                                        required
                                        class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"
                                    >
                                    @error("students.{$index}.grade") <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label for="student-school-{{ $index }}" class="block text-sm font-medium text-text mb-1">Sekolah (Opsional)</label>
                                <input
                                    id="student-school-{{ $index }}"
                                    type="text"
                                    wire:model="students.{{ $index }}.school_name"
                                    placeholder="Nama sekolah"
                                    class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"
                                >
                            </div>

                            <div>
                                <x-ui.searchable-select
                                    id="student-mode-{{ $index }}"
                                    label="Mode Pembelajaran"
                                    wire:model="students.{{ $index }}.learning_mode"
                                    placeholder="Pilih mode"
                                    search-placeholder="Cari mode..."
                                    :required="true"
                                    :options="collect($learningModes)->map(fn ($mode) => ['value' => $mode->value, 'label' => $mode->label()])->all()"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <label for="student-subject-{{ $index }}" class="block text-sm font-medium text-text mb-1">Mata Pelajaran / Layanan</label>
                                <input
                                    id="student-subject-{{ $index }}"
                                    type="text"
                                    wire:model="students.{{ $index }}.subject_summary"
                                    placeholder="Contoh: Matematika & IPA"
                                    class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="student-needs-{{ $index }}" class="block text-sm font-medium text-text mb-1">Catatan Kebutuhan Belajar (Opsional)</label>
                                <textarea
                                    id="student-needs-{{ $index }}"
                                    rows="2"
                                    wire:model="students.{{ $index }}.learning_needs"
                                    placeholder="Fokus materi, persiapan ujian, atau catatan belajar relevan"
                                    class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"
                                ></textarea>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex items-center justify-end gap-3">
            <x-ui.button :href="route('tutor.students-parents')" variant="outline">
                Batal
            </x-ui.button>
            <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">Simpan &amp; Kirim Aktivasi</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </x-ui.button>
        </div>
    </form>
</div>
