<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\StockMovement; 

class StockNotificationController extends Controller
{
    public function index()
    {
        // 1. IMO EXISTING LOGIC PARA SA ALERTS
        $inventories = Inventory::with('ingredient')
            ->orderBy('quantity')
            ->get();

        $outOfStockInventories = $inventories
            ->filter(function ($inventory) {
                return (float) $inventory->quantity <= 0;
            })
            ->values();

        $lowStockInventories = $inventories
            ->filter(function ($inventory) {
                return (float) $inventory->quantity > 0
                    && (float) $inventory->quantity
                    <= (float) $inventory->minimum_stock;
            })
            ->values();

        $normalStockInventories = $inventories
            ->filter(function ($inventory) {
                return (float) $inventory->quantity
                    > (float) $inventory->minimum_stock;
            })
            ->values();

        // 2. BAG-ONG LOGIC PARA SA STOCK MOVEMENTS
        // Kuhaon nato ang listahan sa mga movements
        $movements = StockMovement::with('ingredient')->latest()->get();

        return view(
            'stock-notifications.index',
            compact(
                'inventories',
                'outOfStockInventories',
                'lowStockInventories',
                'normalStockInventories',
                'movements' // I-pasa ni sa view
            )
        );
    }
}