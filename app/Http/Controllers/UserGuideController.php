<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\View\View;

class UserGuideController extends Controller
{
    /**
     * Static, common-to-every-user documentation page rendered from a markdown
     * source file — no per-user data, so a plain read belongs directly here
     * rather than in an Action.
     */
    public function index(): View
    {
        $markdown = file_get_contents(base_path('stakeholder-repository-user-guide.md'));

        return view('user-guide', ['html' => Str::markdown($markdown)]);
    }
}
