<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Stakeholder Categories') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex justify-end">
                <a href="{{ route('stakeholder-categories.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2">
                    {{ __('New Category') }}
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <!-- Card layout below md, table at md and above -->
                <div class="md:hidden divide-y divide-gray-200">
                    @forelse ($categories as $category)
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between">
                                <a href="{{ route('stakeholders.index', ['category' => $category->id]) }}" class="font-medium text-indigo-600">
                                    {{ $category->name }}
                                </a>
                                <span class="text-xs text-gray-500">{{ $category->stakeholders_count }} {{ __('stakeholders') }}</span>
                            </div>
                            @if ($category->description)
                                <p class="text-sm text-gray-600">{{ $category->description }}</p>
                            @endif
                            <div class="flex gap-3 text-sm">
                                <a href="{{ route('stakeholders.index', ['category' => $category->id]) }}" class="text-indigo-600">{{ __('View') }}</a>
                                <a href="{{ route('stakeholder-categories.edit', $category) }}" class="text-indigo-600">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('stakeholder-categories.destroy', $category) }}" onsubmit="return confirm('{{ __('Delete this category and all its stakeholders?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-sm text-gray-500">{{ __('No categories yet.') }}</p>
                    @endforelse
                </div>

                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Name') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Description') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Stakeholders') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($categories as $category)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="{{ route('stakeholders.index', ['category' => $category->id]) }}" class="font-medium text-indigo-600">
                                            {{ $category->name }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 max-w-md truncate">{{ $category->description }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $category->stakeholders_count }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm space-x-3">
                                        <a href="{{ route('stakeholders.index', ['category' => $category->id]) }}" class="text-indigo-600">{{ __('View') }}</a>
                                        <a href="{{ route('stakeholder-categories.edit', $category) }}" class="text-indigo-600">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('stakeholder-categories.destroy', $category) }}" class="inline" onsubmit="return confirm('{{ __('Delete this category and all its stakeholders?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-6 text-sm text-gray-500">{{ __('No categories yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $categories->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
