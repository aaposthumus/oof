<?php

namespace App\Filament\Resources\Seasons\Pages;

use App\Enums\AwardSource;
use App\Filament\Resources\Seasons\SeasonResource;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Season;
use App\Models\SeasonTeam;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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

    /**
     * Award, change or remove Fastest Food, the season award given by hand.
     *
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('awardFastestFood')
                ->label('Award Fastest Food')
                ->icon('heroicon-o-hand-raised')
                ->visible(fn (): bool => $this->fastestFood()->is_enabled && $this->fastestFoodAward() === null)
                ->modalDescription('From the official DHL Fastest Pit Stop Award. The award is final at once.')
                ->schema($this->fastestFoodFields())
                ->action(function (array $data): void {
                    AchievementAward::awardSeasonByHand($this->fastestFood(), $this->seasonTeam($data['season_team_id']), auth()->user(), $data['detail']);

                    Notification::make()->success()->title('Awarded')->send();
                }),
            Action::make('editFastestFood')
                ->label('Edit Fastest Food')
                ->icon('heroicon-o-pencil')
                ->color('gray')
                ->visible(fn (): bool => $this->fastestFoodAward() !== null)
                ->fillForm(fn (): array => $this->fastestFoodAward()->only(['season_team_id', 'detail']))
                ->schema($this->fastestFoodFields())
                ->action(function (array $data): void {
                    $this->fastestFoodAward()->updateSeasonAwardByHand($this->seasonTeam($data['season_team_id']), auth()->user(), $data['detail']);

                    Notification::make()->success()->title('Saved')->send();
                }),
            Action::make('removeFastestFood')
                ->label('Remove Fastest Food')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (): bool => $this->fastestFoodAward() !== null)
                ->requiresConfirmation()
                ->action(function (): void {
                    $this->fastestFoodAward()->delete();

                    Notification::make()->success()->title('Removed')->send();
                }),
        ];
    }

    private function fastestFood(): Achievement
    {
        return Achievement::query()->where('key', 'fastest_food')->sole();
    }

    private function fastestFoodAward(): ?AchievementAward
    {
        return $this->getRecord()->seasonAwards()
            ->where('achievement_id', $this->fastestFood()->id)
            ->where('source', AwardSource::Manual)
            ->first();
    }

    private function seasonTeam(int|string $id): SeasonTeam
    {
        return SeasonTeam::query()->where('season_id', $this->getRecord()->getKey())->findOrFail($id);
    }

    /**
     * @return list<Field>
     */
    private function fastestFoodFields(): array
    {
        return [
            Select::make('season_team_id')
                ->label('Team')
                ->options(fn (): array => SeasonTeam::query()->where('season_id', $this->getRecord()->getKey())->orderBy('name')->pluck('name', 'id')->all())
                ->required(),
            TextInput::make('detail')
                ->placeholder('1.91 s · Lawson, Qatar GP')
                ->maxLength(255)
                ->required(),
        ];
    }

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
