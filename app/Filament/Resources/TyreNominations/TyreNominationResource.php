<?php

namespace App\Filament\Resources\TyreNominations;

use App\Filament\Resources\TyreNominations\Pages\CreateTyreNomination;
use App\Filament\Resources\TyreNominations\Pages\EditTyreNomination;
use App\Filament\Resources\TyreNominations\Pages\ListTyreNominations;
use App\Filament\Resources\TyreNominations\Schemas\TyreNominationForm;
use App\Filament\Resources\TyreNominations\Tables\TyreNominationsTable;
use App\Filament\Resources\TyreNominations\Widgets\OpenTyreSuggestions;
use App\Models\TyreNomination;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Pirelli's dry compounds per round as C-numbers: from the open dataset, from
 * Pirelli's announcements (checked by hand, or suggested from its releases
 * and confirmed here), or entered by hand. Whatever is entered or corrected
 * here is a manual entry, which nothing else overwrites.
 */
class TyreNominationResource extends Resource
{
    protected static ?string $model = TyreNomination::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?string $navigationLabel = 'Tyre nominations';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return TyreNominationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TyreNominationsTable::configure($table);
    }

    public static function getWidgets(): array
    {
        return [
            OpenTyreSuggestions::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTyreNominations::route('/'),
            'create' => CreateTyreNomination::route('/create'),
            'edit' => EditTyreNomination::route('/{record}/edit'),
        ];
    }
}
