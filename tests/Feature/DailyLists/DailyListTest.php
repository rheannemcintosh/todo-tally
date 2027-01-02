<?php

use App\Models\DailyList;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;

test('the daily lists table has only the expected columns', function () {
    expect(Schema::getColumnListing('daily_lists'))
        ->toEqualCanonicalizing(['id', 'user_id', 'date', 'created_at', 'updated_at']);
});

test('a daily list is saved for a user and a date, with no time', function () {
    $user = User::factory()->create();

    $dailyList = $user->dailyLists()->create(['date' => '2027-01-02'])->fresh();

    expect($dailyList->user->is($user))->toBeTrue()
        ->and($dailyList->user_id)->toBe($user->id)
        ->and($dailyList->date->toDateTimeString())->toBe('2027-01-02 00:00:00')
        ->and($dailyList->toArray()['date'])->toBe('2027-01-02');
});

test('the owner of a daily list cannot be mass assigned', function () {
    expect((new DailyList(['date' => '2027-01-02', 'user_id' => 1]))->user_id)->toBeNull();
});

test('the database refuses a second daily list for the same user and date', function () {
    $user = User::factory()->create();
    DailyList::factory()->for($user)->create(['date' => '2027-01-02']);

    expect(fn () => DailyList::factory()->for($user)->create(['date' => '2027-01-02']))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and($user->dailyLists()->count())->toBe(1);
});

test('two users can have a daily list for the same date', function () {
    DailyList::factory()->count(2)->create(['date' => '2027-01-02']);

    expect(DailyList::count())->toBe(2);
});

test('deleting a daily list deletes its tasks and nothing else', function () {
    $user = User::factory()->create();
    $taskTemplate = TaskTemplate::factory()->for($user)->create();
    $dailyList = DailyList::factory()->for($user)->create();
    $dailyList->addTaskFrom($taskTemplate);
    $otherTask = Task::factory()->create();

    $dailyList->delete();

    expect(Task::sole()->is($otherTask))->toBeTrue()
        ->and($taskTemplate->fresh())->not->toBeNull();
});

test('deleting a user deletes their daily lists, tasks and templates', function () {
    $user = User::factory()->create();
    $taskTemplate = TaskTemplate::factory()->for($user)->create();
    DailyList::factory()->for($user)->create()->addTaskFrom($taskTemplate);
    $otherTask = Task::factory()->create();

    $user->delete();

    expect(Task::sole()->is($otherTask))->toBeTrue()
        ->and(DailyList::sole()->is($otherTask->dailyList))->toBeTrue()
        ->and(TaskTemplate::count())->toBe(0);
});
