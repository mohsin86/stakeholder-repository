<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve a validated per-page size from the request, restricted to a
     * whitelist so a user can't request an unbounded page size.
     *
     * @param  array<int, int>  $allowed
     */
    protected function perPage(Request $request, int $default = 15, array $allowed = [10, 15, 25, 50, 100]): int
    {
        $perPage = (int) $request->integer('per_page', $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }
}
