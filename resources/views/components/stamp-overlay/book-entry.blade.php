{{--
    One stamp's overlay content in the Stamp Book, kept in a <template>
    until it is opened: the stamp, how it's earned, who has it most this
    season and every time it was earned (who, race, date). Only for
    unlocked spots. The spot is an App\Support\StampBook\BookSpot.
--}}
@props(['spot', 'year', 'isArchive' => false, 'mostShown' => 5])

@php
    $stamp = $spot->stamp;
    $when = $isArchive ? 'in '.$year : 'this season';
    $owners = $spot->ownerNoun();
@endphp

<template id="{{ $spot->templateId() }}">
    <div class="stamp-sheet stamp-sheet--book">
        <div class="book-sheet__summary">
            <x-stamp :stamp="$stamp" size="lg" class="book-sheet__stamp" />

            <div class="book-sheet__head">
                <div class="stamp-badges">
                    @if ($stamp['tier'])
                        <span class="stamp-badge stamp-badge--{{ $stamp['tier'] }}">{{ ucfirst($stamp['tier']) }}</span>
                    @endif
                    <span class="stamp-badge stamp-badge--shelf-{{ $stamp['shelf'] }}">{{ ['oof' => 'oof', 'glory' => 'glory', 'safety_car' => 'Safety Car'][$stamp['shelf']] ?? $stamp['shelf'] }}</span>
                </div>
                <h2 class="stamp-sheet__name book-sheet__name">{{ $stamp['name'] }}</h2>
                <p class="book-sheet__tally">
                    <span class="book-sheet__tally-long">Earned {{ $spot->count() }} {{ Str::plural('time', $spot->count()) }}{{ $owners ? ' by '.$owners : '' }} {{ $when }}</span>
                    <span class="book-sheet__tally-short" aria-hidden="true">{{ $spot->count() }}×{{ $owners ? ' by '.$owners : '' }}</span>
                </p>
            </div>

            @if ($stamp['description'])
                <div class="book-sheet__how">
                    <h3 class="book-sheet__label">How it's earned</h3>
                    <p class="book-sheet__description">{{ $stamp['description'] }}</p>
                </div>
            @endif
        </div>

        <div class="book-sheet__lists">
            <div class="book-sheet__most">
                <h3 class="book-sheet__label">Who has it most</h3>
                <ol class="book-most">
                    @foreach ($spot->owners()->take($mostShown) as $owner)
                        <li class="book-most__row">
                            <x-roundel :number="$owner['rank']" size="sm" :gold="$owner['rank'] === 1" class="book-most__rank" />
                            <x-headshot :earner="$owner['earner']" size="sm" class="book-most__headshot" />
                            @if ($owner['earner']->url)
                                <a href="{{ $owner['earner']->url }}" class="book-most__name">{{ $owner['earner']->label }}</a>
                            @else
                                <span class="book-most__name">{{ $owner['earner']->label }}</span>
                            @endif
                            <span class="book-most__times">×{{ $owner['times'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="book-sheet__every">
                <h3 class="book-sheet__label">Every time it was earned</h3>
                <ul class="book-earnings">
                    @foreach ($spot->earnings() as $earning)
                        <li class="book-earnings__row">
                            <x-headshot :earner="$earning['earner']" size="xs" class="book-earnings__headshot" />
                            <span class="book-earnings__who">{{ $earning['earner']->label }}</span>
                            <span class="book-earnings__place">{{ $earning['place'] }}</span>
                            <span class="book-earnings__date">
                                <span class="book-earnings__date-long">{{ $earning['award']->occurred_on?->format('j F Y') }}</span>
                                <span class="book-earnings__date-short" aria-hidden="true">{{ $earning['award']->occurred_on?->format('j M') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</template>
