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
    public function index(StakeholderCategory $stakeholderCategory, Request $request, SearchStakeholders $searchStakeholders): View
    {
        $stakeholders = $searchStakeholders->execute(
            $request->string('search')->value() ?: null,
            $stakeholderCategory->id,
        );

        return view('stakeholders.index', [
            'stakeholders' => $stakeholders,
            'category' => $stakeholderCategory,
            'search' => $request->string('search')->value(),
        ]);
    }

    public function create(StakeholderCategory $stakeholderCategory): View
    {
        return view('stakeholders.create', ['category' => $stakeholderCategory]);
    }

    public function store(Request $request, StakeholderCategory $stakeholderCategory, CreateStakeholder $createStakeholder): RedirectResponse
    {
        $validated = $this->validated($request);

        $createStakeholder->execute([...$validated, 'stakeholder_category_id' => $stakeholderCategory->id]);

        return redirect()->route('stakeholder-categories.stakeholders.index', $stakeholderCategory)
            ->with('status', 'Stakeholder created.');
    }

    public function show(Stakeholder $stakeholder): RedirectResponse
    {
        return redirect()->route('stakeholders.edit', $stakeholder);
    }

    public function edit(Stakeholder $stakeholder): View
    {
        $categories = StakeholderCategory::orderBy('name')->get();

        return view('stakeholders.edit', ['stakeholder' => $stakeholder, 'categories' => $categories]);
    }

    public function update(Request $request, Stakeholder $stakeholder, UpdateStakeholder $updateStakeholder): RedirectResponse
    {
        $validated = $this->validated($request, forUpdate: true);

        $updateStakeholder->execute($stakeholder, $validated);

        return redirect()->route('stakeholder-categories.stakeholders.index', $stakeholder->stakeholder_category_id)
            ->with('status', 'Stakeholder updated.');
    }

    public function destroy(Stakeholder $stakeholder, DeleteStakeholder $deleteStakeholder): RedirectResponse
    {
        $categoryId = $stakeholder->stakeholder_category_id;

        $deleteStakeholder->execute($stakeholder);

        return redirect()->route('stakeholder-categories.stakeholders.index', $categoryId)
            ->with('status', 'Stakeholder deleted.');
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

    private function validated(Request $request, bool $forUpdate = false): array
    {
        return $request->validate([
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
            ...($forUpdate ? ['stakeholder_category_id' => ['required', 'exists:stakeholder_categories,id']] : []),
        ]);
    }
}
