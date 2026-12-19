<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Maintenance requests')"
                :subtitle="__('Log repairs and track their progress across your units.')"
            >
                @unless (session()->has('impersonator_id'))
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'maintenance-request-create')"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Log request') }}
                    </button>
                @endunless
            </x-page-header>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ([
                        ['label' => __('All'), 'value' => null],
                        ['label' => __('Open'), 'value' => \App\Enums\MaintenanceStatus::Open->value],
                        ['label' => __('In progress'), 'value' => \App\Enums\MaintenanceStatus::InProgress->value],
                        ['label' => __('Resolved'), 'value' => \App\Enums\MaintenanceStatus::Resolved->value],
                    ] as $filter)
                        <a
                            href="{{ route('maintenance-requests.index', array_filter(['status' => $filter['value'], 'q' => $search], fn ($value): bool => $value !== null && $value !== '')) }}"
                            @class([
                                'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition',
                                'bg-slate-900 text-white dark:bg-gray-100 dark:text-gray-900' => $status === $filter['value'],
                                'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' => $status !== $filter['value'],
                            ])
                        >
                            {{ $filter['label'] }}
                        </a>
                    @endforeach
                </div>

                <x-list-search
                    :action="route('maintenance-requests.index')"
                    :value="$search"
                    :filters="['status' => $status]"
                    input-id="maintenance-search"
                    :placeholder="__('Title, description, unit, property or tenant')"
                />
            </div>

            @if ($maintenanceRequests->isEmpty())
                <x-empty-state
                    :title="$search !== '' || $status !== null ? __('No maintenance requests match these filters') : __('No maintenance requests yet')"
                    :description="$search !== '' || $status !== null ? __('Try a different search or status.') : __('Log a repair to keep track of what needs fixing.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z" />
                        </svg>
                    </x-slot>

                    @unless (session()->has('impersonator_id'))
                        <button
                            type="button"
                            x-on:click="$dispatch('open-modal', 'maintenance-request-create')"
                            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                        >
                            {{ __('Log request') }}
                        </button>
                    @endunless
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Request') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Unit & tenant') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Priority') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Logged') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($maintenanceRequests as $maintenanceRequest)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $maintenanceRequest->title }}</div>
                                            <div class="mt-0.5 line-clamp-2 max-w-sm text-xs text-slate-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($maintenanceRequest->description, 120) }}</div>
                                            @if ($maintenanceRequest->hasAttachment())
                                                <a href="{{ route('maintenance-requests.attachment', $maintenanceRequest) }}" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                    {{ $maintenanceRequest->attachment_name ?: __('Attachment') }}
                                                </a>
                                            @endif
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">
                                            <div class="text-sm text-gray-900 dark:text-gray-100">{{ $maintenanceRequest->unit?->name ?? '—' }}</div>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $maintenanceRequest->unit?->property?->name ?? '—' }}</div>
                                            @if ($maintenanceRequest->tenant)
                                                <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $maintenanceRequest->tenant->name }}</div>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $maintenanceRequest->priority->badgeClasses() }}">
                                                {{ $maintenanceRequest->priority->label() }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $maintenanceRequest->status->badgeClasses() }}">
                                                {{ $maintenanceRequest->status->label() }}
                                            </span>
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            {{ $maintenanceRequest->created_at?->format('j M Y') }}
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            @unless (session()->has('impersonator_id'))
                                                <div class="flex items-center justify-end gap-1">
                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'maintenance-request-edit-{{ $maintenanceRequest->id }}')"
                                                        title="{{ __('Edit') }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                                                    >
                                                        <span class="sr-only">{{ __('Edit :request', ['request' => $maintenanceRequest->title]) }}</span>
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v5.625a2.25 2.25 0 01-2.25 2.25H5.25a2.25 2.25 0 01-2.25-2.25V6.75A2.25 2.25 0 015.25 4.5h5.625" />
                                                        </svg>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'maintenance-request-delete-{{ $maintenanceRequest->id }}')"
                                                        title="{{ __('Delete') }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 dark:text-gray-400 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                    >
                                                        <span class="sr-only">{{ __('Delete :request', ['request' => $maintenanceRequest->title]) }}</span>
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            @endunless
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $maintenanceRequests->links() }}
                </div>
            @endif
        </div>
    </div>

    @unless (session()->has('impersonator_id'))
        <x-form-modal
            name="maintenance-request-create"
            :title="__('Log maintenance request')"
            :subtitle="__('Record an issue for a unit and optionally link the tenant who reported it.')"
            :show="old('_modal') === 'maintenance-request-create'"
        >
            @include('maintenance-requests.partials.form', [
                'action' => route('maintenance-requests.store'),
                'method' => 'POST',
                'submitLabel' => __('Log request'),
                'maintenanceRequest' => null,
                'modal' => 'maintenance-request-create',
                'prefix' => 'maintenance-request-create',
            ])
        </x-form-modal>

        @foreach ($maintenanceRequests as $maintenanceRequest)
            <x-form-modal
                :name="'maintenance-request-edit-'.$maintenanceRequest->id"
                :title="__('Edit maintenance request')"
                :subtitle="$maintenanceRequest->title"
                :show="old('_modal') === 'maintenance-request-edit-'.$maintenanceRequest->id"
            >
                @include('maintenance-requests.partials.form', [
                    'action' => route('maintenance-requests.update', $maintenanceRequest),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                    'maintenanceRequest' => $maintenanceRequest,
                    'modal' => 'maintenance-request-edit-'.$maintenanceRequest->id,
                    'prefix' => 'maintenance-request-edit-'.$maintenanceRequest->id,
                ])
            </x-form-modal>

            <x-confirm-dialog
                :name="'maintenance-request-delete-'.$maintenanceRequest->id"
                :title="__('Delete :request?', ['request' => $maintenanceRequest->title])"
                :description="__('The maintenance request and its attachment will be removed.')"
                :action="route('maintenance-requests.destroy', $maintenanceRequest)"
                :confirm-label="__('Delete request')"
            />
        @endforeach
    @endunless
</x-app-layout>
