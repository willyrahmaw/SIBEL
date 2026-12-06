<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function show(Receipt $receipt): View
    {
        Gate::authorize('view', $receipt);

        $receipt->load([
            'tutor:id,name,email,phone',
            'parent:id,name,email,phone',
            'payment',
            'invoice.student:id,name,education_level,grade',
            'invoice.items',
        ]);

        return view('receipts.show', ['receipt' => $receipt]);
    }
}
