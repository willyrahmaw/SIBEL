<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\LearningMaterial;
use App\Models\PaymentConfirmation;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentDownloadController extends Controller
{
    private function localDisk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk;
    }

    public function material(LearningMaterial $material): StreamedResponse
    {
        Gate::authorize('view', $material);

        $disk = $this->localDisk();
        if (! $material->file_path || ! $disk->exists($material->file_path)) {
            abort(404, 'Lampiran materi tidak ditemukan.');
        }

        return $disk->download(
            $material->file_path,
            $material->file_name ?: basename($material->file_path),
        );
    }

    public function assignment(Assignment $assignment): StreamedResponse
    {
        Gate::authorize('view', $assignment);

        $disk = $this->localDisk();
        if (! $assignment->file_path || ! $disk->exists($assignment->file_path)) {
            abort(404, 'Lampiran tugas tidak ditemukan.');
        }

        return $disk->download(
            $assignment->file_path,
            $assignment->file_name ?: basename($assignment->file_path),
        );
    }

    public function assignmentSubmission(Assignment $assignment): StreamedResponse
    {
        Gate::authorize('view', $assignment);

        $disk = $this->localDisk();
        if (! $assignment->submission_file_path || ! $disk->exists($assignment->submission_file_path)) {
            abort(404, 'Bukti pengumpulan tugas tidak ditemukan.');
        }

        return $disk->download(
            $assignment->submission_file_path,
            $assignment->submission_file_name ?: basename($assignment->submission_file_path),
        );
    }

    public function paymentConfirmation(PaymentConfirmation $confirmation): StreamedResponse
    {
        Gate::authorize('view', $confirmation);

        $disk = $this->localDisk();
        if (! $confirmation->proof_path || ! $disk->exists($confirmation->proof_path)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        return $disk->download(
            $confirmation->proof_path,
            $confirmation->proof_name ?: basename($confirmation->proof_path),
        );
    }

    public function tutorQris(User $tutor): StreamedResponse
    {
        /** @var User $viewer */
        $viewer = Auth::user();

        $allowed = $viewer->id === $tutor->id
            || ($viewer->isParent() && $tutor->canManageParent($viewer));

        if (! $allowed) {
            abort(403, 'Anda tidak memiliki izin melihat QRIS tutor ini.');
        }

        $path = $tutor->tutorProfile?->qris_image_path;
        $disk = $this->localDisk();

        if (! $path || ! $disk->exists($path)) {
            abort(404, 'Foto QRIS belum tersedia.');
        }

        return $disk->response($path);
    }
}
