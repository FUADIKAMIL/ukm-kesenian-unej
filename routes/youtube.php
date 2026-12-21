<?php
use App\Services\YouTubeSync;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('ukm:youtube-sync', function (YouTubeSync $sync) {
    $this->info('Video disinkronkan: '.$sync->run());
});
Schedule::command('ukm:youtube-sync')->hourly()->withoutOverlapping();

