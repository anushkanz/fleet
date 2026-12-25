<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('fleet:scheduler-heartbeat')->everyMinute();
Schedule::command('fleet:send-daily-email')->everyMinute()->withoutOverlapping();
Schedule::command('fleet:backup')->dailyAt('02:00')->timezone('Asia/Colombo')->withoutOverlapping();
