<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $table = 'product';

    protected $primaryKey = 'ProductID';

    /** @var list<string> */
    protected $fillable = [
        'ProductName',
        'ProductDescription',
        'ProductImage',
        'ProductPrice',
        'ProductWeight',
        'ProductRating',
        'PromoCodes_PromoCodeID',
        'stock_qty',
        'currency',
        'is_active',
        'is_archived',
    ];

    /** @var list<string> */
    protected $hidden = [
        'ProductImage',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ProductPrice' => 'decimal:2',
            'ProductWeight' => 'integer',
            'ProductRating' => 'integer',
            'stock_qty' => 'integer',
            'is_active' => 'boolean',
            'is_archived' => 'boolean',
        ];
    }

    /**
     * Get categories assigned to this product.
     *
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            Category::class,
            'product_category',
            'Product_ProductID',
            'Category_CategoryID'
        );
    }

    /**
     * Get allergens associated with this product.
     *
     * @return BelongsToMany<Allergen, $this>
     */
    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(
            Allergen::class,
            'product_allergens',
            'Product_ProductID',
            'Allergens_AllergenID'
        );
    }

    /**
     * Get the default promo code associated with this product.
     *
     * @return BelongsTo<PromoCode, $this>
     */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'PromoCodes_PromoCodeID', 'PromoCodeID');
    }

    /**
     * Get promo codes explicitly scoped to this product.
     *
     * @return BelongsToMany<PromoCode, $this>
     */
    public function scopedPromoCodes(): BelongsToMany
    {
        return $this->belongsToMany(
            PromoCode::class,
            'promocode_products',
            'product_id',
            'promocode_id'
        );
    }

    /**
     * Get purchases containing this product.
     *
     * @return BelongsToMany<Purchase, $this>
     */
    public function purchases(): BelongsToMany
    {
        return $this->belongsToMany(
            Purchase::class,
            'product_purchase',
            'Product_ProductID',
            'Purchase_PurchaseID'
        )->withPivot(['quantity', 'unit_price', 'line_total']);
    }

    /**
     * Get cart line items referencing this product.
     *
     * @return HasMany<CartItem, $this>
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'product_id', 'ProductID');
    }
}
