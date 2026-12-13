@extends('layouts.app')

@section('title', 'Add Recipe Ingredients')
@section('page-title', 'Add Recipe Ingredients')
@section('page-subtitle', 'Each ingredient starts at 1 unit per serving. You can edit the amount after saving.')

@section('content')
<form method="POST" action="{{ route('product-ingredients.store') }}" id="recipe-form"
      class="mx-auto max-w-3xl space-y-6 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-8">
    @csrf
    @if ($errors->any())
        <p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div>
        <label for="product_id" class="mb-2 block text-sm font-semibold text-slate-700">Product</label>
        <select name="product_id" id="product_id" required
                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 focus:border-[#E31E24]">
            <option value="">Select product</option>
            @foreach ($products as $product)
                <option value="{{ $product->product_id }}"
                        data-existing="{{ $product->productIngredients->pluck('ingredient_id')->implode(',') }}"
                        @selected(old('product_id', request('product_id')) == $product->product_id)>
                    {{ $product->product_name }}
                </option>
            @endforeach
        </select>
        @if ($products->isEmpty())
            <a class="text-sm text-red-700 underline" href="{{ route('products.create') }}">Add an active product first</a>
        @endif
    </div>

    <fieldset>
        <legend class="mb-2 text-sm font-semibold text-slate-700">Ingredients</legend>
        <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
            @forelse ($ingredients as $ingredient)
                @php($id = $ingredient->ingredient_id)
                <div data-ingredient class="flex flex-wrap items-center gap-3 px-4 py-3 has-checked:bg-red-50">
                    <label class="flex min-w-36 flex-1 cursor-pointer items-center gap-3 text-sm font-medium text-slate-800">
                        <input type="checkbox" name="ingredients[{{ $id }}][ingredient_id]" value="{{ $id }}"
                               class="size-4 shrink-0 accent-[#E31E24]" @checked(old("ingredients.$id.ingredient_id") == $id)>
                        {{ $ingredient->ingredient_name }} ({{ $ingredient->unit }})
                    </label>
                    <span data-existing-label hidden class="text-xs font-medium text-slate-500">Already in recipe</span>
                </div>
            @empty
                <p class="p-4 text-sm text-slate-600">No active ingredients.
                    <a href="{{ route('ingredients.create') }}" class="font-semibold text-red-700 underline">Add ingredient</a>
                </p>
            @endforelse
        </div>
    </fieldset>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" disabled class="rounded-xl bg-[#E31E24] px-5 py-3 font-semibold text-white hover:bg-red-700 disabled:opacity-50">
            Add to Recipe
        </button>
        <a href="{{ route('products.index', ['tab' => 'recipes']) }}" class="rounded-xl border border-slate-200 px-5 py-3 font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
        <span data-count aria-live="polite" class="ml-auto text-sm text-slate-500"></span>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const recipeForm = document.getElementById('recipe-form');

    function refreshRecipeSelection() {
        const product = recipeForm.querySelector('#product_id');
        const existing = new Set((product.selectedOptions[0]?.dataset.existing || '').split(','));
        let count = 0;

        recipeForm.querySelectorAll('[data-ingredient]').forEach(row => {
            const checkbox = row.querySelector('input[type="checkbox"]');
            const alreadyAdded = existing.has(checkbox.value);
            checkbox.disabled = alreadyAdded;
            if (alreadyAdded) {
                checkbox.checked = false;
            }

            row.querySelector('[data-existing-label]').hidden = !alreadyAdded;
            if (checkbox.checked) {
                count++;
            }
        });

        recipeForm.querySelector('[data-count]').textContent = count + ' selected';
        recipeForm.querySelector('button[type="submit"]').disabled = !product.value || count === 0;
    }

    recipeForm.addEventListener('change', refreshRecipeSelection);
    refreshRecipeSelection();
</script>
@endpush
