<?php

namespace App\Filament\Resources\TyreNominations\Pages;

use App\Enums\TyreNominationSource;
use App\Filament\Resources\TyreNominations\TyreNominationResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * A nomination entered by hand: the automatic sources never overwrite it.
 */
class CreateTyreNomination extends CreateRecord
{
    protected static string $resource = TyreNominationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'source_type' => TyreNominationSource::Manual];
    }
}
