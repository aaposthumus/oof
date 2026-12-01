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
                            @if ($stamp['tier'] !== '')
                                <strong>{{ $stamp['tier'] }}</strong>
                            @endif
                            <a href="{{ $stamp['url'] }}" class="underline">{{ $stamp['title'] }}</a>
                            @if ($stamp['recipient'])
                                · {{ $stamp['recipient'] }}
                            @endif
                            @if ($stamp['session'] !== '')
                                · {{ $stamp['session'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    @endif
</div>
