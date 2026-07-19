<?php

namespace App\Actions\Stakeholder;

use App\Models\Stakeholder;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchStakeholders
{
    /**
     * Matches name, organization, phone, or email (partial, case-insensitive).
     * Used by both the stakeholder index search box (name/organization/phone)
     * and the task form's stakeholder picker (name/phone/email).
     */
    public function execute(?string $term = null, ?int $categoryId = null, int $perPage = 15): LengthAwarePaginator
    {
        return Stakeholder::query()
            ->when($categoryId, fn ($query) => $query->where('stakeholder_category_id', $categoryId))
            ->when($term, fn ($query) => $query->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('organization', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            }))
            ->paginate($perPage);
    }
}
