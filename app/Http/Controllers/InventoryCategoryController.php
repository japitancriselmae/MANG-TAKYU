<?php

namespace App\Http\Controllers;

use App\Models\InventoryCategory;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = $validated['search'] ?? null;

        $categories = InventoryCategory::query()
            ->withCount('ingredients')
            ->when($search, function ($query, $search) {
                // KINI ANG FIX: Gi-group nato ang OR aron dili mabuak ang uban queries (sama sa tenant_id)
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                      ->orWhere('description', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('inventory-categories.index', compact('categories', 'search'));
    }

    public function create(): View
    {
        return view('inventory-categories.create');
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:inventory_categories,name'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $category = DB::transaction(function () use ($validated, $activityLogger): InventoryCategory {
            $category = InventoryCategory::create($validated);

            // KUNG NAA KAY TENANT_ID SA DATABASE, I-UNCOMMENT KINI ARON MA-SAVE:
            // if (auth()->check() && !$category->tenant_id) {
            //     $category->tenant_id = auth()->user()->tenant_id;
            //     $category->save();
            // }

            $activityLogger->record(
                action: 'inventory_category.created',
                module: 'inventory',
                description: 'Inventory category created.',
                subject: $category,
                newValues: ['name' => $category->name],
            );

            return $category;
        });

        return redirect()
            ->route('inventory-categories.show', $category)
            ->with('success', 'Inventory category created successfully.');
    }

    public function show(InventoryCategory $inventoryCategory): View
    {
        $ingredients = $inventoryCategory->ingredients()
            ->with('inventories')
            ->orderBy('ingredient_name')
            ->paginate(12);

        return view(
            'inventory-categories.show',
            compact('inventoryCategory', 'ingredients')
        );
    }

    public function edit(InventoryCategory $inventoryCategory): View
    {
        return view('inventory-categories.edit', compact('inventoryCategory'));
    }

    public function update(
        Request $request,
        InventoryCategory $inventoryCategory,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('inventory_categories', 'name')->ignore($inventoryCategory->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $inventoryCategory, $activityLogger): void {
            $inventoryCategory = InventoryCategory::query()
                ->whereKey($inventoryCategory->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $oldValues = ['name' => $inventoryCategory->name];
            $inventoryCategory->update($validated);

            $activityLogger->record(
                action: 'inventory_category.updated',
                module: 'inventory',
                description: 'Inventory category updated.',
                subject: $inventoryCategory,
                oldValues: $oldValues,
                newValues: ['name' => $inventoryCategory->name],
            );
        });

        return redirect()
            ->route('inventory-categories.show', $inventoryCategory)
            ->with('success', 'Inventory category updated successfully.');
    }

    public function destroy(
        InventoryCategory $inventoryCategory,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        if ($inventoryCategory->ingredients()->exists()) {
            return back()->withErrors([
                'category' => 'This category cannot be deleted while it contains stock items.',
            ]);
        }

        DB::transaction(function () use ($inventoryCategory, $activityLogger): void {
            $oldValues = ['name' => $inventoryCategory->name];
            $inventoryCategory->delete();

            $activityLogger->record(
                action: 'inventory_category.deleted',
                module: 'inventory',
                description: 'Inventory category deleted.',
                subject: $inventoryCategory,
                oldValues: $oldValues,
            );
        });

        return redirect()
            ->route('inventory-categories.index')
            ->with('success', 'Inventory category deleted successfully.');
    }
}