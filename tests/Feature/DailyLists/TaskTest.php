<?php

use App\Models\DailyList;
use App\Models\Task;
use App\Models\TaskTemplate;
use Illuminate\Support\Facades\Schema;

test('the tasks table has only the expected columns', function () {
    expect(Schema::getColumnListing('tasks'))->toEqualCanonicalizing([
        'id', 'daily_list_id', 'task_template_id', 'name', 'description', 'completed_at', 'created_at', 'updated_at',
    ]);
});

test('a task is saved on a daily list with a name and an optional description', function (?string $description) {
    $dailyList = DailyList::factory()->create();

    $task = $dailyList->tasks()->create(['name' => 'Brush teeth', 'description' => $description])->fresh();

    expect($task->name)->toBe('Brush teeth')
        ->and($task->description)->toBe($description)
        ->and($task->daily_list_id)->toBe($dailyList->id)
        ->and($task->dailyList->is($dailyList))->toBeTrue()
        ->and($task->task_template_id)->toBeNull()
        ->and($task->completed_at)->toBeNull();
})->with(['with a description' => 'Two minutes', 'without one' => null]);

test('the longest name and description a template can have are copied in full', function () {
    $taskTemplate = TaskTemplate::factory()->create([
        'name' => str_repeat('n', 98).'🌱',
        'description' => str_repeat('d', 255),
    ]);

    $task = DailyList::factory()->create()->addTaskFrom($taskTemplate)->fresh();

    expect($task->name)->toBe($taskTemplate->name)
        ->and($task->description)->toBe($taskTemplate->description)
        ->and($task->taskTemplate->is($taskTemplate))->toBeTrue();
});

test('tasks are read back in alphabetical order, whatever their capital letters', function () {
    $dailyList = DailyList::factory()->create();

    foreach (['cook dinner', 'Do the washing', 'Brush teeth', 'air the bedroom'] as $name) {
        Task::factory()->for($dailyList)->create(['name' => $name]);
    }

    expect($dailyList->tasks()->alphabetical()->pluck('name')->all())
        ->toBe(['air the bedroom', 'Brush teeth', 'cook dinner', 'Do the washing']);
});

test('the list and template of a task cannot be mass assigned', function () {
    $task = new Task(['name' => 'Brush teeth', 'daily_list_id' => 1, 'task_template_id' => 1]);

    expect($task->daily_list_id)->toBeNull()
        ->and($task->task_template_id)->toBeNull();
});

test('a task completed after midnight stays on its list, and the date of the list stays the same', function () {
    $saturday = DailyList::factory()->create(['date' => '2027-01-02']);
    $sunday = DailyList::factory()->for($saturday->user)->create(['date' => '2027-01-03']);
    $task = Task::factory()->for($saturday)->create();

    $this->travelTo('2027-01-03 01:30:00');
    $task->update(['completed_at' => now()]);

    $task = $task->fresh();

    expect($task->completed_at->toDateTimeString())->toBe('2027-01-03 01:30:00')
        ->and($task->dailyList->is($saturday))->toBeTrue()
        ->and($task->dailyList->date->toDateString())->toBe('2027-01-02')
        ->and($sunday->tasks()->count())->toBe(0);
});

test('changing a template leaves tasks copied from it as they were', function () {
    $taskTemplate = TaskTemplate::factory()->create(['name' => 'Brush teeth', 'description' => 'Two minutes']);
    $task = DailyList::factory()->create()->addTaskFrom($taskTemplate);

    $taskTemplate->update(['name' => 'Floss', 'description' => null]);

    expect($task->fresh()->name)->toBe('Brush teeth')
        ->and($task->fresh()->description)->toBe('Two minutes');
});

test('deleting a template keeps its tasks without a template, and leaves other tasks alone', function () {
    $taskTemplate = TaskTemplate::factory()->create(['name' => 'Brush teeth']);
    $other = TaskTemplate::factory()->create();
    $dailyList = DailyList::factory()->create();
    $task = $dailyList->addTaskFrom($taskTemplate);
    $otherTask = $dailyList->addTaskFrom($other);

    $taskTemplate->delete();

    expect($taskTemplate->fresh())->toBeNull()
        ->and($task->fresh()->name)->toBe('Brush teeth')
        ->and($task->fresh()->task_template_id)->toBeNull()
        ->and($otherTask->fresh()->task_template_id)->toBe($other->id);
});

test('the factory can make a completed task', function () {
    expect(Task::factory()->completed()->create()->fresh()->completed_at)->not->toBeNull();
});
