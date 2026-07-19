<?php

namespace App\Models;

use Database\Factories\StakeholderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /**
     * Power-Interest priority score (2-6): the summed weight of influence + interest.
     * A pure, side-effect-free derivation from two fields already on the row, so it
     * lives on the Model (a "simple accessor") rather than in an Action.
     */
    protected function priorityScore(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->levelWeight($this->influence_level)
                        + $this->levelWeight($this->interest_level),
        );
    }

    /**
     * Power-Interest grid quadrant. Only 'high' counts as "high" here — 'medium'
     * contributes to the score but never promotes a stakeholder into a high quadrant.
     */
    protected function priorityQuadrant(): Attribute
    {
        return Attribute::make(
            get: function () {
                $highInfluence = $this->influence_level === 'high';
                $highInterest = $this->interest_level === 'high';

                return match (true) {
                    $highInfluence && $highInterest => 'Manage Closely',
                    $highInfluence && ! $highInterest => 'Keep Satisfied',
                    ! $highInfluence && $highInterest => 'Keep Informed',
                    default => 'Monitor',
                };
            }
        );
    }

    private function levelWeight(string $level): int
    {
        return match ($level) {
            'high' => 3,
            'medium' => 2,
            'low' => 1,
            default => 0,
        };
    }
}
