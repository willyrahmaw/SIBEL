<?php

namespace App\Livewire\Parent;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.parent')]
#[Title('Anak Saya')]
class ChildrenIndex extends Component
{
    public function render(): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $children = $parent->children()
            ->with([
                'tutorRelations' => fn ($q) => $q->with('tutor:id,name,email,phone'),
            ])
            ->orderBy('name')
            ->get();

        return view('livewire.parent.children-index', [
            'children' => $children,
        ]);
    }
}
