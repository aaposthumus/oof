@include('filament.rounds.styles')

<div>
    @if ($drivers === [])
        <p class="oof-muted">No achievement awards for this round yet.</p>
    @else
        @foreach ($drivers as $driver)
            <div class="oof-details">
                <h3 class="oof-heading">{{ $driver['driver'] }}</h3>
                <ul>
                    @foreach ($driver['stamps'] as $stamp)
                        <li @class(['oof-muted' => $stamp['icon']]) @style(['font-size: 0.75rem' => $stamp['icon']])>
                            <strong>{{ $stamp['tier'] }}</strong>
                            <a href="{{ $stamp['url'] }}" class="underline">{{ $stamp['title'] }}</a>
                            · {{ $stamp['session'] }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    @endif
</div>
