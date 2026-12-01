<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksUserOwnership
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $record): bool
    {
        return $this->ownsRecord($user, $record);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->ownsRecord($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->ownsRecord($user, $record);
    }

    protected function ownsRecord(User $user, Model $record): bool
    {
        return (int) $record->getAttribute('user_id') === $user->id;
    }
}
