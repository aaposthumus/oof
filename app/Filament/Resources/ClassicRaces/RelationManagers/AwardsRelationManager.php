<?php

namespace App\Filament\Resources\ClassicRaces\RelationManagers;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Enums\AwardScope;
use App\Enums\AwardStatus;
use App\Models\AchievementAward;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every award of the race, of each session and of the weekend: the
 * achievements the race unlocked, Platinum first. Final ones by default.
 */
class AwardsRelationManager extends RelationManager
{
    protected static string $relationship = 'awards';

    protected static ?string $title = 'Awards';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['achievement', 'driver', 'seasonTeam', 'raceSession']))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw("field(tier, 'platinum', 'gold', 'silver', 'bronze') = 0")
                ->orderByRaw("field(tier, 'platinum', 'gold', 'silver', 'bronze')")
                ->orderBy('id'))
            ->columns([
                TextColumn::make('recipient')
                    ->label('Driver')
                    ->state(fn (AchievementAward $record): ?string => $record->recipientLabel())
                    ->placeholder('No car yet'),
                TextColumn::make('achievement.name')
                    ->label('Achievement')
                    ->state(fn (AchievementAward $record): string => $record->title())
                    ->description(fn (AchievementAward $record): ?string => $record->descriptionLine())
                    ->wrap(),
                TextColumn::make('tier')
                    ->badge()
                    ->formatStateUsing(fn (AchievementTier $state): string => $state->label())
                    ->color(fn (AchievementTier $state): string => match ($state) {
                        AchievementTier::Platinum => 'info',
                        AchievementTier::Gold => 'warning',
                        AchievementTier::Silver => 'gray',
                        AchievementTier::Bronze => 'danger',
                    })
                    ->placeholder('No tier'),
                TextColumn::make('shelf')
                    ->formatStateUsing(fn (AchievementShelf $state): string => $state->label()),
                TextColumn::make('session')
                    ->state(fn (AchievementAward $record): ?string => match (true) {
                        $record->raceSession === null => null,
                        $record->scope === AwardScope::Weekend => "Weekend (after {$record->raceSession->type->label()})",
                        default => $record->raceSession->type->label(),
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (AwardStatus $state): string => $state->label())
                    ->color(fn (AwardStatus $state): string => $state === AwardStatus::Final ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(AwardStatus::cases())->mapWithKeys(fn (AwardStatus $status) => [$status->value => $status->label()])->all())
                    ->default(AwardStatus::Final->value),
            ])
            ->emptyStateHeading('No awards for this race')
            ->paginated([50, 100, 'all'])
            ->defaultPaginationPageOption(50);
    }
}
