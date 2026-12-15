<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checks a Cloudflare Turnstile token with Cloudflare's siteverify endpoint.
 * Keys come from config/services.php (TURNSTILE_SITE_KEY, TURNSTILE_SECRET_KEY).
 */
class Turnstile
{
    public const string SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function siteKey(): string
    {
        return (string) config('services.turnstile.site_key');
    }

    /**
     * Whether Cloudflare accepts the token. Fails closed: no token, no
     * secret key or no answer from Cloudflare all count as not verified.
     */
    public function verify(?string $token, ?string $ipAddress): bool
    {
        $secretKey = (string) config('services.turnstile.secret_key');

        if (blank($token) || $secretKey === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(10)->post(self::SITEVERIFY_URL, array_filter([
                'secret' => $secretKey,
                'response' => $token,
                'remoteip' => $ipAddress,
            ]));
        } catch (ConnectionException $exception) {
            Log::warning('Turnstile verification failed: no answer from Cloudflare.', ['error' => $exception->getMessage()]);

            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
