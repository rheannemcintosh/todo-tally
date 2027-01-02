<?php

use App\Models\TaskTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A task template to change, with a name and description to compare against.
 */
function plantsTemplate(User $user): TaskTemplate
{
    return TaskTemplate::factory()->for($user)->create([
        'name' => 'Water the plants',
        'description' => 'Kitchen and living room',
    ]);
}

test('guests are sent to the login page and cannot change a task template', function () {
    $taskTemplate = plantsTemplate(User::factory()->create());

    $this->get(route('task-templates.edit', $taskTemplate))->assertRedirect(route('login'));
    $this->put(route('task-templates.update', $taskTemplate), ['name' => 'Feed the cat'])
        ->assertRedirect(route('login'));

    expect($taskTemplate->fresh()->name)->toBe('Water the plants');
});

test('the edit form is given the template as it is now and nothing else', function () {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);

    // An exact match, so anything extra, such as the owner's id, fails.
    $this->actingAs($user)
        ->get(route('task-templates.edit', $taskTemplate))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-templates/Edit')
            ->where('taskTemplate', [
                'id' => $taskTemplate->id,
                'name' => 'Water the plants',
                'description' => 'Kitchen and living room',
                'is_every_day' => false,
            ]));
});

test('a user can change a task template and is taken back to the task templates page and told', function () {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);
    $other = TaskTemplate::factory()->for($user)->create(['name' => 'Do the washing', 'description' => null]);

    $this->actingAs($user)
        ->put(route('task-templates.update', $taskTemplate), ['name' => 'Feed the cat', 'description' => 'Twice a day'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Task template updated.'])
        ->assertRedirect(route('task-templates.index'));

    $this->get(route('task-templates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('taskTemplates', [
                ['id' => $other->id, 'name' => 'Do the washing', 'description' => null, 'is_every_day' => false],
                ['id' => $taskTemplate->id, 'name' => 'Feed the cat', 'description' => 'Twice a day', 'is_every_day' => false],
            ]));
});

test('clearing the description leaves the task template without one', function (string $description) {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);

    $this->actingAs($user)
        ->put(route('task-templates.update', $taskTemplate), ['name' => 'Water the plants', 'description' => $description])
        ->assertSessionHasNoErrors();

    expect($taskTemplate->fresh()->description)->toBeNull();
})->with([
    'empty' => '',
    'only spaces' => '   ',
]);

test('a template can be marked as every day, and unticking it clears that', function (array $input) {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);

    $this->actingAs($user)
        ->put(route('task-templates.update', $taskTemplate), ['name' => 'Water the plants', 'is_every_day' => '1'])
        ->assertSessionHasNoErrors();

    expect($taskTemplate->fresh()->is_every_day)->toBeTrue();

    $this->get(route('task-templates.edit', $taskTemplate))
        ->assertInertia(fn (Assert $page) => $page->where('taskTemplate.is_every_day', true));

    $this->put(route('task-templates.update', $taskTemplate), ['name' => 'Water the plants', ...$input])
        ->assertSessionHasNoErrors();

    expect($taskTemplate->fresh()->is_every_day)->toBeFalse();
})->with([
    // What the browser does with an unticked checkbox.
    'not sent' => [[]],
    'sent as no' => [['is_every_day' => '0']],
    'sent empty' => [['is_every_day' => '']],
]);

test('a task template can keep its own name, or change only its capital letters', function (string $name) {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);

    $this->actingAs($user)
        ->put(route('task-templates.update', $taskTemplate), ['name' => $name, 'description' => 'Bedroom'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-templates.index'));

    expect($taskTemplate->fresh())
        ->name->toBe(trim($name))
        ->description->toBe('Bedroom');
})->with([
    'the same' => 'Water the plants',
    'other capital letters' => 'WATER the Plants',
    'spaces at either end' => '  Water the plants ',
]);

test('a task template cannot take the name of another of the user\'s templates', function (string $name) {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);
    TaskTemplate::factory()->for($user)->create(['name' => 'Feed the cat']);

    $this->actingAs($user)
        ->put(route('task-templates.update', $taskTemplate), ['name' => $name, 'description' => 'Bedroom'])
        ->assertSessionHasErrors(['name' => 'You already have a template with that name.']);

    expect($taskTemplate->fresh())
        ->name->toBe('Water the plants')
        ->description->toBe('Kitchen and living room');
})->with([
    'the same' => 'Feed the cat',
    'upper case' => 'FEED THE CAT',
]);

test('a name taken by another request while the change is being saved gets the same message', function () {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);

    // Runs after the checks have passed and just before the change is saved.
    TaskTemplate::updating(fn () => DB::table('task_templates')->insert([
        'user_id' => $user->id,
        'name' => 'feed the cat',
    ]));

    $this->actingAs($user)
        ->from(route('task-templates.edit', $taskTemplate))
        ->put(route('task-templates.update', $taskTemplate), ['name' => 'Feed the cat'])
        ->assertRedirect(route('task-templates.edit', $taskTemplate))
        ->assertSessionHasErrors(['name' => 'You already have a template with that name.']);

    expect($taskTemplate->fresh()->name)->toBe('Water the plants');
});

test('a task template can take a name that only another user has', function () {
    TaskTemplate::factory()->create(['name' => 'Feed the cat']);
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);

    $this->actingAs($user)
        ->put(route('task-templates.update', $taskTemplate), ['name' => 'Feed the cat'])
        ->assertSessionHasNoErrors();

    expect($taskTemplate->fresh()->name)->toBe('Feed the cat');
});

test('the same checks and messages apply as when creating, and the template stays as it was', function (array $input, array $errors) {
    $user = User::factory()->create();
    $taskTemplate = plantsTemplate($user);

    $this->actingAs($user)
        ->from(route('task-templates.edit', $taskTemplate))
        ->put(route('task-templates.update', $taskTemplate), ['name' => 'Feed the cat', 'description' => 'Bedroom', ...$input])
        ->assertRedirect(route('task-templates.edit', $taskTemplate))
        ->assertSessionHasErrors($errors);

    expect($taskTemplate->fresh())
        ->name->toBe('Water the plants')
        ->description->toBe('Kitchen and living room');
})->with([
    'no name' => [['name' => ''], ['name' => 'Please enter a name.']],
    'name too long' => [['name' => str_repeat('n', 101)], ['name' => 'The name cannot be longer than 100 characters.']],
    'description too long' => [['description' => str_repeat('d', 256)], ['description' => 'The description cannot be longer than 255 characters.']],
    'every day is not a yes or no' => [['is_every_day' => 'sometimes'], ['is_every_day' => 'Please tick or untick "Add to every day".']],
]);

test('another user\'s task template is not found and stays as it was', function (array $input) {
    $taskTemplate = plantsTemplate(User::factory()->create());

    $this->actingAs(User::factory()->create());

    $this->get(route('task-templates.edit', $taskTemplate))->assertNotFound();
    $this->put(route('task-templates.update', $taskTemplate), $input)->assertNotFound();

    expect($taskTemplate->fresh())
        ->name->toBe('Water the plants')
        ->description->toBe('Kitchen and living room');
})->with([
    'valid changes' => [['name' => 'Feed the cat', 'description' => 'Twice a day']],
    // Not found comes before any message about what was typed.
    'an empty name' => [['name' => '']],
]);

test('a task template that does not exist is not found', function (string $id) {
    $this->actingAs(User::factory()->create());

    $this->get("/task-templates/{$id}/edit")->assertNotFound();
    $this->put("/task-templates/{$id}", ['name' => 'Feed the cat'])->assertNotFound();
})->with([
    'no such number' => '999999',
    'not a number' => 'plants',
    'a number too big for the database' => '99999999999999999999',
]);
