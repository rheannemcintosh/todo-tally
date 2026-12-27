<?php

use App\Models\TaskTemplate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the page lists the name and full description of each task template and nothing else', function () {
    $user = User::factory()->create();
    $longest = TaskTemplate::factory()->for($user)->create([
        'name' => str_repeat('n', 100),
        'description' => str_repeat('d', 255),
    ]);
    $plants = TaskTemplate::factory()->for($user)->create([
        'name' => 'Water the plants',
        'description' => "Kitchen\nLiving room",
    ]);

    // An exact match, so anything extra, such as the owner's id, fails.
    $this->actingAs($user)
        ->get(route('task-templates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-templates/Index')
            ->where('taskTemplates', [
                ['id' => $longest->id, 'name' => str_repeat('n', 100), 'description' => str_repeat('d', 255)],
                ['id' => $plants->id, 'name' => 'Water the plants', 'description' => "Kitchen\nLiving room"],
            ]));
});

test('task templates are in alphabetical order, whatever their capital letters', function () {
    $user = User::factory()->create();

    foreach (['cook dinner', 'Do the washing', 'Brush teeth', 'air the bedroom'] as $name) {
        TaskTemplate::factory()->for($user)->create(['name' => $name]);
    }

    $this->actingAs($user)
        ->get(route('task-templates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('taskTemplates', fn ($taskTemplates) => $taskTemplates->pluck('name')->all() === [
                'air the bedroom',
                'Brush teeth',
                'cook dinner',
                'Do the washing',
            ]));
});

test('a task template without a description is listed with none', function () {
    $user = User::factory()->create();
    TaskTemplate::factory()->for($user)->create(['description' => null]);

    $this->actingAs($user)
        ->get(route('task-templates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('taskTemplates', 1)
            ->where('taskTemplates.0.description', null));
});

test('a user only sees their own task templates', function () {
    $user = User::factory()->create();
    $own = TaskTemplate::factory()->for($user)->create();
    TaskTemplate::factory()->create();

    $this->actingAs($user)
        ->get(route('task-templates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('taskTemplates', 1)
            ->where('taskTemplates.0.id', $own->id));
});

test('the list is empty for a user with no task templates, even when others have some', function () {
    TaskTemplate::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('task-templates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('taskTemplates', 0));
});

test('a task template is in the list straight after it is created', function () {
    $this->actingAs(User::factory()->create())
        ->followingRedirects()
        ->post(route('task-templates.store'), ['name' => 'Water the plants', 'description' => 'Kitchen'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-templates/Index')
            ->has('taskTemplates', 1)
            ->where('taskTemplates.0.name', 'Water the plants')
            ->where('taskTemplates.0.description', 'Kitchen'));
});
