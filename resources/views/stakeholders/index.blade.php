<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Stakeholders') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <form method="GET" action="{{ route('stakeholders.index') }}" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-2 w-full">
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="{{ __('Search by name, organization, phone, or email') }}"
                        class="block w-full sm:w-auto sm:flex-1 sm:min-w-[14rem] border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                    />
                    <select name="category" class="block w-full sm:w-auto border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <select name="sort" class="block w-full sm:w-auto border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('Sort: Newest') }}</option>
                        <option value="priority" @selected($sort === 'priority')>{{ __('Sort: Priority (high to low)') }}</option>
                    </select>
                    <x-per-page-select :value="$perPage" class="w-full sm:w-auto" />
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>
                </form>

                <a href="{{ route('stakeholders.create', ['category' => $selectedCategory]) }}" class="inline-flex items-center justify-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 shrink-0">
                    {{ __('New Stakeholder') }}
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <!-- Card layout below md, table at md and above -->
                <div class="md:hidden divide-y divide-gray-200">
                    @forelse ($stakeholders as $stakeholder)
                        <div class="p-4 space-y-1">
                            <div class="flex items-start justify-between">
                                <a href="{{ route('stakeholders.edit', $stakeholder) }}" class="font-medium text-indigo-600">{{ $stakeholder->name }}</a>
                                @unless ($stakeholder->is_active)
                                    <span class="text-xs text-gray-400">{{ __('inactive') }}</span>
                                @endunless
                            </div>
                            <p class="text-xs uppercase tracking-wide text-gray-400">{{ $stakeholder->category?->name }}</p>
                            <div class="pt-0.5">
                                <x-priority-badge :quadrant="$stakeholder->priority_quadrant" :score="$stakeholder->priority_score" />
                            </div>
                            <p class="text-sm text-gray-600">{{ $stakeholder->organization }} {{ $stakeholder->title ? '· '.$stakeholder->title : '' }}</p>
                            <p class="text-sm text-gray-600">{{ $stakeholder->phone }}</p>
                            <div class="flex gap-3 text-sm pt-1">
                                <a href="{{ route('stakeholders.edit', $stakeholder) }}" class="text-indigo-600">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('stakeholders.destroy', $stakeholder) }}" onsubmit="return confirm('{{ __('Delete this stakeholder?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-sm text-gray-500">{{ __('No stakeholders found.') }}</p>
                    @endforelse
                </div>

                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Name') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Category') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Organization') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Phone') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Influence') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Interest') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Priority') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Status') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($stakeholders as $stakeholder)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="{{ route('stakeholders.edit', $stakeholder) }}" class="font-medium text-indigo-600">{{ $stakeholder->name }}</a>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $stakeholder->category?->name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $stakeholder->organization }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $stakeholder->phone }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600 capitalize">{{ $stakeholder->influence_level }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600 capitalize">{{ $stakeholder->interest_level }}</td>
                                    <td class="px-6 py-4 text-sm"><x-priority-badge :quadrant="$stakeholder->priority_quadrant" :score="$stakeholder->priority_score" /></td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $stakeholder->is_active ? __('Active') : __('Inactive') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm space-x-3">
                                        <a href="{{ route('stakeholders.edit', $stakeholder) }}" class="text-indigo-600">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('stakeholders.destroy', $stakeholder) }}" class="inline" onsubmit="return confirm('{{ __('Delete this stakeholder?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-6 text-sm text-gray-500">{{ __('No stakeholders found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $stakeholders->withQueryString()->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
