<?php

namespace App\Actions\Stakeholder;

use App\Models\Stakeholder;

class CreateStakeholder
{
    public function execute(array $data): Stakeholder
    {
        return Stakeholder::create($data);
    }
}
