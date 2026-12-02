<?php

namespace App\Filament\Support;

use App\Excavation\Stories\StoryDrafter;
use App\Excavation\Stories\StoryDraftingFailed;
use App\Models\HistoricMoment;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * "Draft story": asks Claude for a title and story and saves them as an
 * unverified draft (StoryDrafter). Hidden for a sensitive moment; disabled,
 * with the reason as tooltip, while no API key is set. Asks first when it
 * would replace a story.
 */
class DraftStoryAction
{
    public const NO_KEY = 'Set ANTHROPIC_API_KEY in .env to draft stories with Claude.';

    public const SENSITIVE = 'Story drafting with Claude is off for sensitive moments: write the story by hand, with care.';

    /**
     * @param  (Closure(Model): ?HistoricMoment)|null  $moment  Finds the moment from the action's record; by default the record itself
     */
    public static function make(?Closure $moment = null, string $name = 'draftStory'): Action
    {
        $moment ??= fn (Model $record): ?HistoricMoment => $record instanceof HistoricMoment ? $record : null;

        return Action::make($name)
            ->label('Draft story')
            ->icon(Heroicon::OutlinedSparkles)
            ->color('primary')
            ->visible(fn (Model $record): bool => ($found = $moment($record)) !== null && ! $found->isSensitive())
            ->disabled(fn (): bool => ! StoryDrafter::isConfigured())
            ->tooltip(fn (): ?string => StoryDrafter::isConfigured() ? null : self::NO_KEY)
            ->requiresConfirmation(fn (Model $record): bool => (bool) $moment($record)?->hasStory())
            ->modalHeading('Draft a new story?')
            ->modalDescription('Claude replaces the current title and story with a new draft. The moment goes back to an unverified draft.')
            ->action(function (Model $record) use ($moment): void {
                try {
                    $drafted = app(StoryDrafter::class)->draft($moment($record));
                } catch (StoryDraftingFailed $exception) {
                    Notification::make()->title('No story drafted')->body($exception->getMessage())->danger()->send();

                    return;
                }

                $words = StoryDrafter::wordCount($drafted->story);
                $inRange = $words >= StoryDrafter::MIN_WORDS && $words <= StoryDrafter::MAX_WORDS;

                Notification::make()
                    ->title('Story drafted')
                    ->body("{$words} words by {$drafted->drafted_by_model}".($inRange ? '' : ' (asked for '.StoryDrafter::MIN_WORDS.' to '.StoryDrafter::MAX_WORDS.')').'. Check every fact, then mark it verified.')
                    ->status($inRange ? 'success' : 'warning')
                    ->send();
            });
    }
}
