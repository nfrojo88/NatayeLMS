<?php

namespace App\Console\Commands;

use App\Domains\ParentPortal\WeeklySummary;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use Illuminate\Console\Command;

/**
 * Sends each family the week's summary for each child (Decision #123).
 * Runs every hour; in each school that has it on, it sends on the chosen
 * day from 16:00 local time, once per child and week.
 */
class SendWeeklySummaries extends Command
{
    protected $signature = 'nataye:weekly-summaries';

    protected $description = 'Send families the weekly summary of each child\'s week';

    public function handle(CurrentSchool $currentSchool, WeeklySummary $summaries): int
    {
        $sent = 0;

        School::where('status', SchoolStatus::Active)->each(function (School $school) use ($currentSchool, $summaries, &$sent) {
            $now = now($school->tz())->toImmutable();
            if (! $school->setting('weekly_summary') || $now->dayOfWeekIso !== (int) $school->setting('weekly_summary_day')
                || $now->hour < WeeklySummary::SEND_FROM_HOUR) {
                return;
            }

            $currentSchool->run($school, function () use ($summaries, $school, $now, &$sent) {
                $sent += $summaries->send($school, WeeklySummary::weekStart($now));
            });
        });

        $this->info("{$sent} weekly summaries sent.");

        return self::SUCCESS;
    }
}
