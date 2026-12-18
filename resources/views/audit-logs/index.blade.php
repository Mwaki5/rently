<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Audit log')"
                :subtitle="__('Review changes made in this account, newest first.')"
            />

            @if ($activities->isEmpty())
                <x-empty-state
                    :title="__('No activity yet')"
                    :description="__('Changes made in this account will appear here.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('When') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Who') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Action') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Details') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($activities as $activity)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600 sm:px-6 dark:text-gray-300">
                                            {{ $activity->created_at?->format('j M Y, H:i') }}
                                        </td>
                                        <td class="px-4 py-4 sm:px-6">
                                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $activity->actorName() }}</div>
                                            @if ($activity->actorRole())
                                                <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $activity->actorRole() }}</div>
                                            @endif
                                        </td>
                                        <td class="hidden whitespace-nowrap px-4 py-4 sm:px-6 md:table-cell">
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                {{ $activity->actionLabel() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 text-sm text-slate-700 sm:px-6 dark:text-gray-300">
                                            <span class="md:hidden">{{ $activity->actionLabel() }}: </span>{{ $activity->description }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>{{ $activities->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
