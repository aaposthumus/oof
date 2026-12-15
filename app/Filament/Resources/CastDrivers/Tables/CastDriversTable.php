<?php

namespace App\Filament\Resources\CastDrivers\Tables;

use App\Enums\NicknameStatus;
use App\Models\Driver;
use App\Support\Cast\CastSeason;
use App\Support\Races\RaceCalendar;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CastDriversTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['nicknames', 'seasonDrivers.season']))
            ->defaultSort('family_name')
            ->columns([
                TextColumn::make('family_name')
                    ->label('Driver')
                    ->formatStateUsing(fn (Driver $record): string => "{$record->given_name} {$record->family_name}")
                    ->searchable(['given_name', 'family_name'])
                    ->sortable(),
                TextColumn::make('nickname')
                    ->state(fn (Driver $record): string => $record->currentNickname()->nickname ?? '—'),
                TextColumn::make('seasons')
                    ->state(fn (Driver $record): string => self::years($record)->implode(', ')),
                TextColumn::make('reveal_at')
                    ->label('Reveal time')
                    ->dateTime()
                    ->placeholder('Revealed')
                    ->sortable(),
                TextColumn::make('reveal_reel_posted_at')
                    ->label('Reveal Reel')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                Filter::make('needs_nickname')
                    ->label('Needs a nickname')
                    ->query(fn (Builder $query): Builder => $query->whereDoesntHave('nicknames', fn (Builder $nickname) => $nickname->where('status', '!=', NicknameStatus::Planned))),
                Filter::make('archive_only')
                    ->label('Archive only (not on the current grid)')
                    ->query(fn (Builder $query): Builder => $query->whereDoesntHave('seasonDrivers.season', fn (Builder $season) => $season->where('year', CastSeason::current()?->year ?? 0))),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * @return Collection<int, int>
     */
    private static function years(Driver $driver): Collection
    {
        return $driver->seasonDrivers
            ->map(fn ($seasonDriver): int => $seasonDriver->season->year)
            ->filter(fn (int $year): bool => $year >= RaceCalendar::firstYear())
            ->unique()
            ->sort()
            ->values();
    }
}
