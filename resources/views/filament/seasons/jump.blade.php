<div>
    <x-filament::input.wrapper>
        <x-filament::input.select wire:model.live="jumpToSeason" aria-label="Go to season">
            @foreach ($this->seasonJumpOptions() as $id => $year)
                <option value="{{ $id }}">{{ $year }}</option>
            @endforeach
        </x-filament::input.select>
    </x-filament::input.wrapper>
</div>
