<?php

namespace App\Filament\Resources\CastDrivers\Schemas;

use App\Models\Driver;
use Filament\Forms\Components\DateTimePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CastDriverForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->state(fn (Driver $record): string => "{$record->given_name} {$record->family_name}"),
                TextEntry::make('nickname')
                    ->state(fn (Driver $record): string => $record->currentNickname()->nickname ?? 'No nickname yet'),
                DateTimePicker::make('reveal_at')
                    ->label('Reveal time')
                    ->seconds(false)
                    ->helperText('Until then he is a silhouette with "???" everywhere on the site and has no driver page. Empty: revealed. Used until the reveal Reel is posted.'),
                TextEntry::make('reveal_reel_posted_at')
                    ->label('Reveal Reel published')
                    ->dateTime()
                    ->placeholder('Not yet: set by the posting pipeline'),
            ]);
    }
}
