<?php

namespace App\Filament\Resources\CastDrivers;

use App\Filament\Resources\CastDrivers\Pages\EditCastDriver;
use App\Filament\Resources\CastDrivers\Pages\ListCastDrivers;
use App\Filament\Resources\CastDrivers\Schemas\CastDriverForm;
use App\Filament\Resources\CastDrivers\Tables\CastDriversTable;
use App\Models\Driver;
use App\Support\Races\RaceCalendar;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The drivers of the public site (every driver who raced from the first
 * season on the site): their nickname, the seasons they raced and when
 * they are revealed. The reveal time is the fallback until the posting
 * pipeline records when the reveal Reel was published.
 */
class CastDriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $slug = 'cast-drivers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Cast drivers';

    protected static ?string $modelLabel = 'driver';

    protected static ?int $navigationSort = 8;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('seasonDrivers.season', fn (Builder $season) => $season->where('year', '>=', RaceCalendar::firstYear()));
    }

    public static function form(Schema $schema): Schema
    {
        return CastDriverForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CastDriversTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCastDrivers::route('/'),
            'edit' => EditCastDriver::route('/{record}/edit'),
        ];
    }
}
