<?php

namespace App\Console\Commands;

use App\Domains\Assessments\Actions\AnnounceTest;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use Illuminate\Console\Command;

/**
 * The evening-before reminder for paper tests and exams (Decision #99).
 * Runs every hour; in each school, from 16:00 local time, it reminds
 * students and guardians of the next day's tests once.
 */
class SendTestReminders extends Command
{
    public const FROM_HOUR = 16;

    protected $signature = 'nataye:test-reminders';

    protected $description = 'Remind students and guardians of tomorrow\'s tests and exams';

    public function handle(CurrentSchool $currentSchool, AnnounceTest $announce): int
    {
        $sent = 0;

        School::where('status', SchoolStatus::Active)->each(function (School $school) use ($currentSchool, $announce, &$sent) {
            $now = now($school->tz());
            if ($now->hour < self::FROM_HOUR) {
                return;
            }

            $tomorrow = $now->copy()->addDay()->startOfDay();
            $currentSchool->run($school, function () use ($announce, $tomorrow, &$sent) {
                Assessment::where('status', AssessmentStatus::Scheduled)
                    ->where('delivery', 'paper')
                    ->whereNull('reminded_at')
                    ->whereBetween('scheduled_at', [$tomorrow->copy()->utc(), $tomorrow->copy()->endOfDay()->utc()])
                    ->with('offering.subject')
                    ->get()
                    ->each(function (Assessment $test) use ($announce, &$sent) {
                        $announce->remind($test);
                        $sent++;
                    });
            });
        });

        $this->info("{$sent} test reminders sent.");

        return self::SUCCESS;
    }
}
