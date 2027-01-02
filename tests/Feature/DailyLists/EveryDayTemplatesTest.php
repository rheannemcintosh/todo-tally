<?php

use App\Models\DailyList;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A template for the user that is added to every new list.
 */
function everyDayTemplate(User $user, string $name): TaskTemplate
{
    return TaskTemplate::factory()->for($user)->create(['name' => $name, 'is_every_day' => true]);
}

test('a new list starts with each every day template once, not done and in alphabetical order', function () {
    $user = User::factory()->create();
    $washing = everyDayTemplate($user, 'Do the washing');
    $teeth = everyDayTemplate($user, 'brush teeth');
    TaskTemplate::factory()->for($user)->create(['name' => 'Clean the oven']);

    $this->actingAs($user)
        ->followingRedirects()
        ->post(route('daily-lists.store'), ['date' => '2027-01-02'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('daily-lists/Show')
            ->where('tasks', fn ($tasks) => $tasks->pluck('name')->all() === ['brush teeth', 'Do the washing']));

    $tasks = $user->dailyLists()->sole()->tasks()->alphabetical()->get();

    expect($tasks->pluck('task_template_id')->all())->toBe([$teeth->id, $washing->id])
        ->and($tasks->pluck('description')->all())->toBe([$teeth->description, $washing->description])
        ->and($tasks->pluck('completed_at')->all())->toBe([null, null]);
});

test('every new list gets the every day templates, and a task done on one list is not done on the next', function () {
    $user = User::factory()->create();
    everyDayTemplate($user, 'Brush teeth');

    $this->actingAs($user)->post(route('daily-lists.store'), ['date' => '2027-01-02']);
    $user->currentDailyList()->tasks()->sole()->update(['completed_at' => now()]);

    $this->post(route('daily-lists.store'), ['date' => '2027-01-03']);

    expect($user->currentDailyList()->date->toDateString())->toBe('2027-01-03')
        ->and($user->currentDailyList()->tasks()->sole())
        ->name->toBe('Brush teeth')
        ->completed_at->toBeNull();
});

test('a new list starts empty when the user has no every day templates, even when others do', function () {
    $user = User::factory()->create();
    TaskTemplate::factory()->for($user)->create();
    everyDayTemplate(User::factory()->create(), 'Brush teeth');

    $this->actingAs($user)
        ->post(route('daily-lists.store'), ['date' => '2027-01-02'])
        ->assertSessionHasNoErrors();

    expect($user->dailyLists()->sole()->tasks()->count())->toBe(0);
});

test('marking or unmarking a template leaves lists that already exist as they were', function () {
    $user = User::factory()->create();
    $teeth = everyDayTemplate($user, 'Brush teeth');
    $washing = TaskTemplate::factory()->for($user)->create(['name' => 'Do the washing']);

    $this->actingAs($user)->post(route('daily-lists.store'), ['date' => '2027-01-02']);
    $saturday = $user->currentDailyList();

    $this->put(route('task-templates.update', $teeth), ['name' => 'Brush teeth']);
    $this->put(route('task-templates.update', $washing), ['name' => 'Do the washing', 'is_every_day' => '1']);

    expect($saturday->tasks()->pluck('name')->all())->toBe(['Brush teeth']);

    $this->post(route('daily-lists.store'), ['date' => '2027-01-03']);

    expect($user->currentDailyList()->tasks()->pluck('name')->all())->toBe(['Do the washing'])
        ->and($saturday->tasks()->pluck('name')->all())->toBe(['Brush teeth']);
});

test('changing the name and description of an every day template only changes lists started afterwards', function () {
    $user = User::factory()->create();
    $taskTemplate = everyDayTemplate($user, 'Brush teeth');

    $this->actingAs($user)->post(route('daily-lists.store'), ['date' => '2027-01-02']);
    $task = $user->currentDailyList()->tasks()->sole();

    $this->put(route('task-templates.update', $taskTemplate), [
        'name' => 'Floss',
        'description' => 'Top and bottom',
        'is_every_day' => '1',
    ])->assertSessionHasNoErrors();

    $this->post(route('daily-lists.store'), ['date' => '2027-01-03']);

    expect($task->fresh())
        ->name->toBe('Brush teeth')
        ->description->toBe($taskTemplate->description)
        ->and($user->currentDailyList()->tasks()->sole())
        ->name->toBe('Floss')
        ->description->toBe('Top and bottom');
});

test('deleting an every day template keeps its tasks and leaves it off new lists', function () {
    $user = User::factory()->create();
    $taskTemplate = everyDayTemplate($user, 'Brush teeth');

    $this->actingAs($user)->post(route('daily-lists.store'), ['date' => '2027-01-02']);
    $saturday = $user->currentDailyList();

    $this->delete(route('task-templates.destroy', $taskTemplate));
    $this->post(route('daily-lists.store'), ['date' => '2027-01-03']);

    expect($saturday->tasks()->pluck('name')->all())->toBe(['Brush teeth'])
        ->and($user->currentDailyList()->date->toDateString())->toBe('2027-01-03')
        ->and($user->currentDailyList()->tasks()->count())->toBe(0);
});

test('a second list for the same date is refused and adds nothing to the first', function () {
    $user = User::factory()->create();
    $existing = DailyList::factory()->for($user)->create(['date' => '2027-01-02']);
    everyDayTemplate($user, 'Brush teeth');

    $this->actingAs($user)
        ->post(route('daily-lists.store'), ['date' => '2027-01-02'])
        ->assertSessionHasErrors([
            'date' => 'You already have a list for that date.',
            'existing_list_url' => route('daily-lists.show', $existing, absolute: false),
        ]);

    expect($user->dailyLists()->count())->toBe(1)
        ->and(Task::count())->toBe(0);
});

test('no list is started when one of its tasks cannot be saved', function () {
    $user = User::factory()->create();
    everyDayTemplate($user, 'Brush teeth');
    everyDayTemplate($user, 'Do the washing');

    // The first task is saved before the second one fails.
    Task::creating(function (): void {
        if (Task::count() === 1) {
            throw new RuntimeException('The task could not be saved.');
        }
    });

    $this->actingAs($user)
        ->post(route('daily-lists.store'), ['date' => '2027-01-02'])
        ->assertServerError();

    expect(DailyList::count())->toBe(0)
        ->and(Task::count())->toBe(0);
});
