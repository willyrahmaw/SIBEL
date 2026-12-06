<?php

use App\Http\Controllers\AttachmentDownloadController;
use App\Http\Controllers\Auth\AccountActivationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TutorRegisterController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\ProgressReportPdfController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\TutorFinancePdfController;
use App\Http\Controllers\Webhooks\DoitWebhookController;
use App\Livewire\Parent\ChildrenIndex as ParentChildrenIndex;
use App\Livewire\Parent\Dashboard as ParentDashboard;
use App\Livewire\Parent\InvoicesIndex as ParentInvoicesIndex;
use App\Livewire\Parent\MaterialsAndAssignments as ParentMaterialsAndAssignments;
use App\Livewire\Parent\MessagesIndex as ParentMessagesIndex;
use App\Livewire\Parent\ProfileSettings as ParentProfileSettings;
use App\Livewire\Parent\ProgressIndex as ParentProgressIndex;
use App\Livewire\Parent\SchedulesIndex as ParentSchedulesIndex;
use App\Livewire\Parent\SessionsIndex as ParentSessionsIndex;
use App\Livewire\Tutor\AssessmentsAndReports as TutorAssessmentsAndReports;
use App\Livewire\Tutor\Dashboard as TutorDashboard;
use App\Livewire\Tutor\FinanceDashboard as TutorFinanceDashboard;
use App\Livewire\Tutor\InvoicesAndPayments as TutorInvoicesAndPayments;
use App\Livewire\Tutor\MaterialsAndAssignments as TutorMaterialsAndAssignments;
use App\Livewire\Tutor\MessagesIndex as TutorMessagesIndex;
use App\Livewire\Tutor\OnboardParentStudent;
use App\Livewire\Tutor\PackagesAndRates;
use App\Livewire\Tutor\ParentDetail;
use App\Livewire\Tutor\ProfileSettings as TutorProfileSettings;
use App\Livewire\Tutor\SchedulesIndex as TutorSchedulesIndex;
use App\Livewire\Tutor\SessionsIndex as TutorSessionsIndex;
use App\Livewire\Tutor\StudentDetail;
use App\Livewire\Tutor\StudentsAndParentsIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($user = $request->user()) {
        return redirect()->route($user->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [LoginController::class, 'show'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->middleware('throttle:auth')->name('login.store');

    Route::get('/daftar-tutor', [TutorRegisterController::class, 'show'])->name('register.tutor');
    Route::post('/daftar-tutor', [TutorRegisterController::class, 'store'])->middleware('throttle:auth')->name('register.tutor.store');

    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'reset'])->middleware('throttle:auth')->name('password.update');

    Route::get('/aktivasi-akun/{token}', [AccountActivationController::class, 'show'])->name('account.activate.show');
    Route::post('/aktivasi-akun/{token}', [AccountActivationController::class, 'store'])->middleware('throttle:auth')->name('account.activate.store');
});

Route::post('/webhooks/doit', DoitWebhookController::class)
    ->middleware('throttle:webhooks')
    ->name('webhooks.doit');

Route::post('/keluar', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::middleware('throttle:downloads')->group(function (): void {
        Route::get('/lampiran/materi/{material}', [AttachmentDownloadController::class, 'material'])
            ->name('attachments.materials.download');
        Route::get('/lampiran/tugas/{assignment}', [AttachmentDownloadController::class, 'assignment'])
            ->name('attachments.assignments.download');
        Route::get('/lampiran/tugas/{assignment}/pengumpulan', [AttachmentDownloadController::class, 'assignmentSubmission'])
            ->name('attachments.assignments.submission');
        Route::get('/lampiran/konfirmasi-pembayaran/{confirmation}', [AttachmentDownloadController::class, 'paymentConfirmation'])
            ->name('attachments.payment-confirmations.download');
        Route::get('/lampiran/qris-tutor/{tutor}', [AttachmentDownloadController::class, 'tutorQris'])
            ->name('attachments.tutor-qris.show');
    });

    Route::get('/kuitansi/{receipt}', [ReceiptController::class, 'show'])
        ->name('receipts.show');

    Route::middleware('throttle:pdf-export')->group(function (): void {
        Route::get('/tagihan/{invoice}/pdf', [InvoicePdfController::class, 'download'])
            ->name('invoices.pdf');
        Route::get('/laporan-perkembangan/{report}/pdf', [ProgressReportPdfController::class, 'download'])
            ->name('progress-reports.pdf');
    });
});

Route::middleware(['auth', 'role:tutor'])
    ->prefix('tutor')
    ->name('tutor.')
    ->group(function (): void {
        Route::get('/dashboard', TutorDashboard::class)->name('dashboard');
        Route::get('/siswa-wali', StudentsAndParentsIndex::class)->name('students-parents');
        Route::get('/siswa-wali/tambah', OnboardParentStudent::class)->name('onboard');
        Route::get('/siswa/{student}', StudentDetail::class)->name('students.show');
        Route::get('/wali-murid/{parent}', ParentDetail::class)->name('parents.show');
        Route::get('/jadwal', TutorSchedulesIndex::class)->name('schedules');
        Route::get('/sesi', TutorSessionsIndex::class)->name('sessions');
        Route::get('/materi-tugas', TutorMaterialsAndAssignments::class)->name('materials-assignments');
        Route::get('/penilaian-laporan', TutorAssessmentsAndReports::class)->name('assessments-reports');
        Route::get('/paket-tarif', PackagesAndRates::class)->name('packages-rates');
        Route::get('/tagihan', TutorInvoicesAndPayments::class)->name('invoices');
        Route::get('/keuangan', TutorFinanceDashboard::class)->name('finance');
        Route::get('/keuangan/pdf', [TutorFinancePdfController::class, 'download'])->middleware('throttle:pdf-export')->name('finance.pdf');
        Route::get('/pesan', TutorMessagesIndex::class)->name('messages');
        Route::get('/profil', TutorProfileSettings::class)->name('profile');
    });

Route::middleware(['auth', 'role:parent'])
    ->prefix('wali-murid')
    ->name('parent.')
    ->group(function (): void {
        Route::get('/dashboard', ParentDashboard::class)->name('dashboard');
        Route::get('/anak-saya', ParentChildrenIndex::class)->name('children');
        Route::get('/jadwal', ParentSchedulesIndex::class)->name('schedules');
        Route::get('/pembelajaran', ParentSessionsIndex::class)->name('sessions');
        Route::get('/materi-tugas', ParentMaterialsAndAssignments::class)->name('materials-assignments');
        Route::get('/perkembangan', ParentProgressIndex::class)->name('progress');
        Route::get('/tagihan', ParentInvoicesIndex::class)->name('invoices');
        Route::get('/pesan', ParentMessagesIndex::class)->name('messages');
        Route::get('/profil', ParentProfileSettings::class)->name('profile');
    });
