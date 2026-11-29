<?php

namespace App\Support\PreRace;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * MET Norway's Locationforecast for one place, cached as its terms ask: a
 * forecast is used until its Expires time without asking again, and after
 * that it is asked for with If-Modified-Since, so an unchanged forecast
 * costs a 304 and no download.
 */
class MetNoClient
{
    public function __construct(private Repository $cache) {}

    /**
     * The forecast document (GeoJSON) for these coordinates.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException when no contact email is configured
     * @throws RequestException|ConnectionException when MET Norway cannot be reached or refuses
     */
    public function forecast(float $latitude, float $longitude): array
    {
        $latitude = $this->rounded($latitude);
        $longitude = $this->rounded($longitude);
        $key = "metno:{$this->product()}:{$latitude}:{$longitude}";

        /** @var array{payload: array<string, mixed>, expires_at: ?string, last_modified: ?string}|null $cached */
        $cached = $this->cache->get($key);

        if ($cached !== null && $cached['expires_at'] !== null && now()->lt(CarbonImmutable::parse($cached['expires_at']))) {
            return $cached['payload'];
        }

        $response = $this->request($latitude, $longitude, $cached['last_modified'] ?? null);

        if ($response->status() === 304 && $cached !== null) {
            $this->remember($key, $cached['payload'], $response, $cached['last_modified']);

            return $cached['payload'];
        }

        $response->throw();
        $payload = $response->json();
        $this->remember($key, $payload, $response, $response->header('Last-Modified') ?: null);

        return $payload;
    }

    public function userAgent(): string
    {
        $contact = config('metno.contact_email');

        if (blank($contact)) {
            throw new RuntimeException('MET Norway requires a contact in the User-Agent: set METNO_CONTACT_EMAIL.');
        }

        return config('metno.user_agent').' '.$contact;
    }

    private function request(string $latitude, string $longitude, ?string $lastModified): Response
    {
        return Http::baseUrl(config('metno.base_url'))
            ->withUserAgent($this->userAgent())
            ->acceptJson()
            ->connectTimeout(config('metno.connect_timeout'))
            ->timeout(config('metno.timeout'))
            ->when($lastModified !== null, fn ($request) => $request->withHeaders(['If-Modified-Since' => $lastModified]))
            ->get($this->product(), ['lat' => $latitude, 'lon' => $longitude]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function remember(string $key, array $payload, Response $response, ?string $lastModified): void
    {
        $expires = $response->header('Expires');
        $expiresAt = $expires === '' ? null : CarbonImmutable::parse($expires);

        $this->cache->put($key, [
            'payload' => $payload,
            'expires_at' => $expiresAt?->toIso8601String(),
            'last_modified' => $lastModified,
        ], ($expiresAt ?? now())->addHours(config('metno.cache_keep_hours')));
    }

    private function product(): string
    {
        return config('metno.product');
    }

    /**
     * Coordinates rounded to 4 decimals: MET Norway refuses more.
     */
    private function rounded(float $coordinate): string
    {
        return rtrim(rtrim(number_format(round($coordinate, 4), 4, '.', ''), '0'), '.');
    }
}
