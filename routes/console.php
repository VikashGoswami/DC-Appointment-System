<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reminders:send-1d')
    ->timezone('Asia/Kolkata')
    ->dailyAt('17:00');

Schedule::command('reminders:send-2h')
    ->timezone('Asia/Kolkata')
    ->everyFifteenMinutes();

Schedule::command('otp:prune')
    ->timezone('Asia/Kolkata')
    ->daily();

Schedule::command('proposals:expire')
    ->timezone('Asia/Kolkata')
    ->hourly();
