<?php

namespace App\Actions\Stakeholder;

use App\Models\Stakeholder;

class UpdateStakeholder
{
    public function execute(Stakeholder $stakeholder, array $data): Stakeholder
    {
        $stakeholder->update($data);

        return $stakeholder;
    }
}
