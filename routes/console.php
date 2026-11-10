<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')->everyMinute()->withoutOverlapping();
Schedule::command('prescriptions:follow-up-reminders')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('billing:expire')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('sanctum:prune-expired --hours=720')->daily();
