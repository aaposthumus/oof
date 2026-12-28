{{--
    A career ranking in the leaderboard's compact rows: place (gold for
    first), headshot, nickname and number, the seasons it was scored in
    and the total. Each row links to the driver's page for the latest of
    those seasons. Rows are App\Support\History\CareerRow.
--}}
@props(['rows', 'unit'])

<div {{ $attributes->class(['leaderboard-table', 'leaderboard-table--compact']) }}>
    <div class="leaderboard-table__head" aria-hidden="true">
        <span class="leaderboard-table__pos">Pos</span>
        <span class="leaderboard-table__driver">Driver</span>
        <span class="leaderboard-table__count">Seasons</span>
        <span class="leaderboard-table__count leaderboard-table__count--score is-sorted">{{ Str::title(Str::plural($unit)) }}</span>
    </div>

    <ol class="leaderboard-table__rows">
        @foreach ($rows as $row)
            @php($driver = $row->driver)
            <li class="leaderboard-row" style="--row-colour: {{ $driver->colour() }}" data-career-row="{{ $driver->driver->id }}">
                <span class="leaderboard-row__place">
                    <span @class(['leaderboard-row__position', 'is-first' => $row->position === 1])><span class="sr-only">Position </span>{{ $row->position }}</span>
                </span>

                <x-headshot :earner="$driver->earner" size="sm" class="leaderboard-row__headshot" />

                <span class="leaderboard-row__who">
                    <span class="leaderboard-row__identity">
                        <span class="leaderboard-row__name-line">
                            @if ($driver->url())
                                <x-nickname as="a" :name="$driver->label()" href="{{ $driver->url() }}" class="leaderboard-row__name" />
                            @else
                                <x-nickname :name="$driver->label()" class="leaderboard-row__name" />
                            @endif
                            @if (! $driver->hidden() && $driver->number() !== null)
                                <x-roundel :number="$driver->number()" size="xs" class="leaderboard-row__number" />
                            @endif
                        </span>
                        <x-team-label :name="$row->teamPunName" />
                    </span>

                    <span class="leaderboard-row__counts">
                        <span class="leaderboard-row__count">{{ $row->seasons }}<span class="leaderboard-row__unit"> {{ Str::plural('season', $row->seasons) }}</span></span>
                    </span>
                </span>

                <span class="leaderboard-row__score is-sorted">{{ $row->total }}<span class="sr-only"> {{ Str::plural($unit, $row->total) }}</span></span>
            </li>
        @endforeach
    </ol>
</div>
