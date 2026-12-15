<?php

namespace App\Filament\Resources\Seasons\RelationManagers;

use App\Models\SeasonTeam;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The season's teams and their colour on the site (headshot rings,
 * leaderboard bars): OpenF1's colour, muted, unless one is set by hand here.
 */
class TeamsRelationManager extends RelationManager
{
    protected static string $relationship = 'seasonTeams';

    protected static ?string $title = 'Teams';

    /**
     * The season page is a view page; the colour set by hand is editable on it.
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ColorPicker::make('colour_override')
                    ->label('Colour set by hand')
                    ->helperText('Takes precedence over OpenF1\'s colour, shown as it is (not muted). Leave empty to use OpenF1\'s colour.')
                    ->regex('/^#[0-9a-fA-F]{6}$/')
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state === null || $state === '' ? null : strtoupper($state)),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Team'),
                ColorColumn::make('shown')
                    ->label('On the site')
                    ->state(fn (SeasonTeam $record): ?string => $record->colour()),
                ColorColumn::make('openf1_colour')->label('OpenF1'),
                TextColumn::make('colour_override')
                    ->label('Set by hand')
                    ->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make()->label('Colour'),
            ]);
    }
}
