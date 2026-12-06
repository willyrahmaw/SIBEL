<?php

namespace App\Services;

use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class MessagingService
{
    public function sendMessage(
        User $sender,
        User $tutor,
        User $parent,
        string $body,
        ?Student $student = null,
    ): Message {
        if ($sender->id !== $tutor->id && $sender->id !== $parent->id) {
            throw new AuthorizationException('Anda tidak memiliki izin mengirim pesan pada percakapan ini.');
        }

        if (! $tutor->canManageParent($parent)) {
            throw new AuthorizationException('Percakapan hanya dapat dilakukan antara tutor dan wali murid yang saling terhubung.');
        }

        $cleanBody = trim($body);
        if ($cleanBody === '') {
            throw ValidationException::withMessages([
                'body' => 'Isi pesan tidak boleh kosong.',
            ]);
        }

        if ($student) {
            $validStudent = $student->parents()->where('users.id', $parent->id)->exists()
                && $student->tutorRelations()->where('tutor_id', $tutor->id)->exists();

            if (! $validStudent) {
                throw new AuthorizationException('Siswa yang dipilih tidak terkait dengan percakapan ini.');
            }
        }

        $message = Message::create([
            'tutor_id' => $tutor->id,
            'parent_id' => $parent->id,
            'student_id' => $student?->id,
            'sender_id' => $sender->id,
            'body' => $cleanBody,
        ]);

        $recipient = $sender->id === $tutor->id ? $parent : $tutor;
        $recipient->notify(new NewMessageNotification($message, $sender->name));

        return $message;
    }

    public function markThreadAsRead(User $reader, User $tutor, User $parent): void
    {
        if ($reader->id !== $tutor->id && $reader->id !== $parent->id) {
            return;
        }

        Message::query()
            ->where('tutor_id', $tutor->id)
            ->where('parent_id', $parent->id)
            ->where('sender_id', '!=', $reader->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
