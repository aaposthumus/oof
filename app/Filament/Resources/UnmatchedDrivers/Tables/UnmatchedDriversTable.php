<?php

namespace App\Filament\Resources\UnmatchedDrivers\Tables;

use App\Enums\DriverMatchStatus;
use App\Models\Driver;
use App\Models\UnmatchedDriver;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UnmatchedDriversTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('family_name')
                    ->label('Driver')
                    ->formatStateUsing(fn (UnmatchedDriver $record): string => $record->name())
                    ->description(fn (UnmatchedDriver $record): string => $record->jolpica_driver_id)
                    ->searchable(['given_name', 'family_name', 'jolpica_driver_id']),
                TextColumn::make('code'),
                TextColumn::make('permanent_number')
                    ->label('Number'),
                TextColumn::make('date_of_birth')
                    ->label('Born')
                    ->date('j M Y'),
                TextColumn::make('nationality'),
                TextColumn::make('seasons')
                    ->formatStateUsing(fn (UnmatchedDriver $record): string => implode(', ', $record->seasons)),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (DriverMatchStatus $state): string => $state->label())
                    ->color(fn (DriverMatchStatus $state): string => match ($state) {
                        DriverMatchStatus::NeedsMatching => 'danger',
                        DriverMatchStatus::Linked => 'primary',
                        DriverMatchStatus::ConfirmedNew => 'success',
                    })
                    ->description(fn (UnmatchedDriver $record): ?string => $record->status === DriverMatchStatus::Linked
                        ? "to {$record->driver?->given_name} {$record->driver?->family_name} ({$record->driver?->jolpica_driver_id})"
                        : null),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(DriverMatchStatus::cases())->mapWithKeys(fn (DriverMatchStatus $status) => [$status->value => $status->label()])->all())
                    ->default(DriverMatchStatus::NeedsMatching->value),
            ])
            ->recordActions([
                self::linkAction(),
                self::confirmAction(),
            ])
            ->emptyStateHeading('No drivers to match')
            ->emptyStateDescription('Every driver the imports met is known.');
    }

    /**
     * The same person as a driver we have: his skipped rows go to that driver.
     */
    public static function linkAction(): Action
    {
        return Action::make('link')
            ->label('Link to existing driver')
            ->icon(Heroicon::OutlinedLink)
            ->color('primary')
            ->visible(fn (UnmatchedDriver $record): bool => $record->status === DriverMatchStatus::NeedsMatching)
            ->schema([
                Select::make('driver_id')
                    ->label('Driver')
                    ->searchable()
                    ->required()
                    ->getSearchResultsUsing(fn (string $search): array => Driver::query()
                        ->where(fn (Builder $query) => $query
                            ->where('family_name', 'like', "%{$search}%")
                            ->orWhere('given_name', 'like', "%{$search}%")
                            ->orWhere('jolpica_driver_id', 'like', "%{$search}%"))
                        ->orderBy('family_name')
                        ->limit(25)
                        ->get()
                        ->mapWithKeys(fn (Driver $driver): array => [$driver->id => self::driverLabel($driver)])
                        ->all())
                    ->getOptionLabelUsing(fn (int|string $value): ?string => ($driver = Driver::find($value)) === null ? null : self::driverLabel($driver)),
            ])
            ->modalDescription('His rows in these seasons are normalized again on the next run, under the driver you pick.')
            ->action(fn (UnmatchedDriver $record, array $data) => $record->linkTo(Driver::findOrFail($data['driver_id'])))
            ->successNotificationTitle('Linked');
    }

    /**
     * Someone new: he becomes a driver, and his skipped rows come in.
     */
    public static function confirmAction(): Action
    {
        return Action::make('confirmNew')
            ->label('Confirm as new driver')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('success')
            ->visible(fn (UnmatchedDriver $record): bool => $record->status === DriverMatchStatus::NeedsMatching)
            ->requiresConfirmation()
            ->modalDescription(fn (UnmatchedDriver $record): string => "{$record->name()} ({$record->jolpica_driver_id}) becomes a new driver. His rows in these seasons are normalized again on the next run.")
            ->action(fn (UnmatchedDriver $record) => $record->confirmAsNew())
            ->successNotificationTitle('Confirmed as new driver');
    }

    private static function driverLabel(Driver $driver): string
    {
        $born = $driver->date_of_birth?->format('j M Y') ?? 'birth date unknown';

        return "{$driver->given_name} {$driver->family_name} ({$driver->jolpica_driver_id}, born {$born})";
    }
}
