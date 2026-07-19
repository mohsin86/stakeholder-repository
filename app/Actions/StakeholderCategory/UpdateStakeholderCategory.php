<?php

namespace App\Actions\StakeholderCategory;

use App\Models\StakeholderCategory;

class UpdateStakeholderCategory
{
    /**
     * @param  array{name: string, description: ?string}  $data
     */
    public function execute(StakeholderCategory $category, array $data): StakeholderCategory
    {
        $category->update($data);

        return $category;
    }
}
