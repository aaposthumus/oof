<?php

namespace App\Filament\Resources\Seasons\RelationManagers;

use App\Models\SeasonTeam;
use App\Support\TeamColour;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The season's teams, their pun names (what visitors see instead of the
 * real name) and their colours on the site (headshot rings,
 * leaderboard bars): OpenF1's colour, muted, unless one is set by hand here;
 * the second colour where the team colour is near-white on the cream page,
 * or the team colour darkened to 3:1. "On the site" and "Why" show which.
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
                TextInput::make('pun_name')
                    ->label('Pun name')
                    ->maxLength(255)
                    ->helperText('What visitors see instead of the real team name, also in the generated headlines. Empty: the team shows as its drivers\' nicknames.'),
                self::colourField('colour_override')
                    ->label('Colour set by hand')
                    ->helperText('Takes precedence over OpenF1\'s colour, shown as it is (not muted). Leave empty to use OpenF1\'s colour.'),
                self::colourField('secondary_colour_override')
                    ->label('Second colour')
                    ->helperText('Used for rings and bars when the team colour is near-white (under 1.5:1 contrast against the cream page); darkened to 3:1 if needed.'),
            ]);
    }

    /**
     * Which rule chose the colour on the site, with the team colour's
     * contrast against the cream page: "Team colour 4.2:1", "Near-white
     * (1.0:1): second colour", "Near-white (1.0:1): second colour, darkened",
     * "Darkened to 3:1 (team colour 2.2:1)".
     */
    public static function rule(SeasonTeam $team): ?string
    {
        $page = $team->pageColour();

        if ($page === null) {
            return null;
        }

        $teamContrast = number_format(TeamColour::contrast($team->colour()), 1).':1';

        return match ($page['rule']) {
            TeamColour::RULE_SECOND => "Near-white ({$teamContrast}): second colour",
            TeamColour::RULE_SECOND_DARKENED => "Near-white ({$teamContrast}): second colour, darkened",
            TeamColour::RULE_DARKENED => "Darkened to 3:1 (team colour {$teamContrast})",
            default => "Team colour {$teamContrast}",
        };
    }

    private static function colourField(string $name): ColorPicker
    {
        return ColorPicker::make($name)
            ->regex('/^#[0-9a-fA-F]{6}$/')
            ->dehydrateStateUsing(fn (?string $state): ?string => $state === null || $state === '' ? null : strtoupper($state));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Team'),
                TextColumn::make('pun_name')->label('Pun name')->placeholder('None: drivers shown'),
                ColorColumn::make('used')
                    ->label('On the site')
                    ->tooltip('Rings and bars')
                    ->state(fn (SeasonTeam $record): ?string => $record->pageColour()['colour'] ?? null),
                TextColumn::make('rule')
                    ->label('Why')
                    ->state(fn (SeasonTeam $record): ?string => self::rule($record))
                    ->badge()
                    ->color(fn (SeasonTeam $record): string => ($record->pageColour()['rule'] ?? TeamColour::RULE_TEAM) === TeamColour::RULE_TEAM ? 'gray' : 'warning')
                    ->placeholder('No colour'),
                ColorColumn::make('team_colour')
                    ->label('Team colour')
                    ->state(fn (SeasonTeam $record): ?string => $record->colour()),
                ColorColumn::make('openf1_colour')->label('OpenF1'),
                TextColumn::make('colour_override')
                    ->label('Set by hand')
                    ->placeholder('—'),
                TextColumn::make('secondary_colour_override')
                    ->label('Second colour')
                    ->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make()->label('Edit'),
            ]);
    }
}
