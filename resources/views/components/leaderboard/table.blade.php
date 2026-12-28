{{--
    Leaderboard rows: OOFscore position (gold for first, "–" without one),
    move since the previous round, headshot, nickname and number, stamps,
    glorious, oofs and OOFscore (compact: stamps and OOFscore only). The sorted column is highlighted. Desktop
    shows the counts as columns under a header; mobile as a line under the
    name. Each row links to the driver's page for the season; a driver not
    yet revealed shows as a silhouette and "???", without a link.
--}}
@props(['rows', 'sort' => \App\Enums\LeaderboardSort::OofScore, 'compact' => false])

@php
    use App\Enums\LeaderboardSort;
    use App\Support\Leaderboard\LeaderboardRow;

    $counts = [
        [LeaderboardSort::Stamps, 'stamps', fn (LeaderboardRow $row): int => $row->stamps()],
        [LeaderboardSort::Glorious, 'glorious', fn (LeaderboardRow $row): int => $row->glorious],
        [LeaderboardSort::Oofs, 'oofs', fn (LeaderboardRow $row): int => $row->oofs],
    ];

    if ($compact) {
        $counts = array_slice($counts, 0, 1);
    }
@endphp

<div {{ $attributes->class(['leaderboard-table', 'leaderboard-table--compact' => $compact]) }}>
    <div class="leaderboard-table__head" aria-hidden="true">
        <span class="leaderboard-table__pos">Pos</span>
        <span class="leaderboard-table__driver">Driver</span>
        @foreach ($counts as [$column, $unit])
            <span @class(['leaderboard-table__count', 'is-sorted' => $sort === $column])>{{ $column->label() }}</span>
        @endforeach
        <span @class(['leaderboard-table__count', 'leaderboard-table__count--score', 'is-sorted' => $sort === LeaderboardSort::OofScore])>OOFscore</span>
    </div>

    <ol class="leaderboard-table__rows">
        @foreach ($rows as $row)
            @php($driver = $row->driver)
            <li class="leaderboard-row" style="--row-colour: {{ $driver->colour() }}" data-leaderboard-row="{{ $driver->driver->id }}">
                <span class="leaderboard-row__place">
                    <span @class(['leaderboard-row__position', 'is-first' => $row->position === 1])>
                        @if ($row->isRanked())
                            <span class="sr-only">Position </span>{{ $row->position }}
                        @else
                            <span aria-hidden="true">–</span><span class="sr-only">No position yet</span>
                        @endif
                    </span>
                    <x-leaderboard.movement :row="$row" class="leaderboard-row__move" />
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
                        <x-team-label :name="$driver->teamPunName" />
                    </span>

                    <span class="leaderboard-row__counts">
                        @foreach ($counts as [$column, $unit, $value])
                            <span @class(['leaderboard-row__count', 'is-sorted' => $sort === $column])>{{ $value($row) }}<span class="leaderboard-row__unit"> {{ $unit }}</span></span>
                        @endforeach
                    </span>
                </span>

                <span @class(['leaderboard-row__score', 'is-sorted' => $sort === LeaderboardSort::OofScore])>{{ $row->points }}<span class="sr-only"> OOFscore</span></span>
            </li>
        @endforeach
    </ol>
</div>
