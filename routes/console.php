<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('envios:programados')->everyMinute()->withoutOverlapping();
