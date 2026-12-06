<div class="max-w-3xl space-y-6">
    <div>
        <h2 class="text-lg font-bold text-brand-950">Profil &amp; Pengaturan Tutor</h2>
        <p class="text-sm text-muted">Perbarui identitas mengajar, metode pembelajaran, serta rekening bank &amp; foto QRIS untuk pembayaran manual.</p>
    </div>

    <form wire:submit="save" class="space-y-6">
        <x-ui.card title="Identitas & Profil Mengajar" icon="fa-solid fa-chalkboard-user" accent="brand">
            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tutor-name" class="block text-sm font-medium text-text mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                        <input id="tutor-name" type="text" wire:model="name" required class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
                        @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tutor-phone" class="block text-sm font-medium text-text mb-1">Nomor Telepon</label>
                        <input id="tutor-phone" type="tel" wire:model="phone" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
                        @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tutor-city" class="block text-sm font-medium text-text mb-1">Kota / Wilayah Mengajar</label>
                        <input id="tutor-city" type="text" wire:model="city" placeholder="Contoh: Jakarta Selatan" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <x-ui.searchable-select
                            id="tutor-mode"
                            label="Metode Pembelajaran"
                            wire:model="learningMode"
                            placeholder="Pilih metode"
                            search-placeholder="Cari metode..."
                            :required="true"
                            :options="collect($allLearningModes)->map(fn ($mode) => ['value' => $mode->value, 'label' => $mode->label()])->all()"
                        />
                    </div>
                </div>

                <div>
                    <label for="tutor-address" class="block text-sm font-medium text-text mb-1">Alamat</label>
                    <input id="tutor-address" type="text" wire:model="address" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
                </div>

                <div>
                    <span class="block text-sm font-medium text-text mb-2">Jenjang yang Diajarkan</span>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($allEducationLevels as $level)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-border px-3.5 py-2 text-sm text-text cursor-pointer hover:bg-background">
                                <input
                                    type="checkbox"
                                    value="{{ $level->value }}"
                                    wire:model="educationLevels"
                                    class="h-4 w-4 rounded border-border text-brand-600 focus:ring-brand-500"
                                >
                                <span>{{ $level->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="tutor-bio" class="block text-sm font-medium text-text mb-1">Bio Singkat</label>
                    <textarea id="tutor-bio" rows="3" wire:model="bio" placeholder="Pengalaman mengajar, latar belakang pendidikan, dan pendekatan belajar Anda" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none"></textarea>
                </div>
            </div>
        </x-ui.card>

        {{-- Informasi Rekening Bank & QRIS Statis --}}
        <x-ui.card title="Rekening Bank & Foto QRIS (Pembayaran Manual)" subtitle="Ditampilkan kepada wali murid saat memilih Konfirmasi Transfer Manual" icon="fa-solid fa-building-columns" accent="success">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="bank-name" class="block text-xs font-medium text-text mb-1">Nama Bank</label>
                        <input id="bank-name" type="text" wire:model="bankName" placeholder="Contoh: BCA / Mandiri / BRI" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="bank-number" class="block text-xs font-medium text-text mb-1">Nomor Rekening</label>
                        <input id="bank-number" type="text" wire:model="bankAccountNumber" placeholder="Contoh: 1234567890" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="bank-holder" class="block text-xs font-medium text-text mb-1">Atas Nama</label>
                        <input id="bank-holder" type="text" wire:model="bankAccountHolder" placeholder="Nama pemilik rekening" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="ewallet-info" class="block text-xs font-medium text-text mb-1">E-Wallet (Opsional)</label>
                    <input id="ewallet-info" type="text" wire:model="ewalletInfo" placeholder="Contoh: GoPay / OVO / DANA: 081234567890 a.n. Budi Santoso" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 items-start">
                    <div>
                        <label for="qris-upload" class="block text-xs font-medium text-text mb-1">Upload Foto QRIS Statis (JPG/PNG/WebP, maks 3MB)</label>
                        <input id="qris-upload" type="file" accept="image/png,image/jpeg,image/webp" wire:model="qrisImage" class="block w-full text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 py-1.5 file:text-xs file:font-medium file:text-brand-800">
                        @error('qrisImage') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-[11px] text-muted">Foto QRIS disimpan secara privat dan hanya bisa dilihat oleh wali murid yang terhubung dengan Anda.</p>
                    </div>

                    @if ($existingQrisPath)
                        <div class="flex flex-col items-start gap-2 rounded-lg border border-border bg-background/50 p-3">
                            <span class="text-[11px] font-semibold text-text">Foto QRIS Tersimpan</span>
                            <img src="{{ route('attachments.tutor-qris.show', auth()->user()) }}?v={{ md5($existingQrisPath) }}" alt="Foto QRIS Tutor" class="h-44 w-44 rounded-lg border border-border bg-white object-contain p-1">
                            <button
                                type="button"
                                @click="window.sibelConfirm({ title: 'Hapus Foto QRIS?', text: 'Foto QRIS statis tidak akan ditampilkan lagi kepada wali murid.', confirmText: 'Ya, Hapus' }).then(ok => { if (ok) $wire.removeQrisImage(); })"
                                class="text-xs font-medium text-danger hover:underline cursor-pointer"
                            >
                                Hapus Foto QRIS
                            </button>
                        </div>
                    @endif
                </div>

                <div>
                    <label for="pay-inst" class="block text-xs font-medium text-text mb-1">Catatan Pembayaran (Opsional)</label>
                    <textarea id="pay-inst" rows="2" wire:model="paymentInstructions" placeholder="Contoh: Mohon sertakan nama anak pada berita transfer lalu unggah bukti bayar." class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"></textarea>
                </div>

                {{-- Toggle Payment Gateway Doit.id --}}
                <div class="rounded-xl border border-border bg-background/60 p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-text">Payment Gateway Doit.id (Otomatis)</span>
                            <x-ui.badge :variant="$doitEnabled ? 'success' : 'neutral'">
                                {{ $doitEnabled ? 'Aktif' : 'Nonaktif' }}
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-muted">
                            Aktifkan agar wali murid bisa membayar tagihan secara otomatis melalui QRIS / Virtual Account Doit.id. Jika dinonaktifkan, wali murid hanya melihat opsi Transfer Manual / QRIS Statis Anda.
                        </p>
                        @if (! config('services.doit.enabled', true))
                            <p class="text-xs font-medium text-warning">
                                Catatan: Doit.id sedang dinonaktifkan secara global melalui konfigurasi server (`DOIT_ENABLED=false`).
                            </p>
                        @endif
                    </div>

                    <label class="relative inline-flex shrink-0 items-center cursor-pointer">
                        <input type="checkbox" wire:model.live="doitEnabled" class="sr-only peer">
                        <div class="h-6 w-11 rounded-full bg-border peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-brand-500/30 peer-checked:bg-brand-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
                        <span class="ml-2.5 text-xs font-semibold text-text">{{ $doitEnabled ? 'ON' : 'OFF' }}</span>
                    </label>
                </div>
            </div>
        </x-ui.card>

        <div class="flex justify-end">
            <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">Simpan Semua Pengaturan</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </x-ui.button>
        </div>
    </form>
</div>
