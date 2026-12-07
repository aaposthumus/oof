<?php

namespace App\Filament\Resources\Seasons\Pages;

use App\Filament\Resources\Seasons\SeasonResource;
use App\Models\Season;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class ViewSeason extends ViewRecord
{
    protected static string $resource = SeasonResource::class;

    /**
     * The season picked in the dropdown at the top right; starts on this one.
     */
    public ?int $jumpToSeason = null;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
            fn () => view('filament.seasons.jump'),
            scopes: static::class,
        );
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->jumpToSeason = $this->getRecord()->getKey();
    }

    public function updatedJumpToSeason(): void
    {
        if ($this->jumpToSeason === null || $this->jumpToSeason === $this->getRecord()->getKey()) {
            return;
        }

        $this->redirect(SeasonResource::getUrl('view', ['record' => $this->jumpToSeason]), navigate: true);
    }

    /**
     * Every season, newest first.
     *
     * @return array<int, int>
     */
    public function seasonJumpOptions(): array
    {
        return Season::query()->orderByDesc('year')->pluck('year', 'id')->all();
    }

    public function getTitle(): string|Htmlable
    {
        return SeasonResource::getRecordTitle($this->getRecord()) ?? parent::getTitle();
    }
}
