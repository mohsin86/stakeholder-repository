@php
    $stakeholder ??= null;
    $old = fn (string $key, $default = null) => old($key, $stakeholder?->{$key} ?? $default);
@endphp

@isset($categories)
    @php
        $preselectedCategory = $old('stakeholder_category_id', $stakeholder?->stakeholder_category_id ?? ($selectedCategory ?? null));
    @endphp
    <div>
        <x-input-label for="stakeholder_category_id" :value="__('Category')" />
        <select id="stakeholder_category_id" name="stakeholder_category_id" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            <option value="">{{ __('— Select a category —') }}</option>
            @foreach ($categories as $option)
                <option value="{{ $option->id }}" @selected((string) $preselectedCategory === (string) $option->id)>
                    {{ $option->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('stakeholder_category_id')" class="mt-2" />
    </div>
@endisset

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="name" :value="__('Name')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="$old('name')" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="phone" :value="__('Phone')" />
        <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="$old('phone')" required />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="organization" :value="__('Organization')" />
        <x-text-input id="organization" name="organization" type="text" class="mt-1 block w-full" :value="$old('organization')" />
        <x-input-error :messages="$errors->get('organization')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="title" :value="__('Title')" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="$old('title')" />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Email')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="$old('email')" />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="communication_preference" :value="__('Communication Preference')" />
        <x-text-input id="communication_preference" name="communication_preference" type="text" class="mt-1 block w-full" :value="$old('communication_preference')" placeholder="{{ __('e.g. email, phone, WhatsApp') }}" />
        <x-input-error :messages="$errors->get('communication_preference')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="influence_level" :value="__('Influence Level')" />
        <select id="influence_level" name="influence_level" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach (['low', 'medium', 'high'] as $level)
                <option value="{{ $level }}" @selected($old('influence_level', 'medium') === $level)>{{ ucfirst($level) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('influence_level')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="interest_level" :value="__('Interest Level')" />
        <select id="interest_level" name="interest_level" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach (['low', 'medium', 'high'] as $level)
                <option value="{{ $level }}" @selected($old('interest_level', 'medium') === $level)>{{ ucfirst($level) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('interest_level')" class="mt-2" />
    </div>
</div>

@if ($stakeholder)
    <div class="rounded-md bg-gray-50 px-4 py-3 flex flex-wrap items-center gap-2 text-sm text-gray-600">
        <span>{{ __('Current priority') }}:</span>
        <x-priority-badge :quadrant="$stakeholder->priority_quadrant" :score="$stakeholder->priority_score" />
        <span class="text-gray-400">{{ __('(Power-Interest grid — derived from influence + interest; save to update)') }}</span>
    </div>
@endif

<div>
    <x-input-label for="address" :value="__('Address')" />
    <textarea id="address" name="address" rows="2" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $old('address') }}</textarea>
    <x-input-error :messages="$errors->get('address')" class="mt-2" />
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="likes" :value="__('Likes')" />
        <textarea id="likes" name="likes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $old('likes') }}</textarea>
        <x-input-error :messages="$errors->get('likes')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="dislikes" :value="__('Dislikes')" />
        <textarea id="dislikes" name="dislikes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $old('dislikes') }}</textarea>
        <x-input-error :messages="$errors->get('dislikes')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="expectations" :value="__('Expectations')" />
        <textarea id="expectations" name="expectations" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $old('expectations') }}</textarea>
        <x-input-error :messages="$errors->get('expectations')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="requirements" :value="__('Requirements')" />
        <textarea id="requirements" name="requirements" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $old('requirements') }}</textarea>
        <x-input-error :messages="$errors->get('requirements')" class="mt-2" />
    </div>
</div>

<div>
    <x-input-label for="notes" :value="__('Notes')" />
    <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $old('notes') }}</textarea>
    <x-input-error :messages="$errors->get('notes')" class="mt-2" />
</div>

<div class="flex items-center">
    <input type="hidden" name="is_active" value="0" />
    <input id="is_active" name="is_active" type="checkbox" value="1" @checked($old('is_active', $stakeholder?->is_active ?? true)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
    <label for="is_active" class="ms-2 text-sm text-gray-600">{{ __('Active') }}</label>
</div>
