<?php

namespace App\Filament\Widgets;

use App\Enums\TaskUrgency;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskList;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;

/**
 * Every manual step that is open, worked out from the data (see TaskList):
 * what to do, why it is due, and a link to where it is done, grouped by
 * urgency. A task can be snoozed, or dismissed with a reason where its type
 * allows it; the filter shows those to bring them back.
 */
class DashboardTasks extends TableWidget
{
    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Tasks')
            ->description('Manual steps that are due, worked out from the data. They disappear once done.')
            ->records(fn (array $filters): Collection => $this->rows(! empty($filters['hidden']['isActive'])))
            ->columns([
                TextColumn::make('title')
                    ->label('To do')
                    ->weight('medium')
                    ->description(fn (array $record): string => $record['reason'])
                    ->wrap(),
                TextColumn::make('due_on')
                    ->label('Due')
                    ->badge()
                    ->color(fn (array $record): string => $record['urgency']->color())
                    ->formatStateUsing(fn (CarbonImmutable $state): string => $state->format('D j M Y')),
                TextColumn::make('command')
                    ->label('Command')
                    ->fontFamily('mono')
                    ->copyable()
                    ->placeholder(''),
                TextColumn::make('hidden_note')
                    ->label('Snoozed or dismissed')
                    ->visible(fn (Table $table): bool => ! empty($table->getLivewire()->tableFilters['hidden']['isActive']))
                    ->wrap(),
            ])
            ->defaultGroup(
                Group::make('urgency')
                    ->label('')
                    ->getKeyFromRecordUsing(fn (array $record): string => $record['urgency']->value)
                    ->getTitleFromRecordUsing(fn (array $record): string => $record['urgency']->label()),
            )
            ->groupingSettingsHidden()
            ->filters([
                Filter::make('hidden')
                    ->label('Show snoozed and dismissed tasks instead'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->visible(fn (array $record): bool => $record['url'] !== null)
                    ->url(fn (array $record): ?string => $record['url']),
                Action::make('snooze')
                    ->label('Snooze')
                    ->icon('heroicon-o-clock')
                    ->color('gray')
                    ->visible(fn (array $record): bool => $record['can_snooze'] && ! $record['hidden'])
                    ->schema([
                        DatePicker::make('until')
                            ->label('Snooze until')
                            ->default(fn (): string => today()->addDays(3)->toDateString())
                            ->minDate(fn (): string => today()->addDay()->toDateString())
                            ->required(),
                        Textarea::make('reason')
                            ->label('Why (optional)'),
                    ])
                    ->action(fn (array $record, array $data) => $this->hide($record, CarbonImmutable::parse($data['until']), $data['reason'] ?? null)),
                Action::make('dismiss')
                    ->label('Dismiss')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->visible(fn (array $record): bool => $record['can_dismiss'] && ! $record['hidden'])
                    ->modalDescription('The task is closed for good, as a decision. Bring it back with the filter if needed.')
                    ->schema([
                        Textarea::make('reason')
                            ->label('Reason')
                            ->placeholder('Not needed: the driver was not hurt and nobody walked away from a heavy crash.')
                            ->required(),
                    ])
                    ->action(fn (array $record, array $data) => $this->hide($record, null, $data['reason'])),
                Action::make('restore')
                    ->label('Bring back')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (array $record): bool => $record['hidden'])
                    ->action(function (array $record): void {
                        app(TaskList::class)->restore($record['type'], $record['subject_key']);
                        $this->flushCachedTableRecords();

                        Notification::make()->success()->title('Brought back')->send();
                    }),
            ])
            ->emptyStateHeading('Nothing to do')
            ->emptyStateDescription('No manual step is due.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->paginated(false);
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function hide(array $record, ?CarbonImmutable $until, ?string $reason): void
    {
        app(TaskList::class)->hide($record['type'], $record['subject_key'], $until, filled($reason) ? $reason : null, auth()->id());
        $this->flushCachedTableRecords();

        Notification::make()->success()->title($until === null ? 'Dismissed' : "Snoozed until {$until->format('j M')}")->send();
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    private function rows(bool $hidden): Collection
    {
        $now = CarbonImmutable::now();
        $tasks = app(TaskList::class);

        return $tasks->tasks($now, $hidden)->mapWithKeys(fn (DashboardTask $task): array => [$task->key() => [
            'type' => $task->type,
            'subject_key' => $task->subjectKey,
            'title' => $task->title,
            'reason' => $task->reason,
            'due_on' => $task->dueOn,
            'urgency' => TaskUrgency::of($task->dueOn, $now),
            'url' => $task->url,
            'command' => $task->command,
            'can_snooze' => $tasks->type($task->type)->canSnooze(),
            'can_dismiss' => $tasks->type($task->type)->canDismiss(),
            'hidden' => $hidden,
            'hidden_note' => $task->dismissal === null ? null : ($task->dismissal->isSnooze() ? "Snoozed until {$task->dismissal->snoozed_until->format('j M')}" : 'Dismissed').($task->dismissal->reason ? ": {$task->dismissal->reason}" : ''),
        ]]);
    }
}
