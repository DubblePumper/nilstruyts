<?php

use App\Console\Commands\BackupPortfolio;
use App\Console\Commands\DeliverContactMail;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Schedule;

Schedule::command(BackupPortfolio::class)->dailyAt('02:15')->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [ContactMessage::class]])->dailyAt('02:00')->withoutOverlapping();
Schedule::command(DeliverContactMail::class)->everyMinute()->withoutOverlapping(3);
