<?php

namespace App\Filament\Resources\Seasons\Tables;

use App\Enums\AwardStatus;
use App\Models\AchievementAward;
use App\Models\Season;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SeasonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount(['rounds', 'seasonAwards' => fn (Builder $awards) => $awards->where('status', '!=', AwardStatus::Suppressed)])
                ->with(['seasonAwards' => fn ($awards) => $awards
                    ->where('status', AwardStatus::Final)
                    ->whereRelation('achievement', 'key', 'oofscore_champion')
                    ->with('driver')]))
            ->defaultSort('year', 'desc')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('year')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('rounds_count')
                    ->label('Rounds'),
                TextColumn::make('status')
                    ->state(fn (Season $record): string => $record->isClosed() ? 'Closed' : 'Open')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Closed' ? 'gray' : 'success'),
                TextColumn::make('champion')
                    ->label('OOFscore Champion')
                    ->state(fn (Season $record): array => $record->seasonAwards->map(fn (AchievementAward $award) => $award->recipientLabel())->filter()->values()->all())
                    ->listWithLineBreaks()
                    ->placeholder('–'),
                TextColumn::make('season_awards_count')
                    ->label('Season awards'),
            ]);
    }
}
