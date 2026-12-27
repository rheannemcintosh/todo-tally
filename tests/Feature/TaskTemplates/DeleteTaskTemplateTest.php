<?php

use App\Models\TaskTemplate;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are sent to the login page and cannot delete a task template', function () {
    $taskTemplate = TaskTemplate::factory()->create();

    $this->delete(route('task-templates.destroy', $taskTemplate))->assertRedirect(route('login'));

    expect($taskTemplate->fresh())->not->toBeNull();
});

test('a user can delete a task template and is told, and their others are kept', function () {
    $user = User::factory()->create();
    $plants = TaskTemplate::factory()->for($user)->create(['name' => 'Water the plants']);
    $washing = TaskTemplate::factory()->for($user)->create(['name' => 'Do the washing']);

    $this->actingAs($user)
        ->delete(route('task-templates.destroy', $plants))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Task template deleted.'])
        ->assertRedirect(route('task-templates.index'));

    expect($plants->fresh())->toBeNull();

    $this->get(route('task-templates.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('taskTemplates', 1)
            ->where('taskTemplates.0.id', $washing->id));
});

test('deleting the only task template leaves an empty list', function () {
    $user = User::factory()->create();
    $taskTemplate = TaskTemplate::factory()->for($user)->create();

    $this->actingAs($user)
        ->followingRedirects()
        ->delete(route('task-templates.destroy', $taskTemplate))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-templates/Index')
            ->has('taskTemplates', 0));
});

test('a new task template can have the name of a deleted one', function () {
    $user = User::factory()->create();
    $deleted = TaskTemplate::factory()->for($user)->create(['name' => 'Water the plants']);

    $this->actingAs($user)->delete(route('task-templates.destroy', $deleted));

    $this->post(route('task-templates.store'), ['name' => 'Water the plants'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-templates.index'));

    $new = $user->taskTemplates()->sole();

    expect($new->name)->toBe('Water the plants')
        ->and($new->id)->not->toBe($deleted->id);
});

test('another user\'s task template is not found and is kept', function () {
    $taskTemplate = TaskTemplate::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('task-templates.destroy', $taskTemplate))
        ->assertNotFound();

    expect($taskTemplate->fresh())->not->toBeNull();
});
