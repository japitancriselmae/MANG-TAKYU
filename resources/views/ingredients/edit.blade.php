@extends('layouts.app')

@section('title', 'Edit Ingredient')
@section('page-title', 'Edit Ingredient')
@section('page-subtitle', 'Update the ingredient information.')

@section('content')

<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 sm:p-8">

        <form method="POST" action="{{ route('ingredients.update', $ingredient->ingredient_id) }}" class="space-y-5">
            @csrf @method('PUT')

            {{-- INGREDIENT NAME (INPUT + DATALIST) --}}
            <div>
                <label for="ingredient_name" class="block text-sm font-semibold text-slate-700 mb-2">
                    Ingredient Name
                </label>
                <input type="text" name="ingredient_name" id="ingredient_name"
                       value="{{ old('ingredient_name', $ingredient->ingredient_name) }}"
                       required maxlength="255"
                       list="ingredient_suggestions"
                       class="w-full px-4 py-3 border border-slate-200 rounded-xl
                              focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                
                <datalist id="ingredient_suggestions">
                    @foreach($existingIngredients ?? [] as $existing)
                        <option value="{{ $existing->ingredient_name }}">
                    @endforeach
                </datalist>
            </div>

            {{-- SKU & CATEGORY --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <label for="sku" class="block text-sm font-semibold text-slate-700">
                    SKU / Barcode <span class="font-normal text-slate-400">Optional</span>
                    <input type="text" name="sku" id="sku" value="{{ old('sku', $ingredient->sku) }}" maxlength="100"
                           class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 focus:border-[#E31E24] focus:ring-[#E31E24]/20">
                </label>
                <label for="inventory_category_id" class="block text-sm font-semibold text-slate-700">
                    Category <span class="font-normal text-slate-400">Optional</span>
                    <select name="inventory_category_id" id="inventory_category_id"
                            class="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 focus:border-[#E31E24] focus:ring-[#E31E24]/20">
                        <option value="">Uncategorized</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('inventory_category_id', $ingredient->inventory_category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            {{-- UNIT DROPDOWN (GIBALIK NAKO NI) --}}
            <div>
                <label for="unit" class="block text-sm font-semibold text-slate-700 mb-2">
                    Unit
                </label>
                <select name="unit" id="unit" required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-white
                               focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    <option value="" disabled {{ old('unit', $ingredient->unit) ? '' : 'selected' }}>Select a unit...</option>
                    <option value="pcs" {{ old('unit', $ingredient->unit) == 'pcs' ? 'selected' : '' }}>pcs (Pieces)</option>
                    <option value="kg" {{ old('unit', $ingredient->unit) == 'kg' ? 'selected' : '' }}>kg (Kilograms)</option>
                    <option value="g" {{ old('unit', $ingredient->unit) == 'g' ? 'selected' : '' }}>g (Grams)</option>
                    <option value="L" {{ old('unit', $ingredient->unit) == 'L' ? 'selected' : '' }}>L (Liters)</option>
                    <option value="mL" {{ old('unit', $ingredient->unit) == 'mL' ? 'selected' : '' }}>mL (Milliliters)</option>
                    <option value="packs" {{ old('unit', $ingredient->unit) == 'packs' ? 'selected' : '' }}>packs</option>
                    <option value="sacks" {{ old('unit', $ingredient->unit) == 'sacks' ? 'selected' : '' }}>sacks</option>
                    <option value="cans" {{ old('unit', $ingredient->unit) == 'cans' ? 'selected' : '' }}>cans</option>
                    <option value="bottles" {{ old('unit', $ingredient->unit) == 'bottles' ? 'selected' : '' }}>bottles</option>
                    <option value="cups" {{ old('unit', $ingredient->unit) == 'cups' ? 'selected' : '' }}>cups</option>
                    <option value="tbsp" {{ old('unit', $ingredient->unit) == 'tbsp' ? 'selected' : '' }}>tbsp (Tablespoons)</option>
                    <option value="tsp" {{ old('unit', $ingredient->unit) == 'tsp' ? 'selected' : '' }}>tsp (Teaspoons)</option>
                    
                    {{-- FALLBACK: Para sa mga daan nga unit nga wala sa lista --}}
                    @if($ingredient->unit && !in_array($ingredient->unit, ['pcs', 'kg', 'g', 'L', 'mL', 'packs', 'sacks', 'cans', 'bottles', 'cups', 'tbsp', 'tsp']))
                        <option value="{{ $ingredient->unit }}" selected>{{ $ingredient->unit }} (Current)</option>
                    @endif
                </select>
            </div>

            {{-- COST PER UNIT --}}
            <label for="purchase_price" class="block text-sm font-semibold text-slate-700">
                Cost per unit (₱)
                <input type="number" name="purchase_price" id="purchase_price" value="{{ old('purchase_price', $ingredient->purchase_price) }}" min="0" step="0.01" required
                       class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 focus:border-[#E31E24] focus:ring-[#E31E24]/20">
            </label>

            {{-- MINIMUM STOCK --}}
            <div>
                <label for="minimum_stock" class="block text-sm font-semibold text-slate-700 mb-2">
                    Minimum Stock
                </label>
                <input type="number" name="minimum_stock" id="minimum_stock"
                       value="{{ old('minimum_stock', $ingredient->minimum_stock) }}"
                       min="0" step="0.01" required
                       class="w-full px-4 py-3 border border-slate-200 rounded-xl
                              focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
            </div>

            {{-- DESCRIPTION --}}
            <label for="description" class="block text-sm font-semibold text-slate-700">
                Description <span class="font-normal text-slate-400">Optional</span>
                <textarea name="description" id="description" rows="3" maxlength="2000"
                          class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 focus:border-[#E31E24] focus:ring-[#E31E24]/20">{{ old('description', $ingredient->description) }}</textarea>
            </label>

            {{-- STATUS --}}
            <div>
                <label for="status" class="block text-sm font-semibold text-slate-700 mb-2">Status</label>
                <select name="status" id="status" required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-white
                               focus:outline-none focus:border-[#E31E24] focus:ring-2 focus:ring-[#E31E24]/20 transition">
                    <option value="Active"   {{ old('status', $ingredient->status) === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ old('status', $ingredient->status) === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            {{-- BUTTONS --}}
            <div class="flex gap-3 pt-3">
                <button type="submit"
                        class="px-6 py-3 rounded-xl bg-[#E31E24] hover:bg-red-700 text-white font-semibold
                               shadow-lg shadow-red-500/20 transition">
                    Update Ingredient
                </button>
                <a href="{{ route('inventories.index', ['tab' => 'stock']) }}"
                   class="px-6 py-3 rounded-xl border border-slate-200 text-slate-700 font-semibold
                          hover:bg-slate-50 transition">
                    Cancel
                </a>
            </div>
        </form>

    </div>
</div>

@endsection