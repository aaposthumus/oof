<?php

namespace App\Filament\Resources\TyreNominations\Widgets;

use App\Enums\TyreSuggestionStatus;
use App\Filament\Resources\TyreNominations\Schemas\TyreNominationForm;
use App\Filament\Resources\TyreNominations\TyreNominationResource;
use App\Models\TyreNominationSuggestion;
use App\Support\PreRace\TyreSuggestionDecisions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use LogicException;

/**
 * Nominations read from Pirelli's releases that wait for a decision: confirm
 * one to make it the round's nomination, or correct it first. One that
 * differs from a stored nomination never replaces it: open that nomination
 * to correct it, or dismiss the suggestion.
 */
class OpenTyreSuggestions extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Suggestions from Pirelli\'s releases')
            ->description('Read daily from press.pirelli.com. Nothing is used until confirmed.')
            ->query(fn () => TyreNominationSuggestion::query()->open()->with(['round.season', 'round.tyreNomination', 'release']))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No suggestions waiting')
            ->columns([
                TextColumn::make('round.name')
                    ->label('Round')
                    ->formatStateUsing(fn (TyreNominationSuggestion $record): string => TyreNominationForm::roundLabel($record->round)),
                TextColumn::make('compounds')
                    ->label('Hard / Medium / Soft')
                    ->state(fn (TyreNominationSuggestion $record): string => $record->compounds()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (TyreSuggestionStatus $state): string => $state->label())
                    ->color(fn (TyreSuggestionStatus $state): string => $state === TyreSuggestionStatus::Differs ? 'danger' : 'warning')
                    ->description(fn (TyreNominationSuggestion $record): ?string => $record->status === TyreSuggestionStatus::Differs && $record->round->tyreNomination !== null
                        ? 'Stored: C'.$record->round->tyreNomination->hard.' / C'.$record->round->tyreNomination->medium.' / C'.$record->round->tyreNomination->soft
                        : null),
                TextColumn::make('release.title')
                    ->label('Source')
                    ->description(fn (TyreNominationSuggestion $record): string => $record->release->published_at->toFormattedDateString())
                    ->url(fn (TyreNominationSuggestion $record): string => $record->release->url, shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Confirm')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (TyreNominationSuggestion $record): bool => $record->status === TyreSuggestionStatus::Pending)
                    ->action(fn (TyreNominationSuggestion $record) => $this->decide(fn (TyreSuggestionDecisions $decisions) => $decisions->confirm($record), 'Nomination confirmed')),
                Action::make('correct')
                    ->label('Correct')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (TyreNominationSuggestion $record): bool => $record->status === TyreSuggestionStatus::Pending)
                    ->fillForm(fn (TyreNominationSuggestion $record): array => ['hard' => $record->hard, 'medium' => $record->medium, 'soft' => $record->soft])
                    ->schema([
                        TyreNominationForm::compound('hard', 'Hard (white)'),
                        TyreNominationForm::compound('medium', 'Medium (yellow)'),
                        TyreNominationForm::compound('soft', 'Soft (red)'),
                    ])
                    ->modalDescription('Stored as an entry by hand, with the release as its source.')
                    ->action(fn (TyreNominationSuggestion $record, array $data) => $this->decide(fn (TyreSuggestionDecisions $decisions) => $decisions->correct($record, (int) $data['hard'], (int) $data['medium'], (int) $data['soft']), 'Nomination stored')),
                Action::make('openNomination')
                    ->label('Open the nomination')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (TyreNominationSuggestion $record): bool => $record->status === TyreSuggestionStatus::Differs && $record->round->tyreNomination !== null)
                    ->url(fn (TyreNominationSuggestion $record): ?string => $record->round->tyreNomination === null ? null : TyreNominationResource::getUrl('edit', ['record' => $record->round->tyreNomination])),
                Action::make('dismiss')
                    ->label('Dismiss')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(fn (TyreNominationSuggestion $record) => app(TyreSuggestionDecisions::class)->dismiss($record)),
            ]);
    }

    /**
     * @param  callable(TyreSuggestionDecisions): mixed  $decision
     */
    private function decide(callable $decision, string $done): void
    {
        try {
            $decision(app(TyreSuggestionDecisions::class));
        } catch (LogicException $exception) {
            Notification::make()->danger()->title('Not stored')->body($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($done)->send();
        $this->redirect(TyreNominationResource::getUrl('index'));
    }
}
