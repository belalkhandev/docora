<?php

use App\Modules\Desktop\Models\SyncReceipt;
use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')->everyMinute()->withoutOverlapping();
Schedule::command('prescriptions:follow-up-reminders')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('appointments:reminders same_day')->dailyAt('07:30')->withoutOverlapping();
Schedule::command('appointments:reminders day_before')->dailyAt('18:00')->withoutOverlapping();
Schedule::command('billing:check-online-payments')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('billing:expire')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('sanctum:prune-expired --hours=720')->daily();
Schedule::command('model:prune', ['--model' => [SyncReceipt::class]])->daily();
