<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The countdown to the reveal on the holding page: the moment from
 * config/oof.php, read as a local time in its configured timezone.
 */
class RevealCountdown
{
    public function __construct(public readonly CarbonImmutable $revealAt) {}

    public static function fromConfig(): self
    {
        return new self(CarbonImmutable::parse(config('oof.reveal_at'), config('oof.reveal_timezone')));
    }

    public function isOpen(?CarbonInterface $now = null): bool
    {
        return $this->secondsLeft($now) === 0;
    }

    /**
     * Time left until the reveal, as shown on the tiles: days unpadded, the
     * rest two digits. All zero once the reveal has passed.
     *
     * @return array{days: string, hours: string, minutes: string, seconds: string}
     */
    public function remaining(?CarbonInterface $now = null): array
    {
        $secondsLeft = $this->secondsLeft($now);

        return [
            'days' => (string) intdiv($secondsLeft, 86400),
            'hours' => sprintf('%02d', intdiv($secondsLeft % 86400, 3600)),
            'minutes' => sprintf('%02d', intdiv($secondsLeft % 3600, 60)),
            'seconds' => sprintf('%02d', $secondsLeft % 60),
        ];
    }

    /**
     * The reveal date in its own timezone, e.g. "25 February 2027".
     */
    public function revealDate(): string
    {
        return $this->revealAt->locale('en')->translatedFormat('j F Y');
    }

    private function secondsLeft(?CarbonInterface $now): int
    {
        $now ??= CarbonImmutable::now();

        return max(0, $this->revealAt->getTimestamp() - $now->getTimestamp());
    }
}
