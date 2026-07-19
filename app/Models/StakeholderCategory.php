<?php

namespace App\Models;

use Database\Factories\StakeholderCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class StakeholderCategory extends Model
{
    /** @use HasFactory<StakeholderCategoryFactory> */
    use HasFactory;

    public function stakeholders(): HasMany
    {
        return $this->hasMany(Stakeholder::class);
    }
}
