<?php

namespace App\Filament\Resources\TyreNominations\Pages;

use App\Filament\Resources\TyreNominations\TyreNominationResource;
use App\Filament\Resources\TyreNominations\Widgets\OpenTyreSuggestions;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTyreNominations extends ListRecords
{
    protected static string $resource = TyreNominationResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            OpenTyreSuggestions::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
