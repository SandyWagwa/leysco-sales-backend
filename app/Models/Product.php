<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'sku',
        'name',
        'category_id',
        'subcategory_id',
        'description',
        'price',
        'tax_rate',
        'unit',
        'packaging',
        'min_order_quantity',
        'reorder_level',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'min_order_quantity' => 'integer',
        'reorder_level' => 'integer',
    ];

    /**
     * Get category
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Get subcategory
     */
    public function subcategory()
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    /**
     * Get inventory across warehouses
     */
    public function inventory()
    {
        return $this->hasMany(Inventory::class);
    }

    /**
     * Get order items
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get stock reservations
     */
    public function stockReservations()
    {
        return $this->hasMany(StockReservation::class);
    }

    /**
     * Get total stock across all warehouses
     *
     * @return int
     */
    public function getTotalStockAttribute(): int
    {
        return $this->inventory()->sum('quantity');
    }

    /**
     * Check if product is low stock
     *
     * @return bool
     */
    public function isLowStock(): bool
    {
        return $this->total_stock <= $this->reorder_level;
    }
}

