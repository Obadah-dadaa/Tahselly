<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the visitor's language (ar/en) and theme (light/dark) to every web request.
 * The choice lives in the session and in a year-long cookie, so it survives signing out,
 * session expiry and new visits; a signed-in user's saved choice comes next.
 */
class SetPreferences
{
    public const COOKIE_MINUTES = 60 * 24 * 365;

    public function handle(Request $request, Closure $next): Response
    {
        $segments = $request->segments();
        $public = ["blog", "contact", "terms", "privacy", "tools"];
        if ($request->isMethod("GET") && in_array($segments[0] ?? null, ["ar", "en"], true)) {
            session(["locale" => $segments[0]]);
            app()->setLocale($segments[0]);
        } elseif ($request->isMethod("GET") && ($request->path() === "/" || in_array($segments[0] ?? null, $public, true))) {
            $locale = in_array($request->query("lang"), ["ar", "en"], true) ? $request->query("lang") : (session("locale") ?: ($request->cookie("locale") ?: app()->getLocale()));
            $locale = in_array($locale, ["ar", "en"], true) ? $locale : "ar";
            $target = "/" . $locale . ($request->path() === "/" ? "/" : "/" . $request->path());
            return redirect($target, 302);
        }

        $user = $request->user();
        // ?lang=ar|en gives each language its own URL for search engines (hreflang); the visitor keeps it
        if (in_array($request->query('lang'), ['ar', 'en'], true)) {
            $request->session()->put('locale', $request->query('lang'));
        }
        $locale = $request->session()->get('locale') ?? $request->cookie('locale') ?? $user?->locale ?? config('app.locale');
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'en';
        app()->setLocale($locale);
        // New accounts start with the language they were browsing in
        if ($user && ! $user->locale) {
            $user->forceFill(['locale' => $locale])->saveQuietly();
        }

        $theme = $request->session()->get('theme') ?? $request->cookie('theme') ?? $user?->theme ?? 'light';
        View::share('theme', $theme === 'dark' ? 'dark' : 'light');
        View::share('dir', app()->getLocale() === 'ar' ? 'rtl' : 'ltr');

                if ($request->user()?->isDeveloper() && ($request->is("start") || $request->is("subscribe*") || $request->is("ar/start") || $request->is("en/start") || $request->is("ar/subscribe*") || $request->is("en/subscribe*"))) {
            return redirect("/developer")->with("staff_notice", app()->getLocale() === "ar" ? "أنت مسجّل الدخول كمطوّر — تم تحويلك إلى لوحة المبرمج." : "You are signed in as developer — redirected to the developer dashboard.");
        }
        return $next($request);
    }
}
