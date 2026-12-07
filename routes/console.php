<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled work
|--------------------------------------------------------------------------
|
| None of this runs unless the server calls the scheduler once a minute. On
| the production host that means one crontab line:
|
|   * * * * * cd /home/aethryna/domains/skillscoop.org/public_html \
|       && php artisan schedule:run >> /dev/null 2>&1
|
| Without it the commands below are simply never invoked — no error, no mail,
| nothing to notice.
|
*/

// Reminds people who left the pathway assessment part way through, and stamps
// long-dead rows as abandoned so the in-progress count means something.
//
// Daily rather than hourly: the command only ever sends one reminder per
// assessment, so running it more often buys nothing and risks catching someone
// mid-assessment across a time zone. Late morning UK is a reasonable hour to
// land in an inbox.
Schedule::command('assessments:remind')
    ->dailyAt('10:15')
    ->timezone('Europe/London')
    ->withoutOverlapping();

// Emails each newly published blog post to the blog's subscribers. Every ten
// minutes rather than instantly on publish: pressing publish stays fast, a
// mail outage delays the send instead of losing it, and an admin who spots a
// typo right after publishing has a window to fix it before it is in inboxes.
Schedule::command('blog:notify-subscribers')
    ->everyTenMinutes()
    ->withoutOverlapping();

// Reminds panel registrants a week before the event and again the day before.
// The command stamps each reminder on the registration, so the daily cadence
// is about inbox politeness, not correctness: running it more often would
// change nothing. Early evening UK, when event decisions get made.
Schedule::command('sessions:remind')
    ->dailyAt('17:40')
    ->timezone('Europe/London')
    ->withoutOverlapping();

// Campaigns started from the admin page go out a batch a minute. Idle when
// nothing has been started, so it costs one query a minute.
Schedule::command('campaigns:send')
    ->everyMinute()
    ->withoutOverlapping();
