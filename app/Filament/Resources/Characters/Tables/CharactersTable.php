<?php

namespace App\Filament\Resources\Characters\Tables;

use App\Models\Character;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CharactersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('role'),
                IconColumn::make('bio_approved')
                    ->label('Bio approved')
                    ->boolean(),
                TextColumn::make('shown')
                    ->label('On the Cast page')
                    ->state(fn (Character $record): string => Character::query()->shown()->whereKey($record->id)->exists() ? 'Yes' : 'Not yet'),
                TextColumn::make('first_appeared_at')
                    ->label('First appearance')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
