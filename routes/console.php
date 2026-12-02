<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('uptoware:daily-reminders')->dailyAt('09:00');
Schedule::command('uptoware:backup')->dailyAt('02:00');
