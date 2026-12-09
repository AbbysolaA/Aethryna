{{--
    To people who registered for the free sessions as "a learner or career
    changer": most of them were looking for the cohort, which is a separate
    application. Data: see App\Mail\CohortInvite.
--}}
@extends('emails.layout')

@section('content')

    <tr>
        <td class="sc-pad" style="padding:36px 32px 0 32px;">
            <p style="margin:0 0 10px 0; font-family:'Karla',Arial,Helvetica,sans-serif; font-size:12px; font-weight:700; letter-spacing:1.6px; text-transform:uppercase; color:#055860;">
                Free digital skills programme
            </p>
            <h1 class="sc-h1" style="margin:0; font-family:Georgia,'Times New Roman',serif; font-size:30px; line-height:38px; font-weight:400; color:#055860;">
                {{ $fromWaitlist ? 'Applications are open' : 'Looking for the programme?' }}
            </h1>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:18px 0 0 0;">
                <tr><td width="64" height="4" style="width:64px; height:4px; background-color:#ee9d1d; font-size:0; line-height:0;">&nbsp;</td></tr>
            </table>
        </td>
    </tr>

    <tr>
        <td class="sc-pad" style="padding:24px 32px 0 32px; font-family:'Karla',Arial,Helvetica,sans-serif; font-size:16px; line-height:26px; color:#2b333a;">
            <p style="margin:0 0 16px 0;">Hi {{ $firstName }},</p>
            @if ($fromWaitlist)
                <p style="margin:0 0 16px 0;">You joined the Skills Co-op waitlist on our website. Applications for the free digital skills programme are now open.</p>
                <p style="margin:0 0 16px 0;">The founding cohort starts in {{ $cohortStart }}, across five tracks: {{ $tracks }}. Applying is how you take a place; the waitlist on its own does not.</p>
            @else
                <p style="margin:0 0 16px 0;">You signed up on our website for The Skills Co-op Sessions, our free online talks, so you are on the list for those.</p>
                <p style="margin:0 0 16px 0;">If you were hoping to join the free digital skills programme itself, that is a separate application. The founding cohort starts in {{ $cohortStart }}, across five tracks: {{ $tracks }}.</p>
            @endif
        </td>
    </tr>

    <tr>
        <td class="sc-pad" style="padding:8px 32px 0 32px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td align="center" bgcolor="#ee9d1d" style="border-radius:6px;">
                        <a href="{{ $applyUrl }}" style="display:inline-block; padding:16px 34px; font-family:'Karla',Arial,Helvetica,sans-serif; font-size:16px; font-weight:700; color:#1d2b2a; text-decoration:none; border-radius:6px; background-color:#ee9d1d;">
                            Apply for the founding cohort
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <tr>
        <td class="sc-pad" style="padding:24px 32px 40px 32px; font-family:'Karla',Arial,Helvetica,sans-serif; font-size:16px; line-height:26px; color:#2b333a;">
            <p style="margin:0 0 16px 0;">Not sure which track fits? <a href="{{ $assessmentUrl }}" style="color:#055860; font-weight:700;">Take the two-minute assessment</a> first and it will suggest one.</p>
            @unless ($fromWaitlist)
                <p style="margin:0 0 16px 0;">If you only wanted the sessions, there is nothing to do: we will tell you when the next one is announced.</p>
            @endunless
            <p style="margin:8px 0 0 0; font-size:14px; line-height:23px; color:#6a737b;">
                Questions? Reply to this email; it reaches <a href="mailto:hello@skillscoop.org" style="color:#055860;">hello@skillscoop.org</a>.
            </p>
        </td>
    </tr>

@endsection
