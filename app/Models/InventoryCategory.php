<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Inventory;

class InventoryCategory extends Model
{
    protected $fillable = [
        'name',
        'description',
         'tenant_id',
    ];

    public function ingredients(): HasMany
    {
        return $this->hasMany(
            Ingredient::class,
            'inventory_category_id',
            'id'
        );
    }
    public function inventories()
{
    return $this->hasMany(Inventory::class, 'category_id');
}

}
