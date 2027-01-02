<?php

use App\Models\TaskTemplate;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Schema;

test('the task templates table has only the expected columns', function () {
    expect(Schema::getColumnListing('task_templates'))
        ->toEqualCanonicalizing(['id', 'user_id', 'name', 'description', 'is_every_day', 'created_at', 'updated_at']);
});

test('a task template is saved and read back with its name and description', function () {
    $user = User::factory()->create();

    $taskTemplate = $user->taskTemplates()->create([
        'name' => 'Brush teeth',
        'description' => 'Two minutes, morning and night',
    ]);

    $fresh = $taskTemplate->fresh();

    expect($fresh->name)->toBe('Brush teeth')
        ->and($fresh->description)->toBe('Two minutes, morning and night');
});

test('a task template is saved and read back with no description', function () {
    $user = User::factory()->create();

    $taskTemplate = $user->taskTemplates()->create(['name' => 'Brush teeth']);

    $fresh = $taskTemplate->fresh();

    expect($fresh->name)->toBe('Brush teeth')
        ->and($fresh->description)->toBeNull();
});

test('a name of 100 characters and a description of 255 are stored in full', function () {
    $taskTemplate = TaskTemplate::factory()->create([
        'name' => str_repeat('n', 100),
        'description' => str_repeat('d', 255),
    ]);

    $fresh = $taskTemplate->fresh();

    expect($fresh->name)->toBe(str_repeat('n', 100))
        ->and($fresh->description)->toBe(str_repeat('d', 255));
});

test('the owner of a task template cannot be mass assigned', function () {
    $taskTemplate = new TaskTemplate(['name' => 'Brush teeth', 'user_id' => 1]);

    expect($taskTemplate->name)->toBe('Brush teeth')
        ->and($taskTemplate->user_id)->toBeNull();
});

test('a user has many task templates and each belongs to its user', function () {
    $user = User::factory()->create();
    $taskTemplates = TaskTemplate::factory()->count(2)->for($user)->create();
    TaskTemplate::factory()->create();

    expect($user->taskTemplates->pluck('id')->all())->toEqualCanonicalizing($taskTemplates->pluck('id')->all())
        ->and($taskTemplates->first()->fresh()->user->is($user))->toBeTrue();
});

test('the database refuses a second task template with the same name for the same user', function (string $name) {
    $user = User::factory()->create();
    TaskTemplate::factory()->for($user)->create(['name' => 'Brush teeth']);

    expect(fn () => TaskTemplate::factory()->for($user)->create(['name' => $name]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and($user->taskTemplates()->count())->toBe(1);
})->with([
    'the same name' => 'Brush teeth',
    'differing only in case' => 'brush TEETH',
]);

test('names that differ only by an emoji are different names', function (string $first, string $second) {
    $user = User::factory()->create();
    TaskTemplate::factory()->for($user)->create(['name' => $first]);
    TaskTemplate::factory()->for($user)->create(['name' => $second]);

    expect($user->taskTemplates()->count())->toBe(2);
})->with([
    'with and without an emoji' => ['Water the plants', 'Water the plants 🌱'],
    'two different emoji' => ['🌱', '🌵'],
    'newer emoji' => ['🫠', '🫡'],
]);

test('the owner id is an integer', function () {
    $taskTemplate = TaskTemplate::factory()->create()->fresh();

    expect($taskTemplate->user_id)->toBe($taskTemplate->user->id);
});

test('two users can each have a task template with the same name', function () {
    TaskTemplate::factory()->create(['name' => 'Brush teeth']);
    TaskTemplate::factory()->create(['name' => 'Brush teeth']);

    expect(TaskTemplate::where('name', 'Brush teeth')->count())->toBe(2);
});

test('deleting a user deletes their task templates and nobody else\'s', function () {
    $user = User::factory()->create();
    TaskTemplate::factory()->count(2)->for($user)->create();
    $other = TaskTemplate::factory()->create();

    $user->delete();

    expect(TaskTemplate::pluck('id')->all())->toBe([$other->id]);
});

test('the factory makes valid task templates', function () {
    $taskTemplates = TaskTemplate::factory()->count(20)->create();

    expect($taskTemplates)->toHaveCount(20);

    $taskTemplates->each(function (TaskTemplate $taskTemplate) {
        expect($taskTemplate->user)->toBeInstanceOf(User::class)
            ->and(trim($taskTemplate->name))->not->toBe('')
            ->and(mb_strlen($taskTemplate->name))->toBeLessThanOrEqual(100)
            ->and(mb_strlen($taskTemplate->description))->toBeLessThanOrEqual(255);
    });
});

test('a task template is not every day until it is marked as such', function () {
    $taskTemplate = TaskTemplate::factory()->create();

    expect($taskTemplate->is_every_day)->toBeFalse()
        ->and($taskTemplate->fresh()->is_every_day)->toBeFalse();

    $taskTemplate->update(['is_every_day' => true]);

    expect($taskTemplate->fresh()->is_every_day)->toBeTrue();
});
