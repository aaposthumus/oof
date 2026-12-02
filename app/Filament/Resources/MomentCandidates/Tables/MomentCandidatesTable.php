<?php

namespace App\Filament\Resources\MomentCandidates\Tables;

use App\Enums\MomentCandidateStatus;
use App\Excavation\Support\EvidenceSummary;
use App\Filament\Resources\HistoricMoments\HistoricMomentResource;
use App\Models\MomentCandidate;
use App\Models\Season;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MomentCandidatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['round.season', 'driver', 'excavationRun']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByComparableScore())
            ->columns([
                TextColumn::make('comparable_score')
                    ->label('Score')
                    ->tooltip('Comparable across types: the type percentile times the type weight.')
                    ->numeric(1)
                    ->sortable(),
                TextColumn::make('score')
                    ->label('Type percentile')
                    ->numeric(1)
                    ->sortable(),
                TextColumn::make('type')
                    ->formatStateUsing(fn (string $state): string => EvidenceSummary::typeLabel($state))
                    ->sortable(),
                TextColumn::make('round_title')
                    ->label('Year and round')
                    ->state(fn (MomentCandidate $record): string => "{$record->round->season->year} {$record->round->name}"),
                TextColumn::make('driver_name')
                    ->label('Driver')
                    ->state(fn (MomentCandidate $record): ?string => $record->driver ? "{$record->driver->given_name} {$record->driver->family_name}" : null),
                TextColumn::make('evidence_summary')
                    ->label('Evidence')
                    ->state(fn (MomentCandidate $record): string => EvidenceSummary::summary($record))
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (MomentCandidateStatus $state): string => ucfirst($state->value))
                    ->color(fn (MomentCandidateStatus $state): string => match ($state) {
                        MomentCandidateStatus::New => 'info',
                        MomentCandidateStatus::Accepted => 'success',
                        MomentCandidateStatus::Rejected => 'gray',
                        MomentCandidateStatus::Blocked => 'danger',
                    }),
                TextColumn::make('sensitive_badge')
                    ->label('')
                    ->state(fn (MomentCandidate $record): ?string => $record->is_sensitive ? 'Sensitive' : null)
                    ->badge()
                    ->color('danger'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(EvidenceSummary::typeLabels()),
                TernaryFilter::make('is_sensitive')
                    ->label('Sensitive')
                    ->trueLabel('Sensitive only')
                    ->falseLabel('Not sensitive'),
                Filter::make('season_range')
                    ->schema([
                        Select::make('from_year')->label('From season')->placeholder('Any')->options(fn (): array => self::seasonYears()),
                        Select::make('to_year')->label('To season')->placeholder('Any')->options(fn (): array => self::seasonYears()),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query->whereHas('round.season', function (Builder $season) use ($data): void {
                        $season
                            ->when($data['from_year'] ?? null, fn (Builder $q, $year) => $q->where('year', '>=', $year))
                            ->when($data['to_year'] ?? null, fn (Builder $q, $year) => $q->where('year', '<=', $year));
                    })),
                SelectFilter::make('minimum_score')
                    ->label('Minimum score')
                    ->options(collect([90, 80, 70, 60, 50, 40])->mapWithKeys(fn (int $score) => [$score => "{$score}+"])->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $score) => $q->where('comparable_score', '>=', $score),
                    )),
            ])
            ->recordActions([
                ViewAction::make(),
                ...self::reviewActions(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('accept')
                        ->label('Accept')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->requiresConfirmation()
                        ->hidden(fn ($livewire): bool => self::filteredOn($livewire, MomentCandidateStatus::Accepted))
                        ->action(fn (Collection $records) => $records->reject(fn (MomentCandidate $record) => $record->status === MomentCandidateStatus::Accepted)->each->accept())
                        ->deselectRecordsAfterCompletion(),
                    ...collect([
                        [MomentCandidateStatus::Rejected, 'reject', 'Reject', 'heroicon-o-x-mark', 'gray'],
                        [MomentCandidateStatus::Blocked, 'block', 'Block', 'heroicon-o-no-symbol', 'danger'],
                        [MomentCandidateStatus::New, 'reset', 'Reset to new', 'heroicon-o-arrow-uturn-left', 'info'],
                    ])->map(fn (array $definition) => BulkAction::make($definition[1])
                        ->label($definition[2])
                        ->icon($definition[3])
                        ->color($definition[4])
                        ->requiresConfirmation()
                        ->modalDescription('Accepted candidates lose their draft historic moment when it is untouched (draft, empty story). A moment that was edited or published remains.')
                        ->hidden(fn ($livewire): bool => self::filteredOn($livewire, $definition[0]))
                        ->action(fn (Collection $records) => $records->reject(fn (MomentCandidate $record) => $record->status === $definition[0])->each->changeStatus($definition[0]))
                        ->deselectRecordsAfterCompletion())->all(),
                ]),
            ]);
    }

    /**
     * Whether the list shows one status tab, so the bulk action that sets it changes nothing.
     */
    private static function filteredOn(object $livewire, MomentCandidateStatus $status): bool
    {
        return $livewire->activeStatus() === $status;
    }

    /**
     * Accept, reject, block and reset to new, shared by the list rows, the
     * detail page and the This week page. Each shows only while it would
     * change the status. Leaving accepted asks for confirmation when the
     * historic moment stays. Accepting opens the new moment, unless
     * $openMomentOnAccept is false; $only limits the actions by name.
     *
     * @param  list<string>|null  $only
     * @return array<int, Action>
     */
    public static function reviewActions(bool $openMomentOnAccept = true, ?array $only = null): array
    {
        return collect([
            Action::make('accept')
                ->label('Accept')
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (MomentCandidate $record): bool => $record->status !== MomentCandidateStatus::Accepted)
                ->action(function (MomentCandidate $record, $livewire) use ($openMomentOnAccept): void {
                    $moment = $record->accept();

                    if ($openMomentOnAccept) {
                        $livewire->redirect(HistoricMomentResource::getUrl('edit', ['record' => $moment]));
                    }
                }),
            self::statusAction('reject', 'Reject', 'heroicon-o-x-mark', 'gray', MomentCandidateStatus::Rejected),
            self::statusAction('block', 'Block', 'heroicon-o-no-symbol', 'danger', MomentCandidateStatus::Blocked, alwaysConfirm: true),
            self::statusAction('reset', 'Reset to new', 'heroicon-o-arrow-uturn-left', 'info', MomentCandidateStatus::New),
        ])
            ->filter(fn (Action $action): bool => $only === null || in_array($action->getName(), $only, true))
            ->values()
            ->all();
    }

    private static function statusAction(string $name, string $label, string $icon, string $color, MomentCandidateStatus $status, bool $alwaysConfirm = false): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (MomentCandidate $record): bool => $record->status !== $status)
            ->requiresConfirmation(fn (MomentCandidate $record): bool => $alwaysConfirm || $record->keepsMomentWhenLeavingAccepted())
            ->modalDescription(fn (MomentCandidate $record): ?string => $record->keepsMomentWhenLeavingAccepted()
                ? 'The historic moment of this candidate has been edited or published, so it will remain after this change. Delete it from the historic moments if you no longer want it.'
                : null)
            ->action(fn (MomentCandidate $record) => $record->changeStatus($status));
    }

    /**
     * @return array<int, int>
     */
    private static function seasonYears(): array
    {
        return Season::query()->orderByDesc('year')->pluck('year', 'year')->all();
    }
}
