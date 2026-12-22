<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sakuin:release-smoother')->dailyAt('07:00');