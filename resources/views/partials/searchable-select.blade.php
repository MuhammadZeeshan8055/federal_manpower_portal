@php
    $wireModel = $wireModel ?? 'id';
    $selectedId = (string) ($selectedId ?? '');
    $placeholder = $placeholder ?? 'Select';
    $searchPlaceholder = $searchPlaceholder ?? 'Search...';
    $emptyText = $emptyText ?? 'No results';
    $addKind = $addKind ?? '';
    $canAdd = (bool) ($canAdd ?? false);
    $addLabel = $addLabel ?? 'Add';
    $optionsJson = collect($options)->map(fn ($item) => [
        'id' => (string) (is_array($item) ? $item['id'] : $item->id),
        'name' => (string) (is_array($item) ? $item['name'] : $item->name),
    ])->values();
@endphp

<div
    class="search-select search-select--simple"
    :class="{ 'is-open': open }"
    wire:ignore
    x-data="{
        open: false,
        search: '',
        addCode: '',
        addError: '',
        adding: false,
        selectedId: @js($selectedId),
        options: @js($optionsJson),
        wireModel: @js($wireModel),
        addKind: @js($addKind),
        canAdd: @js($canAdd && $addKind !== ''),
        addLabel: @js($addLabel),
        labelFor(id) {
            if (! id) {
                return '';
            }
            for (var i = 0; i < this.options.length; i++) {
                if (this.options[i].id === String(id)) {
                    return this.options[i].name;
                }
            }
            return '';
        },
        selectedLabel() {
            return this.labelFor(this.selectedId);
        },
        matches(name) {
            if (this.search === '') {
                return true;
            }
            return name.toLowerCase().indexOf(this.search.toLowerCase()) !== -1;
        },
        hasResults() {
            for (var i = 0; i < this.options.length; i++) {
                if (this.matches(this.options[i].name)) {
                    return true;
                }
            }
            return false;
        },
        typedName() {
            return this.search.trim();
        },
        exactMatch() {
            var typed = this.typedName().toLowerCase();
            if (typed === '') {
                return false;
            }
            for (var i = 0; i < this.options.length; i++) {
                if (this.options[i].name.toLowerCase() === typed) {
                    return true;
                }
            }
            return false;
        },
        canShowAdd() {
            return this.canAdd && this.typedName() !== '' && ! this.exactMatch();
        },
        rememberOption(option) {
            for (var i = 0; i < this.options.length; i++) {
                if (this.options[i].id === String(option.id)) {
                    return;
                }
            }
            this.options.push({ id: String(option.id), name: option.name });
            this.options.sort(function (a, b) {
                return a.name.localeCompare(b.name);
            });
        },
        pick(id) {
            this.selectedId = String(id);
            $wire.set(this.wireModel, String(id));
            this.open = false;
            this.search = '';
            this.addCode = '';
            this.addError = '';
        },
        clear() {
            this.selectedId = '';
            $wire.set(this.wireModel, '');
            this.open = false;
            this.search = '';
            this.addCode = '';
            this.addError = '';
        },
        async addNew() {
            if (! this.canShowAdd() || this.adding) {
                return;
            }
            this.adding = true;
            this.addError = '';
            var result = await $wire.addMasterFromDropdown(this.addKind, this.typedName(), this.addCode.trim());
            this.adding = false;
            if (! result || ! result.ok) {
                this.addError = (result && result.error) ? result.error : 'Could not add this item.';
                return;
            }
            this.rememberOption(result);
            window.dispatchEvent(new CustomEvent('master-option-added', {
                detail: { kind: this.addKind, id: result.id, name: result.name }
            }));
            this.pick(result.id);
        }
    }"
    x-init="$wire.$watch(@js($wireModel), value => { selectedId = value ? String(value) : ''; })"
    @click.outside="open = false; search = ''; addCode = ''; addError = ''"
    @master-option-added.window="
        if ($event.detail && $event.detail.kind === addKind) {
            rememberOption($event.detail);
        }
    "
>
    <button
        type="button"
        class="search-select__button"
        @click="open = !open; if (open) { search = ''; addCode = ''; addError = ''; $nextTick(() => $refs.selectSearch.focus()); }"
        :aria-expanded="open.toString()"
    >
        <span
            class="search-select__value"
            x-text="selectedLabel() || @js($placeholder)"
            :class="{ 'search-select__value--placeholder': !selectedLabel() }"
        ></span>
        <span class="search-select__chevron" :class="{ 'search-select__chevron--open': open }">&#9662;</span>
    </button>

    <div class="search-select__menu" x-cloak x-show="open" @click.stop>
        <div class="search-select__search">
            <span>@include('partials.icon', ['name' => 'search'])</span>
            <input
                type="search"
                x-ref="selectSearch"
                x-model="search"
                placeholder="{{ $searchPlaceholder }}"
                autocomplete="off"
                @keydown.enter.prevent="canShowAdd() ? addNew() : null"
            >
        </div>

        <div class="search-select__list">
            <button
                type="button"
                class="search-select__item search-select__item--muted"
                x-show="selectedId !== ''"
                @click="clear()"
            >
                Clear selection
            </button>

            <template x-for="option in options" :key="option.id">
                <button
                    type="button"
                    class="search-select__item"
                    x-show="matches(option.name)"
                    :class="{ 'search-select__item--active': selectedId === option.id }"
                    @click="pick(option.id)"
                    x-text="option.name"
                ></button>
            </template>

            <div class="search-select__add" x-show="canShowAdd()" x-cloak>
                <template x-if="addKind === 'country'">
                    <input
                        type="text"
                        class="search-select__add-code"
                        x-model="addCode"
                        maxlength="20"
                        placeholder="Code, e.g. AE"
                        autocomplete="off"
                        @keydown.enter.prevent="addNew()"
                    >
                </template>
                <button
                    type="button"
                    class="search-select__add-btn"
                    @click="addNew()"
                    :disabled="adding"
                >
                    <span x-text="adding ? 'Adding...' : (addLabel + ' “' + typedName() + '”')"></span>
                </button>
                <p class="search-select__add-error" x-show="addError !== ''" x-text="addError"></p>
            </div>

            <p class="search-select__empty" x-show="!canShowAdd() && (options.length === 0 || (search !== '' && !hasResults()))" x-cloak>
                {{ $emptyText }}
            </p>
        </div>
    </div>
</div>
