<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppliedDiscount extends Model
{
    protected $table = 'applied_discounts';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'purchase_id',
        'promocode_id',
        'code_snapshot',
        'discount_type_snapshot',
        'discount_value_snapshot',
        'discount_amount',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value_snapshot' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the purchase this discount was applied to.
     *
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id', 'PurchaseID');
    }

    /**
     * Get the promo code definition.
     *
     * @return BelongsTo<PromoCode, $this>
     */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'promocode_id', 'PromoCodeID');
    }
}
