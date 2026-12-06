@extends('layouts.app')

@section('title', 'Products & Inventory')
@section('page-title', 'Products & Inventory')
@section('page-subtitle', 'Manage products, recipes, stock, and reports.')

@section('content')

@php
    $activeTab = $activeTab ?? 'products';
    $alertCount = $outOfStockInventories->count() + $lowStockInventories->count();
@endphp

{{-- ============ TABS ============ --}}
<div class="mb-6 border-b border-slate-200 overflow-x-auto">
    <nav class="flex flex-nowrap gap-1 -mb-px min-w-max">
        <a href="{{ route('products.index', ['tab' => 'products']) }}"
           class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 transition
                  {{ $activeTab === 'products' ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Products
            <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $activeTab === 'products' ? 'bg-red-100 text-[#E31E24]' : 'bg-slate-100 text-slate-500' }}">{{ $products->count() }}</span>
        </a>

        <a href="{{ route('products.index', ['tab' => 'recipes']) }}"
           class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 transition
                  {{ $activeTab === 'recipes' ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Recipes
            <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $activeTab === 'recipes' ? 'bg-red-100 text-[#E31E24]' : 'bg-slate-100 text-slate-500' }}">{{ $productIngredients->count() }}</span>
        </a>

        <a href="{{ route('products.index', ['tab' => 'stock']) }}"
           class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 transition
                  {{ $activeTab === 'stock' ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Stock & Alerts
            @if($alertCount > 0)
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-red-500 text-white shadow-sm">{{ $alertCount }}</span>
            @endif
        </a>

        <a href="{{ route('inventories.index', ['tab' => 'import']) }}"
           class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 border-transparent text-slate-500 transition hover:text-slate-700 hover:border-slate-300">
            Import Stock CSV
        </a>

        <a href="{{ route('products.index', ['tab' => 'categories']) }}"
           class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 transition
                  {{ $activeTab === 'categories' ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Categories
        </a>

        <a href="{{ route('products.index', ['tab' => 'reports']) }}"
           class="inline-flex items-center gap-2 px-5 py-3 text-sm font-semibold border-b-2 transition
                  {{ $activeTab === 'reports' ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Inventory Reports
        </a>
    </nav>
</div>

{{-- ========================================== --}}
{{-- TAB 1: PRODUCTS --}}
{{-- ========================================== --}}
@if ($activeTab === 'products')
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800">Products</h2>
        <a href="{{ route('products.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold shadow-lg shadow-red-500/20 transition">
            + Add Product
        </a>
    </div>

    <!-- Existing Products Form and Table ... -->
    <form method="GET" action="{{ route('products.index') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-3">
        <input type="hidden" name="tab" value="products">
        <input id="product-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search products" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:border-[#E31E24] focus:ring-[#E31E24]/20">
        <select id="product-status" name="status" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
            <option value="">All statuses</option>
            <option value="Active" @selected(($filters['status'] ?? '') === 'Active')>Active</option>
            <option value="Inactive" @selected(($filters['status'] ?? '') === 'Inactive')>Inactive</option>
        </select>
        <div class="flex gap-2">
            <select id="product-sort" name="sort" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm">
                <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Name (A–Z)</option>
                <option value="price" @selected(($filters['sort'] ?? '') === 'price')>Price (lowest)</option>
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Filter</button>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        @if ($products->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm min-w-[600px] whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr class="text-xs uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3 font-semibold">Product</th>
                            <th class="px-6 py-3 font-semibold">Price</th>
                            <th class="px-6 py-3 font-semibold">Status</th>
                            <th class="px-6 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($products as $product)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($product->image_path)
                                            <img src="{{ asset('storage/'.$product->image_path) }}" class="h-12 w-12 rounded-lg border border-slate-200 object-contain bg-white shrink-0">
                                        @endif
                                        <div>
                                            <div class="font-semibold text-slate-800">{{ $product->product_name }}</div>
                                            <div class="text-xs text-slate-500">#{{ str_pad($product->product_id, 3, '0', STR_PAD_LEFT) }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-semibold text-slate-700">&#8369;{{ number_format($product->price, 2) }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold {{ $product->status === 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $product->status }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('products.edit', $product) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200">Edit</a>
                                    <form action="{{ route('products.destroy', $product) }}" method="POST" class="inline" onsubmit="return confirm('Delete this product?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-100 text-red-700 hover:bg-red-200">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-20 text-center">
                <div class="text-5xl mb-3">📦</div>
                <p class="font-bold text-slate-700">No products yet</p>
                <p class="text-sm text-slate-500 mt-1">Add your first product to the menu.</p>
            </div>
        @endif
    </div>
@endif

{{-- ========================================== --}}
{{-- TAB 2: RECIPES --}}
{{-- ========================================== --}}
@if ($activeTab === 'recipes')
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800">Product Recipes</h2>
        <a href="{{ route('product-ingredients.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold shadow-lg shadow-red-500/20 transition">
            + Add Recipe Ingredient
        </a>
    </div>
    
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        @if ($productIngredients->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm min-w-[600px] whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr class="text-xs uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3 font-semibold">Product</th>
                            <th class="px-6 py-3 font-semibold">Ingredient</th>
                            <th class="px-6 py-3 font-semibold">Quantity</th>
                            <th class="px-6 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($productIngredients as $recipe)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 font-semibold text-slate-800">{{ $recipe->product->product_name ?? 'Unknown' }}</td>
                                <td class="px-6 py-4 text-slate-700">{{ $recipe->ingredient->ingredient_name ?? 'Unknown' }} ({{ $recipe->ingredient->unit ?? '' }})</td>
                                <td class="px-6 py-4 font-bold text-slate-700">{{ number_format($recipe->quantity_required, 2) }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('product-ingredients.edit', $recipe) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200">Edit</a>
                                    <form action="{{ route('product-ingredients.destroy', $recipe) }}" method="POST" class="inline" onsubmit="return confirm('Remove this ingredient?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-100 text-red-700 hover:bg-red-200">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-20 text-center">
                <p class="font-bold text-slate-700">No recipes yet</p>
            </div>
        @endif
    </div>
@endif

{{-- ========================================== --}}
{{-- TAB 3: STOCK & ALERTS --}}
{{-- ========================================== --}}
@if ($activeTab === 'stock')
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex justify-between items-center">
                <h3 class="font-bold text-slate-800">Recent Stock Movements</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[600px] whitespace-nowrap">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Date</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Item</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Type</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($movements as $movement)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $movement->created_at->format('M d, Y h:i A') }}</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-800">{{ $movement->ingredient->ingredient_name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-2 py-1 rounded-md text-xs font-bold {{ $movement->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">{{ strtoupper($movement->type) }}</span>
                                </td>
                                <td class="px-6 py-4 text-sm font-bold text-slate-800">{{ $movement->quantity }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">No stock movements found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-red-200 shadow-sm overflow-hidden">
                <div class="bg-red-50 px-6 py-4 border-b border-red-100"><h3 class="font-bold text-red-700">! Out of Stock</h3></div>
                <div class="max-h-80 overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <tbody class="divide-y divide-slate-100">
                            @forelse($outOfStockInventories as $inv)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-3 text-sm font-medium text-slate-800">{{ $inv->ingredient->ingredient_name ?? 'N/A' }}</td>
                                    <td class="px-6 py-3 text-sm font-bold text-red-600 text-right">0</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-6 py-4 text-center text-sm text-slate-500">Walay out of stock.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-amber-200 shadow-sm overflow-hidden">
                <div class="bg-amber-50 px-6 py-4 border-b border-amber-100"><h3 class="font-bold text-amber-700">! Low Stock</h3></div>
                <div class="max-h-80 overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <tbody class="divide-y divide-slate-100">
                            @forelse($lowStockInventories as $inv)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-3 text-sm font-medium text-slate-800">{{ $inv->ingredient->ingredient_name ?? 'N/A' }}</td>
                                    <td class="px-6 py-3 text-sm font-bold text-amber-600 text-right">{{ $inv->quantity }} <span class="text-xs text-slate-400 font-normal">(Min: {{ $inv->minimum_stock }})</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-6 py-4 text-center text-sm text-slate-500">Walay low stock.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- ========================================== --}}
{{-- TAB 4: CATEGORIES (Gikuha gikan sa Inventory Categories) --}}
{{-- ========================================== --}}
@if ($activeTab === 'categories')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Inventory Categories</h2>
            <p class="text-sm text-slate-500 mt-0.5">{{ $categories->count() }} categories</p>
        </div>
        <a href="{{ route('inventory-categories.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold shadow-lg shadow-red-500/20 transition">
            + Add category
        </a>
    </div>
    
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm min-w-[600px] whitespace-nowrap">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr class="text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3 font-semibold">Category</th>
                        <th class="px-6 py-3 font-semibold">Stock Items</th>
                        <th class="px-6 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $category)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 font-semibold text-slate-800">{{ $category->category_name }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $category->inventories_count }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('inventory-categories.edit', $category) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-8 text-center text-slate-500">No categories found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ========================================== --}}
{{-- TAB 5: INVENTORY REPORTS (Gikuha gikan sa Reports) --}}
{{-- ========================================== --}}
@if ($activeTab === 'reports')
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 mb-6">
        <form action="{{ route('reports.inventory') }}" method="GET" class="flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">Report Type</label>
                <select name="report_type" class="rounded-xl border border-slate-200 px-4 py-2 text-sm">
                    <option value="current">Current inventory</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">From</label>
                <input type="date" name="from" class="rounded-xl border border-slate-200 px-4 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">To</label>
                <input type="date" name="to" class="rounded-xl border border-slate-200 px-4 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-xl bg-[#E31E24] px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700 transition">Run report</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
            <h2 class="text-lg font-bold text-slate-800">Current inventory</h2>
            <span class="text-sm text-slate-500">{{ $inventories->count() }} record(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm min-w-[800px] whitespace-nowrap">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr class="text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3 font-semibold">Stock Item</th>
                        <th class="px-6 py-3 font-semibold">SKU</th>
                        <th class="px-6 py-3 font-semibold">Category</th>
                        <th class="px-6 py-3 font-semibold">On Hand</th>
                        <th class="px-6 py-3 font-semibold">Minimum</th>
                        <th class="px-6 py-3 font-semibold">Unit Cost</th>
                        <th class="px-6 py-3 font-semibold">Stock Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($inventories as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-semibold text-slate-800">{{ $inv->ingredient->ingredient_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $inv->ingredient->sku ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $inv->ingredient->category->category_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 font-bold text-slate-800">{{ $inv->quantity }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $inv->minimum_stock }}</td>
                            <td class="px-6 py-4 text-slate-600">₱{{ number_format($inv->ingredient->unit_cost ?? 0, 2) }}</td>
                            <td class="px-6 py-4 font-bold text-slate-800">₱{{ number_format(($inv->quantity * ($inv->ingredient->unit_cost ?? 0)), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">No inventory records match this report.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

@endsection
