<?php

namespace App\Filament\Resources\TyreNominations\Schemas;

use App\Models\Round;
use App\Models\TyreNomination;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TyreNominationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('round_id')
                    ->label('Round')
                    ->required()
                    ->searchable()
                    ->options(fn (?TyreNomination $record): array => Round::query()
                        ->with('season')
                        ->whereHas('season', fn (Builder $query) => $query->where('year', '>=', 2023))
                        ->where(fn (Builder $query) => $query->whereDoesntHave('tyreNomination')->when($record !== null, fn (Builder $query) => $query->orWhere('id', $record->round_id)))
                        ->orderByDesc('date')
                        ->get()
                        ->mapWithKeys(fn (Round $round) => [$round->id => self::roundLabel($round)])
                        ->all())
                    ->default(fn (): ?int => request()->integer('round') ?: null)
                    ->helperText('Rounds without a nomination, from 2023 (C-numbers before 2023 meant other compounds).')
                    ->disabledOn('edit'),
                self::compound('hard', 'Hard (white)'),
                self::compound('medium', 'Medium (yellow)'),
                self::compound('soft', 'Soft (red)'),
                TextInput::make('source_url')
                    ->label('Source')
                    ->url()
                    ->maxLength(512)
                    ->helperText('Pirelli\'s press release or the FIA\'s Pirelli preview.')
                    ->columnSpanFull(),
            ]);
    }

    public static function roundLabel(Round $round): string
    {
        return "{$round->season->year} R{$round->round_number} {$round->name}";
    }

    public static function compound(string $field, string $label): Select
    {
        return Select::make($field)
            ->label($label)
            ->required()
            ->options(collect(range(TyreNomination::LowestCompound, TyreNomination::HighestCompound))->mapWithKeys(fn (int $number) => [$number => "C{$number}"])->all())
            ->rules([fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                if (! TyreNomination::isValidSet((int) $get('hard'), (int) $get('medium'), (int) $get('soft'))) {
                    $fail('Three different compounds, the hard one the hardest (lowest C-number) and the soft one the softest.');
                }
            }]);
    }
}
