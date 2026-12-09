<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * To people who registered for the free sessions as "a learner or career
 * changer" or "just curious": the cohort is a separate application, and many of them were
 * looking for it (a lot arrive from AI assistants that pointed them at the
 * sessions form). Sent from the Campaigns page.
 */
class CohortInvite extends Mailable
{
    use Queueable, SerializesModels;

    public const TRACKING = 'cohort-invite';

    public function __construct(protected string $name)
    {
    }

    public function build()
    {
        $tag = '?utm_source=email&utm_medium=email&utm_campaign='.self::TRACKING;
        $tracks = \App\Models\PartnerBrief::tracks();

        $data = [
            'subject'       => 'Looking for the free digital skills programme?',
            'preheader'     => 'The founding cohort is a separate application. Here is how to apply.',
            'logoUrl'       => 'https://skillscoop.org/email/skills-coop-mark.png',
            'supportEmail'  => 'hello@skillscoop.org',
            'footerNote'    => 'You are receiving this because you registered for The Skills Co-op Sessions on our website.',
            'year'          => date('Y'),
            'firstName'     => trim(explode(' ', trim($this->name))[0]) ?: 'there',
            'cohortStart'   => 'January 2027',
            'tracks'        => implode(', ', array_slice($tracks, 0, -1)).' and '.end($tracks),
            // Pinned to the public domain, as every link in an email is.
            'applyUrl'      => 'https://skillscoop.org/register'.$tag,
            'assessmentUrl' => 'https://skillscoop.org/assessment'.$tag,
        ];

        return $this
            ->subject($data['subject'])
            ->replyTo(config('organisation.email'))
            ->view('emails.cohort-invite', $data)
            ->text('emails.cohort-invite-text', $data);
    }
}
