<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    protected $table = 'city';

    protected $primaryKey = 'CityID';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'CityName',
    ];

    /**
     * Get all addresses in this city.
     *
     * @return HasMany<Address, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'City_CityID', 'CityID');
    }
}
