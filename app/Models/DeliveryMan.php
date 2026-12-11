<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryMan extends Model
{
    protected $table = 'deliverymen';

    protected $primaryKey = 'DeliveryMenID';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'DeliveryMenFirstName',
        'DeliveryMenSecondName',
        'DeliveryMenLastName',
        'phone',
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
     * Get purchases assigned to this courier.
     *
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'DeliveryMen_DeliveryMenID', 'DeliveryMenID');
    }
}
