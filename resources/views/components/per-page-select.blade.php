@props(['value' => 15, 'options' => [10, 15, 25, 50, 100]])

<label class="inline-flex items-center gap-2 text-sm text-gray-600 whitespace-nowrap">
    <span>{{ __('Per page') }}</span>
    <select
        name="per_page"
        onchange="this.form.submit()"
        {{ $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm py-1.5']) }}
    >
        @foreach ($options as $option)
            <option value="{{ $option }}" @selected((int) $value === (int) $option)>{{ $option }}</option>
        @endforeach
    </select>
</label>
