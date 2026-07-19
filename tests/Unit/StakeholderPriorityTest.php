<?php

use App\Models\Stakeholder;

dataset('priority cases', [
    // influence, interest, expected score, expected quadrant
    'low + low' => ['low', 'low', 2, 'Monitor'],
    'high + high' => ['high', 'high', 6, 'Manage Closely'],
    'high + low' => ['high', 'low', 4, 'Keep Satisfied'],
    'low + high' => ['low', 'high', 4, 'Keep Informed'],
    // medium never counts as "high" for the quadrant, though it still scores 2 each
    'medium + medium' => ['medium', 'medium', 4, 'Monitor'],
]);

it('derives priority score and quadrant from influence + interest', function (
    string $influence,
    string $interest,
    int $expectedScore,
    string $expectedQuadrant,
) {
    $stakeholder = new Stakeholder([
        'influence_level' => $influence,
        'interest_level' => $interest,
    ]);

    expect($stakeholder->priority_score)->toBe($expectedScore)
        ->and($stakeholder->priority_quadrant)->toBe($expectedQuadrant);
})->with('priority cases');
