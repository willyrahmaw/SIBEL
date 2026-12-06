<div class="max-w-2xl space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Profil Wali Murid</h2>
        <p class="text-sm text-muted">Perbarui informasi kontak Anda agar tutor mudah menghubungi saat diperlukan.</p>
    </div>

    <form wire:submit="save" class="rounded-xl border border-border bg-surface p-6 space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="parent-profile-name" class="block text-sm font-medium text-text mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                <input id="parent-profile-name" type="text" wire:model="name" required class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
                @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="parent-profile-phone" class="block text-sm font-medium text-text mb-1">Nomor Telepon / WhatsApp</label>
                <input id="parent-profile-phone" type="tel" wire:model="phone" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
                @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="parent-profile-occupation" class="block text-sm font-medium text-text mb-1">Pekerjaan (Opsional)</label>
                <input id="parent-profile-occupation" type="text" wire:model="occupation" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
            </div>
            <div>
                <label for="parent-profile-emergency" class="block text-sm font-medium text-text mb-1">Kontak Darurat (Opsional)</label>
                <input id="parent-profile-emergency" type="text" wire:model="emergencyContact" placeholder="Nama & nomor telepon" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
            </div>
        </div>

        <div>
            <label for="parent-profile-address" class="block text-sm font-medium text-text mb-1">Alamat</label>
            <input id="parent-profile-address" type="text" wire:model="address" class="block w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text focus:border-brand-600 focus:outline-none">
        </div>

        <div class="flex justify-end pt-2">
            <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">Simpan Profil</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </x-ui.button>
        </div>
    </form>
</div>
