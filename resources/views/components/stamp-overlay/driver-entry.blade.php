{{--
    One stamp's overlay content on a driver page, kept in a <template> until
    it is opened: how it's earned, then when and where this driver earned
    it and how many times. A locked stamp shows only "Locked until it's
    earned this season". The stamp is an App\Support\Cast\DriverStamp.
--}}
@props(['stamp', 'driverLabel'])

<template id="{{ $stamp->templateId() }}">
    <div class="stamp-sheet">
        <x-stamp :stamp="$stamp->stamp" size="md" class="stamp-sheet__stamp" />

        @if ($stamp->stamp['locked'])
            <p class="stamp-sheet__locked">Locked until it's earned this season</p>
        @else
            <div class="stamp-sheet__head">
                <h2 class="stamp-sheet__name">{{ $stamp->stamp['name'] }}</h2>
                <div class="stamp-badges">
                    @if ($stamp->stamp['tier'])
                        <span class="stamp-badge stamp-badge--{{ $stamp->stamp['tier'] }}">{{ ucfirst($stamp->stamp['tier']) }}</span>
                    @endif
                    <span class="stamp-badge stamp-badge--shelf-{{ $stamp->stamp['shelf'] }}">{{ ['oof' => 'oof', 'glory' => 'glory', 'safety_car' => 'Safety Car'][$stamp->stamp['shelf']] ?? $stamp->stamp['shelf'] }}</span>
                </div>
                @if ($stamp->stamp['description'])
                    <p class="stamp-sheet__description">{{ $stamp->stamp['description'] }}</p>
                @endif
            </div>

            <h3 class="stamp-sheet__subtitle">Earned by {{ $driverLabel }}{{ $stamp->count() > 1 ? ' · '.$stamp->count().'×' : '' }}</h3>
            <ul class="stamp-sheet__earnings">
                @foreach ($stamp->earnings() as $earning)
                    <li class="stamp-sheet__earning stamp-sheet__earning--plain">
                        <span class="stamp-sheet__who">{{ $earning['when'] }}</span>
                        @if ($earning['where'])
                            <span class="stamp-sheet__when">{{ $earning['where'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</template>
