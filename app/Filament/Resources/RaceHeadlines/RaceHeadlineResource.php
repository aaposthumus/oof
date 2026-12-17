<?php

namespace App\Filament\Resources\RaceHeadlines;

use App\Filament\Resources\RaceHeadlines\Pages\EditRaceHeadline;
use App\Filament\Resources\RaceHeadlines\Pages\ListRaceHeadlines;
use App\Filament\Resources\RaceHeadlines\Schemas\RaceHeadlineForm;
use App\Filament\Resources\RaceHeadlines\Tables\RaceHeadlinesTable;
use App\Models\RaceHeadline;
use App\Support\Races\TrackTime;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * The generated race headlines, per race a preview and an outcome: what
 * Claude wrote, the hand edit that wins over it, and the facts it was
 * written from. New ones come from oof:headlines or the round page.
 */
class RaceHeadlineResource extends Resource
{
    protected static ?string $model = RaceHeadline::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $navigationLabel = 'Race headlines';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return RaceHeadlineForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RaceHeadlinesTable::configure($table);
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof RaceHeadline
            ? "{$record->round->season->year} round {$record->round->round_number}, ".TrackTime::place($record->round).": {$record->kind->value}"
            : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRaceHeadlines::route('/'),
            'edit' => EditRaceHeadline::route('/{record}/edit'),
        ];
    }
}
