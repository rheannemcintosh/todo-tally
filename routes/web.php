<?php

use App\Http\Controllers\TaskTemplateController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::get('task-templates', [TaskTemplateController::class, 'index'])->name('task-templates.index');
    Route::get('task-templates/create', [TaskTemplateController::class, 'create'])->name('task-templates.create');
    Route::post('task-templates', [TaskTemplateController::class, 'store'])->name('task-templates.store');
});

require __DIR__.'/settings.php';
