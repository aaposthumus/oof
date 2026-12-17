<?php

namespace App\Models;

use App\Enums\NicknameStatus;
use App\Enums\RecipientType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A driver is his Jolpica driverId, never his racing number: numbers change
 * between seasons and are reused. permanent_number is Jolpica's current one,
 * for reference only; the number raced lives on driver_entries, a season's
 * number on season_drivers (see numberIn()).
 */
#[Fillable(['jolpica_driver_id', 'given_name', 'family_name', 'code', 'permanent_number', 'date_of_birth', 'nationality', 'wikipedia_url', 'reveal_at', 'reveal_reel_posted_at'])]
class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'reveal_at' => 'datetime',
            'reveal_reel_posted_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<DriverEntry, $this>
     */
    public function driverEntries(): HasMany
    {
        return $this->hasMany(DriverEntry::class);
    }

    /**
     * @return HasMany<SeasonDriver, $this>
     */
    public function seasonDrivers(): HasMany
    {
        return $this->hasMany(SeasonDriver::class);
    }

    /**
     * The driver's own awards (see AchievementAward::forDriver()).
     *
     * @return HasMany<AchievementAward, $this>
     */
    public function awards(): HasMany
    {
        return $this->hasMany(AchievementAward::class)->where('recipient_type', RecipientType::Driver);
    }

    /**
     * Every stage of the driver's nickname, planned ones included.
     *
     * @return HasMany<DriverNickname, $this>
     */
    public function nicknames(): HasMany
    {
        return $this->hasMany(DriverNickname::class)->orderBy('stage');
    }

    /**
     * The nickname in use on a date (today by default): an award keeps the
     * stage of its own date after an evolution, and follows a correction.
     */
    public function nicknameOn(?CarbonInterface $date = null): ?DriverNickname
    {
        $date ??= now();

        return $this->nicknames->sortByDesc('stage')->first(fn (DriverNickname $nickname) => $nickname->wasInUseOn($date));
    }

    /**
     * When the driver is revealed on the site: when his reveal Reel was
     * published, else the reveal time set in the CMS; null when neither is
     * set, which counts as revealed (the archive, local work).
     */
    public function revealsAt(): ?CarbonImmutable
    {
        $moment = $this->reveal_reel_posted_at ?? $this->reveal_at;

        return $moment === null ? null : CarbonImmutable::parse($moment);
    }

    /**
     * Until revealed, the driver is hidden everywhere on the site: a
     * silhouette, "???", no number, and no driver page.
     */
    public function isRevealed(?CarbonInterface $now = null): bool
    {
        $revealsAt = $this->revealsAt();

        return $revealsAt === null || $revealsAt->lte($now ?? now());
    }

    /**
     * The nickname in use today, else the latest one that has been in use
     * (never a planned next stage).
     */
    public function currentNickname(): ?DriverNickname
    {
        return $this->nicknameOn(now())
            ?? $this->nicknames->where('status', '!=', NicknameStatus::Planned)->sortByDesc('stage')->first();
    }

    /**
     * The number he raced in a season (his latest season when none is
     * given): his usual number on the season's roster, else the number of
     * his latest entry that season. Null when he had no entry.
     */
    public function numberIn(?int $year = null): ?int
    {
        $usual = $this->seasonDrivers()
            ->join('seasons', 'seasons.id', '=', 'season_drivers.season_id')
            ->when($year !== null, fn ($query) => $query->where('seasons.year', $year))
            ->whereNotNull('season_drivers.usual_number')
            ->orderByDesc('seasons.year')
            ->orderByDesc('season_drivers.last_round_number')
            ->value('season_drivers.usual_number');

        return $usual ?? $this->driverEntries()
            ->join('race_sessions', 'race_sessions.id', '=', 'driver_entries.race_session_id')
            ->join('rounds', 'rounds.id', '=', 'race_sessions.round_id')
            ->join('seasons', 'seasons.id', '=', 'rounds.season_id')
            ->when($year !== null, fn ($query) => $query->where('seasons.year', $year))
            ->whereNotNull('driver_entries.car_number')
            ->orderByDesc('seasons.year')
            ->orderByDesc('rounds.round_number')
            ->value('driver_entries.car_number');
    }

    /**
     * The driver page's slug: the current nickname in lower case
     * (/cast/outlawson), or a stable placeholder until he has one.
     */
    public function castSlug(): string
    {
        $nickname = $this->currentNickname();

        return $nickname === null ? "driver-{$this->id}" : self::slugOf($nickname->nickname);
    }

    public static function slugOf(string $nickname): string
    {
        return Str::lower(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($nickname)));
    }
}
