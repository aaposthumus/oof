<?php

namespace App\Filament\Pages;

use App\Achievements\ThisWeekInOofHistory;
use App\Enums\MomentCandidateStatus;
use App\Excavation\Support\EvidenceSummary;
use App\Filament\Resources\MomentCandidates\MomentCandidateResource;
use App\Filament\Resources\MomentCandidates\Tables\MomentCandidatesTable;
use App\Filament\Support\DraftStoryAction;
use App\Filament\Widgets\ThisWeekMoments;
use App\Models\MomentCandidate;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

/**
 * Review just in time: the candidates of one calendar week (Monday to
 * Sunday) in any year, best first across types, to accept or reject in
 * place, and below them the curated moments of that week. Opens on the
 * coming week.
 */
class ThisWeek extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'This week';

    protected static ?string $title = 'This week in history';

    protected static ?string $slug = 'this-week';

    /**
     * Monday of the week shown (Y-m-d).
     */
    #[Url]
    public ?string $week = null;

    public function mount(): void
    {
        $this->week = $this->monday()->toDateString();
    }

    /**
     * The Monday of the week shown; without one, of the coming week.
     */
    public function monday(): CarbonImmutable
    {
        $day = rescue(fn () => CarbonImmutable::parse((string) $this->week), report: false);

        return $day !== null && filled($this->week)
            ? ThisWeekInOofHistory::weekAround($day)[0]
            : ThisWeekInOofHistory::weekAround(CarbonImmutable::today()->addWeek())[0];
    }

    public function getSubheading(): string|Htmlable|null
    {
        $from = $this->monday();

        return "{$from->format('l j F')} to {$from->addDays(6)->format('l j F')}, in any year";
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previousWeek')
                ->label('Previous week')
                ->icon(Heroicon::OutlinedChevronLeft)
                ->color('gray')
                ->action(fn () => $this->showWeek($this->monday()->subWeek())),
            Action::make('pickWeek')
                ->label('Pick a week')
                ->icon(Heroicon::OutlinedCalendar)
                ->color('gray')
                ->schema([
                    DatePicker::make('day')
                        ->label('Any day in the week')
                        ->default(fn (): string => $this->monday()->toDateString())
                        ->required(),
                ])
                ->action(fn (array $data) => $this->showWeek(CarbonImmutable::parse($data['day']))),
            Action::make('nextWeek')
                ->label('Next week')
                ->icon(Heroicon::OutlinedChevronRight)
                ->iconPosition('after')
                ->color('gray')
                ->action(fn () => $this->showWeek($this->monday()->addWeek())),
        ];
    }

    public function showWeek(CarbonImmutable $day): void
    {
        $this->week = ThisWeekInOofHistory::weekAround($day)[0]->toDateString();
        $this->resetTable();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
            Livewire::make(ThisWeekMoments::class, fn (): array => ['from' => $this->monday()->toDateString()])
                ->key(fn (): string => "moments-{$this->monday()->toDateString()}"),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Candidates of this week')
            ->description('New and accepted candidates, best first across types. Rejected and blocked ones are left out.')
            ->query(function () {
                $from = $this->monday();

                return app(ThisWeekInOofHistory::class)
                    ->candidatesQuery($from, $from->addDays(6))
                    ->with(['round.season', 'driver', 'historicMoment']);
            })
            ->columns([
                TextColumn::make('comparable_score')
                    ->label('Score')
                    ->tooltip(fn (MomentCandidate $record): string => 'Type percentile '.number_format((float) $record->score, 1))
                    ->numeric(1),
                TextColumn::make('round.season.year')
                    ->label('Year'),
                TextColumn::make('round.name')
                    ->label('Race')
                    ->description(fn (MomentCandidate $record): string => $record->round->date->format('j M')),
                TextColumn::make('type')
                    ->formatStateUsing(fn (string $state): string => EvidenceSummary::typeLabel($state)),
                TextColumn::make('evidence_summary')
                    ->label('Evidence')
                    ->state(fn (MomentCandidate $record): string => EvidenceSummary::summary($record))
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (MomentCandidateStatus $state): string => ucfirst($state->value))
                    ->color(fn (MomentCandidateStatus $state): string => $state === MomentCandidateStatus::Accepted ? 'success' : 'info'),
                TextColumn::make('sensitive_badge')
                    ->label('')
                    ->state(fn (MomentCandidate $record): ?string => $record->is_sensitive ? 'Sensitive' : null)
                    ->badge()
                    ->color('danger')
                    ->tooltip(fn (MomentCandidate $record): ?string => $record->sensitivity_note),
            ])
            ->recordUrl(fn (MomentCandidate $record): string => MomentCandidateResource::getUrl('view', ['record' => $record]))
            ->recordActions(collect([
                ...MomentCandidatesTable::reviewActions(openMomentOnAccept: false, only: ['accept', 'reject']),
                DraftStoryAction::make(fn (MomentCandidate $record) => $record->status === MomentCandidateStatus::Accepted ? $record->historicMoment : null),
            ])->map(fn (Action $action): Action => $action->after(fn () => $this->dispatch(ThisWeekMoments::REFRESH)))->all())
            ->emptyStateHeading('No candidates this week')
            ->emptyStateDescription('Nothing new or accepted was dug up for these days in any year.')
            ->defaultKeySort(false)
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50);
    }
}
