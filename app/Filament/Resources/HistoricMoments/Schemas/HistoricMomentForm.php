<?php

namespace App\Filament\Resources\HistoricMoments\Schemas;

use App\Enums\HistoricMomentStatus;
use App\Filament\Resources\MomentCandidates\MomentCandidateResource;
use App\Filament\Support\DraftStoryAction;
use App\Filament\Support\SensitiveNotice;
use App\Models\HistoricMoment;
use App\Models\Round;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class HistoricMomentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                SensitiveNotice::make(
                    fn (?HistoricMoment $record): bool => $record?->sensitivityNote() !== null,
                    fn (HistoricMoment $record): ?string => $record->sensitivityNote(),
                    DraftStoryAction::SENSITIVE,
                ),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('draft_notes')
                    ->label('Notes for the draft')
                    ->rows(3)
                    ->helperText('Facts you add for Claude, for example "Founded the McLaren team in 1963". Draft story may use them; they are not published.')
                    ->columnSpanFull(),
                Textarea::make('story')
                    ->rows(12)
                    ->dehydrateStateUsing(fn (?string $state): string => $state ?? '')
                    ->columnSpanFull(),
                TagsInput::make('tags')
                    ->columnSpanFull(),
                TextInput::make('era')
                    ->required()
                    ->maxLength(32)
                    ->helperText('For example 1950s.'),
                Select::make('status')
                    ->options([
                        HistoricMomentStatus::Draft->value => 'Draft',
                        HistoricMomentStatus::Published->value => 'Published',
                    ])
                    ->default(HistoricMomentStatus::Draft->value)
                    ->required()
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if ($value === HistoricMomentStatus::Published->value && ! $get('is_verified')) {
                            $fail('Verify the title and story against the facts before publishing.');
                        }
                    }),
                Toggle::make('is_verified')
                    ->label('Verified')
                    ->helperText('Every fact in the title and story checked against the data. Needed to publish.'),
                TextEntry::make('drafted')
                    ->label('Drafted by')
                    ->state(fn (HistoricMoment $record): string => "{$record->drafted_by_model}, {$record->drafted_at?->format('j M Y H:i')}")
                    ->visible(fn (?HistoricMoment $record): bool => $record?->drafted_by_model !== null),
                Select::make('round_id')
                    ->label('Round')
                    ->relationship('round', 'name', fn ($query) => $query->with('season'))
                    ->getOptionLabelFromRecordUsing(fn (Round $record): string => "{$record->season->year} {$record->name}")
                    ->searchable(['name'])
                    ->required()
                    ->disabled(fn (?HistoricMoment $record): bool => $record !== null)
                    ->dehydrated(),
                DatePicker::make('date')
                    ->required(),
                TextEntry::make('candidate_link')
                    ->label('Candidate')
                    ->state(fn (HistoricMoment $record): string => "Candidate #{$record->moment_candidate_id}")
                    ->url(fn (HistoricMoment $record): string => MomentCandidateResource::getUrl('view', ['record' => $record->moment_candidate_id]))
                    ->visible(fn (?HistoricMoment $record): bool => $record?->moment_candidate_id !== null),
            ])
            ->columns(2);
    }
}
