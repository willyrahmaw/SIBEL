<?php

namespace App\Livewire\Tutor;

use App\Models\Message;
use App\Models\User;
use App\Services\MessagingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.tutor')]
#[Title('Pesan & Notifikasi')]
class MessagesIndex extends Component
{
    #[Url(as: 'wali')]
    public ?int $selectedParentId = null;

    public string $body = '';

    public function selectParent(int $parentId, MessagingService $messagingService): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $parent = User::query()->find($parentId);

        if ($parent && $tutor->canManageParent($parent)) {
            $this->selectedParentId = $parent->id;
            $messagingService->markThreadAsRead($tutor, $tutor, $parent);
        }
    }

    public function send(MessagingService $messagingService): void
    {
        if (! $this->selectedParentId) {
            return;
        }

        $validated = $this->validate([
            'body' => ['required', 'string', 'max:2000'],
        ], [
            'body.required' => 'Tulis pesan terlebih dahulu.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $parent = User::query()->findOrFail($this->selectedParentId);

        $messagingService->sendMessage($tutor, $tutor, $parent, $validated['body']);
        $this->reset('body');
    }

    public function render(MessagingService $messagingService): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $parents = User::query()
            ->parentsForTutor($tutor)
            ->orderBy('name')
            ->get();

        $selectedParent = $parents->firstWhere('id', $this->selectedParentId) ?? $parents->first();
        $this->selectedParentId = $selectedParent?->id;

        $messages = collect();
        if ($selectedParent) {
            $messagingService->markThreadAsRead($tutor, $tutor, $selectedParent);

            $messages = Message::query()
                ->where('tutor_id', $tutor->id)
                ->where('parent_id', $selectedParent->id)
                ->with('sender:id,name')
                ->orderBy('created_at')
                ->get();
        }

        return view('livewire.tutor.messages-index', [
            'parents' => $parents,
            'selectedParent' => $selectedParent,
            'messages' => $messages,
        ]);
    }
}
