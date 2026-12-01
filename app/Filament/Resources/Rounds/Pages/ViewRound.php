<?php

namespace App\Filament\Resources\Rounds\Pages;

use App\Filament\Resources\Rounds\RoundResource;
use App\Models\Round;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class ViewRound extends ViewRecord
{
    protected static string $resource = RoundResource::class;

    /**
     * The round picked in the dropdown at the top right; starts on this one.
     */
    public ?int $jumpToRound = null;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
            fn () => view('filament.rounds.jump'),
            scopes: static::class,
        );
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->jumpToRound = $this->getRecord()->getKey();
    }

    public function updatedJumpToRound(): void
    {
        if ($this->jumpToRound === null || $this->jumpToRound === $this->getRecord()->getKey()) {
            return;
        }

        $this->redirect(RoundResource::getUrl('view', ['record' => $this->jumpToRound]), navigate: true);
    }

    /**
     * Every round, newest first, grouped by season: "R22 Qatar".
     *
     * @return array<int|string, array<int, string>>
     */
    public function roundJumpOptions(): array
    {
        return Round::query()
            ->with('season')
            ->get()
            ->sortByDesc(fn (Round $round) => [$round->season->year, $round->round_number])
            ->groupBy(fn (Round $round) => $round->season->year)
            ->map(fn ($rounds) => $rounds->mapWithKeys(fn (Round $round) => [$round->id => "R{$round->round_number} ".($round->short_name ?? $round->name)])->all())
            ->all();
    }

    public function getTitle(): string|Htmlable
    {
        return RoundResource::getRecordTitle($this->getRecord()) ?? parent::getTitle();
    }
}
