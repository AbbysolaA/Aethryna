<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Resend mail package registers a public webhook address
 * (POST /resend/webhook) whether or not Resend is used. The site sends mail
 * through its host, so nothing ever calls it, and without a signing secret
 * the package accepts anyone's request there. It answers 404 unless a
 * RESEND_WEBHOOK_SECRET is set, in which case the package checks every
 * request's signature as intended.
 */
class CloseUnusedResendWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('resend.webhook.secret')
            && $request->is(trim((string) config('resend.path', 'resend'), '/').'/webhook')) {
            abort(404);
        }

        return $next($request);
    }
}
