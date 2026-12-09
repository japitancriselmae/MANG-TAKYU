<div class="border-b border-slate-200 mb-6">
    <nav class="-mb-px flex space-x-6 overflow-x-auto" aria-label="Tabs">
        @php
            $currentTab = request()->query('tab');
            $isProductsPage = request()->routeIs('products.index') && !$currentTab;
            $isRecipesPage = request()->routeIs('products.index') && $currentTab === 'recipes';
            $isInventoryPage = request()->routeIs('inventories.*');
            $isCategoriesPage = request()->routeIs('inventory-categories.*') || (request()->routeIs('inventories.*') && $currentTab === 'categories');
            $isReportsPage = request()->routeIs('products.index') && $currentTab === 'reports';
        @endphp

        {{-- Products --}}
        <a href="{{ route('products.index') }}" 
           class="whitespace-nowrap pb-3 px-1 border-b-2 font-medium text-sm {{ $isProductsPage ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Products
        </a>

        {{-- Recipes --}}
        <a href="{{ route('products.index', ['tab' => 'recipes']) }}" 
           class="whitespace-nowrap pb-3 px-1 border-b-2 font-medium text-sm {{ $isRecipesPage ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Recipes
        </a>

        {{-- Stock Items --}}
        <a href="{{ route('inventories.index', ['tab' => 'stock']) }}" 
           class="whitespace-nowrap pb-3 px-1 border-b-2 font-medium text-sm {{ $isInventoryPage && ($currentTab === 'stock' || !$currentTab) ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Stock Items
        </a>

        {{-- Ingredients --}}
        <a href="{{ route('inventories.index', ['tab' => 'ingredients']) }}" 
           class="whitespace-nowrap pb-3 px-1 border-b-2 font-medium text-sm {{ $isInventoryPage && $currentTab === 'ingredients' ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Ingredients
        </a>

        {{-- Categories --}}
        <a href="{{ route('inventories.index', ['tab' => 'categories']) }}" 
           class="whitespace-nowrap pb-3 px-1 border-b-2 font-medium text-sm {{ $isCategoriesPage ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Categories
        </a>

        {{-- Import Stock CSV --}}
        <a href="{{ route('inventories.index', ['tab' => 'import']) }}" 
           class="whitespace-nowrap pb-3 px-1 border-b-2 font-medium text-sm {{ $isInventoryPage && $currentTab === 'import' ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Import Stock CSV
        </a>

        {{-- IBALIK NAKO ANG INVENTORY REPORTS DINHI --}}
        <a href="{{ route('products.index', ['tab' => 'reports']) }}" 
           class="whitespace-nowrap pb-3 px-1 border-b-2 font-medium text-sm {{ $isReportsPage ? 'border-[#E31E24] text-[#E31E24]' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
            Inventory Reports
        </a>
    </nav>
</div>