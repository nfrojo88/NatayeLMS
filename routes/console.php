<?php

use App\Domains\Access\Notifications\SchoolInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

use function Laravel\Prompts\text;

Artisan::command('nataye:platform-admin {email?} {--name=}', function (?string $email = null) {
    $email = mb_strtolower($email ?? text('Email', required: true, validate: ['email' => 'email']));
    $name = $this->option('name') ?? text('Full name', required: true);

    $user = User::firstOrCreate(['email' => $email], ['name' => $name]);
    $user->forceFill(['is_platform_admin' => true])->save();

    if ($user->hasAcceptedInvitation()) {
        $this->info("{$email} is now a Platform Super Admin.");

        return;
    }

    $this->info("{$email} is a Platform Super Admin. Send them this link to choose a password (valid ".SchoolInvitation::LINK_VALID_DAYS.' days):');
    $this->line(SchoolInvitation::acceptUrl($user));
})->purpose('Create or promote a Platform Super Admin');

// Remove API tokens that expired more than a day ago.
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Evening-before reminders for tests and exams, from 16:00 in each school's time zone (Decision #99).
Schedule::command('nataye:test-reminders')->hourly()->withoutOverlapping();

// A week before a Nataye Academy subscription ends, remind whoever can renew it (Decision #114).
Schedule::command('nataye:academy-renewals')->dailyAt('08:20')->timezone('Africa/Addis_Ababa')->withoutOverlapping();

// Submit timed quiz attempts whose time ran out while the student was away (Decision #121).
Schedule::command('nataye:close-timed-quizzes')->everyFiveMinutes()->withoutOverlapping();

// The weekly summary for families, on each school's chosen day from 16:00 local time (Decision #123).
Schedule::command('nataye:weekly-summaries')->hourly()->withoutOverlapping();
