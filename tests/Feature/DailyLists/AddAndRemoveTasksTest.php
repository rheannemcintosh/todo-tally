<?php

use App\Models\DailyList;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are sent to the login page and cannot add or remove tasks', function () {
    $task = Task::factory()->create();
    $taskTemplate = TaskTemplate::factory()->for($task->dailyList->user)->create();

    $this->post(route('daily-lists.tasks.store', $task->dailyList), ['task_template_id' => $taskTemplate->id])
        ->assertRedirect(route('login'));
    $this->delete(route('tasks.destroy', $task))->assertRedirect(route('login'));

    expect(Task::sole()->is($task))->toBeTrue();
});

test('a user can add a task from a template, and it is not done', function () {
    $user = User::factory()->create();
    $dailyList = DailyList::factory()->for($user)->create();
    $taskTemplate = TaskTemplate::factory()->for($user)->create(['name' => 'Brush teeth', 'description' => 'Two minutes']);

    $this->actingAs($user)
        ->post(route('daily-lists.tasks.store', $dailyList), ['task_template_id' => $taskTemplate->id])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('daily-lists.show', $dailyList));

    $task = $dailyList->tasks()->sole();

    expect($task->name)->toBe('Brush teeth')
        ->and($task->description)->toBe('Two minutes')
        ->and($task->task_template_id)->toBe($taskTemplate->id)
        ->and($task->completed_at)->toBeNull();
});

test('an added task takes its place in alphabetical order', function () {
    $user = User::factory()->create();
    $dailyList = DailyList::factory()->for($user)->create();
    Task::factory()->for($dailyList)->create(['name' => 'Air the bedroom']);
    Task::factory()->for($dailyList)->create(['name' => 'Cook dinner']);
    $taskTemplate = TaskTemplate::factory()->for($user)->create(['name' => 'brush teeth']);

    $this->actingAs($user)
        ->followingRedirects()
        ->post(route('daily-lists.tasks.store', $dailyList), ['task_template_id' => $taskTemplate->id])
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks.0.name', 'Air the bedroom')
            ->where('tasks.1.name', 'brush teeth')
            ->where('tasks.2.name', 'Cook dinner'));
});

test('a template can be added twice, and each task is separate', function () {
    $user = User::factory()->create();
    $dailyList = DailyList::factory()->for($user)->create();
    $taskTemplate = TaskTemplate::factory()->for($user)->create();

    $this->actingAs($user);

    foreach (range(1, 2) as $time) {
        $this->post(route('daily-lists.tasks.store', $dailyList), ['task_template_id' => $taskTemplate->id])
            ->assertSessionHasNoErrors();
    }

    [$first, $second] = $dailyList->tasks()->orderBy('id')->get()->all();

    // The page uses the template of each task to show what is already on the list.
    $this->get(route('daily-lists.show', $dailyList))
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks.0.task_template_id', $taskTemplate->id)
            ->where('tasks.1.task_template_id', $taskTemplate->id));

    $this->delete(route('tasks.destroy', $first));

    expect($dailyList->tasks()->sole()->is($second))->toBeTrue();
});

test('a list is given only the user\'s own templates to pick from, in alphabetical order', function () {
    $user = User::factory()->create();
    $dailyList = DailyList::factory()->for($user)->create();
    $washing = TaskTemplate::factory()->for($user)->create(['name' => 'Do the washing']);
    $teeth = TaskTemplate::factory()->for($user)->create(['name' => 'brush teeth']);
    TaskTemplate::factory()->create();

    $this->actingAs($user)
        ->get(route('daily-lists.show', $dailyList))
        ->assertInertia(fn (Assert $page) => $page->where('taskTemplates', [
            ['id' => $teeth->id, 'name' => 'brush teeth'],
            ['id' => $washing->id, 'name' => 'Do the washing'],
        ]));
});

test('a user with no templates is given none to pick from, even when others have some', function () {
    $dailyList = DailyList::factory()->create();
    TaskTemplate::factory()->create();

    $this->actingAs($dailyList->user)
        ->get(route('daily-lists.show', $dailyList))
        ->assertInertia(fn (Assert $page) => $page->where('taskTemplates', []));
});

test('removing a task takes it off that list only and keeps its template', function () {
    $user = User::factory()->create();
    $taskTemplate = TaskTemplate::factory()->for($user)->create();
    $saturday = DailyList::factory()->for($user)->create(['date' => '2027-01-02']);
    $sunday = DailyList::factory()->for($user)->create(['date' => '2027-01-03']);
    $saturdayTask = $saturday->addTaskFrom($taskTemplate);
    $sundayTask = $sunday->addTaskFrom($taskTemplate);
    $before = $taskTemplate->fresh()->getAttributes();

    $this->actingAs($user)
        ->delete(route('tasks.destroy', $sundayTask))
        ->assertRedirect(route('daily-lists.show', $sunday));

    expect(Task::sole()->is($saturdayTask))->toBeTrue()
        ->and($taskTemplate->fresh()->getAttributes())->toEqual($before);
});

test('tasks can be added to and removed from an earlier list', function () {
    $user = User::factory()->create();
    $earlier = DailyList::factory()->for($user)->create(['date' => '2026-12-20']);
    $current = DailyList::factory()->for($user)->create(['date' => '2027-01-02']);
    $taskTemplate = TaskTemplate::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('daily-lists.tasks.store', $earlier), ['task_template_id' => $taskTemplate->id])
        ->assertRedirect(route('daily-lists.show', $earlier));

    expect($earlier->tasks()->count())->toBe(1)
        ->and($current->tasks()->count())->toBe(0);

    $this->delete(route('tasks.destroy', $earlier->tasks()->sole()))
        ->assertRedirect(route('daily-lists.show', $earlier));

    expect(Task::count())->toBe(0)
        ->and($earlier->fresh()->date->toDateString())->toBe('2026-12-20');
});

test('another user\'s list is not found and nothing is added to it', function () {
    $dailyList = DailyList::factory()->create();
    $taskTemplate = TaskTemplate::factory()->create();

    $this->actingAs($taskTemplate->user)
        ->post(route('daily-lists.tasks.store', $dailyList), ['task_template_id' => $taskTemplate->id])
        ->assertNotFound();

    expect(Task::count())->toBe(0);
});

test('another user\'s task is not found and is kept', function () {
    $task = Task::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('tasks.destroy', $task))
        ->assertNotFound();

    expect($task->fresh())->not->toBeNull();
});

test('another user\'s template cannot be added', function () {
    $dailyList = DailyList::factory()->create();
    $taskTemplate = TaskTemplate::factory()->create();

    $this->actingAs($dailyList->user)
        ->post(route('daily-lists.tasks.store', $dailyList), ['task_template_id' => $taskTemplate->id])
        ->assertSessionHasErrors([
            'task_template_id' => "That template couldn't be found. It may have been deleted.",
        ]);

    expect(Task::count())->toBe(0);
});

test('a task needs a real template', function (mixed $id, string $message) {
    $dailyList = DailyList::factory()->create();

    $this->actingAs($dailyList->user)
        ->post(route('daily-lists.tasks.store', $dailyList), ['task_template_id' => $id])
        ->assertSessionHasErrors(['task_template_id' => $message]);

    expect(Task::count())->toBe(0);
})->with([
    'empty' => ['', 'Please choose a template.'],
    'unknown' => ['999999', "That template couldn't be found. It may have been deleted."],
    'negative' => ['-1', "That template couldn't be found. It may have been deleted."],
    'not a number' => ['abc', "That template couldn't be found. It may have been deleted."],
    'not whole' => ['1.5', "That template couldn't be found. It may have been deleted."],
    'too big' => ['99999999999999999999', "That template couldn't be found. It may have been deleted."],
    'an array' => [['1'], "That template couldn't be found. It may have been deleted."],
]);

test('a task that does not exist is not found', function (string $id) {
    $this->actingAs(User::factory()->create())
        ->delete("/tasks/{$id}")
        ->assertNotFound();
})->with(['unknown' => '999999', 'not a number' => 'abc', 'too big' => '99999999999999999999']);
