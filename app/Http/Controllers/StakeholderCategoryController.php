<?php

namespace App\Http\Controllers;

use App\Actions\StakeholderCategory\CreateStakeholderCategory;
use App\Actions\StakeholderCategory\DeleteStakeholderCategory;
use App\Actions\StakeholderCategory\UpdateStakeholderCategory;
use App\Models\StakeholderCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StakeholderCategoryController extends Controller
{
    public function index(): View
    {
        $categories = StakeholderCategory::withCount('stakeholders')->orderBy('name')->paginate(15);

        return view('stakeholder-categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('stakeholder-categories.create');
    }

    public function store(Request $request, CreateStakeholderCategory $createStakeholderCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $createStakeholderCategory->execute($validated);

        return redirect()->route('stakeholder-categories.index')->with('status', 'Category created.');
    }

    public function show(StakeholderCategory $stakeholderCategory): RedirectResponse
    {
        return redirect()->route('stakeholder-categories.edit', $stakeholderCategory);
    }

    public function edit(StakeholderCategory $stakeholderCategory): View
    {
        return view('stakeholder-categories.edit', ['category' => $stakeholderCategory]);
    }

    public function update(Request $request, StakeholderCategory $stakeholderCategory, UpdateStakeholderCategory $updateStakeholderCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $updateStakeholderCategory->execute($stakeholderCategory, $validated);

        return redirect()->route('stakeholder-categories.index')->with('status', 'Category updated.');
    }

    public function destroy(StakeholderCategory $stakeholderCategory, DeleteStakeholderCategory $deleteStakeholderCategory): RedirectResponse
    {
        $deleteStakeholderCategory->execute($stakeholderCategory);

        return redirect()->route('stakeholder-categories.index')->with('status', 'Category deleted.');
    }
}
