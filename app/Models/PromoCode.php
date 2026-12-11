<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    protected $table = 'promocodes';

    protected $primaryKey = 'PromoCodeID';

    /** @var list<string> */
    protected $fillable = [
        'PromoCodeName',
        'PromoCodeUses',
        'discount_type',
        'discount_value',
        'min_order_amount',
        'usage_limit',
        'used_count',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'valid_from' => 'datetime',
            'valid_to' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get products referencing this promo code.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'PromoCodes_PromoCodeID', 'PromoCodeID');
    }

    /**
     * Get purchases that used this promo code.
     *
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'PromoCode_PromoCodeID', 'PromoCodeID');
    }

    /**
     * Get applied discount records for this promo code.
     *
     * @return HasMany<AppliedDiscount, $this>
     */
    public function appliedDiscounts(): HasMany
    {
        return $this->hasMany(AppliedDiscount::class, 'promocode_id', 'PromoCodeID');
    }
}
