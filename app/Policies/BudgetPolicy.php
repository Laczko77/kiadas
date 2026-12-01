<?php

namespace App\Policies;

use App\Policies\Concerns\ChecksUserOwnership;

class BudgetPolicy
{
    use ChecksUserOwnership;
}
