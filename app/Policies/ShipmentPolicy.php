<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->canManageOperations()) {
            return true;
        }

        return $user->isCustomer() && (int) $shipment->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canManageOperations();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $user->canManageOperations();
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->canManageOperations();
    }

    public function addTracking(User $user, Shipment $shipment): bool
    {
        return $user->canManageOperations();
    }

    public function manageExceptions(User $user, Shipment $shipment): bool
    {
        return $user->canManageOperations();
    }
}
