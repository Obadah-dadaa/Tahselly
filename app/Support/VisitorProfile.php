<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Who is behind a request, for the owner's Telegram alerts: device, browser, language, where they came from,
 * and a best guess whether it is a real person or a tool (AI agent, headless browser, script).
 * shortcut: guesses from headers and the reCAPTCHA score only, so a careful bot can pass as a person.
 */
class VisitorProfile
{
    private const TOOLS = '/HeadlessChrome|Playwright|Puppeteer|Selenium|webdriver|PhantomJS|Lighthouse|python|curl|wget|Go-http|node-fetch|axios|okhttp|Java\/|GPTBot|ChatGPT|OAI-|Claude|Anthropic|Perplexity|Bytespider|bot\b|bot\/|crawl|spider|scan/i';

    /** @return array{verdict: string, reasons: list<string>, device: string, browser: string} */
    public static function of(Request $request): array
    {
        $ua = (string) $request->userAgent();
        $reasons = [];
        $tool = false;

        if ($ua === '') {
            $tool = true;
            $reasons[] = 'بدون User-Agent';
        } elseif (preg_match(self::TOOLS, $ua, $m)) {
            $tool = true;
            $reasons[] = 'المتصفح يعرّف نفسه كأداة: '.$m[0];
        }
        if (! $request->headers->has('Accept-Language')) {
            $reasons[] = 'بدون لغة متصفح';
        }
        // Real Chrome, Edge and Safari send Sec-Fetch-* headers; most scripts don't
        if (! $request->headers->has('Sec-Fetch-Site')) {
            $reasons[] = 'بدون ترويسات Sec-Fetch';
        }
        $score = Recaptcha::$lastScore;
        if ($score !== null) {
            $reasons[] = 'reCAPTCHA '.$score.($score >= 0.7 ? ' (إنسان)' : ' (مشبوه)');
            $tool = $tool || $score < 0.5;
        }

        $doubts = count(array_filter($reasons, fn ($r) => ! str_ends_with($r, '(إنسان)')));
        $verdict = $tool ? '🤖 أداة / بوت على الأغلب' : ($doubts === 0 ? '👤 شخص حقيقي على الأغلب' : '❓ غير أكيد');

        return [
            'verdict' => $verdict,
            'reasons' => $reasons,
            'device' => match (true) {
                str_contains($ua, 'iPhone') => 'iPhone',
                str_contains($ua, 'iPad') => 'iPad',
                str_contains($ua, 'Android') => 'Android',
                str_contains($ua, 'Windows') => 'Windows',
                str_contains($ua, 'Mac OS X') => 'Mac',
                str_contains($ua, 'Linux') => 'Linux',
                default => 'غير معروف',
            },
            'browser' => match (true) {
                str_contains($ua, 'Edg/') => 'Edge',
                str_contains($ua, 'OPR/') => 'Opera',
                str_contains($ua, 'SamsungBrowser') => 'Samsung',
                str_contains($ua, 'Firefox') => 'Firefox',
                str_contains($ua, 'Chrome') || str_contains($ua, 'CriOS') => 'Chrome',
                str_contains($ua, 'Safari') => 'Safari',
                default => 'غير معروف',
            },
        ];
    }

    /** The visit verdict from a reCAPTCHA score; null = the page's script never ran. */
    public static function label(?float $score): string
    {
        return match (true) {
            $score === null => '⚪ ما شغّل الصفحة (بوت على الأغلب)',
            $score >= 0.7 => '👤 حقيقي',
            $score >= 0.5 => '❓ غير أكيد',
            default => '🤖 بوت / أداة',
        };
    }

    /** Label => value lines for Telegram::notify(). @return array<string, string|null> */
    public static function lines(Request $request): array
    {
        $p = self::of($request);
        $ref = substr((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST), 0, 100);
        $country = (string) $request->headers->get('CF-IPCountry');

        return [
            'الحكم' => $p['verdict'],
            'الأسباب' => $p['reasons'] ? implode(' · ', $p['reasons']) : 'كل الإشارات طبيعية',
            'الجهاز' => $p['device'].' · '.$p['browser'],
            'لغة المتصفح' => mb_substr((string) $request->headers->get('Accept-Language'), 0, 40) ?: null,
            'البلد' => preg_match('/^[A-Z]{2}$/', $country) ? $country : null,
            'جاء من' => $ref && $ref !== $request->getHost() ? $ref : 'مباشر (رابط أو تطبيق)',
            'User-Agent' => substr((string) $request->userAgent(), 0, 200),
        ];
    }
}
