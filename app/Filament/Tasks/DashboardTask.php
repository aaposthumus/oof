<?php

namespace App\Filament\Tasks;

use App\Models\DashboardTaskDismissal;
use Carbon\CarbonImmutable;

/**
 * One open task on the dashboard: what to do, why it is due, by when, and
 * where it is done (a page, or a command when there is none).
 */
final readonly class DashboardTask
{
    public function __construct(
        public string $title,
        public string $reason,
        public CarbonImmutable $dueOn,
        public ?string $url = null,
        public ?string $command = null,
        public string $type = '',
        public string $subjectKey = '',
        public ?DashboardTaskDismissal $dismissal = null,
    ) {}

    /**
     * The same task, of a type and subject, with the person's answer to it if any.
     */
    public function of(string $type, string $subjectKey, ?DashboardTaskDismissal $dismissal): self
    {
        return new self($this->title, $this->reason, $this->dueOn, $this->url, $this->command, $type, $subjectKey, $dismissal);
    }

    public function key(): string
    {
        return "{$this->type}|{$this->subjectKey}";
    }
}
