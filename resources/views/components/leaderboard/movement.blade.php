{{--
    A driver's move since the previous round: "▲2" (green), "▼1" (red),
    "–" when he held his place, "new" when he had no place before. Nothing
    without a previous round. Long: "▲2 places", for the podium.
--}}
@props(['row', 'long' => false])

@php
    $change = $row->change;
    $places = fn (int $count): string => $long ? $count.' '.Str::plural('place', $count) : (string) $count;
@endphp

@if ($change !== null)
    <span {{ $attributes->class(['leaderboard-move', 'leaderboard-move--up' => $change > 0, 'leaderboard-move--down' => $change < 0]) }}>
        @if ($change > 0)
            <span aria-hidden="true">▲{{ $places($change) }}</span><span class="sr-only">up {{ $change }} {{ Str::plural('place', $change) }}</span>
        @elseif ($change < 0)
            <span aria-hidden="true">▼{{ $places(-$change) }}</span><span class="sr-only">down {{ -$change }} {{ Str::plural('place', -$change) }}</span>
        @else
            <span aria-hidden="true">–</span><span class="sr-only">same place</span>
        @endif
    </span>
@elseif ($row->isNew)
    <span {{ $attributes->class(['leaderboard-move', 'leaderboard-move--new']) }}>new</span>
@endif
