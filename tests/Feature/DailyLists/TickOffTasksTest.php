<?php

use App\Models\DailyList;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A task on the user's list for Saturday 2 January 2027.
 */
function saturdayTask(User $user): Task
{
    $saturday = DailyList::factory()->for($user)->create(['date' => '2027-01-02']);

    return Task::factory()->for($saturday)->create(['name' => 'Brush teeth']);
}

test('guests are sent to the login page and cannot tick a task', function () {
    $task = Task::factory()->create();

    $this->put(route('tasks.completion.update', $task), ['is_done' => true])->assertRedirect(route('login'));

    expect($task->fresh()->completed_at)->toBeNull();
});

test('a user can tick a task, and it is still done when they come back', function () {
    $user = User::factory()->create();
    $task = saturdayTask($user);
    $other = Task::factory()->for($task->dailyList)->create(['name' => 'Make the bed']);
    $this->travelTo('2027-01-02 21:15:00');

    $this->actingAs($user)
        ->put(route('tasks.completion.update', $task), ['is_done' => true])
        ->assertRedirect(route('daily-lists.show', $task->dailyList));

    expect($task->fresh()->completed_at->toDateTimeString())->toBe('2027-01-02 21:15:00')
        ->and($other->fresh()->completed_at)->toBeNull();

    $this->get(route('daily-lists.show', $task->dailyList))
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks.0.is_done', true)
            ->where('tasks.1.is_done', false));
});

test('a user can untick a task', function () {
    $user = User::factory()->create();
    $task = saturdayTask($user);
    $task->update(['completed_at' => now()]);

    $this->actingAs($user)
        ->put(route('tasks.completion.update', $task), ['is_done' => false])
        ->assertRedirect(route('daily-lists.show', $task->dailyList));

    expect($task->fresh()->completed_at)->toBeNull();
});

test('ticking a task that is already done keeps the time it was done', function () {
    $user = User::factory()->create();
    $task = saturdayTask($user);
    $task->update(['completed_at' => '2027-01-02 09:00:00']);

    $this->actingAs($user)->put(route('tasks.completion.update', $task), ['is_done' => true]);

    expect($task->fresh()->completed_at->toDateTimeString())->toBe('2027-01-02 09:00:00');
});

test('a task ticked after midnight is done on the list it is on and not the next day', function (string $now) {
    $user = User::factory()->create();
    $task = saturdayTask($user);
    $sunday = DailyList::factory()->for($user)->create(['date' => '2027-01-03']);

    $this->travelTo($now);
    $this->actingAs($user)->put(route('tasks.completion.update', $task), ['is_done' => true]);

    $this->get(route('daily-lists.show', $task->daily_list_id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dailyList.date', '2027-01-02')
            ->where('tasks.0.is_done', true));
    $this->get(route('daily-lists.show', $sunday))
        ->assertInertia(fn (Assert $page) => $page->has('tasks', 0));
})->with(['just after midnight' => '2027-01-03 01:30:00', 'days later' => '2027-01-08 10:00:00']);

test('a tick needs to say whether the task is done', function (array $input) {
    $user = User::factory()->create();
    $task = saturdayTask($user);

    $this->actingAs($user)
        ->put(route('tasks.completion.update', $task), $input)
        ->assertSessionHasErrors('is_done');

    expect($task->fresh()->completed_at)->toBeNull();
})->with(['not sent' => [[]], 'not yes or no' => [['is_done' => 'maybe']]]);

test('another user\'s task is not found and is not ticked', function () {
    $task = saturdayTask(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->put(route('tasks.completion.update', $task), ['is_done' => true])
        ->assertNotFound();

    expect($task->fresh()->completed_at)->toBeNull();
});
