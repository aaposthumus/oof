<?php

namespace App\Filament\Resources\ClassicRaces\Pages;

use App\Filament\Resources\ClassicRaces\ClassicRaceResource;
use App\Filament\Resources\ClassicRaces\Tables\ClassicRacesTable;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * One race as the material for its Classics post: its score, its status,
 * and below them all its candidates and awards.
 */
class ViewClassicRace extends ViewRecord
{
    protected static string $resource = ClassicRaceResource::class;

    protected function getHeaderActions(): array
    {
        return ClassicRacesTable::classicsActions();
    }

    public function getTitle(): string|Htmlable
    {
        return ClassicRaceResource::getRecordTitle($this->getRecord()) ?? parent::getTitle();
    }
}
