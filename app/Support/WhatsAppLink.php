<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\LearningSession;
use App\Models\Receipt;
use App\Models\Schedule;

class WhatsAppLink
{
    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public static function url(?string $phone, string $message): ?string
    {
        $normalized = self::normalizePhone($phone);
        if (! $normalized) {
            return null;
        }

        return 'https://wa.me/'.$normalized.'?text='.rawurlencode($message);
    }

    public static function forActivation(?string $phone, string $parentName, string $studentName, string $activationUrl): ?string
    {
        $message = "Halo {$parentName},\n\n"
            ."Akun Portal Wali Murid SIBEL untuk memantau jadwal, perkembangan belajar, dan tagihan *{$studentName}* sudah dibuat.\n\n"
            ."Silakan klik tautan berikut untuk mengaktifkan akun & mengatur kata sandi Anda (berlaku 48 jam):\n"
            ."{$activationUrl}\n\n"
            ."Terima kasih.";

        return self::url($phone, $message);
    }

    public static function forScheduleReminder(?string $phone, string $parentName, Schedule $schedule): ?string
    {
        $studentName = $schedule->student?->name ?? 'siswa';
        $dayLabel = $schedule->dayLabel();
        $time = $schedule->formattedTimeRange();
        $mode = $schedule->learning_mode?->label() ?? '-';
        $loc = $schedule->location_or_link ? "\nLokasi/Link: {$schedule->location_or_link}" : '';

        $message = "Halo {$parentName},\n\n"
            ."Pengingat jadwal les privat *{$studentName}*:\n"
            ."• Materi: {$schedule->title}\n"
            ."• Hari/Waktu: {$dayLabel}, {$time} WIB\n"
            ."• Mode: {$mode}{$loc}\n\n"
            ."Sampai jumpa di sesi belajar!";

        return self::url($phone, $message);
    }

    public static function forSessionSummary(?string $phone, string $parentName, LearningSession $session): ?string
    {
        $studentName = $session->student?->name ?? 'siswa';
        $date = $session->session_date?->translatedFormat('d M Y') ?? '-';
        $topic = $session->topic ?: 'Sesi Pembelajaran';
        $summary = $session->summary ?: 'Sesi telah diselesaikan dengan baik.';
        $hw = $session->homework_notes ? "\n• PR / Latihan: {$session->homework_notes}" : '';

        $message = "Halo {$parentName},\n\n"
            ."Berikut ringkasan sesi les privat *{$studentName}* ({$date}):\n"
            ."• Topik: {$topic}\n"
            ."• Ringkasan: {$summary}{$hw}\n\n"
            ."Detail lengkap dapat dilihat di Portal Wali Murid SIBEL.";

        return self::url($phone, $message);
    }

    public static function forInvoiceReminder(?string $phone, string $parentName, Invoice $invoice): ?string
    {
        $studentName = $invoice->student?->name ?? 'siswa';
        $remaining = 'Rp'.number_format((int) $invoice->remaining_amount, 0, ',', '.');
        $due = $invoice->due_date?->translatedFormat('d M Y') ?? '-';

        $message = "Halo {$parentName},\n\n"
            ."Pengingat tagihan les privat *{$studentName}*:\n"
            ."• No. Tagihan: {$invoice->invoice_number}\n"
            ."• Sisa Tagihan: {$remaining}\n"
            ."• Jatuh Tempo: {$due}\n\n"
            ."Pembayaran dapat dilakukan melalui QRIS / transfer di Portal Wali Murid SIBEL. Terima kasih.";

        return self::url($phone, $message);
    }

    public static function forReceipt(?string $phone, string $parentName, Receipt $receipt): ?string
    {
        $studentName = $receipt->invoice?->student?->name ?? 'siswa';
        $amount = 'Rp'.number_format((int) $receipt->payment?->amount, 0, ',', '.');

        $message = "Halo {$parentName},\n\n"
            ."Terima kasih! Pembayaran les privat *{$studentName}* sebesar *{$amount}* telah kami terima.\n"
            ."• No. Kuitansi: {$receipt->receipt_number}\n\n"
            ."Kuitansi resmi dapat diunduh/dicetak melalui Portal Wali Murid SIBEL.";

        return self::url($phone, $message);
    }
}
