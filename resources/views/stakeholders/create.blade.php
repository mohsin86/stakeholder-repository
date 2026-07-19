<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('New Stakeholder') }} &mdash; {{ $category->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('stakeholder-categories.stakeholders.store', $category) }}" class="space-y-6">
                    @csrf
                    @include('stakeholders._form')

                    <div class="flex flex-col sm:flex-row items-center justify-end gap-4">
                        <a href="{{ route('stakeholder-categories.stakeholders.index', $category) }}" class="text-sm text-gray-600 hover:text-gray-900">{{ __('Cancel') }}</a>
                        <x-primary-button>{{ __('Create Stakeholder') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
