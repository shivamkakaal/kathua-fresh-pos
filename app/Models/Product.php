<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'sku',
        'barcode',
        'additional_barcodes',
        'description',
        'image',
        'purchase_price',
        'selling_price',
        'min_selling_price',
        'mrp',
        'gst_rate',
        'unit',
        'opening_stock',
        'current_stock',
        'min_stock_alert',
        'batch_number',
        'expiry_date',
        'is_active',
        'is_quick_item',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'min_selling_price' => 'decimal:2',
        'mrp' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'opening_stock' => 'decimal:3',
        'current_stock' => 'decimal:3',
        'min_stock_alert' => 'decimal:3',
        'expiry_date' => 'date',
        'additional_barcodes' => 'array',
        'is_active' => 'boolean',
        'is_quick_item' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('movement_date');
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->min_stock_alert;
    }

    public function isNearingExpiry(int $days = 30): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        return $this->expiry_date->isFuture() && $this->expiry_date->diffInDays(now()) <= $days;
    }

    public function isExpired(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        return $this->expiry_date->isPast();
    }

    public function hasBargainLimit(): bool
    {
        return $this->min_selling_price !== null;
    }

    public function maxBargainDiscount(): float
    {
        if ($this->min_selling_price === null) {
            return 0.0;
        }

        return max(0.0, round((float) $this->selling_price - (float) $this->min_selling_price, 2));
    }

    /**
     * Find an active product matching primary barcode, SKU, or additional barcodes.
     */
    public static function findByAnyBarcode(string $code, bool $activeOnly = true): ?self
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $query = static::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        $direct = (clone $query)
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)
                    ->orWhere('sku', $code);
            })
            ->first();

        if ($direct) {
            return $direct;
        }

        $jsonCandidates = (clone $query)
            ->whereNotNull('additional_barcodes')
            ->where('additional_barcodes', 'like', "%{$code}%")
            ->get();

        foreach ($jsonCandidates as $candidate) {
            if (is_array($candidate->additional_barcodes) && in_array($code, $candidate->additional_barcodes, true)) {
                return $candidate;
            }
        }

        return null;
    }
}
