<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-medium text-gray-800">{{ __("Today's Tasks") }}</h3>
                </div>

                <!-- Card layout below md, table at md and above -->
                <div class="md:hidden divide-y divide-gray-200">
                    @forelse ($tasks as $task)
                        <div class="p-4 space-y-2 {{ $task->is_completed ? 'opacity-50' : '' }}">
                            <div class="flex items-start justify-between">
                                <a href="{{ route('tasks.edit', $task) }}" class="font-medium text-indigo-600">{{ $task->title }}</a>
                                <span class="text-xs text-gray-500">{{ $task->due_at->format('g:i A') }}</span>
                            </div>
                            <p class="text-sm text-gray-600">{{ $task->is_completed ? __('Completed') : __('Pending') }}</p>
                            @unless ($task->is_completed)
                                <form method="POST" action="{{ route('tasks.complete', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-sm text-green-600">{{ __('Mark Complete') }}</button>
                                </form>
                            @endunless
                        </div>
                    @empty
                        <p class="p-6 text-sm text-gray-500">{{ __('No tasks due today.') }}</p>
                    @endforelse
                </div>

                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Title') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Due At') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Status') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($tasks as $task)
                                <tr class="{{ $task->is_completed ? 'opacity-50' : '' }}">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="{{ route('tasks.edit', $task) }}" class="font-medium text-indigo-600">{{ $task->title }}</a>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $task->due_at->format('g:i A') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $task->is_completed ? __('Completed') : __('Pending') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                        @unless ($task->is_completed)
                                            <form method="POST" action="{{ route('tasks.complete', $task) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-green-600">{{ __('Mark Complete') }}</button>
                                            </form>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-6 text-sm text-gray-500">{{ __('No tasks due today.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
