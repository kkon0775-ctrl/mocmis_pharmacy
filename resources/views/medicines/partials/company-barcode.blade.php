@php
    $selectedManufacturerId = old('manufacturer_id', isset($medicine) ? $medicine->manufacturer_id : '');
@endphp

<div
    class="space-y-5"
    x-data="medicineCompanyBarcodeForm()"
    x-init="initialize($el)"
    data-companies='@json($companies->map(fn ($company) => ["id" => $company->id, "name" => $company->name])->values())'
    data-company-search-url="{{ route('medicine-companies.search') }}"
    data-company-store-url="{{ route('medicine-companies.store') }}"
    data-barcode-url="{{ route('medicines.generate-barcode') }}"
>
    <div>
        <label for="manufacturer_search" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
            ក្រុមហ៊ុនផលិត (Manufacturer)
        </label>
        <input type="hidden" name="manufacturer_id" value="{{ $selectedManufacturerId }}" x-model="manufacturerId">
        <div class="relative">
            <input
                id="manufacturer_search"
                type="search"
                x-model="search"
                x-on:input.debounce.300ms="searchCompanies()"
                x-on:focus="open = true"
                autocomplete="off"
                placeholder="ស្វែងរកក្រុមហ៊ុន..."
                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
            >
            <div
                x-cloak
                x-show="open && filteredCompanies().length"
                class="absolute z-20 mt-1 w-full max-h-52 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-lg"
                role="listbox"
                aria-label="Companies"
            >
                <template x-for="company in filteredCompanies()" :key="company.id">
                    <button
                        type="button"
                        x-on:click="selectCompany(company)"
                        class="block w-full px-4 py-2 text-left text-sm text-slate-800 dark:text-slate-200 hover:bg-blue-50 dark:hover:bg-slate-800"
                        role="option"
                    >
                        <span x-text="company.name"></span>
                    </button>
                </template>
            </div>
        </div>
        <div class="mt-2 flex items-center justify-between gap-3">
            <p class="text-xs text-slate-500" x-show="manufacturerId">
                បានជ្រើសរើស៖ <span class="font-semibold" x-text="selectedCompanyName()"></span>
            </p>
            <button
                type="button"
                x-show="manufacturerId"
                x-on:click="clearCompany()"
                class="text-xs text-slate-500 hover:text-rose-600"
            >សម្អាត</button>
            @if ($canManageSuppliers)
                <button
                    type="button"
                    x-on:click="showCompanyForm = !showCompanyForm"
                    class="ml-auto text-xs font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-400"
                >+ បង្កើតក្រុមហ៊ុន</button>
            @endif
        </div>
        @error('manufacturer_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @if ($canManageSuppliers)
            <div x-cloak x-show="showCompanyForm" class="mt-3 flex flex-wrap gap-2">
                <input
                    type="text"
                    x-model="newCompanyName"
                    x-on:keydown.enter.prevent="createCompany()"
                    maxlength="255"
                    placeholder="ឈ្មោះក្រុមហ៊ុនថ្មី"
                    class="min-w-[12rem] flex-1 px-3 py-2 text-sm bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg"
                >
                <button
                    type="button"
                    x-on:click="createCompany()"
                    x-bind:disabled="creatingCompany"
                    class="px-3 py-2 text-sm font-semibold text-white bg-blue-700 rounded-lg disabled:opacity-50"
                >បន្ថែម</button>
            </div>
            <p x-cloak x-show="companyError" x-text="companyError" class="mt-2 text-xs text-rose-600" role="alert"></p>
        @endif
    </div>

    <div>
        <label for="barcode" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
            លេខ Barcode (Optional)
        </label>
        <div class="flex gap-2">
            <input
                id="barcode"
                type="text"
                name="barcode"
                x-model="barcode"
                value="{{ old('barcode', isset($medicine) ? $medicine->barcode : '') }}"
                maxlength="100"
                placeholder="ស្កេន ឬវាយលេខ Barcode..."
                class="min-w-0 flex-1 px-4 py-2.5 text-sm font-mono bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
            >
            <button
                type="button"
                x-on:click="generateBarcode()"
                x-bind:disabled="generatingBarcode"
                class="shrink-0 px-3 py-2 text-sm font-semibold text-blue-700 border border-blue-200 rounded-xl hover:bg-blue-50 dark:text-blue-300 dark:border-slate-700 dark:hover:bg-slate-800 disabled:opacity-50"
            >បង្កើត</button>
        </div>
        @error('barcode')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
        <p x-cloak x-show="barcodeError" x-text="barcodeError" class="mt-1 text-xs text-rose-600" role="alert"></p>
    </div>
</div>

<script>
    function medicineCompanyBarcodeForm() {
        return {
            companies: [],
            initialCompanies: [],
            searchUrl: '',
            storeUrl: '',
            barcodeUrl: '',
            search: '',
            manufacturerId: '',
            open: false,
            showCompanyForm: false,
            newCompanyName: '',
            companyError: '',
            creatingCompany: false,
            barcode: '',
            barcodeError: '',
            generatingBarcode: false,

            initialize(element) {
                this.initialCompanies = JSON.parse(element.dataset.companies || '[]');
                this.companies = this.initialCompanies;
                this.searchUrl = element.dataset.companySearchUrl;
                this.storeUrl = element.dataset.companyStoreUrl;
                this.barcodeUrl = element.dataset.barcodeUrl;
                this.manufacturerId = element.querySelector('[name="manufacturer_id"]').value;
                this.search = this.selectedCompanyName();
                this.barcode = element.querySelector('[name="barcode"]').value;
                document.addEventListener('click', event => {
                    if (!element.contains(event.target)) this.open = false;
                });
            },

            filteredCompanies() {
                const search = this.search.trim().toLocaleLowerCase();
                if (!search) return this.companies;

                return this.companies.filter(company => company.name.toLocaleLowerCase().includes(search));
            },

            selectedCompanyName() {
                const company = this.companies.find(item => String(item.id) === String(this.manufacturerId))
                    || this.initialCompanies.find(item => String(item.id) === String(this.manufacturerId));

                return company ? company.name : '';
            },

            async searchCompanies() {
                this.open = true;
                if (this.search.trim().length < 2) {
                    this.companies = this.initialCompanies;
                    return;
                }

                try {
                    const response = await fetch(this.searchUrl + '?q=' + encodeURIComponent(this.search.trim()), {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) {
                        this.companyError = 'មិនអាចស្វែងរកក្រុមហ៊ុនបានទេ។';
                        return;
                    }

                    this.companyError = '';
                    this.companies = await response.json();
                } catch (error) {
                    this.companyError = error.message || 'មិនអាចស្វែងរកក្រុមហ៊ុនបានទេ។';
                }
            },

            selectCompany(company) {
                this.manufacturerId = String(company.id);
                this.search = company.name;
                this.open = false;
            },

            clearCompany() {
                this.manufacturerId = '';
                this.search = '';
                this.companies = this.initialCompanies;
            },

            async createCompany() {
                const name = this.newCompanyName.trim();
                if (!name || this.creatingCompany) return;

                this.creatingCompany = true;
                this.companyError = '';
                try {
                    const response = await fetch(this.storeUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: JSON.stringify({ name }),
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        throw new Error(result.errors ? Object.values(result.errors).flat().join(' ') : result.message || 'ក្រុមហ៊ុនមិនអាចបង្កើតបានទេ។');
                    }

                    this.initialCompanies = [...this.initialCompanies.filter(company => company.id !== result.id), result];
                    this.companies = this.initialCompanies;
                    this.selectCompany(result);
                    this.newCompanyName = '';
                    this.showCompanyForm = false;
                } catch (error) {
                    this.companyError = error.message || 'ក្រុមហ៊ុនមិនអាចបង្កើតបានទេ។';
                } finally {
                    this.creatingCompany = false;
                }
            },

            async generateBarcode() {
                if (this.generatingBarcode) return;

                this.generatingBarcode = true;
                this.barcodeError = '';
                try {
                    const response = await fetch(this.barcodeUrl, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'មិនអាចបង្កើត Barcode បានទេ។');
                    this.barcode = result.barcode;
                } catch (error) {
                    this.barcodeError = error.message || 'មិនអាចបង្កើត Barcode បានទេ។';
                } finally {
                    this.generatingBarcode = false;
                }
            },
        };
    }
</script>
