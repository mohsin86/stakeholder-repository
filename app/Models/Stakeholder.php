<?php

namespace App\Models;

use Database\Factories\StakeholderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'stakeholder_category_id',
    'name',
    'organization',
    'title',
    'phone',
    'email',
    'address',
    'likes',
    'dislikes',
    'expectations',
    'requirements',
    'influence_level',
    'interest_level',
    'communication_preference',
    'notes',
    'is_active',
])]
class Stakeholder extends Model
{
    /** @use HasFactory<StakeholderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(StakeholderCategory::class, 'stakeholder_category_id');
    }
}
