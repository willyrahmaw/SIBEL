<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class InvoicePdfController extends Controller
{
    public function download(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load([
            'tutor.tutorProfile',
            'parent:id,name,email,phone',
            'student:id,name,education_level,school_name',
            'items',
        ]);

        $fileName = 'invoice-'.Str::slug($invoice->invoice_number).'.pdf';

        return Pdf::loadView('reports.invoice-pdf', [
            'invoice' => $invoice,
        ])
            ->setPaper('a4', 'portrait')
            ->download($fileName);
    }
}
