<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\View\View;

class UserGuideController extends Controller
{
    /**
     * Static, common-to-every-user documentation page rendered from a markdown
     * source file. Split into collapsible sections by top-level (`##`) headings —
     * the intro (before the first `##`) stays always visible; each `##` section
     * becomes an accordion that's collapsed by default.
     */
    public function index(): View
    {
        $markdown = file_get_contents(base_path('stakeholder-repository-user-guide.md'));

        $stripRules = fn (string $text): string => trim(preg_replace('/^-{3,}\s*$/m', '', $text));

        $parts = preg_split('/^## /m', $markdown);
        $intro = $stripRules(array_shift($parts));

        $sections = array_map(function (string $part) use ($stripRules) {
            [$title, $body] = array_pad(explode("\n", $part, 2), 2, '');

            return [
                'title' => trim($title),
                'html' => Str::markdown($stripRules($body)),
            ];
        }, $parts);

        return view('user-guide', [
            'introHtml' => Str::markdown($intro),
            'sections' => $sections,
        ]);
    }
}
