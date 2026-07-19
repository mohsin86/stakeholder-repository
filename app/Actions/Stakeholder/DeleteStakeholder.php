<?php

namespace App\Actions\Stakeholder;

use App\Models\Stakeholder;

class DeleteStakeholder
{
    public function execute(Stakeholder $stakeholder): bool
    {
        return (bool) $stakeholder->delete();
    }
}
