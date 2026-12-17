<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The visitor's cookie choice and whether the site has analytics at all.
 *
 * Analytics exist only with a valid GA4 measurement id. The choice lives in
 * one necessary, unencrypted cookie that the banner script writes:
 * "1.analytics" (accepted) or "1.necessary" (necessary only), where 1 is the
 * version of the choice. A missing, unknown or older value counts as no
 * choice, so the banner asks again. The cookie lasts 12 months.
 */
final class CookieConsent
{
    public const string COOKIE = 'oof_consent';

    public const int VERSION = 1;

    public const int LIFETIME_DAYS = 365;

    public const string ANALYTICS = 'analytics';

    public const string NECESSARY = 'necessary';

    /**
     * The configured measurement id, or null when it is empty or malformed.
     */
    public static function measurementId(): ?string
    {
        $id = trim((string) config('oof.analytics.measurement_id'));

        return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) === 1 ? $id : null;
    }

    public static function analyticsEnabled(): bool
    {
        return self::measurementId() !== null;
    }

    /**
     * The visitor's current choice: ANALYTICS, NECESSARY, or null when there is none.
     */
    public static function choice(Request $request): ?string
    {
        $value = $request->cookie(self::COOKIE);

        if (! is_string($value) || preg_match('/^(\d+)\.('.self::ANALYTICS.'|'.self::NECESSARY.')$/', $value, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1] === self::VERSION ? $matches[2] : null;
    }

    /**
     * Whether the banner opens by itself: analytics exist and the visitor has not chosen yet.
     */
    public static function needsChoice(Request $request): bool
    {
        return self::analyticsEnabled() && self::choice($request) === null;
    }
}
