@extends('layouts.app')

@section('title', 'Inventory')
@section('page-title', 'Inventory')
@section('page-subtitle', 'Track stock levels and manage ingredients.')

@section('content')
{{-- KINI NALANG NGA LINYA ANG NAHABILIN PARA SA TABS --}}
@include('partials.inventory-tabs')

@php
    $isStockTab = $activeTab === 'stock';
    $isIngredientsTab = $activeTab === 'ingredients';
    $isImportTab = $activeTab === 'import';
@endphp

@if ($isStockTab)

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-800">Stock Items</h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ $inventories->total() }} record(s)</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('inventories.create') }}"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#E31E24] hover:bg-red-700
                  text-white font-semibold shadow-lg shadow-red-500/20 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Add Stock Item
        </a>
        <a href="{{ route('ingredients.create') }}"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700
                  text-white font-semibold shadow-lg shadow-amber-500/20 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            Add Ingredient
        </a>
    </div>
</div>

@if ($errors->any())
    <p role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
@endif

@if ($missingRecipeStock->isNotEmpty())
    <details class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer font-semibold text-amber-950">
            Set up missing recipe stock ({{ $missingRecipeStock->count() }})
        </summary>
        <p class="mt-2 text-sm text-amber-900">
            The cashier cannot sell products that need these ingredients. Enter the amount on hand for each ingredient you counted.
            Leave other fields blank to skip them.
        </p>
        <form action="{{ route('inventories.recipe-stock') }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($missingRecipeStock as $ingredient)
                    <label class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-100 bg-white p-3">
                        <span class="text-sm font-medium text-slate-800">{{ $ingredient->ingredient_name }}</span>
                        <span class="flex items-center gap-2">
                            <input type="number" name="opening[{{ $ingredient->ingredient_id }}]"
                                   value="{{ old('opening.'.$ingredient->ingredient_id) }}" placeholder="On hand"
                                   min="0" max="99999999.99" step="0.01"
                                   class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <span class="text-xs text-slate-600">{{ $ingredient->unit }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                Save opening stock
            </button>
        </form>
    </details>
@endif

<form method="GET" action="{{ route('inventories.index') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-5">
    <input type="hidden" name="tab" value="stock">
    <label class="sr-only" for="inventory-search">Search stock</label>
    <input id="inventory-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search ingredient or SKU"
           class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-[#E31E24] focus:ring-[#E31E24]/20">
    <label class="sr-only" for="inventory-category-filter">Category</label>
    <select id="inventory-category-filter" name="category" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
        <option value="">All categories</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <label class="sr-only" for="inventory-stock-filter">Stock level</label>
    <select id="inventory-stock-filter" name="stock_level" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
        <option value="">All stock levels</option>
        <option value="in-stock" @selected(($filters['stock_level'] ?? '') === 'in-stock')>In stock</option>
        <option value="low-stock" @selected(($filters['stock_level'] ?? '') === 'low-stock')>Low stock</option>
        <option value="out-of-stock" @selected(($filters['stock_level'] ?? '') === 'out-of-stock')>Out of stock</option>
    </select>
    <label class="sr-only" for="inventory-sort">Sort stock</label>
    <select id="inventory-sort" name="sort" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
        <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Name (A–Z)</option>
        <option value="quantity" @selected(($filters['sort'] ?? '') === 'quantity')>Lowest stock</option>
        <option value="updated" @selected(($filters['sort'] ?? '') === 'updated')>Recently updated</option>
    </select>
    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Apply filters</button>
</form>

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if ($inventories->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr class="text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3 font-semibold">Ingredient</th>
                        <th class="px-6 py-3 font-semibold">Category / SKU</th>
                        <th class="px-6 py-3 font-semibold">Unit</th>
                        <th class="px-6 py-3 font-semibold">Current Qty</th>
                        <th class="px-6 py-3 font-semibold">Minimum Stock</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                        <th class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($inventories as $item)
                        @php
                            $isOutOfStock = $item->isOutOfStock();
                            $isLow = $item->isLowStock();
                        @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $item->ingredient->ingredient_name ?? 'Unknown Ingredient' }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="block text-slate-700">{{ $item->ingredient->inventoryCategory->name ?? 'Uncategorized' }}</span>
                                <span class="font-mono text-xs text-slate-400">{{ $item->ingredient->sku ?: '—' }}</span>
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                {{ $item->ingredient->unit ?? '' }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-800">
                                {{ number_format($item->quantity, 2) }}
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                {{ number_format($item->minimum_stock, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($isOutOfStock)
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-[#E31E24]">Out of Stock</span>
                                @elseif ($isLow)
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Low Stock</span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Sufficient</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('inventories.show', $item) }}"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                        View
                                    </a>
                                    <a href="{{ route('inventories.edit', $item) }}"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200 transition">
                                        Edit
                                    </a>

                                    <form action="{{ route('inventories.destroy', $item) }}" method="POST"
                                          onsubmit="return confirm('Remove this stock item?');">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-100 text-red-700 hover:bg-red-200 transition">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="px-6 py-20 text-center">
            <div class="text-5xl mb-3">📦</div>
            <p class="font-bold text-slate-700">No stock items yet</p>
            <p class="text-sm text-slate-500 mt-1 mb-6">Add ingredients to inventory to track stock levels.</p>
            <a href="{{ route('inventories.create') }}"
               class="inline-block px-6 py-3 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold transition">
                Add First Stock Item
            </a>
        </div>
    @endif
    @if ($inventories->hasPages())
        <div class="border-t border-slate-100 px-6 py-4">{{ $inventories->links() }}</div>
    @endif
</div>

@elseif ($isIngredientsTab)

@if ($errors->has('ingredient'))
    <p role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('ingredient') }}</p>
@endif

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-800">Ingredients</h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ $ingredients->count() }} ingredient(s)</p>
    </div>
    <a href="{{ route('ingredients.create') }}"
       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#E31E24] hover:bg-red-700
              text-white font-semibold shadow-lg shadow-red-500/20 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Add Ingredient
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if ($ingredients->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr class="text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3 font-semibold">Ingredient Name</th>
                        <th class="px-6 py-3 font-semibold">Unit</th>
                        <th class="px-6 py-3 font-semibold">Minimum Stock</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                        <th class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($ingredients as $ingredient)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $ingredient->ingredient_name }}
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                {{ $ingredient->unit }}
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                {{ number_format($ingredient->minimum_stock, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($ingredient->status === 'Active')
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Active</span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">Inactive</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('ingredients.edit', $ingredient) }}"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200 transition">
                                        Edit
                                    </a>
                                    <form action="{{ route('ingredients.destroy', $ingredient) }}" method="POST"
                                          onsubmit="return confirm('Delete this ingredient and its empty stock record?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-100 text-red-700 hover:bg-red-200 transition">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="px-6 py-20 text-center">
            <div class="text-5xl mb-3">🧂</div>
            <p class="font-bold text-slate-700">No ingredients yet</p>
            <p class="text-sm text-slate-500 mt-1 mb-6">Start by adding your first ingredient.</p>
            <a href="{{ route('ingredients.create') }}"
               class="inline-block px-6 py-3 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold transition">
                Add First Ingredient
            </a>
        </div>
    @endif
</div>

@elseif ($activeTab === 'recipes')

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-800">Product Recipes</h2>
        <p class="text-sm text-slate-500 mt-0.5">{{ $productIngredients->count() }} recipe(s)</p>
    </div>
    <a href="{{ route('product-ingredients.create') }}"
       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#E31E24] hover:bg-red-700
              text-white font-semibold shadow-lg shadow-red-500/20 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Add Recipe Ingredient
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if ($productIngredients->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr class="text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3 font-semibold">ID</th>
                        <th class="px-6 py-3 font-semibold">Product</th>
                        <th class="px-6 py-3 font-semibold">Ingredient</th>
                        <th class="px-6 py-3 font-semibold">Quantity Required</th>
                        <th class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($productIngredients as $recipe)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 font-mono text-xs text-slate-500">
                                #{{ str_pad($recipe->product_ingredient_id, 3, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $recipe->product->product_name ?? 'Unknown Product' }}
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                {{ $recipe->ingredient->ingredient_name ?? 'Unknown Ingredient' }}
                            </td>
                            <td class="px-6 py-4 text-slate-700">
                                {{ number_format($recipe->quantity_required, 2) }}
                                {{ $recipe->ingredient->unit ?? '' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('product-ingredients.show', $recipe) }}"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                        View
                                    </a>
                                    <a href="{{ route('product-ingredients.edit', $recipe) }}"
                                       class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200 transition">
                                        Edit
                                    </a>
                                    <form action="{{ route('product-ingredients.destroy', $recipe) }}" method="POST"
                                          onsubmit="return confirm('Remove this ingredient?');">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-100 text-red-700 hover:bg-red-200 transition">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="px-6 py-20 text-center">
            <div class="text-5xl mb-3">📖</div>
            <p class="font-bold text-slate-700">No recipes yet</p>
            <p class="text-sm text-slate-500 mt-1 mb-6">Add ingredients to a product to create a recipe.</p>
            <a href="{{ route('product-ingredients.create') }}"
               class="inline-block px-6 py-3 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold transition">
                Add First Recipe
            </a>
        </div>
    @endif
</div>

@else

<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <h2 class="text-xl font-bold text-slate-800">Import stock from CSV</h2>
        <p class="mt-1 text-sm text-slate-600">Upload ingredients and their starting quantities. Valid rows will be imported; rows with errors will be skipped with a reason.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-semibold text-slate-800">Required columns</p>
        <code class="mt-2 block overflow-x-auto rounded-lg bg-slate-50 p-3 text-sm text-slate-700">ingredient_name,category_name,unit,quantity,minimum_stock,purchase_price,status</code>
        <p class="mt-2 text-xs text-slate-500">Keep the headers in this order. Each valid row creates an ingredient and opening stock; categories are created when needed. Ingredient names must be new, status must be Active or Inactive, and quantities and prices must be zero or higher with up to two decimal places. Invalid rows are skipped and listed below with their reasons.</p>

        <form action="{{ route('inventories.import') }}" method="POST" enctype="multipart/form-data" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="stock-csv" class="mb-2 block text-sm font-semibold text-slate-700">Choose CSV file</label>
                <input id="stock-csv" name="file" type="file" accept=".csv,text/csv" required class="block w-full rounded-xl border border-slate-200 p-3 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold">
                <p class="mt-1 text-xs text-slate-500">CSV only, up to 2 MB and 500 stock rows per import.</p>
                @if ($errors->has('file'))
                    <div role="alert" class="mt-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <p class="font-semibold">Nothing was imported. Fix these CSV issues and try again:</p>
                        <ul class="mt-2 list-inside list-disc space-y-1 break-words">
                            @foreach ($errors->get('file') as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
            <button type="submit" class="rounded-xl bg-[#E31E24] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">Import stock</button>
        </form>

        @if (session()->has('import_result'))
            @php($importResult = session('import_result'))
            <div role="status" aria-live="polite" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">CSV import complete</p>
                <p class="mt-1">{{ $importResult['imported_count'] }} row(s) imported; {{ count($importResult['rejected_rows']) }} row(s) skipped.</p>

                @if ($importResult['imported_count'] === 0 && $importResult['rejected_rows'] === [])
                    <p class="mt-2">The file did not contain any stock rows.</p>
                @endif

                @if ($importResult['rejected_rows'] !== [])
                    <p class="mt-3 font-semibold">Rows skipped and why</p>
                    <ul class="mt-2 list-inside list-disc space-y-1 break-words">
                        @foreach ($importResult['rejected_rows'] as $rejectedRow)
                            <li><span class="font-semibold">Row {{ $rejectedRow['row'] }}:</span> {{ implode(' ', $rejectedRow['reasons']) }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>
</div>

@endif

@endsection
