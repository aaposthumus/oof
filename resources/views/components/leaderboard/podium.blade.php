{{--
    The OOFscore podium: the first three on cardboard steps, second on the
    left, first in the middle (tallest), third on the right. Each card
    shows the driver's identity portrait in his team colour, his nickname
    on tape, number, move and OOFscore; the step shows his place. Nothing
    before round 1.
--}}
@props(['board', 'eager' => false])

@php
    use App\Support\Leaderboard\LeaderboardRow;

    $podium = $board->podium();
@endphp

@if ($podium->isNotEmpty())
    <section {{ $attributes->class(['leaderboard-podium']) }} aria-label="Podium">
        <ol class="leaderboard-podium__steps">
            @foreach ($podium as $slot => $row)
                @php($driver = $row->driver)
                <li class="leaderboard-podium__slot leaderboard-podium__slot--{{ $slot + 1 }}" style="--row-colour: {{ $driver->colour() }}">
                    <div @class(['leaderboard-podium__card', 'leaderboard-podium__card--hidden' => $driver->hidden()])>
                        <span class="leaderboard-podium__bar" aria-hidden="true"></span>
                        <span class="leaderboard-podium__portrait">
                            @if ($driver->hidden())
                                <x-silhouette class="leaderboard-podium__image" />
                            @else
                                <x-art :image="$driver->character" :width="400" sizes="(width >= 80rem) 320px, 30vw" :alt="''" :eager="$eager" class="leaderboard-podium__image" />
                            @endif
                        </span>
                        @if ($driver->url())
                            <a href="{{ $driver->url() }}" class="leaderboard-podium__name">{{ $driver->label() }}</a>
                        @else
                            <span class="leaderboard-podium__name">{{ $driver->label() }}</span>
                        @endif
                        <span class="leaderboard-podium__meta">
                            <span class="leaderboard-podium__number-move">
                                @if (! $driver->hidden() && $driver->number() !== null)
                                    <x-roundel :number="$driver->number()" size="xs" class="leaderboard-podium__number" />
                                @endif
                                <x-leaderboard.movement :row="$row" long />
                            </span>
                            <span class="leaderboard-podium__score">
                                <span class="leaderboard-podium__points">{{ LeaderboardRow::formatPoints($row->points) }}</span>
                                <span class="leaderboard-podium__unit">OOFscore</span>
                            </span>
                        </span>
                    </div>
                    <span class="leaderboard-podium__step" aria-hidden="true"><span class="leaderboard-podium__place">{{ $row->position }}</span></span>
                    <span class="sr-only">Position {{ $row->position }}</span>
                </li>
            @endforeach
        </ol>
        <span class="leaderboard-podium__base" aria-hidden="true"></span>
    </section>
@endif
