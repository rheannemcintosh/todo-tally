<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskTemplateRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskTemplateController extends Controller
{
    /**
     * Show the user's task templates in alphabetical order. The name column
     * ignores case, so capital letters make no difference to the order.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('task-templates/Index', [
            'taskTemplates' => $request->user()->taskTemplates()
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'description']),
        ]);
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
