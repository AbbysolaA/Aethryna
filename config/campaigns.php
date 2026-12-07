<?php

return [
    // Emails sent per minute by campaigns:send. Small batches are kinder to
    // the mail host's rate limits than one burst to the whole list.
    'per_minute' => (int) env('CAMPAIGNS_PER_MINUTE', 30),
];
