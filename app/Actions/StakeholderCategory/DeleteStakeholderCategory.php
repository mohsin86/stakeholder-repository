<?php

namespace App\Actions\StakeholderCategory;

use App\Models\StakeholderCategory;

class DeleteStakeholderCategory
{
    public function execute(StakeholderCategory $category): bool
    {
        return (bool) $category->delete();
    }
}
