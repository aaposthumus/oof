<?php

namespace App\Filament\Resources\RaceHeadlines\Pages;

use App\Enums\HeadlineStatus;
use App\Filament\Resources\RaceHeadlines\RaceHeadlineResource;
use App\Filament\Support\HeadlineActions;
use App\Models\RaceHeadline;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit the headline by hand. An edit wins over Claude's text and is never
 * overwritten; clearing both fields shows Claude's text again. A hand edit
 * of a rejected or skipped headline puts it live: a person wrote it.
 */
class EditRaceHeadline extends EditRecord
{
    protected static string $resource = RaceHeadlineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            HeadlineActions::regenerate()->after(fn () => $this->refreshFormData(['generated_headline', 'generated_intro', 'edited_headline', 'edited_intro'])),
            HeadlineActions::remove(),
            HeadlineActions::restore(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var RaceHeadline $record */
        $record = $this->getRecord();
        $edited = filled($data['edited_headline'] ?? null) || filled($data['edited_intro'] ?? null);
        $changed = ($data['edited_headline'] ?? null) !== $record->edited_headline || ($data['edited_intro'] ?? null) !== $record->edited_intro;

        if ($changed) {
            $data['edited_at'] = $edited ? now() : null;
        }

        if ($edited && in_array($record->status, [HeadlineStatus::Rejected, HeadlineStatus::Skipped], true)) {
            $data['status'] = HeadlineStatus::Published;
            $data['published_at'] = now();
        }

        return $data;
    }

    public function getTitle(): string|Htmlable
    {
        return RaceHeadlineResource::getRecordTitle($this->getRecord()) ?? parent::getTitle();
    }
}
