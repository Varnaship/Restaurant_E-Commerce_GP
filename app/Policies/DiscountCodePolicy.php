<?php

namespace App\Policies;

use App\Models\PromoCode;
use App\Models\User;

class DiscountCodePolicy
{
    /**
     * Determine whether the user can list all discount codes.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can create discount codes.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can update a discount code.
     */
    public function update(User $user, PromoCode $promoCode): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can delete/deactivate a discount code.
     */
    public function delete(User $user, PromoCode $promoCode): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can validate/apply a discount code at checkout.
     */
    public function apply(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_CUSTOMER);
    }
}
