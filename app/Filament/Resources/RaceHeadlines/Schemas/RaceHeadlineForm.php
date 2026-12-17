<?php

namespace App\Filament\Resources\RaceHeadlines\Schemas;

use App\Enums\HeadlineStatus;
use App\Models\RaceHeadline;
use App\Support\Headlines\HeadlineCheck;
use App\Support\Races\RaceCalendar;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * The headline next to the facts it was written from: what shows, what
 * Claude wrote (every try, and why the check rejected it), the hand edit,
 * and the facts as Claude got them.
 */
class RaceHeadlineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make([
                    Section::make('On the site')
                        ->schema([
                            TextEntry::make('status')
                                ->badge()
                                ->formatStateUsing(fn (HeadlineStatus $state): string => $state->label())
                                ->color(fn (HeadlineStatus $state): string => $state->colour()),
                            TextEntry::make('shown')
                                ->label('Shown')
                                ->state(fn (RaceHeadline $record): HtmlString => new HtmlString('<strong>'.e($record->headline()).'</strong><br>'.e($record->intro())))
                                ->visible(fn (RaceHeadline $record): bool => $record->status === HeadlineStatus::Published),
                            TextEntry::make('race_page')
                                ->label('Race page')
                                ->state(fn (RaceHeadline $record): string => RaceCalendar::roundUrl($record->round))
                                ->url(fn (RaceHeadline $record): string => RaceCalendar::roundUrl($record->round), shouldOpenInNewTab: true),
                        ]),
                    Section::make('Your edit')
                        ->description('Wins over Claude\'s text and is never overwritten by a new generation. Leave both empty to show Claude\'s.')
                        ->schema([
                            TextInput::make('edited_headline')
                                ->label('Headline')
                                ->maxLength(255)
                                ->helperText('At most '.HeadlineCheck::HEADLINE_MAX_CHARACTERS.' characters including spaces (two lines on a phone), no exclamation marks.'),
                            Textarea::make('edited_intro')
                                ->label('Intro')
                                ->rows(3)
                                ->helperText('At most two sentences, about 35 words, facts only.'),
                        ]),
                    Section::make('Written by Claude')
                        ->schema([
                            TextEntry::make('generated_headline')->label('Headline')->placeholder('Nothing yet'),
                            TextEntry::make('generated_intro')->label('Intro')->placeholder('Nothing yet'),
                            TextEntry::make('problems')
                                ->label('Why it is not published')
                                ->listWithLineBreaks()
                                ->color('danger')
                                ->visible(fn (RaceHeadline $record): bool => filled($record->problems)),
                            TextEntry::make('tries')
                                ->label('Every try')
                                ->state(fn (RaceHeadline $record): HtmlString => self::tries($record))
                                ->visible(fn (RaceHeadline $record): bool => filled($record->tries)),
                            TextEntry::make('written')
                                ->label('Written')
                                ->state(fn (RaceHeadline $record): string => "{$record->model}, {$record->generated_at?->format('j M Y H:i')}, ".($record->attempts === 1 ? 'first try' : "{$record->attempts} tries"))
                                ->visible(fn (RaceHeadline $record): bool => $record->generated_at !== null),
                        ]),
                ]),
                Section::make('Facts given to Claude')
                    ->description('The only input: our own engine data.')
                    ->schema([
                        TextEntry::make('facts')
                            ->hiddenLabel()
                            ->state(fn (RaceHeadline $record): HtmlString => new HtmlString('<pre style="white-space: pre-wrap; font-size: 12px; line-height: 1.4">'.e(json_encode($record->facts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)).'</pre>')),
                    ]),
            ])
            ->columns(2);
    }

    /**
     * Each try of the last generation: what Claude wrote and why the check
     * rejected it.
     */
    private static function tries(RaceHeadline $record): HtmlString
    {
        $html = collect($record->tries)->map(function (array $try, int $index): string {
            $reasons = $try['problems'] === []
                ? '<span style="color: rgb(22 163 74)">Passed</span>'
                : '<ul style="margin: 2px 0 0; padding-left: 18px; color: rgb(220 38 38)">'.collect($try['problems'])->map(fn (string $problem): string => '<li>'.e($problem).'</li>')->implode('').'</ul>';

            return '<p style="margin: 0 0 10px"><strong>Try '.($index + 1).':</strong> '.e($try['headline'] ?? '(nothing)').'<br><span style="opacity: .8">'.e($try['intro'] ?? '').'</span>'.$reasons.'</p>';
        })->implode('');

        return new HtmlString($html);
    }
}
