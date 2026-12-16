<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('hynet:lifecycle')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('hynet:reconcile')->everyFiveMinutes()->withoutOverlapping();
