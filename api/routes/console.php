<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('fleet:scheduler-heartbeat')->everyMinute();
Schedule::command('fleet:send-daily-email')->everyMinute()->withoutOverlapping();
