<?php

namespace App\Filament\Resources\ClassicRaces\Pages;

use App\Excavation\Classics\ClassicsScorer;
use App\Filament\Resources\ClassicRaces\ClassicRaceResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ListClassicRaces extends ListRecords
{
    protected static string $resource = ClassicRaceResource::class;

    protected static ?string $title = 'OOF Classics';

    public function getSubheading(): string|Htmlable|null
    {
        return 'Historic races ranked by their candidates and the rarity of their awards. Seasons of this year, sensitive weekends and excluded rounds are left out.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rescore')
                ->label('Score again')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (ClassicsScorer $scorer): void {
                    $scored = $scorer->rebuild();

                    Notification::make()->title("Scored {$scored} races")->success()->send();
                }),
        ];
    }
}
