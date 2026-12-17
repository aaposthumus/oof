<?php

namespace App\Normalizers\Jolpica;

use App\Models\DriverStanding;
use App\Normalizers\Jolpica\Support\CoreResolver;
use App\Normalizers\Normalizer;

class DriverStandingsNormalizer implements Normalizer
{
    public function __construct(private CoreResolver $core) {}

    public function endpoint(): string
    {
        return 'driverstandings';
    }

    public function normalize(array $payload): void
    {
        foreach ($payload['MRData']['StandingsTable']['StandingsLists'] as $list) {
            $round = $this->core->existingRound((int) $list['season'], (int) $list['round']);

            foreach ($list['DriverStandings'] as $row) {
                $driver = $this->core->driver($row['Driver'], (int) $list['season']);

                if ($driver === null) {
                    continue;
                }

                DriverStanding::updateOrCreate(
                    ['round_id' => $round->id, 'driver_id' => $driver->id],
                    [
                        'position' => isset($row['position']) ? (int) $row['position'] : null,
                        'position_text' => $row['positionText'],
                        'points' => (float) $row['points'],
                        'wins' => (int) $row['wins'],
                    ],
                );
            }
        }
    }
}
