<?php

namespace App\Models;

use App\Enums\RecipientType;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The lasting identity of a team across renames (e.g. Sauber → Audi).
 * pun_name, when set, is the only name the generated headlines may use
 * for the team: they never name a real team.
 */
#[Fillable(['slug', 'name', 'pun_name'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    /**
     * @return HasMany<SeasonTeam, $this>
     */
    public function seasonTeams(): HasMany
    {
        return $this->hasMany(SeasonTeam::class);
    }

    /**
     * The team's own awards, under every name (see AchievementAward::forTeam()).
     * Its drivers' awards are not among them.
     *
     * @return HasMany<AchievementAward, $this>
     */
    public function awards(): HasMany
    {
        return $this->hasMany(AchievementAward::class)->where('recipient_type', RecipientType::Team);
    }
}
