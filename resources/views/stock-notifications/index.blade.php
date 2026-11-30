@extends('layouts.app')

@section('title', 'Stock & Alerts')
@section('page-title', 'Inventory Stock & Alerts')
@section('page-subtitle', 'Manage stock movements and monitor low inventory.')

@section('content')
<div class="max-w-6xl mx-auto">
    <!-- TABS -->
    <div class="flex border-b border-slate-200 mb-6">
        <button onclick="switchTab('movements')" id="tab-btn-movements" 
                class="px-6 py-3 font-semibold text-sm border-b-2 border-[#E31E24] text-[#E31E24] transition">
            Stock Movements
        </button>
        <button onclick="switchTab('alerts')" id="tab-btn-alerts" 
                class="px-6 py-3 font-semibold text-sm border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition">
            Stock Alerts
        </button>
    </div>

    <!-- TAB 1: STOCK MOVEMENTS -->
    <div id="tab-movements" class="block">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <table class="w-full text-left border-collapse">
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
                                <span class="px-2 py-1 rounded-md text-xs font-bold {{ $movement->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                    {{ strtoupper($movement->type) }}
                                </span>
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

    <!-- TAB 2: STOCK ALERTS -->
    <div id="tab-alerts" class="hidden">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Item</th>
                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Current Stock</th>
                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($alerts as $alert)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 text-sm font-medium text-slate-800">{{ $alert->ingredient->ingredient_name ?? 'N/A' }}</td>
                            <td class="px-6 py-4 text-sm font-bold text-slate-800">{{ $alert->quantity ?? 0 }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-700">
                                    LOW STOCK
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-8 text-center text-slate-500">All stocks are normal. No alerts.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- JAVASCRIPT PARA MOBALHIN SA TAB -->
<script>
    function switchTab(tabName) {
        // Hide both contents
        document.getElementById('tab-movements').classList.add('hidden');
        document.getElementById('tab-alerts').classList.add('hidden');
        
        // Reset button styles
        document.getElementById('tab-btn-movements').className = "px-6 py-3 font-semibold text-sm border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition";
        document.getElementById('tab-btn-alerts').className = "px-6 py-3 font-semibold text-sm border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition";

        // Show selected content and highlight button
        document.getElementById('tab-' + tabName).classList.remove('hidden');
        document.getElementById('tab-btn-' + tabName).className = "px-6 py-3 font-semibold text-sm border-b-2 border-[#E31E24] text-[#E31E24] transition";
    }
</script>
@endsection