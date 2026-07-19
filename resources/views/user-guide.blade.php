<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('User Guide') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{ allOpen: false }">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 sm:p-8">
                <article class="prose prose-sm sm:prose max-w-none">
                    {!! $introHtml !!}
                </article>

                <div class="mt-4 flex justify-end">
                    <button
                        type="button"
                        @click="allOpen = !allOpen; $dispatch('toggle-all', { open: allOpen })"
                        class="text-sm text-indigo-600 hover:text-indigo-500"
                        x-text="allOpen ? '{{ __('Collapse all') }}' : '{{ __('Expand all') }}'"
                    ></button>
                </div>
            </div>

            <div class="space-y-3">
                @foreach ($sections as $section)
                    <div
                        x-data="{ open: false }"
                        @toggle-all.window="open = $event.detail.open"
                        class="bg-white shadow-sm sm:rounded-lg overflow-hidden"
                    >
                        <button
                            type="button"
                            @click="open = !open"
                            class="w-full flex items-center justify-between gap-3 px-6 py-4 text-left"
                            :aria-expanded="open"
                        >
                            <span class="font-medium text-gray-800">{{ $section['title'] }}</span>
                            <svg
                                class="h-5 w-5 text-gray-400 shrink-0 transition-transform duration-200"
                                :class="{ 'rotate-180': open }"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                            >
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            class="px-6 pb-6 border-t border-gray-100"
                        >
                            <article class="prose prose-sm max-w-none pt-4 prose-table:w-full prose-td:align-top">
                                {!! $section['html'] !!}
                            </article>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
