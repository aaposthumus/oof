<?php

namespace App\Filament\Resources\ClassicRaces\Tables;

use App\Enums\ClassicStatus;
use App\Enums\MomentCandidateStatus;
use App\Excavation\Support\EvidenceSummary;
use App\Filament\Resources\ClassicRaces\ClassicRaceResource;
use App\Models\ClassicRace;
use App\Models\MomentCandidate;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassicRacesTable
{
    /**
     * How many of a race's best candidates the list shows.
     */
    private const TOP_CANDIDATES = 3;

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->eligible()
                ->with([
                    'round.season',
                    'candidates' => fn (HasMany $candidates) => $candidates
                        ->whereIn('status', [MomentCandidateStatus::New, MomentCandidateStatus::Accepted])
                        ->orderByComparableScore(),
                ]))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('score')->orderByDesc('candidate_score')->orderBy('id'))
            ->columns([
                TextColumn::make('rank')
                    ->label('#')
                    ->rowIndex(),
                TextColumn::make('round.season.year')
                    ->label('Year'),
                TextColumn::make('round.name')
                    ->label('Race')
                    ->searchable()
                    ->description(fn (ClassicRace $record): string => $record->round->date->format('j M Y')),
                TextColumn::make('score')
                    ->label('Classics score')
                    ->numeric(1)
                    ->sortable()
                    ->tooltip(fn (ClassicRace $record): string => 'Candidates '.number_format((float) $record->candidate_score, 1).' × 0.6 + awards '.number_format((float) $record->award_score, 1).' × 0.4'),
                TextColumn::make('top_candidates')
                    ->label('Top candidates')
                    ->state(fn (ClassicRace $record): array => $record->candidates
                        ->take(self::TOP_CANDIDATES)
                        ->map(fn (MomentCandidate $candidate): string => EvidenceSummary::typeLabel($candidate->type).' '.number_format((float) $candidate->comparable_score, 0))
                        ->all())
                    ->listWithLineBreaks()
                    ->placeholder('None'),
                TextColumn::make('platinum_awards')->label('Platinum')->numeric(),
                TextColumn::make('gold_awards')->label('Gold')->numeric(),
                TextColumn::make('silver_awards')->label('Silver')->numeric(),
                TextColumn::make('bronze_awards')->label('Bronze')->numeric(),
                TextColumn::make('untiered_awards')->label('No tier')->numeric()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ClassicStatus $state): string => $state->label())
                    ->color(fn (ClassicStatus $state): string => $state === ClassicStatus::Used ? 'gray' : 'success')
                    ->description(fn (ClassicRace $record): ?string => $record->used_on?->format('j M Y'))
                    ->placeholder('Available'),
            ])
            ->filters([
                SelectFilter::make('decade')
                    ->options(self::decades())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value']) ? $query->inDecade((int) $data['value']) : $query),
                SelectFilter::make('status')
                    ->options(['available' => 'Available', ...collect(ClassicStatus::cases())->mapWithKeys(fn (ClassicStatus $status) => [$status->value => $status->label()])->all()])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'available' => $query->whereNull('status'),
                        default => $query->where('status', $data['value']),
                    }),
            ])
            ->recordActions(self::classicsActions())
            ->recordUrl(fn (ClassicRace $record): string => ClassicRaceResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('No races to offer')
            ->emptyStateDescription('Score the races (Score again, or oof:classics:score), or loosen the filters.')
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25);
    }

    /**
     * Pick for Classics, mark used, put back and exclude, for the list and the detail view.
     *
     * @return list<Action>
     */
    public static function classicsActions(): array
    {
        return [
            Action::make('pick')
                ->label('Pick for Classics')
                ->icon(Heroicon::OutlinedStar)
                ->color('success')
                ->visible(fn (ClassicRace $record): bool => $record->isAvailable() && $record->exclusionReason() === null)
                ->action(fn (ClassicRace $record) => $record->pick(auth()->user()))
                ->successNotificationTitle('Picked for Classics'),
            Action::make('markUsed')
                ->label('Mark used')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('gray')
                ->visible(fn (ClassicRace $record): bool => $record->status === ClassicStatus::Picked)
                ->schema([
                    DatePicker::make('used_on')
                        ->label('Posted on')
                        ->default(fn (): string => now()->toDateString())
                        ->required(),
                ])
                ->action(fn (ClassicRace $record, array $data) => $record->markUsed(CarbonImmutable::parse($data['used_on'])))
                ->successNotificationTitle('Marked used'),
            Action::make('unpick')
                ->label('Put back')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (ClassicRace $record): bool => $record->status === ClassicStatus::Picked)
                ->requiresConfirmation()
                ->modalDescription('The race becomes available again.')
                ->action(fn (ClassicRace $record) => $record->unpick())
                ->successNotificationTitle('Put back'),
            Action::make('exclude')
                ->label('Exclude')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->visible(fn (ClassicRace $record): bool => ! $record->round->is_excluded_from_classics && $record->status !== ClassicStatus::Used)
                ->requiresConfirmation()
                ->modalDescription('The race is no longer offered for Classics. Include it again on its round, under Rounds.')
                ->action(fn (ClassicRace $record) => $record->round->update(['is_excluded_from_classics' => true]))
                ->successNotificationTitle('Excluded from Classics'),
        ];
    }

    /**
     * Every decade with a season before the current year: [1950 => '1950s', ...].
     *
     * @return array<int, string>
     */
    public static function decades(): array
    {
        return collect(range(1950, intdiv(now()->year - 1, 10) * 10, 10))
            ->mapWithKeys(fn (int $decade) => [$decade => "{$decade}s"])
            ->all();
    }
}
