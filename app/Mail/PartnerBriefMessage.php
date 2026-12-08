<?php

namespace App\Mail;

use App\Models\PartnerBrief;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * A message written by a person, sent from a brief's admin page: usually
 * the question that has to be answered before the brief can be matched.
 * Sent as written, with a copy to the shared inbox so the partner's reply
 * lands next to it.
 */
class PartnerBriefMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        protected PartnerBrief $brief,
        protected string $subjectLine,
        protected string $messageBody,
    ) {
    }

    public function build()
    {
        $data = [
            'subject'      => $this->subjectLine,
            'preheader'    => str($this->messageBody)->squish()->limit(120)->toString(),
            'logoUrl'      => 'https://skillscoop.org/email/skills-coop-mark.png',
            'supportEmail' => 'hello@skillscoop.org',
            'footerNote'   => 'You are receiving this because you sent Skills Co-op a brief.',
            'year'         => date('Y'),
            // The speaker-reply layout labels this line; same shape here.
            'talkTitle'    => $this->brief->organisation,
            'label'        => 'Your brief',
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
