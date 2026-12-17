<?php

namespace App\Filament\Resources\UnmatchedDrivers;

use App\Enums\DriverMatchStatus;
use App\Filament\Resources\UnmatchedDrivers\Pages\ListUnmatchedDrivers;
use App\Filament\Resources\UnmatchedDrivers\Tables\UnmatchedDriversTable;
use App\Models\UnmatchedDriver;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Drivers an import met but did not know: their rows wait until each one
 * is linked to an existing driver or confirmed as new.
 */
class UnmatchedDriverResource extends Resource
{
    protected static ?string $model = UnmatchedDriver::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?string $navigationLabel = 'Drivers to match';

    protected static ?string $modelLabel = 'driver to match';

    protected static ?string $pluralModelLabel = 'drivers to match';

    protected static ?string $slug = 'drivers-to-match';

    protected static ?int $navigationSort = 12;

    public static function getNavigationBadge(): ?string
    {
        $count = UnmatchedDriver::where('status', DriverMatchStatus::NeedsMatching)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return UnmatchedDriversTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnmatchedDrivers::route('/'),
        ];
    }
}
