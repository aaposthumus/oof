<?php

namespace App\Filament\Resources\ClassicRaces\Schemas;

use App\Enums\ClassicStatus;
use App\Filament\Resources\Rounds\RoundResource;
use App\Models\ClassicRace;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;

class ClassicRaceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('exclusion')
                    ->hiddenLabel()
                    ->state(fn (ClassicRace $record): ?string => $record->exclusionReason() === null ? null : "Not offered for Classics: {$record->exclusionReason()}")
                    ->visible(fn (ClassicRace $record): bool => $record->exclusionReason() !== null)
                    ->color('danger')
                    ->size(TextSize::Large)
                    ->columnSpanFull(),
                Section::make('Race')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('round.season.year')
                            ->label('Year'),
                        TextEntry::make('round.name')
                            ->label('Race')
                            ->url(fn (ClassicRace $record): string => RoundResource::getUrl('view', ['record' => $record->round_id])),
                        TextEntry::make('round.date')
                            ->label('Date')
                            ->date('j F Y'),
                        TextEntry::make('round.circuit.name')
                            ->label('Circuit')
                            ->placeholder('Unknown'),
                    ])
                    ->columnSpanFull(),
                Section::make('Classics score')
                    ->description('0.6 × the candidates percentile + 0.4 × the awards percentile, among all races before this year.')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('score')
                            ->label('Classics score')
                            ->numeric(1)
                            ->size(TextSize::Large),
                        TextEntry::make('candidate_score')
                            ->label('Candidates percentile')
                            ->numeric(1)
                            ->helperText(fn (ClassicRace $record): string => trans_choice(':count candidate|:count candidates', $record->candidate_count)),
                        TextEntry::make('award_score')
                            ->label('Awards percentile')
                            ->numeric(1)
                            ->helperText(fn (ClassicRace $record): string => trans_choice(':count final award|:count final awards', $record->awardCount())),
                        TextEntry::make('tiers')
                            ->label('Awards by tier')
                            ->state(fn (ClassicRace $record): string => $record->tierSummary())
                            ->placeholder('None'),
                    ])
                    ->columnSpanFull(),
                Section::make('Status')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (ClassicStatus $state): string => $state->label())
                            ->placeholder('Available'),
                        TextEntry::make('picked_at')
                            ->label('Picked')
                            ->dateTime('j F Y H:i')
                            ->placeholder('–'),
                        TextEntry::make('picker.name')
                            ->label('Picked by')
                            ->placeholder('–'),
                        TextEntry::make('used_on')
                            ->label('Used on')
                            ->date('j F Y')
                            ->placeholder('–'),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
