<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// التنظيف التلقائي اليومي للبيانات القديمة (المحادثات المؤرشفة، الإشعارات المقروءة، المسودات المهملة، وأرشفة سجل العمليات ربع السنوية)
Schedule::command('app:prune-old-data')
    ->dailyAt('03:00')
    ->withoutOverlapping();
