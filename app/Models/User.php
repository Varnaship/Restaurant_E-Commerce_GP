<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_CUSTOMER = 'customer';

    protected $table = 'user';

    protected $primaryKey = 'UserID';

    /** @var list<string> */
    protected $fillable = [
        'UserFirstName',
        'UserSecondName',
        'UserLastName',
        'UserPassword',
        'email',
        'phone',
        'Adress_AddressID',
        'IsAdmin',
        'role',
    ];

    /** @var list<string> */
    protected $hidden = [
        'UserPassword',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'IsAdmin' => 'boolean',
            'UserPassword' => 'hashed',
        ];
    }

    /**
     * Override Laravel's default password column name to match RestaurantDB.
     */
    public function getAuthPasswordName(): string
    {
        return 'UserPassword';
    }

    /**
     * Override Laravel's default password accessor to read UserPassword.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->UserPassword;
    }

    /**
     * Check if the user has the admin role.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN || (bool) $this->IsAdmin;
    }

    /**
     * Check if the user has the manager role.
     */
    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    /**
     * Check if the user has the customer role.
     */
    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    /**
     * Check if the user has any of the given roles.
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Get the user's primary address.
     *
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'Adress_AddressID', 'AddressID');
    }

    /**
     * Get the user's shopping carts.
     *
     * @return HasMany<Cart, $this>
     */
    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class, 'user_id', 'UserID');
    }

    /**
     * Get the user's purchases/orders.
     *
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'User_UserID', 'UserID');
    }

    /**
     * Get status history entries created by this user.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by', 'UserID');
    }
}
