{{--
    One stamp's overlay content, kept in a <template> until it is opened.
    A locked stamp shows only "Locked until it's earned this season".
    Earnings: list of App\Support\Races\StampEarning (who, session, lap or corner).
--}}
@props(['id', 'stamp', 'earnings' => collect(), 'count' => null])

<template id="{{ $id }}">
    <div class="stamp-sheet">
        <x-stamp :stamp="$stamp" size="md" class="stamp-sheet__stamp" />

        @if ($stamp['locked'])
            <p class="stamp-sheet__locked">Locked until it's earned this season</p>
        @else
            <div class="stamp-sheet__head">
                <h2 class="stamp-sheet__name">{{ $stamp['name'] }}</h2>
                <div class="stamp-badges">
                    @if ($stamp['tier'])
                        <span class="stamp-badge stamp-badge--{{ $stamp['tier'] }}">{{ ucfirst($stamp['tier']) }}</span>
                    @endif
                    <span class="stamp-badge stamp-badge--shelf-{{ $stamp['shelf'] }}">{{ ['oof' => 'oof', 'glory' => 'glory', 'safety_car' => 'Safety Car'][$stamp['shelf']] ?? $stamp['shelf'] }}</span>
                </div>
                @if ($stamp['description'])
                    <p class="stamp-sheet__description">{{ $stamp['description'] }}</p>
                @endif
            </div>

            @if ($earnings->isNotEmpty())
                <h3 class="stamp-sheet__subtitle">Earned this weekend{{ $earnings->count() > 1 ? ' ×'.$earnings->count() : '' }}</h3>
                <ul class="stamp-sheet__earnings">
                    @foreach ($earnings as $earning)
                        <li class="stamp-sheet__earning">
                            <x-headshot :earner="$earning->earner" size="sm" />
                            @if ($earning->earner->url)
                                <a href="{{ $earning->earner->url }}" class="stamp-sheet__who">{{ $earning->earner->label }}</a>
                            @else
                                <span class="stamp-sheet__who">{{ $earning->earner->label }}</span>
                            @endif
                            <span class="stamp-sheet__when">{{ $earning->sessionLabel }}{{ $earning->where ? ' · '.$earning->where : '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</template>
