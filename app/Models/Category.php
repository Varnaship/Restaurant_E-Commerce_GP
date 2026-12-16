<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    protected $table = 'category';

    protected $primaryKey = 'CategoryID';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'CategoryName',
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get products belonging to this category.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_category',
            'Category_CategoryID',
            'Product_ProductID'
        );
    }

    /**
     * Get promo codes explicitly scoped to this category.
     *
     * @return BelongsToMany<PromoCode, $this>
     */
    public function promoCodes(): BelongsToMany
    {
        return $this->belongsToMany(
            PromoCode::class,
            'promocode_categories',
            'category_id',
            'promocode_id'
        );
    }
}
