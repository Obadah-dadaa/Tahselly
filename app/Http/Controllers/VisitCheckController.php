<?php

namespace App\Http\Controllers;

use App\Http\Middleware\TrackVisit;
use App\Services\Telegram;
use App\Support\Recaptcha;
use App\Support\VisitorProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The public pages ask Google (invisible reCAPTCHA v3) how human each visitor looks, once a day per visitor.
 * The score goes on their site_visits row (developer dashboard) and to the owner's Telegram.
 */
class VisitCheckController extends Controller
{
    public function __invoke(Request $request): Response
    {
        if ($request->user() || ! Recaptcha::enabled()) {
            return response()->noContent();
        }

        $visit = DB::table('site_visits')->whereDate('day', today())->where('visitor', TrackVisit::visitorKey($request));
        $row = $visit->first();
        if (! $row || $row->score !== null) {
            return response()->noContent(); // not a counted visitor, or already scored today
        }

        // An invalid or reused token counts as 0: real browsers always get a fresh one
        $score = Recaptcha::score($request->input('token'), 'visit', $request->ip()) ?? 0.0;
        $profile = VisitorProfile::of($request);
        $visit->update(['score' => $score, 'device' => $profile['device'].' · '.$profile['browser']]);

        // shortcut: at most 30 visitor messages an hour; the dashboard keeps every score
        RateLimiter::attempt('visit-tg', 30, fn () => Telegram::notify('👣', 'زائر: '.VisitorProfile::label($score), [
            'أول صفحة' => $row->path,
            ...VisitorProfile::lines($request),
            'جاء من' => $row->referrer ?: 'مباشر (رابط أو تطبيق)',
        ]), 3600);

        return response()->noContent();
    }
}
