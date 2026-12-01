<?php

namespace App\Policies;

use App\Policies\Concerns\ChecksUserOwnership;

class TransactionPolicy
{
    use ChecksUserOwnership;
}
