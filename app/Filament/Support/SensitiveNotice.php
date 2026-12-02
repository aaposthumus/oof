<?php

namespace App\Filament\Support;

use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

/**
 * The red box shown first on any screen about a sensitive moment, so the
 * note cannot be missed.
 */
class SensitiveNotice
{
    /**
     * @param  Closure(mixed): bool  $isVisible
     * @param  Closure(mixed): ?string  $note
     * @param  string|null  $remark  A line under the note, such as what is switched off for sensitive moments
     */
    public static function make(Closure $isVisible, Closure $note, ?string $remark = null): Section
    {
        return Section::make('Sensitive: read before using')
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->iconColor('danger')
            ->extraAttributes(['style' => 'background-color: var(--danger-50); --tw-ring-color: var(--danger-600); border-left: 6px solid var(--danger-600);'])
            ->visible($isVisible)
            ->schema([
                TextEntry::make('sensitivity_note')
                    ->hiddenLabel()
                    ->size(TextSize::Large)
                    ->weight(FontWeight::Bold)
                    ->color('danger')
                    ->state($note)
                    ->placeholder('Marked sensitive, but no note was recorded.'),
                TextEntry::make('sensitivity_remark')
                    ->hiddenLabel()
                    ->color('danger')
                    ->state($remark)
                    ->visible($remark !== null),
            ])
            ->columnSpanFull();
    }
}
