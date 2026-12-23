<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('fleet:scheduler-heartbeat')->everyMinute();
