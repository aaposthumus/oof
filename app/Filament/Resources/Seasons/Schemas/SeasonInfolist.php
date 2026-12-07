<?php

namespace App\Filament\Resources\Seasons\Schemas;

use App\Achievements\Stamps\StampArt;
use App\Enums\AwardScope;
use App\Enums\AwardStatus;
use App\Filament\Resources\OofscoreStandings\OofscoreStandingResource;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\AchievementRun;
use App\Models\OofscoreStanding;
use App\Models\Season;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The season page: the OOFscore Champion, every season achievement with its
 * winner (or "No winner"), and Most Collected per achievement.
 */
class SeasonInfolist
{
    private const MOST_COLLECTED = 'most_collected';

    private const CHAMPION = 'oofscore_champion';

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Summary')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    TextEntry::make('champion')
                        ->label(fn (Season $record): string => self::champions($record)->isEmpty() && self::finalStandings($record)->isNotEmpty() ? 'OOFscore leader so far' : 'OOFscore Champion')
                        ->state(fn (Season $record): array => self::championLines($record))
                        ->listWithLineBreaks()
                        ->placeholder('No OOFscore Champion'),
                    TextEntry::make('status')
                        ->state(fn (Season $record): string => $record->isClosed() ? 'Closed' : 'Open')
                        ->badge()
                        ->color(fn (string $state): string => $state === 'Closed' ? 'gray' : 'success'),
                    TextEntry::make('standings')
                        ->label('OOFscore standings')
                        ->state(fn (Season $record): string => self::finalStandings($record)->isEmpty() ? 'No OOFscore for this season' : "After round {$record->rounds()->find(self::finalStandings($record)->first()->round_id)->round_number}")
                        ->url(fn (Season $record): ?string => self::finalStandings($record)->isEmpty() ? null : OofscoreStandingResource::getUrl('index', ['filters' => ['round_id' => ['value' => self::finalStandings($record)->first()->round_id]]]))
                        ->color(fn (Season $record): ?string => self::finalStandings($record)->isEmpty() ? null : 'primary'),
                ]),
            Section::make('Season awards')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('awardRows')
                        ->hiddenLabel()
                        ->state(fn (Season $record): array => self::awardRows($record))
                        ->placeholder('The catalogue has no season achievements.')
                        ->table([
                            TableColumn::make('Art'),
                            TableColumn::make('Achievement'),
                            TableColumn::make('Winner'),
                            TableColumn::make('Detail'),
                            TableColumn::make('Tier'),
                            TableColumn::make('Status'),
                        ])
                        ->schema([
                            ImageEntry::make('art')->imageSize(48)->placeholder('–'),
                            TextEntry::make('achievement'),
                            TextEntry::make('winners')->listWithLineBreaks()->placeholder('No winner'),
                            TextEntry::make('details')->listWithLineBreaks()->placeholder('–'),
                            TextEntry::make('tiers')->listWithLineBreaks()->placeholder('–'),
                            TextEntry::make('statuses')->listWithLineBreaks()->placeholder('–'),
                        ]),
                ]),
            Section::make('Most Collected')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('collected')
                        ->hiddenLabel()
                        ->state(fn (Season $record): array => self::collectedRows($record))
                        ->placeholder('No Most Collected awards in this season.')
                        ->table([
                            TableColumn::make('Art'),
                            TableColumn::make('Achievement'),
                            TableColumn::make('Driver'),
                            TableColumn::make('Count'),
                            TableColumn::make('Status'),
                        ])
                        ->schema([
                            ImageEntry::make('art')->imageSize(48)->placeholder('–'),
                            TextEntry::make('achievement'),
                            TextEntry::make('drivers')->listWithLineBreaks(),
                            TextEntry::make('count'),
                            TextEntry::make('statuses')->listWithLineBreaks(),
                        ]),
                ]),
        ]);
    }

    /**
     * @return Collection<int, AchievementAward>
     */
    private static function awards(Season $season): Collection
    {
        return once(fn () => $season->seasonAwards()->with(['achievement', 'driver', 'seasonTeam'])->orderBy('id')->get());
    }

    /**
     * @return Collection<int, AchievementAward>
     */
    private static function champions(Season $season): Collection
    {
        return self::awards($season)
            ->filter(fn (AchievementAward $award) => $award->achievement->key === self::CHAMPION && $award->status === AwardStatus::Final)
            ->values();
    }

    /**
     * The standings after the last round that has them, best first.
     *
     * @return Collection<int, OofscoreStanding>
     */
    private static function finalStandings(Season $season): Collection
    {
        return once(function () use ($season) {
            $roundId = $season->rounds()
                ->whereIn('id', OofscoreStanding::query()->where('season_id', $season->id)->select('round_id'))
                ->orderByDesc('round_number')
                ->value('id');

            return OofscoreStanding::query()->where('round_id', $roundId)->with('driver')->orderBy('position')->orderBy('driver_id')->get();
        });
    }

    /**
     * The champion with their points; before one is decided, whoever leads.
     *
     * @return list<string>
     */
    private static function championLines(Season $season): array
    {
        $champions = self::champions($season);

        if ($champions->isNotEmpty()) {
            return $champions->map(fn (AchievementAward $award) => implode(' · ', array_filter([$award->recipientLabel(), $award->detail])))->all();
        }

        return self::finalStandings($season)
            ->where('position', 1)
            ->map(fn (OofscoreStanding $row) => "{$row->driver->given_name} {$row->driver->family_name} · ".(float) $row->points.' points')
            ->values()
            ->all();
    }

    /**
     * One row per season achievement, won or not, in catalogue order. Most
     * Collected is summed up here and listed in its own section.
     *
     * @return list<array{art: string|null, achievement: string, winners: list<string>, details: list<string>, tiers: list<string>, statuses: list<string>}>
     */
    private static function awardRows(Season $season): array
    {
        $awards = self::awards($season)->groupBy('achievement_id');
        $isDecided = $awards->isNotEmpty() || AchievementRun::query()->where('context_key', "season:{$season->id}")->where('is_dry_run', false)->exists();

        return Achievement::query()
            ->where('scope', AwardScope::Season)
            ->orWhereIn('id', $awards->keys())
            ->orderBy('id')
            ->get()
            ->map(function (Achievement $achievement) use ($awards, $season, $isDecided): array {
                $won = $awards->get($achievement->id, collect());
                $row = ['art' => app(StampArt::class)->url($achievement), 'achievement' => $achievement->name];

                if ($won->isEmpty()) {
                    $reason = self::reasonWithoutWinner($achievement, $season->year, $isDecided);

                    return [...$row, 'winners' => [], 'details' => $reason === null ? [] : [$reason], 'tiers' => [], 'statuses' => []];
                }

                if ($achievement->key === self::MOST_COLLECTED) {
                    return [
                        ...$row,
                        'winners' => ['See Most Collected below'],
                        'details' => [$won->count().' '.Str::plural('award', $won->count())],
                        'tiers' => [],
                        'statuses' => $won->map(fn (AchievementAward $award) => $award->status->label())->unique()->values()->all(),
                    ];
                }

                return [
                    ...$row,
                    'winners' => $won->map(fn (AchievementAward $award) => $award->recipientLabel() ?? 'Unknown driver')->all(),
                    'details' => $won->map(fn (AchievementAward $award) => $award->detail ?? '–')->all(),
                    'tiers' => $won->map(fn (AchievementAward $award) => $award->tier?->label() ?? '–')->all(),
                    'statuses' => $won->map(fn (AchievementAward $award) => $award->status->label())->all(),
                ];
            })
            ->all();
    }

    /**
     * The engine stores no reason for an award nobody won, so only what its
     * own rules rule out is named.
     */
    private static function reasonWithoutWinner(Achievement $achievement, int $year, bool $isDecided): ?string
    {
        return match (true) {
            ! $achievement->is_enabled => 'Switched off in the catalogue',
            ! $achievement->countsIn($year) => "Counts from {$achievement->firstSeason()}",
            $year < $achievement->available_from => "No data before {$achievement->available_from}",
            $achievement->is_manual => 'Awarded by hand',
            ! $isDecided => 'Season awards not decided yet',
            default => null,
        };
    }

    /**
     * Most Collected per collected achievement, highest count first. The
     * award's instance key ends in the collected achievement's key and its
     * detail in the count: "Lapped Dog ×11".
     *
     * @return list<array{art: string|null, achievement: string, drivers: list<string>, count: int, statuses: list<string>}>
     */
    private static function collectedRows(Season $season): array
    {
        $achievements = Achievement::query()->get()->keyBy('key');

        return self::awards($season)
            ->filter(fn (AchievementAward $award) => $award->achievement->key === self::MOST_COLLECTED)
            ->groupBy(fn (AchievementAward $award) => Str::afterLast($award->instance_key, ':'))
            ->map(function (Collection $won, string $key) use ($achievements): array {
                $collected = $achievements->get($key);

                return [
                    'art' => $collected === null ? null : app(StampArt::class)->url($collected),
                    'achievement' => $collected->name ?? Str::headline($key),
                    'drivers' => $won->map(fn (AchievementAward $award) => $award->recipientLabel() ?? 'Unknown driver')->all(),
                    'count' => (int) Str::afterLast((string) $won->first()->detail, '×'),
                    'statuses' => $won->map(fn (AchievementAward $award) => $award->status->label())->all(),
                ];
            })
            ->sortBy([['count', 'desc'], ['achievement', 'asc']])
            ->values()
            ->all();
    }
}
