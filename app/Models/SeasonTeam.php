<?php

namespace App\Models;

use App\Enums\RecipientType;
use App\Support\TeamColour;
use Database\Factories\SeasonTeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['season_id', 'team_id', 'jolpica_constructor_id', 'name', 'nationality', 'colour_override', 'openf1_colour', 'secondary_colour_override'])]
class SeasonTeam extends Model
{
    /** @use HasFactory<SeasonTeamFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Season, $this>
     */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * The team's colour this season: the colour set by hand, else OpenF1's
     * colour muted to the paper palette, else null.
     */
    public function colour(): ?string
    {
        return $this->colour_override ?? ($this->openf1_colour === null ? null : TeamColour::mute($this->openf1_colour));
    }

    /**
     * The colour of the team's rings and bars on the cream page, and the
     * rule that chose it (TeamColour::forPage); null without a team colour.
     *
     * @return array{colour: string, rule: string, contrast: float}|null
     */
    public function pageColour(): ?array
    {
        $colour = $this->colour();

        return $colour === null ? null : TeamColour::forPage($colour, $this->secondary_colour_override);
    }

    /**
     * @return HasMany<DriverEntry, $this>
     */
    public function driverEntries(): HasMany
    {
        return $this->hasMany(DriverEntry::class);
    }

    /**
     * The team's own awards in this season (see AchievementAward::forSeasonTeam()).
     *
     * @return HasMany<AchievementAward, $this>
     */
    public function awards(): HasMany
    {
        return $this->hasMany(AchievementAward::class)->where('recipient_type', RecipientType::Team);
    }
}
