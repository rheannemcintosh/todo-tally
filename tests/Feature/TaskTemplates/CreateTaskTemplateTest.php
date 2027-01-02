<?php

use App\Models\TaskTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

const VALID_TASK_TEMPLATE = [
    'name' => 'Water the plants',
    'description' => 'Kitchen and living room',
];

const NAME_TOO_LONG = 'The name cannot be longer than 100 characters.';
const DESCRIPTION_TOO_LONG = 'The description cannot be longer than 255 characters.';
const NAME_TAKEN = 'You already have a template with that name.';

test('guests are sent to the login page from the task template pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['task-templates.index', 'task-templates.create']);

test('guests cannot create a task template', function () {
    $this->post(route('task-templates.store'), VALID_TASK_TEMPLATE)
        ->assertRedirect(route('login'));

    expect(TaskTemplate::count())->toBe(0);
});

test('signed-in users see the task templates page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('task-templates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('task-templates/Index'));
});

test('signed-in users see the create task template form', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('task-templates.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('task-templates/Create'));
});

test('a user can create a task template and is taken back to the task templates page and told', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('task-templates.store'), VALID_TASK_TEMPLATE)
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Task template created.'])
        ->assertRedirect(route('task-templates.index'));

    $taskTemplate = TaskTemplate::sole();

    expect($taskTemplate->user->is($user))->toBeTrue()
        ->and($taskTemplate->name)->toBe('Water the plants')
        ->and($taskTemplate->description)->toBe('Kitchen and living room');
});

test('a task template can be saved without a description', function (array $input) {
    $this->actingAs(User::factory()->create())
        ->post(route('task-templates.store'), ['name' => 'Water the plants', ...$input])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-templates.index'));

    expect(TaskTemplate::sole()->description)->toBeNull();
})->with([
    'left empty' => [['description' => '']],
    'only spaces' => [['description' => '   ']],
    'not sent' => [[]],
]);

test('a new task template is every day only when that is ticked', function (array $input, bool $isEveryDay) {
    $this->actingAs(User::factory()->create())
        ->post(route('task-templates.store'), [...VALID_TASK_TEMPLATE, ...$input])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-templates.index'));

    expect(TaskTemplate::sole()->is_every_day)->toBe($isEveryDay);
})->with([
    'ticked' => [['is_every_day' => '1'], true],
    // An unticked checkbox isn't sent at all.
    'unticked' => [[], false],
]);

test('an every day choice that is not a yes or no is refused instead of failing', function (mixed $value) {
    $this->actingAs(User::factory()->create())
        ->post(route('task-templates.store'), [...VALID_TASK_TEMPLATE, 'is_every_day' => $value])
        ->assertSessionHasErrors(['is_every_day' => 'Please tick or untick "Add to every day".']);

    expect(TaskTemplate::count())->toBe(0);
})->with([
    'a word' => 'sometimes',
    'another number' => '2',
    'an array' => [['1']],
]);

test('a task template needs a name', function (string $name) {
    $this->actingAs(User::factory()->create())
        ->post(route('task-templates.store'), [...VALID_TASK_TEMPLATE, 'name' => $name])
        ->assertSessionHasErrors(['name' => 'Please enter a name.']);

    expect(TaskTemplate::count())->toBe(0);
})->with([
    'empty' => '',
    'only spaces' => '   ',
]);

test('a user cannot have two task templates with the same name', function (string $name) {
    $user = User::factory()->create();
    TaskTemplate::factory()->for($user)->create(['name' => 'Water the plants']);

    $this->actingAs($user)
        ->post(route('task-templates.store'), [...VALID_TASK_TEMPLATE, 'name' => $name])
        ->assertSessionHasErrors(['name' => NAME_TAKEN]);

    expect($user->taskTemplates()->count())->toBe(1);
})->with([
    'the same' => 'Water the plants',
    'lower case' => 'water the plants',
    'upper case' => 'WATER THE PLANTS',
    'spaces at either end' => '  water the plants ',
]);

test('a name taken by another request while this one is being saved gets the same message', function () {
    $user = User::factory()->create();

    // Runs after the checks have passed and just before the template is saved.
    TaskTemplate::creating(fn () => DB::table('task_templates')->insert([
        'user_id' => $user->id,
        'name' => 'water the plants',
    ]));

    $this->actingAs($user)
        ->from(route('task-templates.create'))
        ->post(route('task-templates.store'), VALID_TASK_TEMPLATE)
        ->assertRedirect(route('task-templates.create'))
        ->assertSessionHasErrors(['name' => NAME_TAKEN]);

    expect($user->taskTemplates()->pluck('name')->all())->toBe(['water the plants']);
});

test('two different users can each have a task template with the same name', function () {
    TaskTemplate::factory()->create(['name' => 'Water the plants']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('task-templates.store'), VALID_TASK_TEMPLATE)
        ->assertSessionHasNoErrors();

    expect($user->taskTemplates()->sole()->name)->toBe('Water the plants');
});

test('a name or description that is too long is refused, saying which one', function (array $input, array $errors, array $valid) {
    $this->actingAs(User::factory()->create())
        ->post(route('task-templates.store'), [...VALID_TASK_TEMPLATE, ...$input])
        ->assertSessionHasErrors($errors)
        ->assertSessionDoesntHaveErrors($valid);

    expect(TaskTemplate::count())->toBe(0);
})->with([
    'name' => [['name' => str_repeat('n', 101)], ['name' => NAME_TOO_LONG], ['description']],
    'description' => [['description' => str_repeat('d', 256)], ['description' => DESCRIPTION_TOO_LONG], ['name']],
    // An emoji takes up two characters in the database.
    'name of emoji' => [['name' => str_repeat('🌱', 51)], ['name' => NAME_TOO_LONG], ['description']],
    'description of emoji' => [['description' => str_repeat('🌱', 128)], ['description' => DESCRIPTION_TOO_LONG], ['name']],
]);

test('a name and description of exactly the longest length are saved in full', function (string $name, string $description) {
    $this->actingAs(User::factory()->create())
        ->post(route('task-templates.store'), ['name' => $name, 'description' => $description])
        ->assertSessionHasNoErrors();

    $taskTemplate = TaskTemplate::sole();

    expect($taskTemplate->name)->toBe($name)
        ->and($taskTemplate->description)->toBe($description);
})->with([
    'plain letters' => [str_repeat('n', 100), str_repeat('d', 255)],
    'accented letters' => [str_repeat('é', 100), str_repeat('é', 255)],
    'emoji' => [str_repeat('🌱', 50), str_repeat('🌱', 127)],
]);

test('after an error the user goes back to the form', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('task-templates.create'))
        ->post(route('task-templates.store'), [...VALID_TASK_TEMPLATE, 'name' => ''])
        ->assertRedirect(route('task-templates.create'))
        ->assertSessionHasInput('description', 'Kitchen and living room');
});

test('text that is not valid UTF-8 is refused instead of failing', function (string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('task-templates.store'), [...VALID_TASK_TEMPLATE, $field => "Plants \xFF"])
        ->assertRedirect()
        ->assertSessionHasErrors([$field => "The {$field} contains characters that can't be saved."]);

    expect(TaskTemplate::count())->toBe(0);
})->with(['name', 'description']);
