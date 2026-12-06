<?php

namespace App\Livewire\Tutor;

use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.tutor')]
#[Title('Profil & Pengaturan')]
class ProfileSettings extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $phone = '';

    public string $bio = '';

    public string $address = '';

    public string $city = '';

    public string $learningMode = 'hybrid';

    /** @var list<string> */
    public array $educationLevels = [];

    public int $defaultHourlyRate = 0;

    // Informasi pembayaran manual
    public string $bankName = '';

    public string $bankAccountNumber = '';

    public string $bankAccountHolder = '';

    public string $ewalletInfo = '';

    public string $paymentInstructions = '';

    public ?string $existingQrisPath = null;

    public mixed $qrisImage = null;

    public bool $doitEnabled = true;

    public function mount(): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $profile = $tutor->tutorProfile()->firstOrCreate(['user_id' => $tutor->id]);

        $this->name = $tutor->name;
        $this->phone = $tutor->phone ?? '';
        $this->bio = $profile->bio ?? '';
        $this->address = $profile->address ?? '';
        $this->city = $profile->city ?? '';
        $this->learningMode = $profile->learning_mode?->value ?? LearningMode::Hybrid->value;
        $this->educationLevels = $profile->education_levels ?? [];
        $this->defaultHourlyRate = (int) $profile->default_hourly_rate;

        $this->bankName = $profile->bank_name ?? '';
        $this->bankAccountNumber = $profile->bank_account_number ?? '';
        $this->bankAccountHolder = $profile->bank_account_holder ?? '';
        $this->ewalletInfo = $profile->ewallet_info ?? '';
        $this->paymentInstructions = $profile->payment_instructions ?? '';
        $this->existingQrisPath = $profile->qris_image_path;
        $this->doitEnabled = (bool) ($profile->doit_enabled ?? true);
    }

    public function save(): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($tutor->id)],
            'bio' => ['nullable', 'string', 'max:1000'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'learningMode' => ['required', Rule::enum(LearningMode::class)],
            'educationLevels' => ['array'],
            'educationLevels.*' => [Rule::enum(EducationLevel::class)],
            'defaultHourlyRate' => ['required', 'integer', 'min:0', 'max:100000000'],
            'bankName' => ['nullable', 'string', 'max:80'],
            'bankAccountNumber' => ['nullable', 'string', 'max:60'],
            'bankAccountHolder' => ['nullable', 'string', 'max:120'],
            'ewalletInfo' => ['nullable', 'string', 'max:180'],
            'paymentInstructions' => ['nullable', 'string', 'max:1000'],
            'qrisImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'doitEnabled' => ['boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.unique' => 'Nomor telepon ini sudah digunakan akun lain.',
            'qrisImage.image' => 'Foto QRIS harus berupa file gambar (JPG/PNG/WebP).',
            'qrisImage.max' => 'Ukuran foto QRIS maksimal 3 MB.',
        ]);

        $tutor->update([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
        ]);

        $qrisPath = $this->existingQrisPath;

        if ($this->qrisImage) {
            if ($qrisPath && Storage::disk('local')->exists($qrisPath)) {
                Storage::disk('local')->delete($qrisPath);
            }
            $qrisPath = $this->qrisImage->store("sibel/tutor-qris/{$tutor->id}", 'local');
            $this->existingQrisPath = $qrisPath;
            $this->qrisImage = null;
        }

        $tutor->tutorProfile()->updateOrCreate(
            ['user_id' => $tutor->id],
            [
                'bio' => $validated['bio'] ?: null,
                'address' => $validated['address'] ?: null,
                'city' => $validated['city'] ?: null,
                'learning_mode' => $validated['learningMode'],
                'education_levels' => array_values($validated['educationLevels']),
                'default_hourly_rate' => $validated['defaultHourlyRate'],
                'bank_name' => $validated['bankName'] ?: null,
                'bank_account_number' => $validated['bankAccountNumber'] ?: null,
                'bank_account_holder' => $validated['bankAccountHolder'] ?: null,
                'ewallet_info' => $validated['ewalletInfo'] ?: null,
                'payment_instructions' => $validated['paymentInstructions'] ?: null,
                'qris_image_path' => $qrisPath,
                'doit_enabled' => $this->doitEnabled,
            ]
        );

        $this->dispatch('sibel:toast', icon: 'success', title: 'Profil & info pembayaran berhasil disimpan');
    }

    public function removeQrisImage(): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $profile = $tutor->tutorProfile;

        if ($profile && $profile->qris_image_path) {
            if (Storage::disk('local')->exists($profile->qris_image_path)) {
                Storage::disk('local')->delete($profile->qris_image_path);
            }
            $profile->update(['qris_image_path' => null]);
        }

        $this->existingQrisPath = null;
        $this->qrisImage = null;
        $this->dispatch('sibel:toast', icon: 'success', title: 'Foto QRIS berhasil dihapus');
    }

    public function render(): View
    {
        return view('livewire.tutor.profile-settings', [
            'allEducationLevels' => EducationLevel::cases(),
            'allLearningModes' => LearningMode::cases(),
        ]);
    }
}
