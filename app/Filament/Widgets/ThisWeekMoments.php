<?php

namespace App\Filament\Widgets;

use App\Achievements\ThisWeekInOofHistory;
use App\Filament\Resources\HistoricMoments\HistoricMomentResource;
use App\Filament\Resources\HistoricMoments\Tables\HistoricMomentsTable;
use App\Filament\Support\DraftStoryAction;
use App\Models\HistoricMoment;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Livewire\Attributes\On;

/**
 * The curated historic moments of one calendar week in any year, under the
 * This week page: status, whether they have a story, and whether that story
 * still needs checking. Only shown on that page.
 */
class ThisWeekMoments extends TableWidget
{
    /**
     * Event that makes the list load again, after a review on the page above.
     */
    public const REFRESH = 'this-week-moments-changed';

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * First day of the week (Y-m-d).
     */
    public string $from;

    #[On(self::REFRESH)]
    public function refreshMoments(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        $from = CarbonImmutable::parse($this->from);
        $to = $from->addDays(6);

        return $table
            ->heading('Curated moments of this week')
            ->description('Historic moments dated '.$from->format('j F').' to '.$to->format('j F').', in any year.')
            ->query(fn () => app(ThisWeekInOofHistory::class)->momentsQuery($from, $to)->with('round.season', 'momentCandidate'))
            ->columns([
                ...collect(HistoricMomentsTable::columns())
                    ->reject(fn ($column): bool => in_array($column->getName(), ['era', 'updated_at'], true))
                    ->map(fn ($column) => $column->sortable(false)->searchable(false))
                    ->all(),
                TextColumn::make('sensitive_badge')
                    ->label('')
                    ->state(fn (HistoricMoment $record): ?string => $record->isSensitive() ? 'Sensitive' : null)
                    ->badge()
                    ->color('danger')
                    ->tooltip(DraftStoryAction::SENSITIVE),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (HistoricMoment $record): string => HistoricMomentResource::getUrl('edit', ['record' => $record])),
                DraftStoryAction::make(),
            ])
            ->emptyStateHeading('No curated moments this week yet')
            ->emptyStateDescription('Accept a candidate above to start one.')
            ->paginated(false);
    }
}
