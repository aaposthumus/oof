<?php

namespace App\Filament\Support;

use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Filament\Resources\RaceHeadlines\RaceHeadlineResource;
use App\Models\RaceHeadline;
use App\Models\Round;
use App\Support\Headlines\HeadlineWriter;
use App\Support\Headlines\HeadlineWritingFailed;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * The admin's actions on race headlines: generate one for a round,
 * regenerate, remove and restore. Regenerating never touches a hand edit:
 * only Claude's text is replaced, and the edit keeps showing.
 */
class HeadlineActions
{
    public const string NO_KEY = 'Set ANTHROPIC_API_KEY in .env to write headlines with Claude.';

    /**
     * On the round page: write the preview or outcome headline and open it.
     */
    public static function generate(HeadlineKind $kind): Action
    {
        return Action::make("generate{$kind->label()}Headline")
            ->label("{$kind->label()} headline")
            ->icon(Heroicon::OutlinedSparkles)
            ->disabled(fn (): bool => ! HeadlineWriter::isConfigured())
            ->tooltip(fn (): ?string => HeadlineWriter::isConfigured() ? null : self::NO_KEY)
            ->requiresConfirmation()
            ->modalHeading("Write the {$kind->value} headline?")
            ->modalDescription('Claude writes it from the facts; it goes live when it passes the check. A hand edit stays and keeps winning.')
            ->action(function (Round $record, Action $action) use ($kind): void {
                $headline = self::run($record, $kind);

                if ($headline !== null) {
                    $action->redirect(RaceHeadlineResource::getUrl('edit', ['record' => $headline]));
                }
            });
    }

    public static function regenerate(): Action
    {
        return Action::make('regenerate')
            ->label('Regenerate')
            ->icon(Heroicon::OutlinedArrowPath)
            ->disabled(fn (): bool => ! HeadlineWriter::isConfigured())
            ->tooltip(fn (): ?string => HeadlineWriter::isConfigured() ? null : self::NO_KEY)
            ->requiresConfirmation()
            ->modalHeading('Regenerate the headline?')
            ->modalDescription(fn (RaceHeadline $record): string => $record->isEdited()
                ? 'Claude writes a new text from the current facts. Your edit stays and keeps showing; clear it to show the new text.'
                : 'Claude writes a new text from the current facts. It goes live when it passes the check.')
            ->action(fn (RaceHeadline $record) => self::run($record->round, $record->kind));
    }

    public static function remove(): Action
    {
        return Action::make('remove')
            ->label('Remove')
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('danger')
            ->visible(fn (RaceHeadline $record): bool => $record->status !== HeadlineStatus::Removed)
            ->requiresConfirmation()
            ->modalDescription('The facts show again on the race page and Home. Generation leaves a removed headline alone; Restore or Regenerate brings it back.')
            ->action(fn (RaceHeadline $record) => $record->update(['status' => HeadlineStatus::Removed, 'removed_at' => now()]))
            ->successNotificationTitle('Headline removed');
    }

    public static function restore(): Action
    {
        return Action::make('restore')
            ->label('Restore')
            ->icon(Heroicon::OutlinedEye)
            ->visible(fn (RaceHeadline $record): bool => $record->status === HeadlineStatus::Removed)
            ->action(fn (RaceHeadline $record) => $record->update([
                'status' => filled($record->headline()) && ($record->isEdited() || blank($record->problems)) ? HeadlineStatus::Published : HeadlineStatus::Rejected,
                'removed_at' => null,
            ]))
            ->successNotificationTitle('Headline restored');
    }

    private static function run(Round $round, HeadlineKind $kind): ?RaceHeadline
    {
        try {
            $headline = app(HeadlineWriter::class)->write($round, $kind, byHand: true);
        } catch (HeadlineWritingFailed $exception) {
            Notification::make()->title('No headline written')->body($exception->getMessage())->danger()->send();

            return null;
        }

        match ($headline->status) {
            HeadlineStatus::Published => Notification::make()->title('Headline live')->body($headline->headline())->success()->send(),
            HeadlineStatus::Skipped => Notification::make()->title('Not written: sensitive weekend')->body('The facts show on this weekend.')->warning()->send(),
            default => Notification::make()->title('Not published: it failed the check')->body(implode(' ', $headline->problems ?? []))->danger()->send(),
        };

        return $headline;
    }
}
