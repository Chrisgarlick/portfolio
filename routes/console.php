<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| GDPR retention, from gdpr_runbook.md: unsent audit requests go after 90 days,
| sent ones after 24 months, and guide leads who didn't tick the box 90 days
| after the guide was sent. Daily, so the 90 days the privacy policy promises
| is 90 days and not up to a quarter more. The live site depended on somebody
| remembering to run the SQL each quarter.
*/
Schedule::command('gdpr:sweep')->dailyAt('03:15')->onOneServer();
