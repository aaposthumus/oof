{{--
    The top of a season's leaderboard, for other pages (the home page's top
    5): the OOFscore podium (unless podium is false) and the first rows in
    OOFscore order, with an optional link to the full leaderboard. Compact
    rows show the stamps and the OOFscore only.

    <x-leaderboard.top :board="Leaderboard::for($year, $season)" :rows="5" :more="Leaderboard::url($year)" />
--}}
@props(['board', 'rows' => 5, 'more' => null, 'podium' => true, 'compact' => false])

<div {{ $attributes->class(['leaderboard-top']) }}>
    @if ($podium)
        <x-leaderboard.podium :board="$board" />
    @endif

    <x-leaderboard.table :rows="$board->top($rows)" :compact="$compact" class="leaderboard-top__table" />

    @if ($more)
        <a href="{{ $more }}" class="race-link leaderboard-top__more">Full leaderboard →</a>
    @endif
</div>
