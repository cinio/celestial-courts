<?php

namespace App\Repositories;

use App\Contracts\Repositories\CancellationPolicyRepositoryInterface;
use App\Models\CancellationPolicy;

class CancellationPolicyRepository extends BaseRepository implements CancellationPolicyRepositoryInterface
{
    public function __construct(CancellationPolicy $model)
    {
        parent::__construct($model);
    }
}
