<?php

namespace App\Filament\Resources\ClassicRaces;

use App\Filament\Resources\ClassicRaces\Pages\ListClassicRaces;
use App\Filament\Resources\ClassicRaces\Pages\ViewClassicRace;
use App\Filament\Resources\ClassicRaces\RelationManagers\AwardsRelationManager;
use App\Filament\Resources\ClassicRaces\RelationManagers\CandidatesRelationManager;
use App\Filament\Resources\ClassicRaces\Schemas\ClassicRaceInfolist;
use App\Filament\Resources\ClassicRaces\Tables\ClassicRacesTable;
use App\Models\ClassicRace;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * OOF Classics: historic races ranked by their Classics score, to pick one
 * per off-season post, each with its candidates and awards as the material.
 */
class ClassicRaceResource extends Resource
{
    protected static ?string $model = ClassicRace::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'OOF Classics';

    protected static ?string $modelLabel = 'classic race';

    protected static ?string $slug = 'classics';

    protected static ?int $navigationSort = 2;

    public static function infolist(Schema $schema): Schema
    {
        return ClassicRaceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassicRacesTable::configure($table);
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof ClassicRace ? $record->raceTitle() : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getRelations(): array
    {
        return [
            CandidatesRelationManager::class,
            AwardsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassicRaces::route('/'),
            'view' => ViewClassicRace::route('/{record}'),
        ];
    }
}
