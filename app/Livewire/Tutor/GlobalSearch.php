<?php

namespace App\Livewire\Tutor;

use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    public function render(): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $term = trim($this->query);

        $students = collect();
        $parents = collect();
        $invoices = collect();

        if (mb_strlen($term) >= 2) {
            $students = Student::query()
                ->forTutor($tutor)
                ->where(function ($q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('school_name', 'like', "%{$term}%")
                        ->orWhere('grade', 'like', "%{$term}%");
                })
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'education_level', 'grade']);

            $parents = User::query()
                ->parentsForTutor($tutor)
                ->where(function ($q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                })
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'email', 'phone']);

            $invoices = Invoice::query()
                ->where('tutor_id', $tutor->id)
                ->where(function ($q) use ($term): void {
                    $q->where('invoice_number', 'like', "%{$term}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$term}%"));
                })
                ->with('student:id,name')
                ->latest()
                ->limit(5)
                ->get(['id', 'invoice_number', 'student_id', 'total_amount', 'status']);
        }

        return view('livewire.tutor.global-search', [
            'term' => $term,
            'students' => $students,
            'parents' => $parents,
            'invoices' => $invoices,
        ]);
    }
}
