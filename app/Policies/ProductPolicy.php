<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Determine whether anyone (including guests) can browse products.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user (or guest) can view a specific product.
     */
    public function view(?User $user, Product $product): bool
    {
        if ($user !== null && $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER)) {
            return true;
        }

        return (bool) $product->is_active && ! (bool) $product->is_archived;
    }

    /**
     * Determine whether the user can create products.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can update a product.
     */
    public function update(User $user, Product $product): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can archive or delete a product.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
