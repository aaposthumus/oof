<?php

namespace App\Filament\Resources\Characters;

use App\Filament\Resources\Characters\Pages\EditCharacter;
use App\Filament\Resources\Characters\Pages\ListCharacters;
use App\Filament\Resources\Characters\Schemas\CharacterForm;
use App\Filament\Resources\Characters\Tables\CharactersTable;
use App\Models\Character;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * The supporting cast of the Cast page ("Also starring"): name, role and
 * bio. A bio shows only once approved; a character shows only from its
 * first appearance in a post, which the posting pipeline records.
 */
class CharacterResource extends Resource
{
    protected static ?string $model = Character::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Supporting cast';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return CharacterForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CharactersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCharacters::route('/'),
            'edit' => EditCharacter::route('/{record}/edit'),
        ];
    }
}
