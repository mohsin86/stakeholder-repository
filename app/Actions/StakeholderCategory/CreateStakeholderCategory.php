<?php

namespace App\Actions\StakeholderCategory;

use App\Models\StakeholderCategory;

class CreateStakeholderCategory
{
    /**
     * @param  array{name: string, description: ?string}  $data
     */
    public function execute(array $data): StakeholderCategory
    {
        return StakeholderCategory::create($data);
    }
}
