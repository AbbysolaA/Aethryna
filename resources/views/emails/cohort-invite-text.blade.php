{!! $fromWaitlist ? 'APPLICATIONS ARE OPEN' : 'LOOKING FOR THE PROGRAMME?' !!}

Hi {!! $firstName !!},

@if ($fromWaitlist)
You joined the Skills Co-op waitlist on our website. Applications for the free digital skills programme are now open.

The founding cohort starts in {!! $cohortStart !!}, across five tracks: {!! $tracks !!}. Applying is how you take a place; the waitlist on its own does not.
@else
You signed up on our website for The Skills Co-op Sessions, our free online talks, so you are on the list for those.

If you were hoping to join the free digital skills programme itself, that is a separate application. The founding cohort starts in {!! $cohortStart !!}, across five tracks: {!! $tracks !!}.
@endif

Apply for the founding cohort: {!! $applyUrl !!}

Not sure which track fits? Take the two-minute assessment first: {!! $assessmentUrl !!}

@unless ($fromWaitlist)
If you only wanted the sessions, there is nothing to do: we will tell you when the next one is announced.
@endunless

Questions? Reply to this email; it reaches {!! $supportEmail !!}.

--
Skills Co-op
{!! $supportEmail !!}

{!! $footerNote !!}
