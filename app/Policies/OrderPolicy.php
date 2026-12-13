<?php

namespace App\Policies;

use App\Models\Purchase;
use App\Models\User;

class OrderPolicy
{
    /**
     * Determine whether the user can view all orders (admin/manager) or own list.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_CUSTOMER);
    }

    /**
     * Determine whether the user can view all customers' orders.
     */
    public function viewAll(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can view a specific order.
     */
    public function view(User $user, Purchase $purchase): bool
    {
        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER)) {
            return true;
        }

        return (int) $purchase->User_UserID === (int) $user->UserID;
    }

    /**
     * Determine whether the user can place a new order.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_CUSTOMER);
    }

    /**
     * Determine whether the user can transition an order's status.
     */
    public function updateStatus(User $user, Purchase $purchase): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can assign a delivery courier to an order.
     */
    public function assignCourier(User $user, Purchase $purchase): bool
    {
        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);
    }

    /**
     * Determine whether the user can cancel or archive an order.
     */
    public function cancel(User $user, Purchase $purchase): bool
    {
        if ($user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER)) {
            return true;
        }

        return (int) $purchase->User_UserID === (int) $user->UserID
            && $purchase->status === Purchase::STATUS_NEW;
    }
}
