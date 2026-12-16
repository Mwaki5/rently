@php
    $statuses = \App\Enums\UnitStatus::cases();
    $formKey = $modal ?? null;
    $hasOldInput = $formKey === null || old('_modal') === $formKey;
    $field = fn (string $key, mixed $default = null): mixed => $hasOldInput ? old($key, $default) : $default;
    $fieldErrors = fn (string $key): array => $hasOldInput ? $errors->get($key) : [];
    $prefix = $prefix ?? 'unit-form';
    $unit = $unit ?? null;
    $showPropertySelector = $showPropertySelector ?? false;
    $properties = $properties ?? collect();
    $selectedType = (string) $field('unit_type_id', $unit?->unit_type_id ?? '');
    $selectedProperty = (string) $field('property_id', '');
    $propertyOptions = $properties->map(fn ($property): array => [
        'id' => (string) $property->id,
        'name' => $property->name,
        'location' => collect([$property->city, $property->region])->filter()->implode(', '),
    ])->values();
    $typeData = $unitTypes->mapWithKeys(fn ($type): array => [
        $type->id => [
            'rent' => (float) $type->monthly_rent,
            'deposit' => (float) $type->deposit_amount,
        ],
    ]);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($formKey)
        <input type="hidden" name="_modal" value="{{ $formKey }}">
    @endif

    @if ($showPropertySelector)
        @if ($properties->isEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
                {{ __('Create a property before adding units.') }}
                <a href="{{ route('properties.index') }}" class="font-semibold underline hover:no-underline">{{ __('Go to properties') }}</a>
            </div>
        @else
            <div
                class="relative"
                x-data="{
                    properties: {{ \Illuminate\Support\Js::from($propertyOptions) }},
                    selectedId: {{ \Illuminate\Support\Js::from($selectedProperty) }},
                    search: '',
                    open: false,
                    activeIndex: -1,
                    init() {
                        this.search = this.properties.find((property) => property.id === this.selectedId)?.name ?? '';
                    },
                    get filteredProperties() {
                        const query = this.search.trim().toLowerCase();

                        return this.properties.filter((property) => `${property.name} ${property.location}`.toLowerCase().includes(query));
                    },
                    choose(property) {
                        this.selectedId = property.id;
                        this.search = property.name;
                        this.open = false;
                        this.activeIndex = -1;
                    },
                    moveActive(direction) {
                        this.open = true;

                        if (this.filteredProperties.length === 0) {
                            return;
                        }

                        this.activeIndex = Math.max(0, Math.min(this.filteredProperties.length - 1, this.activeIndex + direction));
                    },
                    chooseActive() {
                        if (this.filteredProperties[this.activeIndex]) {
                            this.choose(this.filteredProperties[this.activeIndex]);
                        }
                    },
                }"
                x-on:click.outside="open = false"
                x-on:keydown.escape.window="open = false"
            >
                <x-input-label :for="$prefix.'-property-search'" :value="__('Property')" required />
                <input
                    id="{{ $prefix }}-property-search"
                    type="search"
                    x-model="search"
                    x-on:focus="open = true"
                    x-on:input="selectedId = ''; activeIndex = -1; open = true"
                    x-on:keydown.arrow-down.prevent="moveActive(1)"
                    x-on:keydown.arrow-up.prevent="moveActive(-1)"
                    x-on:keydown.enter.prevent="chooseActive()"
                    x-bind:aria-expanded="open.toString()"
                    aria-autocomplete="list"
                    aria-haspopup="listbox"
                    aria-controls="{{ $prefix }}-property-options"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600"
                    placeholder="{{ __('Search properties') }}"
                    autocomplete="off"
                    required
                >
                <input type="hidden" name="property_id" x-model="selectedId">
                <div
                    id="{{ $prefix }}-property-options"
                    x-cloak
                    x-show="open"
                    role="listbox"
                    class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"
                >
                    <template x-for="(property, index) in filteredProperties" x-bind:key="property.id">
                        <button
                            type="button"
                            role="option"
                            x-bind:aria-selected="selectedId === property.id"
                            x-on:click="choose(property)"
                            x-on:mouseenter="activeIndex = index"
                            x-bind:class="activeIndex === index ? 'bg-indigo-50 dark:bg-gray-800' : ''"
                            class="flex w-full flex-col px-4 py-2 text-left text-sm text-gray-900 hover:bg-indigo-50 dark:text-gray-100 dark:hover:bg-gray-800"
                        >
                            <span x-text="property.name"></span>
                            <span x-show="property.location" x-text="property.location" class="text-xs text-slate-500 dark:text-gray-400"></span>
                        </button>
                    </template>
                    <p x-show="filteredProperties.length === 0" class="px-4 py-3 text-sm text-slate-500 dark:text-gray-400">
                        {{ __('No matching properties.') }}
                    </p>
                </div>
                <x-input-error class="mt-2" :messages="$fieldErrors('property_id')" />
            </div>
        @endif
    @endif

    @if ($unitTypes->isEmpty())
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
            {{ __('No unit types yet.') }}
            <a href="{{ route('unit-types.index') }}" class="font-semibold underline hover:no-underline">{{ __('Create a unit type first') }}</a>
        </div>
    @endif

    <div>
        <x-input-label :for="$prefix.'-name'" :value="__('Unit name')" required />
        <x-text-input :id="$prefix.'-name'" name="name" type="text" class="mt-1 block w-full" :value="$field('name', $unit->name ?? '')" required placeholder="{{ __('e.g. A1, Ground floor left') }}" />
        <x-input-error class="mt-2" :messages="$fieldErrors('name')" />
    </div>

    <div
        class="grid gap-6 sm:grid-cols-2"
        x-data="{
            types: {{ \Illuminate\Support\Js::from($typeData) }},
            selected: {{ \Illuminate\Support\Js::from($selectedType) }},
            currency: {{ \Illuminate\Support\Js::from($account->currency) }},
            get current() {
                return this.types[this.selected] ?? null;
            },
            money(value) {
                return new Intl.NumberFormat('en-KE', {
                    style: 'currency',
                    currency: this.currency,
                    maximumFractionDigits: 0,
                }).format(Number(value || 0));
            },
        }"
    >
        <div>
            <x-input-label :for="$prefix.'-unit-type-id'" :value="__('Unit type')" required />
            <x-select-input :id="$prefix.'-unit-type-id'" name="unit_type_id" class="mt-1 block w-full" x-model="selected" required>
                <option value="">{{ __('Select a unit type') }}</option>
                @foreach ($unitTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('unit_type_id')" />
        </div>

        @if ($unit)
            <div>
                <x-input-label :for="$prefix.'-status'" :value="__('Status')" required />
                <x-select-input :id="$prefix.'-status'" name="status" class="mt-1 block w-full" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($field('status', $unit->status->value) === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </x-select-input>
                <x-input-error class="mt-2" :messages="$fieldErrors('status')" />
            </div>
        @endif

        <div class="sm:col-span-2">
            <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-5 sm:grid-cols-2 dark:border-gray-800 dark:bg-gray-900/40">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Monthly rent') }}</p>
                    <p class="mt-1 text-lg font-semibold text-gray-900 tabular-nums dark:text-gray-100" x-text="current ? money(current.rent) : '—'"></p>
                </div>

                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Security deposit') }}</p>
                    <p class="mt-1 text-lg font-semibold text-gray-900 tabular-nums dark:text-gray-100" x-text="current ? money(current.deposit) : '—'"></p>
                </div>
            </div>

            <p class="mt-2 text-xs text-slate-500 dark:text-gray-400">
                {{ __('Rent and deposit come from the selected unit type.') }}
                <a href="{{ route('unit-types.index') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ __('Manage unit types') }}</a>
            </p>
        </div>
    </div>

    <div>
        <x-input-label :for="$prefix.'-description'" :value="__('Description')" />
        <x-textarea-input :id="$prefix.'-description'" name="description" class="mt-1 block w-full" rows="4">{{ $field('description', $unit->description ?? '') }}</x-textarea-input>
        <x-input-error class="mt-2" :messages="$fieldErrors('description')" />
    </div>

    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
        <x-primary-button>{{ $submitLabel }}</x-primary-button>

        @if ($formKey)
            <button
                type="button"
                x-on:click="$dispatch('close-modal', @js($formKey))"
                class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200"
            >
                {{ __('Cancel') }}
            </button>
        @else
            <a href="{{ route('properties.show', $property) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                {{ __('Cancel') }}
            </a>
        @endif
    </div>
</form>
