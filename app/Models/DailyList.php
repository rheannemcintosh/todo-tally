<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DailyListFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A user's list for one day. The day can run past midnight, so the date is the
 * one the user chose and never follows the clock.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['date'])]
class DailyList extends Model
{
    /** @use HasFactory<DailyListFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Add a task copied from a template, so changing or deleting the template
     * later leaves the task as it was.
     */
    public function addTaskFrom(TaskTemplate $taskTemplate): Task
    {
        $task = $this->tasks()->make($taskTemplate->only(['name', 'description']));
        $task->task_template_id = $taskTemplate->id;
        $task->save();

        return $task;
    }

    /**
     * SQL Server returns the foreign key as a string.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'date' => 'date:Y-m-d',
        ];
    }
}
