@props(['quadrant', 'score' => null])

@php
    $classes = match ($quadrant) {
        'Manage Closely' => 'bg-red-100 text-red-800',
        'Keep Satisfied' => 'bg-amber-100 text-amber-800',
        'Keep Informed' => 'bg-blue-100 text-blue-800',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap $classes"]) }}>
    {{ $quadrant }}@if (! is_null($score))<span class="ms-1 opacity-70">({{ $score }})</span>@endif
</span>
