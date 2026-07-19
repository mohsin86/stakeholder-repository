<?php

namespace App\Http\Controllers;

use App\Actions\Stakeholder\CreateStakeholder;
use App\Actions\Stakeholder\DeleteStakeholder;
use App\Actions\Stakeholder\SearchStakeholders;
use App\Actions\Stakeholder\UpdateStakeholder;
use App\Models\Stakeholder;
use App\Models\StakeholderCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StakeholderController extends Controller
{
    public function index(Request $request, SearchStakeholders $searchStakeholders): View
    {
        $categoryId = $request->integer('category') ?: null;
        $sort = $request->string('sort')->value();
        $perPage = $this->perPage($request);

        $stakeholders = $searchStakeholders->execute(
            $request->string('search')->value() ?: null,
            $categoryId,
            perPage: $perPage,
            sortByPriority: $sort === 'priority',
        );

        $stakeholders->getCollection()->load('category');

        return view('stakeholders.index', [
            'stakeholders' => $stakeholders,
            'categories' => StakeholderCategory::orderBy('name')->get(),
            'search' => $request->string('search')->value(),
            'selectedCategory' => $categoryId,
            'sort' => $sort,
            'perPage' => $perPage,
        ]);
    }

    public function create(Request $request): View
    {
        return view('stakeholders.create', [
            'categories' => StakeholderCategory::orderBy('name')->get(),
            'selectedCategory' => $request->integer('category') ?: null,
        ]);
    }

    public function store(Request $request, CreateStakeholder $createStakeholder): RedirectResponse
    {
        $validated = $this->validated($request);

        $createStakeholder->execute($validated);

        return redirect()->route('stakeholders.index')->with('status', 'Stakeholder created.');
    }

    public function show(Stakeholder $stakeholder): RedirectResponse
    {
        return redirect()->route('stakeholders.edit', $stakeholder);
    }

    public function edit(Stakeholder $stakeholder): View
    {
        return view('stakeholders.edit', [
            'stakeholder' => $stakeholder,
            'categories' => StakeholderCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Stakeholder $stakeholder, UpdateStakeholder $updateStakeholder): RedirectResponse
    {
        $validated = $this->validated($request);

        $updateStakeholder->execute($stakeholder, $validated);

        return redirect()->route('stakeholders.index')->with('status', 'Stakeholder updated.');
    }

    public function destroy(Stakeholder $stakeholder, DeleteStakeholder $deleteStakeholder): RedirectResponse
    {
        $deleteStakeholder->execute($stakeholder);

        return redirect()->route('stakeholders.index')->with('status', 'Stakeholder deleted.');
    }

    /**
     * JSON typeahead endpoint for the task form's stakeholder picker.
     */
    public function search(Request $request, SearchStakeholders $searchStakeholders): JsonResponse
    {
        $results = $searchStakeholders->execute($request->string('q')->value() ?: null, perPage: 10);

        return response()->json(
            $results->getCollection()->map(fn (Stakeholder $stakeholder) => [
                'id' => $stakeholder->id,
                'name' => $stakeholder->name,
                'phone' => $stakeholder->phone,
                'email' => $stakeholder->email,
            ])->values()
        );
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'stakeholder_category_id' => ['required', 'exists:stakeholder_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'likes' => ['nullable', 'string'],
            'dislikes' => ['nullable', 'string'],
            'expectations' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'influence_level' => ['required', 'in:low,medium,high'],
            'interest_level' => ['required', 'in:low,medium,high'],
            'communication_preference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
