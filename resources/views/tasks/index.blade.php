<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Tasks') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex items-center justify-between gap-4">
                <form method="GET" action="{{ route('tasks.index') }}">
                    <x-per-page-select :value="$perPage" />
                </form>
                <a href="{{ route('tasks.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2">
                    {{ __('New Task') }}
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <!-- Card layout below md, table at md and above -->
                <div class="md:hidden divide-y divide-gray-200">
                    @forelse ($tasks as $task)
                        <div class="p-4 space-y-2 {{ $task->is_completed ? 'opacity-50' : '' }}">
                            <div class="flex items-start justify-between">
                                <a href="{{ route('tasks.edit', $task) }}" class="font-medium text-indigo-600">{{ $task->title }}</a>
                                <span class="text-xs text-gray-500">{{ $task->due_at->format('M j, g:i A') }}</span>
                            </div>
                            @if ($task->stakeholder)
                                <p class="text-sm text-gray-600">{{ __('Linked to') }}: {{ $task->stakeholder->name }}</p>
                            @endif
                            <div class="flex gap-3 text-sm">
                                @if ($task->is_completed)
                                    <form method="POST" action="{{ route('tasks.incomplete', $task) }}" onsubmit="return confirm('{{ __('Mark this task as not completed?') }}')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-amber-600">{{ __('Mark Incomplete') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('tasks.complete', $task) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-green-600">{{ __('Mark Complete') }}</button>
                                    </form>
                                @endif
                                <a href="{{ route('tasks.edit', $task) }}" class="text-indigo-600">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('{{ __('Delete this task?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-sm text-gray-500">{{ __('No tasks yet.') }}</p>
                    @endforelse
                </div>

                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Title') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Due At') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Stakeholder') }}</th>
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
                                    <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $task->due_at->format('M j, Y g:i A') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $task->stakeholder?->name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600">{{ $task->is_completed ? __('Completed') : __('Pending') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm space-x-3">
                                        @if ($task->is_completed)
                                            <form method="POST" action="{{ route('tasks.incomplete', $task) }}" class="inline" onsubmit="return confirm('{{ __('Mark this task as not completed?') }}')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-amber-600">{{ __('Mark Incomplete') }}</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('tasks.complete', $task) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-green-600">{{ __('Complete') }}</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('tasks.edit', $task) }}" class="text-indigo-600">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="inline" onsubmit="return confirm('{{ __('Delete this task?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-sm text-gray-500">{{ __('No tasks yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $tasks->withQueryString()->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
