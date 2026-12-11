<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_PAID = 'paid';

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_PAID,
        self::STATUS_FULFILLED,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    protected $table = 'purchase';

    protected $primaryKey = 'PurchaseID';

    /** @var list<string> */
    protected $fillable = [
        'User_UserID',
        'PurchaseDate',
        'PurchaseTotalPrice',
        'PurchaseIsDelivery',
        'DeliveryMen_DeliveryMenID',
        'status',
        'currency',
        'subtotal',
        'discount_total',
        'PromoCode_PromoCodeID',
        'DeliveryAddressID',
        'contact_email',
        'contact_phone',
        'shipping_address',
        'stock_deducted',
        'stock_restored',
        'is_archived',
        'cancelled_reason',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'PurchaseDate' => 'date',
            'PurchaseTotalPrice' => 'decimal:2',
            'PurchaseIsDelivery' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'stock_deducted' => 'boolean',
            'stock_restored' => 'boolean',
            'is_archived' => 'boolean',
        ];
    }

    /**
     * Get the customer/user who placed this purchase.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'User_UserID', 'UserID');
    }

    /**
     * Get the assigned courier for this purchase.
     *
     * @return BelongsTo<DeliveryMan, $this>
     */
    public function deliveryMan(): BelongsTo
    {
        return $this->belongsTo(DeliveryMan::class, 'DeliveryMen_DeliveryMenID', 'DeliveryMenID');
    }

    /**
     * Get the delivery address for this purchase.
     *
     * @return BelongsTo<Address, $this>
     */
    public function deliveryAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'DeliveryAddressID', 'AddressID');
    }

    /**
     * Get the promo code used on this purchase.
     *
     * @return BelongsTo<PromoCode, $this>
     */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'PromoCode_PromoCodeID', 'PromoCodeID');
    }

    /**
     * Get line-item products included in this purchase.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_purchase',
            'Purchase_PurchaseID',
            'Product_ProductID'
        )->withPivot(['quantity', 'unit_price', 'line_total']);
    }

    /**
     * Get status transition history records for this purchase.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'purchase_id', 'PurchaseID');
    }

    /**
     * Get applied discount snapshots for this purchase.
     *
     * @return HasMany<AppliedDiscount, $this>
     */
    public function appliedDiscounts(): HasMany
    {
        return $this->hasMany(AppliedDiscount::class, 'purchase_id', 'PurchaseID');
    }
}
