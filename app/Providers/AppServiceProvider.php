<?php

namespace App\Providers;

use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\PaymentConfirmation;
use App\Models\Receipt;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\StudentProgressReport;
use App\Models\TutoringPackage;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Policies\AssignmentPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\InvoicePolicy;
use App\Policies\LearningMaterialPolicy;
use App\Policies\LearningSessionPolicy;
use App\Policies\PaymentConfirmationPolicy;
use App\Policies\ReceiptPolicy;
use App\Policies\SchedulePolicy;
use App\Policies\StudentPackagePolicy;
use App\Policies\StudentPolicy;
use App\Policies\StudentProgressReportPolicy;
use App\Policies\TutoringPackagePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(TutoringPackage::class, TutoringPackagePolicy::class);
        Gate::policy(StudentPackage::class, StudentPackagePolicy::class);
        Gate::policy(Schedule::class, SchedulePolicy::class);
        Gate::policy(LearningSession::class, LearningSessionPolicy::class);
        Gate::policy(LearningMaterial::class, LearningMaterialPolicy::class);
        Gate::policy(Assignment::class, AssignmentPolicy::class);
        Gate::policy(Assessment::class, AssessmentPolicy::class);
        Gate::policy(StudentProgressReport::class, StudentProgressReportPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(PaymentConfirmation::class, PaymentConfirmationPolicy::class);
        Gate::policy(Receipt::class, ReceiptPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);

        Gate::define('access-tutor-area', fn (User $user): bool => $user->isTutor() && $user->isActive());
        Gate::define('access-parent-area', fn (User $user): bool => $user->isParent() && $user->isActive());
        Gate::define('manage-parent-account', fn (User $tutor, User $parent): bool => $tutor->canManageParent($parent));

        // OWASP A07: Strong password policy defaults
        Password::defaults(function () {
            $rule = Password::min(8);

            return app()->isProduction()
                ? $rule->mixedCase()->numbers()
                : $rule;
        });

        // OWASP A04 / A07: Rate limiters for sensitive endpoints
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('pdf-export', fn (Request $request) => Limit::perMinute(15)->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('downloads', fn (Request $request) => Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip())));
    }
}
