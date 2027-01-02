<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google reCAPTCHA v3: the page gets a token in the background, the server asks Google
 * how human the visitor looked (score 0.0 bot … 1.0 human) and for which form it was made.
 */
class Recaptcha
{
    /** Google's score for the last check in this request, for the owner's alerts */
    public static ?float $lastScore = null;

    public static function enabled(): bool
    {
        return filled(config('services.recaptcha.site_key')) && filled(config('services.recaptcha.secret_key'));
    }

    public static function passes(?string $token, string $action, ?string $ip): bool
    {
        if (blank($token)) {
            return false;
        }

        $result = self::verify($token, $ip);
        if ($result === null) {
            return true; // Google unreachable: don't lock real customers out; the routes stay rate-limited
        }

        return ($result['success'] ?? false) === true
            && ($result['action'] ?? null) === $action
            && (float) ($result['score'] ?? 0) >= (float) config('services.recaptcha.min_score', 0.5);
    }

    /** Google's 0.0 (bot) … 1.0 (human) score for a valid token made for $action; null otherwise. */
    public static function score(?string $token, string $action, ?string $ip): ?float
    {
        $result = blank($token) ? null : self::verify($token, $ip);

        return ($result['success'] ?? false) === true && ($result['action'] ?? null) === $action ? self::$lastScore : null;
    }

    /** @return array<string, mixed>|null  null when Google can't be reached */
    private static function verify(string $token, ?string $ip): ?array
    {
        try {
            $result = (array) Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ])->json();
        } catch (\Throwable $e) {
            Log::warning('reCAPTCHA check skipped: '.$e->getMessage());

            return null;
        }
        self::$lastScore = isset($result['score']) ? (float) $result['score'] : null;

        return $result;
    }
}
