<?php

namespace App\Filament\Resources\TyreNominations\Pages;

use App\Enums\TyreNominationSource;
use App\Filament\Resources\TyreNominations\TyreNominationResource;
use Filament\Resources\Pages\EditRecord;

/**
 * A correction makes the nomination a manual one: the automatic sources
 * never overwrite it again.
 */
class EditTyreNomination extends EditRecord
{
    protected static string $resource = TyreNominationResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [...$data, 'source_type' => TyreNominationSource::Manual];
    }
}
