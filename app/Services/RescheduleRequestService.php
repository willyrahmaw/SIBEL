<?php

namespace App\Services;

use App\Enums\RescheduleRequestStatus;
use App\Enums\RescheduleRequestType;
use App\Enums\SessionStatus;
use App\Models\LearningSession;
use App\Models\SessionRescheduleRequest;
use App\Models\User;
use App\Notifications\SibelActivityNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RescheduleRequestService
{
    /**
     * Parent submits a reschedule or excuse request for a scheduled session.
     *
     * @param  array{
     *     request_type: string,
     *     proposed_date?: ?string,
     *     proposed_start_time?: ?string,
     *     proposed_end_time?: ?string,
     *     reason: string,
     * }  $data
     */
    public function submitRequest(User $parent, LearningSession $session, array $data): SessionRescheduleRequest
    {
        if (! $parent->isParent() || ! $parent->isActive()) {
            throw new AuthorizationException('Hanya wali murid aktif yang dapat mengajukan perubahan jadwal.');
        }

        $ownsStudent = $parent->children()
            ->where('students.id', $session->student_id)
            ->exists();

        if (! $ownsStudent) {
            throw new AuthorizationException('Anda tidak memiliki akses ke sesi siswa ini.');
        }

        if ($session->status !== SessionStatus::Scheduled) {
            throw ValidationException::withMessages([
                'session' => 'Pengajuan reschedule/izin hanya dapat dilakukan untuk sesi yang masih terjadwal.',
            ]);
        }

        $hasPending = SessionRescheduleRequest::query()
            ->where('learning_session_id', $session->id)
            ->where('status', RescheduleRequestStatus::Pending->value)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'session' => 'Masih ada pengajuan perubahan jadwal yang menunggu konfirmasi tutor untuk sesi ini.',
            ]);
        }

        $type = RescheduleRequestType::from($data['request_type']);

        if ($type === RescheduleRequestType::Reschedule) {
            if (empty($data['proposed_date']) || empty($data['proposed_start_time']) || empty($data['proposed_end_time'])) {
                throw ValidationException::withMessages([
                    'proposed_date' => 'Tanggal dan jam usulan wajib diisi untuk pengajuan reschedule.',
                ]);
            }

            if ($data['proposed_end_time'] <= $data['proposed_start_time']) {
                throw ValidationException::withMessages([
                    'proposed_end_time' => 'Jam selesai usulan harus lebih akhir daripada jam mulai.',
                ]);
            }
        }

        return DB::transaction(function () use ($parent, $session, $type, $data): SessionRescheduleRequest {
            $request = SessionRescheduleRequest::create([
                'learning_session_id' => $session->id,
                'tutor_id' => $session->tutor_id,
                'parent_id' => $parent->id,
                'student_id' => $session->student_id,
                'request_type' => $type,
                'proposed_date' => $type === RescheduleRequestType::Reschedule ? $data['proposed_date'] : null,
                'proposed_start_time' => $type === RescheduleRequestType::Reschedule ? $data['proposed_start_time'].':00' : null,
                'proposed_end_time' => $type === RescheduleRequestType::Reschedule ? $data['proposed_end_time'].':00' : null,
                'reason' => trim($data['reason']),
                'status' => RescheduleRequestStatus::Pending,
            ]);

            $session->tutor?->notify(new SibelActivityNotification(
                type: 'reschedule_requested',
                title: $type === RescheduleRequestType::Reschedule
                    ? 'Pengajuan Reschedule Sesi'
                    : 'Pengajuan Izin Sesi',
                body: "{$parent->name} mengajukan {$type->label()} untuk {$session->student->name} (sesi {$session->session_date->translatedFormat('d M Y')}).",
                actionUrl: route('tutor.sessions'),
            ));

            return $request;
        });
    }

    public function approveRequest(User $tutor, SessionRescheduleRequest $request, ?string $notes = null): SessionRescheduleRequest
    {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $request->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin memproses pengajuan ini.');
        }

        if ($request->status !== RescheduleRequestStatus::Pending) {
            throw ValidationException::withMessages([
                'request' => 'Pengajuan ini sudah diproses sebelumnya.',
            ]);
        }

        /** @var LearningSession $session */
        $session = $request->session()->firstOrFail();

        if ($request->request_type === RescheduleRequestType::Reschedule) {
            $dateStr = Carbon::parse($request->proposed_date)->toDateString();
            $startTime = substr((string) $request->proposed_start_time, 0, 5).':00';
            $endTime = substr((string) $request->proposed_end_time, 0, 5).':00';

            $tutorConflict = LearningSession::query()
                ->where('tutor_id', $tutor->id)
                ->where('id', '!=', $session->id)
                ->whereDate('session_date', $dateStr)
                ->whereNotIn('status', [SessionStatus::Cancelled->value])
                ->where('started_at', '<', $endTime)
                ->where('ended_at', '>', $startTime)
                ->exists();

            if ($tutorConflict) {
                throw ValidationException::withMessages([
                    'proposed_date' => 'Jadwal usulan bentrok dengan sesi belajar Anda yang lain pada tanggal tersebut.',
                ]);
            }

            $studentConflict = LearningSession::query()
                ->where('student_id', $request->student_id)
                ->where('id', '!=', $session->id)
                ->whereDate('session_date', $dateStr)
                ->whereNotIn('status', [SessionStatus::Cancelled->value])
                ->where('started_at', '<', $endTime)
                ->where('ended_at', '>', $startTime)
                ->exists();

            if ($studentConflict) {
                throw ValidationException::withMessages([
                    'proposed_date' => 'Jadwal usulan bentrok dengan sesi siswa pada tanggal tersebut.',
                ]);
            }
        }

        return DB::transaction(function () use ($request, $session, $notes): SessionRescheduleRequest {
            if ($request->request_type === RescheduleRequestType::Reschedule) {
                $start = substr((string) $request->proposed_start_time, 0, 5);
                $end = substr((string) $request->proposed_end_time, 0, 5);
                $duration = (int) Carbon::createFromFormat('H:i', $start)
                    ->diffInMinutes(Carbon::createFromFormat('H:i', $end));

                $session->update([
                    'session_date' => $request->proposed_date,
                    'started_at' => $start.':00',
                    'ended_at' => $end.':00',
                    'duration_minutes' => $duration,
                ]);
            } else {
                $session->update([
                    'status' => SessionStatus::Cancelled,
                    'summary' => trim(($session->summary ? $session->summary."\n" : '').'Izin disetujui tutor: '.$request->reason),
                ]);
            }

            $request->update([
                'status' => RescheduleRequestStatus::Approved,
                'tutor_response_notes' => $notes ? trim($notes) : null,
                'responded_at' => now(),
            ]);

            $request->parent?->notify(new SibelActivityNotification(
                type: 'reschedule_approved',
                title: 'Pengajuan '.$request->request_type->label().' Disetujui',
                body: $request->request_type === RescheduleRequestType::Reschedule
                    ? "Jadwal sesi {$request->student->name} dipindahkan ke {$request->proposed_date->translatedFormat('d M Y')} ({$request->formattedProposedTime()})."
                    : "Izin tidak hadir untuk {$request->student->name} telah disetujui. Kuota sesi tidak dipotong.",
                actionUrl: route('parent.sessions'),
            ));

            return $request->fresh();
        });
    }

    public function rejectRequest(User $tutor, SessionRescheduleRequest $request, ?string $notes = null): SessionRescheduleRequest
    {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $request->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin memproses pengajuan ini.');
        }

        if ($request->status !== RescheduleRequestStatus::Pending) {
            throw ValidationException::withMessages([
                'request' => 'Pengajuan ini sudah diproses sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($request, $notes): SessionRescheduleRequest {
            $request->update([
                'status' => RescheduleRequestStatus::Rejected,
                'tutor_response_notes' => $notes ? trim($notes) : null,
                'responded_at' => now(),
            ]);

            $request->parent?->notify(new SibelActivityNotification(
                type: 'reschedule_rejected',
                title: 'Pengajuan '.$request->request_type->label().' Ditolak',
                body: "Pengajuan untuk {$request->student->name} tidak dapat disetujui.".($notes ? " Catatan tutor: {$notes}" : ''),
                actionUrl: route('parent.sessions'),
            ));

            return $request->fresh();
        });
    }
}
