<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    public const STOCK_NONE = 'none';

    public const STOCK_DEDUCTED = 'deducted';

    public const STOCK_RESTORED = 'restored';

    protected $table = 'order_status_histories';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'purchase_id',
        'from_status',
        'to_status',
        'changed_by',
        'stock_effect',
        'note',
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
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the purchase this history entry belongs to.
     *
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id', 'PurchaseID');
    }

    /**
     * Get the user who triggered this status transition.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by', 'UserID');
    }
}
