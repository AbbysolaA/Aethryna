<?php

namespace App\Mail;

use App\Models\Referral;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * A message written by a person, sent from a referral's admin page, either
 * to the person who made the referral or to the person referred. Sent as
 * written, with a copy to the shared inbox so replies land next to it.
 */
class ReferralMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        protected Referral $referral,
        protected string $recipient,
        protected string $subjectLine,
        protected string $messageBody,
    ) {
    }

    public function build()
    {
        $toReferrer = $this->recipient === 'referrer';

        $data = [
            'subject'      => $this->subjectLine,
            'preheader'    => str($this->messageBody)->squish()->limit(120)->toString(),
            'logoUrl'      => 'https://skillscoop.org/email/skills-coop-mark.png',
            'supportEmail' => 'hello@skillscoop.org',
            'footerNote'   => $toReferrer
                ? 'You are receiving this because you made a referral to Skills Co-op.'
                : 'You are receiving this because you were referred to Skills Co-op and agreed to be contacted.',
            'year'         => date('Y'),
            'label'        => $toReferrer ? 'Your referral' : 'Skills Co-op',
            'talkTitle'    => $toReferrer ? $this->referral->referred_first_name : 'Free digital skills programme',
            'body'         => $this->messageBody,
            'paragraphs'   => preg_split('/\R{2,}/', trim($this->messageBody)) ?: [],
        ];

        return $this
            ->subject($data['subject'])
            ->replyTo(config('organisation.email'))
            ->bcc(config('organisation.email'))
            ->view('emails.speaker-pitch-reply', $data)
            ->text('emails.speaker-pitch-reply-text', $data);
    }
}
