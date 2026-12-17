<?php

namespace App\Filament\Resources\RaceHeadlines\Tables;

use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Filament\Support\HeadlineActions;
use App\Models\RaceHeadline;
use App\Support\Races\TrackTime;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RaceHeadlinesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('round.season'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('round_id')
                    ->label('Race')
                    ->formatStateUsing(fn (RaceHeadline $record): string => "{$record->round->season->year} R{$record->round->round_number} ".TrackTime::place($record->round)),
                TextColumn::make('kind')
                    ->badge()
                    ->formatStateUsing(fn (HeadlineKind $state): string => $state->label()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (HeadlineStatus $state): string => $state->label())
                    ->color(fn (HeadlineStatus $state): string => $state->colour()),
                TextColumn::make('shown_headline')
                    ->label('Headline')
                    ->state(fn (RaceHeadline $record): ?string => $record->headline())
                    ->wrap(),
                TextColumn::make('attempts')
                    ->label('Tries')
                    ->numeric(),
                TextColumn::make('rejections')
                    ->label('Rejected tries')
                    ->state(fn (RaceHeadline $record): array => $record->rejections())
                    ->listWithLineBreaks()
                    ->color('danger')
                    ->wrap()
                    ->placeholder('None'),
                IconColumn::make('is_edited')
                    ->label('Edited')
                    ->state(fn (RaceHeadline $record): bool => $record->isEdited())
                    ->boolean(),
                TextColumn::make('published_at')
                    ->dateTime('j M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('kind')->options(collect(HeadlineKind::cases())->mapWithKeys(fn (HeadlineKind $kind): array => [$kind->value => $kind->label()])),
                SelectFilter::make('status')->options(collect(HeadlineStatus::cases())->mapWithKeys(fn (HeadlineStatus $status): array => [$status->value => $status->label()])),
            ])
            ->recordActions([
                EditAction::make(),
                HeadlineActions::regenerate(),
            ]);
    }
}
