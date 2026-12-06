<?php

namespace App\Livewire\Parent;

use App\Enums\UserRole;
use App\Models\Message;
use App\Models\User;
use App\Services\MessagingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.parent')]
#[Title('Pesan & Notifikasi')]
class MessagesIndex extends Component
{
    #[Url(as: 'tutor')]
    public ?int $selectedTutorId = null;

    public string $body = '';

    public function selectTutor(int $tutorId, MessagingService $messagingService): void
    {
        /** @var User $parent */
        $parent = Auth::user();
        $tutor = User::query()->find($tutorId);

        if ($tutor && $tutor->canManageParent($parent)) {
            $this->selectedTutorId = $tutor->id;
            $messagingService->markThreadAsRead($parent, $tutor, $parent);
        }
    }

    public function send(MessagingService $messagingService): void
    {
        if (! $this->selectedTutorId) {
            return;
        }

        $validated = $this->validate([
            'body' => ['required', 'string', 'max:2000'],
        ], [
            'body.required' => 'Tulis pesan terlebih dahulu.',
        ]);

        /** @var User $parent */
        $parent = Auth::user();
        $tutor = User::query()->findOrFail($this->selectedTutorId);

        $messagingService->sendMessage($parent, $tutor, $parent, $validated['body']);
        $this->reset('body');
    }

    public function markNotificationsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    public function render(MessagingService $messagingService): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $tutors = User::query()
            ->where('role', UserRole::Tutor->value)
            ->where(function ($q) use ($parent): void {
                $q->whereKey($parent->created_by_user_id)
                    ->orWhereHas('studentTutorRelations.student.parents', fn ($p) => $p->where('users.id', $parent->id));
            })
            ->orderBy('name')
            ->get();

        $selectedTutor = $tutors->firstWhere('id', $this->selectedTutorId) ?? $tutors->first();
        $this->selectedTutorId = $selectedTutor?->id;

        $messages = collect();
        if ($selectedTutor) {
            $messagingService->markThreadAsRead($parent, $selectedTutor, $parent);

            $messages = Message::query()
                ->where('tutor_id', $selectedTutor->id)
                ->where('parent_id', $parent->id)
                ->with('sender:id,name')
                ->orderBy('created_at')
                ->get();
        }

        $notifications = $parent->notifications()->latest()->limit(10)->get();

        return view('livewire.parent.messages-index', [
            'tutors' => $tutors,
            'selectedTutor' => $selectedTutor,
            'messages' => $messages,
            'notifications' => $notifications,
        ]);
    }
}
