<?php

use App\Models\DailyList;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A daily list for the user on the given date.
 */
function dailyListOn(User $user, string $date): DailyList
{
    return DailyList::factory()->for($user)->create(['date' => $date]);
}

test('guests are sent to the login page and cannot see or change daily lists', function () {
    $dailyList = DailyList::factory()->create();

    foreach (['daily-lists.index', 'daily-lists.create'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    $this->get(route('daily-lists.show', $dailyList))->assertRedirect(route('login'));
    $this->post(route('daily-lists.store'), ['date' => '2027-01-02'])->assertRedirect(route('login'));
    $this->delete(route('daily-lists.destroy', $dailyList))->assertRedirect(route('login'));

    expect(DailyList::sole()->is($dailyList))->toBeTrue();
});

test('a user with no lists is shown the page for starting one, even when others have some', function () {
    DailyList::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('daily-lists.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('daily-lists/Index'));
});

test('daily lists opens the list with the latest date, whichever was made last', function () {
    $user = User::factory()->create();
    $latest = dailyListOn($user, '2027-01-02');
    dailyListOn($user, '2026-12-30');
    dailyListOn(User::factory()->create(), '2027-01-05');

    $this->actingAs($user)
        ->get(route('daily-lists.index'))
        ->assertRedirect(route('daily-lists.show', $latest));
});

test('the current list stays the same after midnight and no list is made', function (string $now) {
    $user = User::factory()->create();
    $saturday = dailyListOn($user, '2027-01-02');

    $this->travelTo($now);

    $this->actingAs($user)
        ->get(route('daily-lists.index'))
        ->assertRedirect(route('daily-lists.show', $saturday));

    expect($user->dailyLists()->count())->toBe(1);
})->with(['2027-01-02 23:59:00', '2027-01-03 01:30:00', '2027-01-09 12:00:00']);

test('a user can start a list and is taken to it and told', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('daily-lists.store'), ['date' => '2027-01-02'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Daily list started.']);

    $dailyList = $user->dailyLists()->sole();

    $response->assertRedirect(route('daily-lists.show', $dailyList));
    expect($dailyList->date->toDateString())->toBe('2027-01-02');
});

test('starting the next list makes it the current one and leaves the one before as it was', function () {
    $user = User::factory()->create();
    $saturday = dailyListOn($user, '2027-01-02');
    $task = Task::factory()->for($saturday)->create();

    $this->actingAs($user)->post(route('daily-lists.store'), ['date' => '2027-01-03']);

    $sunday = $user->currentDailyList();

    expect($sunday->date->toDateString())->toBe('2027-01-03')
        ->and($saturday->fresh()->date->toDateString())->toBe('2027-01-02')
        ->and($task->fresh()->daily_list_id)->toBe($saturday->id);

    $this->get(route('daily-lists.show', $saturday))->assertOk();
});

test('a second list for the same date is refused with a link to the first', function () {
    $user = User::factory()->create();
    $existing = dailyListOn($user, '2027-01-02');

    $this->actingAs($user)
        ->post(route('daily-lists.store'), ['date' => '2027-01-02'])
        ->assertSessionHasErrors([
            'date' => 'You already have a list for that date.',
            'existing_list_url' => route('daily-lists.show', $existing, absolute: false),
        ]);

    expect($user->dailyLists()->count())->toBe(1);
});

test('a list can be started for a date another user has', function () {
    DailyList::factory()->create(['date' => '2027-01-02']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('daily-lists.store'), ['date' => '2027-01-02'])
        ->assertSessionHasNoErrors();

    expect($user->dailyLists()->count())->toBe(1);
});

test('a list needs a real date', function (mixed $date, string $message) {
    $this->actingAs(User::factory()->create())
        ->post(route('daily-lists.store'), ['date' => $date])
        ->assertSessionHasErrors(['date' => $message]);

    expect(DailyList::count())->toBe(0);
})->with([
    'empty' => ['', 'Please choose a date.'],
    'not a date' => ['tomorrow', 'Please choose a valid date.'],
    'a day that does not exist' => ['2027-02-30', 'Please choose a valid date.'],
    'with a time' => ['2027-01-02 10:00', 'Please choose a valid date.'],
    'too early for the database' => ['0000-01-01', 'Please choose a valid date.'],
    'an array' => [['2027-01-02'], 'Please choose a valid date.'],
]);

test('the form is given the taken dates from yesterday onwards', function () {
    $this->travelTo('2027-01-03 01:30:00');
    $user = User::factory()->create();

    foreach (['2027-01-04', '2027-01-01', '2027-01-02'] as $date) {
        dailyListOn($user, $date);
    }

    dailyListOn(User::factory()->create(), '2027-01-03');

    $this->actingAs($user)
        ->get(route('daily-lists.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('daily-lists/Create')
            ->where('takenDates', ['2027-01-02', '2027-01-04']));
});

test('a list is shown with its date and its tasks in alphabetical order, and nothing else', function () {
    $user = User::factory()->create();
    $dailyList = dailyListOn($user, '2027-01-02');
    $washing = Task::factory()->for($dailyList)->completed()->create(['name' => 'Do the washing', 'description' => null]);
    $teeth = Task::factory()->for($dailyList)->create(['name' => 'brush teeth', 'description' => 'Two minutes']);
    Task::factory()->for(dailyListOn($user, '2027-01-01'))->create();

    $this->actingAs($user)
        ->get(route('daily-lists.show', $dailyList))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('daily-lists/Show')
            ->where('dailyList', ['id' => $dailyList->id, 'date' => '2027-01-02'])
            ->where('tasks', [
                ['id' => $teeth->id, 'task_template_id' => null, 'name' => 'brush teeth', 'description' => 'Two minutes', 'is_done' => false],
                ['id' => $washing->id, 'task_template_id' => null, 'name' => 'Do the washing', 'description' => null, 'is_done' => true],
            ]));
});

test('a list knows the ones before and after it, skipping days without one', function () {
    $user = User::factory()->create();
    $last = dailyListOn($user, '2027-01-09');
    $first = dailyListOn($user, '2026-12-20');
    $middle = dailyListOn($user, '2027-01-02');
    dailyListOn(User::factory()->create(), '2027-01-03');

    $this->actingAs($user);

    foreach ([
        [$first, null, $middle->id],
        [$middle, $first->id, $last->id],
        [$last, $middle->id, null],
    ] as [$dailyList, $previousId, $nextId]) {
        $this->get(route('daily-lists.show', $dailyList))
            ->assertInertia(fn (Assert $page) => $page
                ->where('previousId', $previousId)
                ->where('nextId', $nextId)
                ->where('currentId', $last->id));
    }
});

test('a user can delete a list and its tasks, is told, and keeps their templates and other lists', function () {
    $user = User::factory()->create();
    $saturday = dailyListOn($user, '2027-01-02');
    $sunday = dailyListOn($user, '2027-01-03');
    $taskTemplate = TaskTemplate::factory()->for($user)->create();
    $sunday->addTaskFrom($taskTemplate);

    $this->actingAs($user)
        ->delete(route('daily-lists.destroy', $sunday))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Daily list deleted.'])
        ->assertRedirect(route('daily-lists.index'));

    expect($user->dailyLists()->sole()->is($saturday))->toBeTrue()
        ->and(Task::count())->toBe(0)
        ->and($taskTemplate->fresh())->not->toBeNull();
});

test('another user\'s list is not found and is kept', function () {
    $dailyList = DailyList::factory()->create();

    $this->actingAs(User::factory()->create());

    $this->get(route('daily-lists.show', $dailyList))->assertNotFound();
    $this->delete(route('daily-lists.destroy', $dailyList))->assertNotFound();

    expect($dailyList->fresh())->not->toBeNull();
});

test('a list that does not exist is not found', function (string $id) {
    $this->actingAs(User::factory()->create())
        ->get("/daily-lists/{$id}")
        ->assertNotFound();
})->with(['unknown' => '999999', 'not a number' => 'abc', 'too big' => '99999999999999999999']);
