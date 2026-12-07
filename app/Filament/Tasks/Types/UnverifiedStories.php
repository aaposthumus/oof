<?php

namespace App\Filament\Tasks\Types;

use App\Filament\Resources\HistoricMoments\HistoricMomentResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\HistoricMoment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Only a verified historic moment can be published: a moment with a story
 * (drafted by Claude or written by hand) waits for a person to check it
 * against the facts. Due three days after the story was drafted or last
 * changed, done once verified.
 *
 * @extends TaskType<HistoricMoment>
 */
class UnverifiedStories extends TaskType
{
    public const DAYS = 3;

    public function key(): string
    {
        return 'unverified_story';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return HistoricMoment::query()
            ->where('is_verified', false)
            ->whereNotNull('story')
            ->where('story', '!=', '')
            ->with('round.season')
            ->get()
            ->keyBy(fn (HistoricMoment $moment): string => "moment:{$moment->id}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject->hasStory();
    }

    public function isDone(mixed $subject): bool
    {
        return $subject->is_verified;
    }

    public function describe(mixed $subject): DashboardTask
    {
        $written = CarbonImmutable::parse($subject->drafted_at ?? $subject->updated_at);

        return new DashboardTask(
            title: 'Verify the story',
            reason: "{$subject->title}: story ".($subject->drafted_by_model ? 'drafted by Claude' : 'written').' on '.$written->format('j M').', not verified',
            dueOn: $written->addDays(self::DAYS)->startOfDay(),
            url: HistoricMomentResource::getUrl('edit', ['record' => $subject]),
        );
    }
}
