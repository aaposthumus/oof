<?php

namespace App\Filament\Resources\Characters\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CharacterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('role')
                    ->required()
                    ->maxLength(255),
                Textarea::make('bio')
                    ->rows(4)
                    ->columnSpanFull(),
                Toggle::make('bio_approved')
                    ->label('Bio approved')
                    ->helperText('Until approved, no bio shows on the Cast page.'),
                TextEntry::make('first_appeared_at')
                    ->label('First appearance in a post')
                    ->dateTime()
                    ->placeholder('Not yet: set by the posting pipeline'),
            ]);
    }
}
