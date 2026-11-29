<?php

namespace App\Filament\Resources\TyreNominations\Tables;

use App\Enums\TyreNominationSource;
use App\Filament\Resources\TyreNominations\Schemas\TyreNominationForm;
use App\Models\TyreNomination;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TyreNominationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('round.season')
                ->join('rounds', 'rounds.id', '=', 'tyre_nominations.round_id')
                ->select('tyre_nominations.*')
                ->orderByDesc('rounds.date'))
            ->columns([
                TextColumn::make('round.name')
                    ->label('Round')
                    ->formatStateUsing(fn (TyreNomination $record): string => TyreNominationForm::roundLabel($record->round))
                    ->searchable(),
                TextColumn::make('hard')
                    ->formatStateUsing(fn (int $state): string => "C{$state}"),
                TextColumn::make('medium')
                    ->formatStateUsing(fn (int $state): string => "C{$state}"),
                TextColumn::make('soft')
                    ->formatStateUsing(fn (int $state): string => "C{$state}"),
                TextColumn::make('source_type')
                    ->label('Source')
                    ->badge()
                    ->formatStateUsing(fn (TyreNominationSource $state): string => $state->label())
                    ->color(fn (TyreNominationSource $state): string => match ($state) {
                        TyreNominationSource::Manual => 'success',
                        TyreNominationSource::Pirelli => 'primary',
                        TyreNominationSource::Fia => 'info',
                        TyreNominationSource::Dataset => 'gray',
                    })
                    ->url(fn (TyreNomination $record): ?string => $record->source_url, shouldOpenInNewTab: true),
            ])
            ->filters([
                SelectFilter::make('source_type')
                    ->label('Source')
                    ->options(collect(TyreNominationSource::cases())->mapWithKeys(fn (TyreNominationSource $source) => [$source->value => $source->label()])->all()),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Correct'),
            ]);
    }
}
