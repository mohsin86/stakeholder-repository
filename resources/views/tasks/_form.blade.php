@php
    $task ??= null;
    $old = fn (string $key, $default = null) => old($key, $task?->{$key} ?? $default);
    $selectedStakeholder = $task?->stakeholder;
@endphp

<div
    x-data="{
        query: @js($selectedStakeholder?->name ?? ''),
        stakeholderId: @js($old('stakeholder_id', $task?->stakeholder_id)),
        results: [],
        open: false,
        search() {
            if (this.query.length < 2) { this.results = []; this.open = false; return; }
            fetch(`{{ route('stakeholders.search') }}?q=${encodeURIComponent(this.query)}`)
                .then(response => response.json())
                .then(data => { this.results = data; this.open = true; });
        },
        select(stakeholder) {
            this.stakeholderId = stakeholder.id;
            this.query = stakeholder.name;
            this.open = false;
        },
        clear() {
            this.stakeholderId = null;
            this.query = '';
            this.results = [];
            this.open = false;
        },
    }"
    class="relative"
>
    <x-input-label for="stakeholder_search" :value="__('Linked Stakeholder (optional)')" />
    <div class="mt-1 flex gap-2">
        <input
            id="stakeholder_search"
            type="text"
            x-model="query"
            @input.debounce.300ms="search()"
            @focus="if (results.length) open = true"
            autocomplete="off"
            placeholder="{{ __('Search by name, phone, or email') }}"
            class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        />
        <button type="button" @click="clear()" x-show="stakeholderId" class="text-sm text-gray-500 hover:text-gray-700">
            {{ __('Clear') }}
        </button>
    </div>
    <input type="hidden" name="stakeholder_id" :value="stakeholderId">

    <div x-show="open" @click.outside="open = false" class="absolute z-10 mt-1 w-full bg-white border border-gray-200 rounded-md shadow-lg max-h-56 overflow-y-auto">
        <template x-for="result in results" :key="result.id">
            <button type="button" @click="select(result)" class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-50">
                <span x-text="result.name"></span>
                <span class="text-gray-400" x-text="result.phone ? ' · ' + result.phone : ''"></span>
            </button>
        </template>
        <p x-show="results.length === 0" class="px-4 py-2 text-sm text-gray-400">{{ __('No matches') }}</p>
    </div>
    <x-input-error :messages="$errors->get('stakeholder_id')" class="mt-2" />
</div>

<div>
    <x-input-label for="title" :value="__('Title')" />
    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="$old('title')" required autofocus />
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

<div>
    <x-input-label for="description" :value="__('Description')" />
    <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $old('description') }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="due_at" :value="__('Due At')" />
        <x-text-input id="due_at" name="due_at" type="datetime-local" class="mt-1 block w-full"
            :value="$task?->due_at?->format('Y-m-d\TH:i') ?? old('due_at')" required />
        <x-input-error :messages="$errors->get('due_at')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="remind_before_minutes" :value="__('Remind Me')" />
        @php
            $reminderPresets = [
                '' => __('No reminder'),
                1440 => __('1 day before'),
                2880 => __('2 days before'),
                4320 => __('3 days before'),
                10080 => __('1 week before'),
            ];
            $currentRemind = $old('remind_before_minutes');
        @endphp
        <select id="remind_before_minutes" name="remind_before_minutes" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach ($reminderPresets as $value => $label)
                <option value="{{ $value }}" @selected((string) $currentRemind === (string) $value)>{{ $label }}</option>
            @endforeach
            @if ($currentRemind !== null && $currentRemind !== '' && ! array_key_exists((int) $currentRemind, $reminderPresets))
                <option value="{{ $currentRemind }}" selected>{{ $currentRemind }} {{ __('minutes before') }}</option>
            @endif
        </select>
        <p class="mt-1 text-xs text-gray-500">{{ __('Reminders are checked twice a day (around 8am and 8pm), so the exact time is approximate.') }}</p>
        <x-input-error :messages="$errors->get('remind_before_minutes')" class="mt-2" />
    </div>
</div>

<div>
    <x-input-label for="resource_url" :value="__('Resource Link (optional)')" />
    <x-text-input id="resource_url" name="resource_url" type="url" class="mt-1 block w-full" :value="$old('resource_url')" placeholder="https://" />
    <x-input-error :messages="$errors->get('resource_url')" class="mt-2" />
</div>
