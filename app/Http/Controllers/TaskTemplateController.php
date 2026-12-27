<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskTemplateRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TaskTemplateController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('task-templates/Index');
    }

    public function create(): Response
    {
        return Inertia::render('task-templates/Create');
    }

    public function store(StoreTaskTemplateRequest $request): RedirectResponse
    {
        try {
            $request->user()->taskTemplates()->create($request->taskTemplateAttributes());
        } catch (UniqueConstraintViolationException) {
            throw $request->nameTakenException();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task template created.')]);

        return to_route('task-templates.index');
    }
}
