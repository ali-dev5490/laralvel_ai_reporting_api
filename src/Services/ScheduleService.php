<?php

declare(strict_types=1);

namespace AliDev\AiReports\Services;

use AliDev\AiReports\Models\AiReportDelivery;
use AliDev\AiReports\Models\AiReportSchedule;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ScheduleService
{
    public function computeNextRunAt(AiReportSchedule $schedule, ?Carbon $from = null): Carbon
    {
        $tz = $schedule->timezone ?: config('ai-reports.schedules.default_timezone', 'Asia/Karachi');
        $from = ($from ?? Carbon::now($tz))->timezone($tz);
        $timeParts = explode(':', (string) $schedule->time);
        $hour = (int) ($timeParts[0] ?? 8);
        $minute = (int) ($timeParts[1] ?? 0);

        $candidate = $from->copy()->setTime($hour, $minute, 0);
        if ($candidate->lessThanOrEqualTo($from)) {
            $candidate = match ($schedule->frequency) {
                'daily' => $candidate->addDay(),
                'weekly' => $candidate->addWeek(),
                'monthly' => $candidate->addMonth(),
                default => $candidate->addDay(),
            };
        }

        if ($schedule->frequency === 'weekly' && $schedule->day_of_week !== null) {
            while ((int) $candidate->dayOfWeek !== (int) $schedule->day_of_week) {
                $candidate->addDay();
            }
            $candidate->setTime($hour, $minute, 0);
        }

        if ($schedule->frequency === 'monthly') {
            if ($schedule->last_day_of_month) {
                $candidate = $candidate->endOfMonth()->setTime($hour, $minute, 0);
                if ($candidate->lessThanOrEqualTo($from)) {
                    $candidate = $from->copy()->addMonth()->endOfMonth()->setTime($hour, $minute, 0);
                }
            } elseif ($schedule->day_of_month !== null) {
                $day = min((int) $schedule->day_of_month, $candidate->daysInMonth);
                $candidate = $candidate->day($day)->setTime($hour, $minute, 0);
                if ($candidate->lessThanOrEqualTo($from)) {
                    $candidate = $from->copy()->addMonth()->day(min((int) $schedule->day_of_month, $from->copy()->addMonth()->daysInMonth))->setTime($hour, $minute, 0);
                }
            }
        }

        return $candidate->utc();
    }

    /** @param  array<string, mixed>  $data */
    public function validateRecipients(array $recipients): void
    {
        $max = (int) config('ai-reports.schedules.max_recipients', 10);
        if (count($recipients) > $max) {
            throw new \InvalidArgumentException("Maximum {$max} recipients allowed.");
        }

        $domains = config('ai-reports.schedules.allowed_recipient_domains', []);
        if ($domains === []) {
            return;
        }

        foreach ($recipients as $email) {
            $domain = Str::after((string) $email, '@');
            if (! in_array($domain, $domains, true)) {
                throw new \InvalidArgumentException("Recipient domain [{$domain}] is not allowed.");
            }
        }
    }

    public function recordDelivery(AiReportSchedule $schedule, string $status, ?string $error = null, ?int $rowCount = null, ?string $checksum = null): AiReportDelivery
    {
        return AiReportDelivery::query()->create([
            'schedule_id' => $schedule->id,
            'status' => $status,
            'error' => $error,
            'row_count' => $rowCount,
            'checksum' => $checksum,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);
    }
}
