<?php

namespace App\Livewire\Parent;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.parent')]
#[Title('Profil Wali Murid')]
class ProfileSettings extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $address = '';

    public string $occupation = '';

    public string $emergencyContact = '';

    public function mount(): void
    {
        /** @var User $parent */
        $parent = Auth::user();
        $profile = $parent->parentProfile()->firstOrCreate(['user_id' => $parent->id]);

        $this->name = $parent->name;
        $this->phone = $parent->phone ?? '';
        $this->address = $profile->address ?? '';
        $this->occupation = $profile->occupation ?? '';
        $this->emergencyContact = $profile->emergency_contact ?? '';
    }

    public function save(): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($parent->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'emergencyContact' => ['nullable', 'string', 'max:60'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.unique' => 'Nomor telepon ini sudah digunakan akun lain.',
        ]);

        $parent->update([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
        ]);

        $parent->parentProfile()->updateOrCreate(
            ['user_id' => $parent->id],
            [
                'address' => $validated['address'] ?: null,
                'occupation' => $validated['occupation'] ?: null,
                'emergency_contact' => $validated['emergencyContact'] ?: null,
            ]
        );

        $this->dispatch('sibel:toast', icon: 'success', title: 'Profil berhasil diperbarui');
    }

    public function render(): View
    {
        return view('livewire.parent.profile-settings');
    }
}
