<div class="oof-round-jump">
    <x-filament::input.wrapper>
        <x-filament::input.select wire:model.live="jumpToRound" aria-label="Go to round">
            @foreach ($this->roundJumpOptions() as $season => $rounds)
                <optgroup label="{{ $season }}">
                    @foreach ($rounds as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </x-filament::input.select>
    </x-filament::input.wrapper>
</div>
