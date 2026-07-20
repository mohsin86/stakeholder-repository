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
    public function execute(?string $term = null, ?int $categoryId = null, int $perPage = 15, bool $sortByPriority = false): LengthAwarePaginator
    {
        // Postgres LIKE is case-sensitive, unlike MySQL (ci collation) and SQLite.
        // Use ILIKE there so search stays case-insensitive on every driver.
        $like = Stakeholder::query()->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return Stakeholder::query()
            ->when($categoryId, fn ($query) => $query->where('stakeholder_category_id', $categoryId))
            ->when($term, fn ($query) => $query->where(function ($query) use ($term, $like) {
                $query->where('name', $like, "%{$term}%")
                    ->orWhere('organization', $like, "%{$term}%")
                    ->orWhere('phone', $like, "%{$term}%")
                    ->orWhere('email', $like, "%{$term}%");
            }))
            // The priority_score accessor isn't a real column, so it can't be ordered in
            // SQL directly. We replicate its low/medium/high=1/2/3 weighting via a CASE
            // expression here rather than sorting in PHP after fetching — PHP-sorting a
            // paginated result would only reorder the current page, not the whole set.
            ->when($sortByPriority, fn ($query) => $query->orderByRaw(
                "(CASE influence_level WHEN 'high' THEN 3 WHEN 'medium' THEN 2 WHEN 'low' THEN 1 ELSE 0 END".
                " + CASE interest_level WHEN 'high' THEN 3 WHEN 'medium' THEN 2 WHEN 'low' THEN 1 ELSE 0 END) DESC"
            ))
            ->paginate($perPage);
    }
}
