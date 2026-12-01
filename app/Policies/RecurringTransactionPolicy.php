<?php

namespace App\Policies;

use App\Policies\Concerns\ChecksUserOwnership;

class RecurringTransactionPolicy
{
    use ChecksUserOwnership;
}
