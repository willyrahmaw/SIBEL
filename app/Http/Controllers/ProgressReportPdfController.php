<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Assessment;
use App\Models\LearningSession;
use App\Models\StudentProgressReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ProgressReportPdfController extends Controller
{
    public function download(StudentProgressReport $report): Response
    {
        Gate::authorize('view', $report);

        $report->load([
            'student.parents:id,name,email',
            'tutor:id,name,email,phone',
        ]);

        $assessments = Assessment::query()
            ->where('tutor_id', $report->tutor_id)
            ->where('student_id', $report->student_id)
            ->whereDate('assessed_at', '>=', $report->period_start->toDateString())
            ->whereDate('assessed_at', '<=', $report->period_end->toDateString())
            ->with('subject:id,name')
            ->orderBy('assessed_at')
            ->get();

        $sessions = LearningSession::query()
            ->where('tutor_id', $report->tutor_id)
            ->where('student_id', $report->student_id)
            ->whereDate('session_date', '>=', $report->period_start->toDateString())
            ->whereDate('session_date', '<=', $report->period_end->toDateString())
            ->with('attendance')
            ->get();

        $attendanceSummary = [
            'total' => $sessions->count(),
            'present' => $sessions->filter(fn ($s) => $s->attendance?->status === AttendanceStatus::Present)->count(),
            'late' => $sessions->filter(fn ($s) => $s->attendance?->status === AttendanceStatus::Late)->count(),
            'excused' => $sessions->filter(fn ($s) => $s->attendance?->status === AttendanceStatus::Excused)->count(),
            'absent' => $sessions->filter(fn ($s) => $s->attendance?->status === AttendanceStatus::Absent)->count(),
        ];

        $fileName = 'laporan-perkembangan-'
            .Str::slug($report->student->name)
            .'-'
            .$report->period_start->format('Ym')
            .'.pdf';

        return Pdf::loadView('reports.progress-pdf', [
            'report' => $report,
            'assessments' => $assessments,
            'attendanceSummary' => $attendanceSummary,
        ])
            ->setPaper('a4', 'portrait')
            ->download($fileName);
    }
}
