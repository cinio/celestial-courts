<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourtPricingRuleRepositoryInterface;
use App\Models\CourtPricingRule;

class CourtPricingRuleRepository extends BaseRepository implements CourtPricingRuleRepositoryInterface
{
    public function __construct(CourtPricingRule $model)
    {
        parent::__construct($model);
    }
}
