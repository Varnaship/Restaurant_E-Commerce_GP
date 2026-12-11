<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Allergen extends Model
{
    protected $table = 'allergens';

    protected $primaryKey = 'AllergenID';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'AllergenName',
    ];

    /**
     * Get products containing this allergen.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_allergens',
            'Allergens_AllergenID',
            'Product_ProductID'
        );
    }
}
