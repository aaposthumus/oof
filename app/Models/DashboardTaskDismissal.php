<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\DashboardTaskDismissalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A person's answer to one dashboard task (a task type and its subject, e.g.
 * built_different and "round:12"): snoozed until a date, after which the
 * task shows again if it is still open, or dismissed for good with a reason
 * (for Built Different, "not needed" is the decision itself). Deleting it
 * brings the task back.
 */
#[Fillable(['task_type', 'subject_key', 'snoozed_until', 'reason', 'user_id'])]
class DashboardTaskDismissal extends Model
{
    /** @use HasFactory<DashboardTaskDismissalFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snoozed_until' => 'date',
        ];
    }

    /**
     * Whether it hides its task on that day: dismissed for good, or snoozed until a later day.
     */
    public function hides(CarbonInterface $today): bool
    {
        return $this->snoozed_until === null || $this->snoozed_until->gt($today);
    }

    public function isSnooze(): bool
    {
        return $this->snoozed_until !== null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
