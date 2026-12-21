<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns away AI bots, scrapers and scanners listed in tahselly.blocked_bots (robots.txt asks
 * them first; this stops the ones that don't listen), and requests with no User-Agent at all.
 * robots.txt itself stays readable.
 */
class BlockAiTrainingBots
{
    public function handle(Request $request, Closure $next): Response
    {
        $agent = strtolower((string) $request->userAgent());

        if (! $request->is('robots.txt')) {
            abort_if($agent === '', 403);
            foreach (config('tahselly.blocked_bots', []) as $bot) {
                if (str_contains($agent, strtolower($bot))) {
                    abort(403);
                }
            }
        }

        return $next($request);
    }
}
