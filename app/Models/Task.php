<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A task on a daily list. Its day is always its list's date. The time it was
 * completed can be after midnight, so never use that to work out its day.
 *
 * @property int $id
 * @property int $daily_list_id
 * @property int|null $task_template_id
 * @property string $name
 * @property string|null $description
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'description', 'completed_at'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<DailyList, $this>
     */
    public function dailyList(): BelongsTo
    {
        return $this->belongsTo(DailyList::class);
    }

    /**
     * The template the task was copied from, or null once that is deleted.
     *
     * @return BelongsTo<TaskTemplate, $this>
     */
    public function taskTemplate(): BelongsTo
    {
        return $this->belongsTo(TaskTemplate::class);
    }

    /**
     * Put tasks in alphabetical order. The name column ignores case, so capital
     * letters make no difference to the order.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function alphabetical(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }

    /**
     * SQL Server returns the foreign keys as strings.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'daily_list_id' => 'integer',
            'task_template_id' => 'integer',
            'completed_at' => 'datetime',
        ];
    }
}
