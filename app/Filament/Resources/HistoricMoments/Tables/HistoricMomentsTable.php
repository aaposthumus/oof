<?php

namespace App\Filament\Resources\HistoricMoments\Tables;

use App\Achievements\ThisWeekInOofHistory;
use App\Enums\HistoricMomentStatus;
use App\Filament\Support\DraftStoryAction;
use App\Models\HistoricMoment;
use Carbon\CarbonImmutable;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HistoricMomentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('round.season', 'momentCandidate'))
            ->defaultSort('updated_at', 'desc')
            ->columns(self::columns())
            ->filters([
                Filter::make('week')
                    ->schema([
                        DatePicker::make('day')
                            ->label('Week of')
                            ->helperText('The Monday to Sunday around this day, in any year.'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['day'] ?? null)) {
                            return $query;
                        }

                        [$from, $to] = ThisWeekInOofHistory::weekAround(CarbonImmutable::parse($data['day']));

                        return $query->tap(fn (Builder $query) => ThisWeekInOofHistory::whereInCalendarWindow($query, 'historic_moments.date', $from, $to));
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (blank($data['day'] ?? null)) {
                            return null;
                        }

                        [$from, $to] = ThisWeekInOofHistory::weekAround(CarbonImmutable::parse($data['day']));

                        return "Week of {$from->format('j M')} to {$to->format('j M')}, any year";
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DraftStoryAction::make(),
            ]);
    }

    /**
     * Shared with the moments under the This week page.
     *
     * @return array<int, TextColumn|IconColumn>
     */
    public static function columns(): array
    {
        return [
            TextColumn::make('title')
                ->searchable()
                ->wrap(),
            TextColumn::make('date')
                ->date('j M Y')
                ->sortable(),
            TextColumn::make('era')
                ->sortable(),
            TextColumn::make('round.name')
                ->label('Round')
                ->formatStateUsing(fn ($state, $record): string => "{$record->round->season->year} {$state}"),
            TextColumn::make('status')
                ->badge()
                ->formatStateUsing(fn (HistoricMomentStatus $state): string => ucfirst($state->value))
                ->color(fn (HistoricMomentStatus $state): string => $state === HistoricMomentStatus::Published ? 'success' : 'gray'),
            TextColumn::make('to_verify')
                ->label('')
                ->state(fn (HistoricMoment $record): ?string => $record->is_verified ? null : 'To verify')
                ->badge()
                ->color('warning'),
            IconColumn::make('has_story')
                ->label('Has story')
                ->state(fn (HistoricMoment $record): bool => $record->hasStory())
                ->boolean(),
            TextColumn::make('updated_at')
                ->dateTime()
                ->sortable(),
        ];
    }
}
