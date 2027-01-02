<?php

use App\Http\Controllers\DailyListController;
use App\Http\Controllers\TaskCompletionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskTemplateController;
use Illuminate\Support\Facades\Route;

// Anything else in the address is not found, as SQL Server fails when asked to
// look for an id that is not a number or is too big.
Route::pattern('dailyList', '[0-9]{1,18}');
Route::pattern('task', '[0-9]{1,18}');
Route::pattern('taskTemplate', '[0-9]{1,18}');

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::get('daily-lists', [DailyListController::class, 'index'])->name('daily-lists.index');
    Route::get('daily-lists/create', [DailyListController::class, 'create'])->name('daily-lists.create');
    Route::post('daily-lists', [DailyListController::class, 'store'])->name('daily-lists.store');
    Route::get('daily-lists/{dailyList}', [DailyListController::class, 'show'])
        ->middleware('can:view,dailyList')
        ->name('daily-lists.show');
    Route::delete('daily-lists/{dailyList}', [DailyListController::class, 'destroy'])
        ->middleware('can:delete,dailyList')
        ->name('daily-lists.destroy');

    Route::post('daily-lists/{dailyList}/tasks', [TaskController::class, 'store'])
        ->middleware('can:update,dailyList')
        ->name('daily-lists.tasks.store');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])
        ->middleware('can:delete,task')
        ->name('tasks.destroy');
    Route::put('tasks/{task}/completion', [TaskCompletionController::class, 'update'])
        ->middleware('can:update,task')
        ->name('tasks.completion.update');

    Route::get('task-templates', [TaskTemplateController::class, 'index'])->name('task-templates.index');
    Route::get('task-templates/create', [TaskTemplateController::class, 'create'])->name('task-templates.create');
    Route::post('task-templates', [TaskTemplateController::class, 'store'])->name('task-templates.store');
    Route::get('task-templates/{taskTemplate}/edit', [TaskTemplateController::class, 'edit'])
        ->middleware('can:update,taskTemplate')
        ->name('task-templates.edit');
    Route::match(['put', 'patch'], 'task-templates/{taskTemplate}', [TaskTemplateController::class, 'update'])
        ->middleware('can:update,taskTemplate')
        ->name('task-templates.update');
    Route::delete('task-templates/{taskTemplate}', [TaskTemplateController::class, 'destroy'])
        ->middleware('can:delete,taskTemplate')
        ->name('task-templates.destroy');
});

require __DIR__.'/settings.php';
