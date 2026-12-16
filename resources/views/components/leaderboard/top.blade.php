{{--
    The top of a season's leaderboard, for other pages (the home page's top
    5): the OOFscore podium and the first rows in OOFscore order, with an
    optional link to the full leaderboard.

    <x-leaderboard.top :board="Leaderboard::for($year, $season)" :rows="5" :more="Leaderboard::url($year)" />
--}}
@props(['board', 'rows' => 5, 'more' => null])

<div {{ $attributes->class(['leaderboard-top']) }}>
    <x-leaderboard.podium :board="$board" />

    <x-leaderboard.table :rows="$board->top($rows)" class="leaderboard-top__table" />

    @if ($more)
        <a href="{{ $more }}" class="race-link leaderboard-top__more">Full leaderboard →</a>
    @endif
</div>
