<?php

namespace App\Notifications;

use App\Filament\Resources\RaceHeadlines\RaceHeadlineResource;
use App\Models\RaceHeadline;
use App\Support\Races\RaceCalendar;
use App\Support\Races\TrackTime;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A short mail when a generated headline goes live: the text, the race
 * page and where to edit or remove it. Mail is the only channel the app
 * has; it goes to OOF_HEADLINES_NOTIFY_TO, or else to the contact address.
 */
class HeadlineLive extends Notification
{
    public function __construct(public readonly RaceHeadline $headline) {}

    public static function recipient(): ?string
    {
        $to = trim((string) (config('oof.headlines.notify_to') ?: config('oof.contact_to')));

        return $to === '' ? null : $to;
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $round = $this->headline->round;
        $place = TrackTime::place($round);

        return (new MailMessage)
            ->subject("Headline live: {$place} {$this->headline->kind->value}")
            ->line("{$round->season->year} round {$round->round_number}, {$place}, {$this->headline->kind->value}:")
            ->line('**'.$this->headline->headline().'**')
            ->line((string) $this->headline->intro())
            ->action('See it on the race page', RaceCalendar::roundUrl($round))
            ->line('Edit, regenerate or remove it: '.RaceHeadlineResource::getUrl('edit', ['record' => $this->headline]));
    }
}
