<?php

namespace App\Filament\Resources\ClassicRaces\RelationManagers;

use App\Enums\MomentCandidateStatus;
use App\Excavation\Support\EvidenceSummary;
use App\Filament\Resources\MomentCandidates\MomentCandidateResource;
use App\Models\MomentCandidate;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every candidate of the race, rejected and blocked ones included, best first.
 */
class CandidatesRelationManager extends RelationManager
{
    protected static string $relationship = 'candidates';

    protected static ?string $title = 'Candidates';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['driver', 'round.season']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByComparableScore())
            ->columns([
                TextColumn::make('comparable_score')
                    ->label('Score')
                    ->numeric(1),
                TextColumn::make('type')
                    ->formatStateUsing(fn (string $state): string => EvidenceSummary::typeLabel($state)),
                TextColumn::make('driver_name')
                    ->label('Driver')
                    ->state(fn (MomentCandidate $record): ?string => $record->driver ? "{$record->driver->given_name} {$record->driver->family_name}" : null)
                    ->placeholder('Whole round'),
                TextColumn::make('evidence_summary')
                    ->label('Evidence')
                    ->state(fn (MomentCandidate $record): string => EvidenceSummary::summary($record))
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (MomentCandidateStatus $state): string => ucfirst($state->value))
                    ->color(fn (MomentCandidateStatus $state): string => match ($state) {
                        MomentCandidateStatus::Accepted => 'success',
                        MomentCandidateStatus::New => 'info',
                        default => 'gray',
                    }),
            ])
            ->recordUrl(fn (MomentCandidate $record): string => MomentCandidateResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('No candidates for this race')
            ->paginated(false);
    }
}
