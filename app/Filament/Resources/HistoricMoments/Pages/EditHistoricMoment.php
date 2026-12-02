<?php

namespace App\Filament\Resources\HistoricMoments\Pages;

use App\Filament\Resources\HistoricMoments\HistoricMomentResource;
use App\Filament\Support\DraftStoryAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHistoricMoment extends EditRecord
{
    protected static string $resource = HistoricMomentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DraftStoryAction::make()
                ->after(fn () => $this->refreshFormData(['title', 'story', 'status', 'is_verified', 'drafted_by_model', 'drafted_at'])),
            DeleteAction::make(),
        ];
    }
}
