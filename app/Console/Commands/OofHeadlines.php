<?php

namespace App\Console\Commands;

use App\Support\Headlines\DueHeadlines;
use App\Support\Headlines\HeadlineWriter;
use App\Support\Headlines\HeadlineWritingFailed;
use App\Support\Races\TrackTime;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class OofHeadlines extends Command
{
    /**
     * @var string
     */
    protected $signature = 'oof:headlines';

    /**
     * @var string
     */
    protected $description = 'Write the race headlines that are due: the preview when it goes up, the outcome when the awards are final or have changed';

    public function handle(DueHeadlines $due, HeadlineWriter $writer): int
    {
        $headlines = $due->at(CarbonImmutable::now());

        if ($headlines->isEmpty()) {
            $this->components->info('No headlines due.');

            return self::SUCCESS;
        }

        foreach ($headlines as ['round' => $round, 'kind' => $kind, 'reason' => $reason]) {
            $label = "{$round->season->year} R{$round->round_number} ".TrackTime::place($round)." {$kind->value} ({$reason})";

            try {
                $headline = $writer->write($round, $kind);
            } catch (HeadlineWritingFailed $exception) {
                Log::error('Headline not written', ['round_id' => $round->id, 'kind' => $kind->value, 'error' => $exception->getMessage()]);
                $this->components->error("{$label}: {$exception->getMessage()}");

                continue;
            }

            $this->components->twoColumnDetail($label, $headline->status->label().($headline->problems ? ': '.implode(' ', $headline->problems) : ''));
        }

        return self::SUCCESS;
    }
}
