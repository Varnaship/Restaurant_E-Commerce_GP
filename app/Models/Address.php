<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends Model
{
    protected $table = 'adress';

    protected $primaryKey = 'AddressID';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'AddressName',
        'City_CityID',
    ];

    /**
     * Get the city that owns this address.
     *
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'City_CityID', 'CityID');
    }

    /**
     * Get users registered at this address.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'Adress_AddressID', 'AddressID');
    }

    /**
     * Get purchases delivered to this address.
     *
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'DeliveryAddressID', 'AddressID');
    }
}
