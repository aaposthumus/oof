<?php

namespace App\Console\Commands;

use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Models\RaceHeadline;
use App\Models\Round;
use App\Support\Headlines\HeadlineFacts;
use App\Support\Headlines\HeadlineWriter;
use App\Support\Headlines\HeadlineWritingFailed;
use App\Support\Races\RaceCalendar;
use App\Support\Races\TrackTime;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class OofHeadlinesBackfill extends Command
{
    /**
     * Rough output per call: adaptive thinking plus the short JSON answer
     * (about 540 in the first 2026 run).
     */
    public const int OUTPUT_TOKENS_PER_CALL = 600;

    /**
     * Calls per race, counting the retries a share of them needs (1.4 in
     * the first 2026 run).
     */
    public const float CALLS_PER_RACE = 1.5;

    /**
     * USD per million input and output tokens, Anthropic list prices.
     *
     * @var array<string, array{0: float, 1: float}>
     */
    public const array PRICES = [
        'claude-haiku-5-5' => [0.10, 0.50],
        'claude-sonnet-5-5' => [2.00, 10.00],
        'claude-opus-5-5' => [4.00, 20.00],
        'claude-fable-5-2' => [8.00, 40.00],
    ];

    /**
     * @var string
     */
    protected $signature = 'oof:headlines:backfill
        {--year=* : Seasons to backfill; by default the archive seasons from 2023}
        {--round=* : Only these round numbers of those seasons}
        {--rewrite : Also write again the races that have a generated outcome headline; hand-edited and removed ones are kept}
        {--dry-run : Only count the races and estimate the cost; nothing is sent to Claude}';

    /**
     * @var string
     */
    protected $description = 'Write the outcome headlines of archive races that have none yet, in round order (each sees the earlier ones, so it does not repeat them)';

    public function handle(RaceCalendar $calendar, HeadlineFacts $facts, HeadlineWriter $writer): int
    {
        $years = $this->option('year') !== []
            ? array_map('intval', $this->option('year'))
            : array_values(array_filter(RaceCalendar::years(), fn (int $year): bool => $year >= 2023 && RaceCalendar::isArchive($year)));
        sort($years);

        $now = CarbonImmutable::now();
        $done = RaceHeadline::query()
            ->where('kind', HeadlineKind::Outcome)
            ->get()
            ->reject(fn (RaceHeadline $headline): bool => $this->option('rewrite') && ! $headline->isEdited() && $headline->status !== HeadlineStatus::Removed)
            ->pluck('round_id')
            ->flip();
        $rounds = collect($years)
            ->flatMap(fn (int $year): Collection => $calendar->rounds($calendar->season($year)))
            ->reject(fn (Round $round): bool => $done->has($round->id))
            ->filter(fn (Round $round): bool => $this->option('round') === [] || in_array($round->round_number, array_map('intval', $this->option('round')), true))
            ->filter(fn (Round $round): bool => HeadlineFacts::outcomeIsReady($round, $now))
            ->sortBy([fn (Round $a, Round $b): int => $a->season->year <=> $b->season->year, fn (Round $a, Round $b): int => $a->round_number <=> $b->round_number])
            ->values();
        [$sensitive, $todo] = $rounds->partition(fn (Round $round): bool => HeadlineFacts::isSensitive($round));

        $this->components->info(sprintf('%d races '.($this->option('rewrite') ? 'to write (again)' : 'without an outcome headline').' in %s: %d to write, %d sensitive (skipped without asking Claude).', $rounds->count(), implode(', ', $years), $todo->count(), $sensitive->count()));

        if ($this->option('dry-run')) {
            $this->estimate($todo, $facts);

            return self::SUCCESS;
        }

        foreach ($rounds as $round) {
            $label = "{$round->season->year} R{$round->round_number} ".TrackTime::place($round);

            try {
                $headline = $writer->write($round, HeadlineKind::Outcome);
            } catch (HeadlineWritingFailed $exception) {
                $this->components->error("{$label}: {$exception->getMessage()}");

                return self::FAILURE;
            }

            $this->components->twoColumnDetail($label, $headline->status->label());
        }

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, Round>  $rounds
     */
    private function estimate(Collection $rounds, HeadlineFacts $facts): void
    {
        $model = HeadlineWriter::model();
        $systemTokens = (int) ceil(mb_strlen(HeadlineWriter::SYSTEM_PROMPT) / 3.5);
        $inputTokens = $rounds->sum(function (Round $round) use ($facts, $systemTokens): int {
            $json = json_encode($facts->outcome($round)->facts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return $systemTokens + (int) ceil(mb_strlen($json) / 3.5) + 50;
        });
        $input = (int) round($inputTokens * self::CALLS_PER_RACE);
        $output = (int) round($rounds->count() * self::OUTPUT_TOKENS_PER_CALL * self::CALLS_PER_RACE);
        $average = $rounds->isEmpty() ? 0 : (int) round($inputTokens / $rounds->count());

        $this->components->twoColumnDetail('Model', $model);
        $this->components->twoColumnDetail('Input tokens per race, first call', number_format($average));
        $this->components->twoColumnDetail('Input tokens in all, with retries', number_format($input));
        $this->components->twoColumnDetail('Output tokens in all ('.self::OUTPUT_TOKENS_PER_CALL.' per call)', number_format($output));

        if (isset(self::PRICES[$model])) {
            [$in, $out] = self::PRICES[$model];
            $this->components->twoColumnDetail('Estimated cost', sprintf('$%.2f', $input / 1e6 * $in + $output / 1e6 * $out));
        }
    }
}
