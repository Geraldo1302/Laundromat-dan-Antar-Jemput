<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /** Admin tidak boleh menurunkan role / menghapus / menonaktifkan akunnya sendiri. */
    public function modify(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->id !== $target->id;
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->modify($actor, $target)
            && ! $target->orders()->exists()
            && ! $target->handledOrders()->exists()
            && ! $target->pickupTasks()->exists()
            && ! $target->deliveryTasks()->exists();
    }
}
