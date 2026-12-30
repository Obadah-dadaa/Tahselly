<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Carbon;

/**
 * New Year 2027 offer: 25% off the payment plus one free extra month, for any plan and cycle,
 * until the end of 31 December 2026 (UAE time). Time-based, so the beta shows it without asking the live site.
 */
class NewYearOffer
{
    public const PERCENT = 25;

    public const BONUS_MONTHS = 1;

    public const ENDS = '2027-01-01 00:00:00';

    public static function endsAt(): Carbon
    {
        return Carbon::parse(self::ENDS, 'Asia/Dubai');
    }

    public static function open(): bool
    {
        return now()->lt(self::endsAt());
    }

    /**
     * Whole days left, counting today, for the banner.
     */
    public static function daysLeft(): int
    {
        return max(1, (int) ceil(now()->diffInSeconds(self::endsAt(), false) / 86400));
    }

    /**
     * Founding customers keep their own (bigger) discount; the offer is for everyone else.
     */
    public static function appliesTo(?Company $company): bool
    {
        return self::open() && ! Edition::isBeta() && ! $company?->founding_discount && ! $company?->isDemo() && ! FoundingOffer::open();
    }
}
