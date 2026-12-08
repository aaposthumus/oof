<?php

namespace App\Achievements;

use App\Achievements\Support\ClassifiedMessage;
use App\Achievements\Support\IncidentThread;
use App\Achievements\Support\IncidentThreads;
use App\Achievements\Support\StartingPositionRulings;
use App\Enums\SessionType;
use App\Models\DriverEntry;
use App\Models\LapTime;
use App\Models\PitLaneVisit;
use App\Models\PitStop;
use App\Models\Position;
use App\Models\RaceControlMessage;
use App\Models\RaceSession;
use App\Models\SessionLap;
use App\Models\StartingGridSlot;
use App\RaceControl\MessageClassifier;
use App\RaceControl\MessageType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Everything the fact providers and triggers read about one session, loaded once and shared.
 */
class SessionData
{
    /**
     * @var Collection<int, ClassifiedMessage>|null
     */
    private ?Collection $messages = null;

    /**
     * @var list<IncidentThread>|null
     */
    private ?array $threads = null;

    /**
     * @var array<string, Collection<int, mixed>>
     */
    private array $loaded = [];

    /**
     * Other sessions of the round by type value, null where the round has none.
     *
     * @var array<string, self|null>
     */
    private array $siblings = [];

    /**
     * @param  Collection<int, DriverEntry>  $entries  Keyed by ID
     */
    public function __construct(
        public readonly RaceSession $session,
        public readonly Collection $entries,
        private readonly MessageClassifier $classifier,
    ) {}

    public static function load(RaceSession $session, MessageClassifier $classifier): self
    {
        $session->loadMissing(['round.season', 'openF1Session']);

        $entries = $session->driverEntries()
            ->with(['driver', 'seasonTeam', 'result', 'qualifyingResult', 'practiceResult'])
            ->get()
            ->keyBy('id');

        return new self($session, $entries, $classifier);
    }

    public function type(): SessionType
    {
        return $this->session->type;
    }

    /**
     * The round's short name, with the session type unless it is the Grand
     * Prix: "Canada", "Canada sprint".
     */
    public function shortName(): string
    {
        $name = $this->session->round->short_name;

        return $this->type() === SessionType::Race ? $name : $name.' '.mb_strtolower($this->type()->label());
    }

    public function year(): int
    {
        return $this->session->round->season->year;
    }

    /**
     * A driver entry of this session or, for a weekend award built from
     * several sessions, of another session of the round.
     */
    public function entry(?int $entryId): ?DriverEntry
    {
        if ($entryId === null) {
            return null;
        }

        return $this->entries->get($entryId) ?? $this->roundEntries()->get($entryId);
    }

    /**
     * Every driver entry of the round, keyed by ID.
     *
     * @return Collection<int, DriverEntry>
     */
    private function roundEntries(): Collection
    {
        return $this->loaded['round_entries'] ??= DriverEntry::query()
            ->whereHas('raceSession', fn ($query) => $query->where('round_id', $this->session->round_id))
            ->with(['driver', 'seasonTeam', 'result', 'qualifyingResult', 'practiceResult'])
            ->get()
            ->keyBy('id');
    }

    /**
     * This driver's entry in this session, if they took part.
     */
    public function entryOfDriver(int $driverId): ?DriverEntry
    {
        return $this->entries->first(fn (DriverEntry $entry) => $entry->driver_id === $driverId);
    }

    /**
     * Entries with a race or sprint result row.
     *
     * @return Collection<int, DriverEntry>
     */
    public function resultEntries(): Collection
    {
        return $this->entries->filter(fn (DriverEntry $entry) => $entry->result !== null);
    }

    /**
     * Cars the engine leaves out of every achievement (Phase 11b, D8 and D9):
     * a driver who drove more than one car in the session is judged on their
     * best one (best classified position, else most laps), so the car they
     * left gets nothing; and before achievements.plain_withdrawals_from an
     * entry that only "Withdrew" never took part (a withdrawal whose status
     * names a failure still did not start).
     *
     * @return list<int>
     */
    public function setAsideEntryIds(): array
    {
        return $this->loaded['set_aside'] ??= collect($this->leftCarEntryIds())
            ->concat($this->withdrawnEntryIds())
            ->unique()
            ->values()
            ->all();
    }

    /**
     * D8: the cars a driver left for another car in the session (judged on
     * the best one: best classified position, else most laps).
     *
     * @return list<int>
     */
    public function leftCarEntryIds(): array
    {
        return $this->loaded['left_cars'] ??= $this->resultEntries()
            ->groupBy('driver_id')
            ->flatMap(fn (Collection $cars) => $cars
                ->sortBy(fn (DriverEntry $entry) => [$entry->result->position ?? PHP_INT_MAX, -((int) $entry->result->laps_completed), $entry->id])
                ->skip(1))
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * D9: before achievements.plain_withdrawals_from, entries that only
     * "Withdrew" and never took part.
     *
     * @return list<int>
     */
    public function withdrawnEntryIds(): array
    {
        return $this->loaded['withdrawn'] ??= $this->resultEntries()
            ->filter(fn (DriverEntry $entry) => $this->year() < (int) config('achievements.plain_withdrawals_from')
                && $entry->result->position_text === 'W'
                && $entry->result->status === 'Withdrew')
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * The session's race control messages in the order they were issued.
     *
     * @return Collection<int, ClassifiedMessage>
     */
    public function messages(): Collection
    {
        if ($this->messages !== null) {
            return $this->messages;
        }

        $phase = null;

        // A message without a qualifying phase falls in the phase of the last message that had one.
        return $this->messages = RaceControlMessage::query()
            ->where('race_session_id', $this->session->id)
            ->with('involvedEntries:id')
            ->orderBy('issued_at')
            ->orderBy('id')
            ->get()
            ->map(function (RaceControlMessage $message) use (&$phase) {
                $phase = $message->qualifying_phase ?? $phase;

                $entryIds = $message->involvedEntries->pluck('id')->all();

                return new ClassifiedMessage(
                    $message,
                    StartingPositionRulings::apply($this->classifier->classify($message->message, $message->flag), $entryIds, $this),
                    $entryIds,
                    $phase,
                );
            });
    }

    /**
     * @return Collection<int, ClassifiedMessage>
     */
    public function messagesOfType(MessageType ...$types): Collection
    {
        return $this->messages()->filter(fn (ClassifiedMessage $message) => $message->is(...$types))->values();
    }

    /**
     * @return list<IncidentThread>
     */
    public function threads(): array
    {
        return $this->threads ??= IncidentThreads::build($this->messages());
    }

    /**
     * @return Collection<int, SessionLap>
     */
    public function laps(): Collection
    {
        return $this->loaded['laps'] ??= SessionLap::query()->where('race_session_id', $this->session->id)->orderBy('lap_number')->get();
    }

    /**
     * Jolpica's lap times of the session's cars (races only, from 1996): the
     * position at the end of each lap.
     *
     * @return Collection<int, LapTime>
     */
    public function lapTimes(): Collection
    {
        return $this->loaded['lap_times'] ??= LapTime::query()->whereIn('driver_entry_id', $this->entries->pluck('id'))->orderBy('lap')->get();
    }

    /**
     * OpenF1's starting grid, kept on a qualifying or sprint qualifying
     * session (refetched before the race, so grid penalties are in), by
     * position. Pit lane starts decided on race day are not in it.
     *
     * @return Collection<int, StartingGridSlot>
     */
    public function startingGrid(): Collection
    {
        return $this->loaded['starting_grid'] ??= StartingGridSlot::query()->where('race_session_id', $this->session->id)->orderBy('position')->get();
    }

    /**
     * Jolpica's pit stops of the session's cars (Grands Prix only, from
     * 2011), by lap: the lap and the time from pit entry to pit exit.
     *
     * @return Collection<int, PitStop>
     */
    public function pitStops(): Collection
    {
        return $this->loaded['pit_stops'] ??= PitStop::query()->whereIn('driver_entry_id', $this->entries->keys())->orderBy('lap')->orderBy('stop')->get();
    }

    /**
     * @return Collection<int, PitLaneVisit>
     */
    public function pitVisits(): Collection
    {
        return $this->loaded['pit'] ??= PitLaneVisit::query()->where('race_session_id', $this->session->id)->orderBy('entered_at')->get();
    }

    /**
     * @return Collection<int, Position>
     */
    public function positions(): Collection
    {
        return $this->loaded['positions'] ??= Position::query()->where('race_session_id', $this->session->id)->orderBy('recorded_at')->get();
    }

    /**
     * Entries of drivers who race this weekend, so practice-only drivers and
     * FP1 rookies are left out.
     *
     * @return Collection<int, DriverEntry>
     */
    public function raceDriverEntries(): Collection
    {
        $raceDrivers = $this->loaded['race_drivers'] ??= DriverEntry::query()
            ->whereHas('raceSession', fn ($query) => $query->where('round_id', $this->session->round_id)->whereIn('type', [SessionType::Race, SessionType::Sprint]))
            ->pluck('driver_id')
            ->unique()
            ->values();

        return $this->entries->filter(fn (DriverEntry $entry) => $raceDrivers->contains($entry->driver_id));
    }

    /**
     * Another session of the same round, if it exists. Loaded once, so its
     * facts are built once too.
     */
    public function roundSession(SessionType $type): ?self
    {
        if ($type === $this->type()) {
            return $this;
        }

        if (! array_key_exists($type->value, $this->siblings)) {
            $session = RaceSession::query()->where('round_id', $this->session->round_id)->where('type', $type)->first();
            $this->siblings[$type->value] = $session === null ? null : self::load($session, $this->classifier);
        }

        return $this->siblings[$type->value];
    }

    /**
     * The round's sessions of these types that exist, in weekend order.
     *
     * @param  list<SessionType>  $types
     * @return Collection<int, self>
     */
    public function weekendSessions(array $types): Collection
    {
        return collect($types)
            ->sortBy(fn (SessionType $type) => $type->weekendOrder())
            ->map(fn (SessionType $type) => $this->roundSession($type))
            ->filter()
            ->values();
    }

    /**
     * When the session ended: OpenF1's end time, or else its scheduled start plus three hours.
     */
    public function endsAt(): CarbonImmutable
    {
        return $this->session->endsAt();
    }

    /**
     * Whether the stewards are done: the results are in and enough time has passed.
     */
    public function isFinal(CarbonImmutable $now): bool
    {
        $hasResults = match (true) {
            in_array($this->type(), [SessionType::Race, SessionType::Sprint], true) => $this->resultEntries()->isNotEmpty(),
            in_array($this->type(), [SessionType::Qualifying, SessionType::SprintQualifying], true) => $this->entries->contains(fn (DriverEntry $entry) => $entry->qualifyingResult !== null),
            default => true,
        };

        return $hasResults && $this->finalAt()->lessThanOrEqualTo($now);
    }

    /**
     * When the wait for late stewards' decisions is over, which differs per session type.
     */
    public function finalAt(): CarbonImmutable
    {
        return $this->endsAt()->addHours((int) config("achievements.final_after_hours.{$this->type()->value}"));
    }
}
