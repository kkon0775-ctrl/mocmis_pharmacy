@php
    $companyOptions = $companies
        ->map(fn ($company) => ['id' => (string) $company->id, 'name' => $company->name])
        ->values();
@endphp

<div
    class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-5"
    x-data="medicineFormTools($el)"
    data-company-options="{{ $companyOptions->toJson() }}"
    data-selected-company="{{ $selectedCompanyId }}"
    data-barcode="{{ $barcodeValue }}"
    data-company-store-url="{{ route('medicines.companies.store') }}"
    data-barcode-generate-url="{{ route('medicines.barcode.generate') }}"
>
    <div class="relative" @click.outside="companyMenuOpen = false">
        <label for="manufacturer-select-button" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
            ក្រុមហ៊ុនផលិត / អ្នកផ្គត់ផ្គង់ (Manufacturer / Supplier)
            <span class="ml-1 text-[10px] font-medium text-slate-400">មិនចាំបាច់ (Optional)</span>
        </label>
        <input type="hidden" name="manufacturer_id" :value="selectedCompanyId">

        <button
            id="manufacturer-select-button"
            type="button"
            class="w-full h-11 flex items-center justify-between gap-3 px-3.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-left text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
            aria-haspopup="listbox"
            :aria-expanded="companyMenuOpen.toString()"
            @click="companyMenuOpen = !companyMenuOpen; if (companyMenuOpen) $nextTick(() => $refs.companySearch.focus())"
        >
            <span class="flex items-center gap-2 min-w-0">
                <x-icon name="building" class="w-4 h-4 shrink-0 text-slate-400" />
                <span class="truncate" x-text="selectedCompany ? selectedCompany.name : 'ស្វែងរក ឬជ្រើសរើសក្រុមហ៊ុន...'"></span>
            </span>
            <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/>
            </svg>
        </button>

        <div
            x-show="companyMenuOpen"
            x-transition
            x-cloak
            class="absolute z-30 mt-2 w-full overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl"
        >
            <div class="p-2 border-b border-slate-100 dark:border-slate-800">
                <input
                    x-ref="companySearch"
                    id="manufacturer_search"
                    type="search"
                    x-model="companySearch"
                    role="combobox"
                    aria-label="ស្វែងរកក្រុមហ៊ុន"
                    aria-autocomplete="list"
                    :aria-expanded="companyMenuOpen.toString()"
                    placeholder="វាយឈ្មោះក្រុមហ៊ុន..."
                    @keydown.escape="companyMenuOpen = false"
                    @keydown.enter.prevent="selectFirstCompany()"
                    class="w-full h-10 px-3 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                >
            </div>
            <div class="max-h-52 overflow-y-auto p-1" role="listbox" aria-label="បញ្ជីក្រុមហ៊ុន">
                <button
                    type="button"
                    role="option"
                    :aria-selected="selectedCompanyId === ''"
                    @click="selectCompany(null)"
                    class="w-full px-3 py-2.5 rounded-lg text-left text-xs text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800"
                >
                    មិនជ្រើសរើសក្រុមហ៊ុន
                </button>
                <template x-for="company in filteredCompanies" :key="company.id">
                    <button
                        type="button"
                        role="option"
                        :aria-selected="selectedCompanyId === String(company.id)"
                        @click="selectCompany(company)"
                        class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-left text-sm text-slate-700 dark:text-slate-200 hover:bg-blue-50 dark:hover:bg-slate-800"
                    >
                        <span class="truncate" x-text="company.name"></span>
                        <svg x-show="selectedCompanyId === String(company.id)" class="w-4 h-4 shrink-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6"/>
                        </svg>
                    </button>
                </template>
                <p x-show="filteredCompanies.length === 0" class="px-3 py-3 text-xs text-slate-500">
                    រកមិនឃើញក្រុមហ៊ុនដែលត្រូវគ្នាទេ។
                </p>
            </div>
            <div class="p-2 border-t border-slate-100 dark:border-slate-800">
                <button
                    type="button"
                    @click="openCompanyModal()"
                    class="w-full inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg text-xs font-bold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/40 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors"
                >
                    <span class="text-base leading-none" aria-hidden="true">+</span>
                    បន្ថែមក្រុមហ៊ុនថ្មី (Add New Company)
                </button>
            </div>
        </div>

        @error('manufacturer_id')
            <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
        @enderror
        <p x-show="companyNotice" x-text="companyNotice" class="mt-1.5 text-xs font-semibold text-emerald-600" role="status"></p>
    </div>

    <div>
        <label for="barcode" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
            លេខ Barcode (Barcode)
            <span class="ml-1 text-[10px] font-medium text-slate-400">មិនចាំបាច់ (Optional)</span>
        </label>
        <div class="flex flex-col sm:flex-row gap-2">
            <input
                id="barcode"
                name="barcode"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                x-ref="barcodeInput"
                x-model="barcode"
                @keydown.enter.prevent
                @input="barcodeError = ''"
                value="{{ $barcodeValue }}"
                aria-describedby="barcode-help barcode-error"
                class="min-w-0 flex-1 h-11 px-3.5 text-sm font-mono bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                placeholder="ស្កេន ឬបញ្ចូលលេខ Barcode"
            >
            <div class="flex gap-2">
                <button
                    type="button"
                    @click="focusBarcode()"
                    class="h-11 flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors"
                    title="ផ្តោតលើប្រអប់ ដើម្បីស្កេនដោយ USB/Bluetooth scanner"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V5a1 1 0 0 1 1-1h3m8 0h3a1 1 0 0 1 1 1v3M4 16v3a1 1 0 0 0 1 1h3m8 0h3a1 1 0 0 0 1-1v-3M7 8v8m3-8v8m4-8v8m3-8v8"/>
                    </svg>
                    ស្កេន
                </button>
                <button
                    type="button"
                    @click="generateBarcode()"
                    :disabled="generatingBarcode"
                    class="h-11 flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-3 rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 text-xs font-bold hover:bg-blue-100 dark:hover:bg-blue-900/50 disabled:opacity-60 transition-colors"
                >
                    <x-icon name="bolt" class="w-4 h-4" />
                    <span x-text="generatingBarcode ? 'កំពុងបង្កើត...' : 'បង្កើត'"></span>
                </button>
            </div>
        </div>
        <p id="barcode-help" class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
            ចុចស្កេន រួចប្រើ USB/Bluetooth scanner (ដំណើរការដូច keyboard) ឬវាយដោយដៃ។ អាចទុកទទេបាន។
        </p>
        @error('barcode')
            <p id="barcode-error" class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
        @else
            <p id="barcode-error" x-show="barcodeError" x-text="barcodeError" class="mt-1.5 text-xs font-semibold text-rose-600" role="alert"></p>
        @enderror
    </div>

    <div
        x-show="companyModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="companyModalOpen = false"
        @click.self="companyModalOpen = false"
        class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4"
        role="presentation"
    >
        <div
            x-show="companyModalOpen"
            x-transition
            role="dialog"
            aria-modal="true"
            aria-labelledby="new-company-title"
            class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-2xl"
        >
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="new-company-title" class="text-base font-black text-slate-900 dark:text-white">
                        បន្ថែមក្រុមហ៊ុនថ្មី
                    </h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Add a manufacturer or supplier</p>
                </div>
                <button
                    type="button"
                    @click="companyModalOpen = false"
                    aria-label="បិទ"
                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>

            <div class="mt-5">
                <label for="new_company_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    ឈ្មោះក្រុមហ៊ុន (Company Name) <span class="text-rose-500">*</span>
                </label>
                <input
                    id="new_company_name"
                    type="text"
                    x-model="newCompanyName"
                    @keydown.enter.prevent="createCompany()"
                    maxlength="255"
                    :disabled="!companyModalOpen"
                    :required="companyModalOpen"
                    placeholder="ឧ. ABC Pharmaceutical"
                    class="w-full h-11 px-3.5 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                >
                <p x-show="companyError" x-text="companyError" class="mt-1.5 text-xs font-semibold text-rose-600" role="alert"></p>
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                <button
                    type="button"
                    @click="companyModalOpen = false"
                    class="h-10 px-4 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                >
                    បោះបង់
                </button>
                <button
                    type="button"
                    @click="createCompany()"
                    :disabled="creatingCompany || !newCompanyName.trim()"
                    class="h-10 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-xs font-bold"
                >
                    <span x-text="creatingCompany ? 'កំពុងរក្សាទុក...' : 'រក្សាទុក និងជ្រើសរើស'"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function medicineFormTools(element) {
        return {
            companies: JSON.parse(element.dataset.companyOptions || '[]'),
            selectedCompanyId: String(element.dataset.selectedCompany || ''),
            barcode: element.dataset.barcode || '',
            companyStoreUrl: element.dataset.companyStoreUrl,
            barcodeGenerateUrl: element.dataset.barcodeGenerateUrl,
            companySearch: '',
            companyMenuOpen: false,
            companyModalOpen: false,
            newCompanyName: '',
            companyError: '',
            companyNotice: '',
            creatingCompany: false,
            generatingBarcode: false,
            barcodeError: '',
            get selectedCompany() {
                return this.companies.find(company => String(company.id) === this.selectedCompanyId) || null;
            },
            get filteredCompanies() {
                const search = this.companySearch.trim().toLocaleLowerCase();
                return this.companies.filter(company => company.name.toLocaleLowerCase().includes(search));
            },
            selectCompany(company) {
                this.selectedCompanyId = company ? String(company.id) : '';
                this.companyMenuOpen = false;
                this.companySearch = '';
            },
            selectFirstCompany() {
                if (this.filteredCompanies.length > 0) {
                    this.selectCompany(this.filteredCompanies[0]);
                }
            },
            focusBarcode() {
                this.$refs.barcodeInput.focus();
                this.$refs.barcodeInput.select();
            },
            async generateBarcode() {
                this.generatingBarcode = true;
                this.barcodeError = '';

                try {
                    const response = await fetch(this.barcodeGenerateUrl, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        throw new Error(result.message || 'មិនអាចបង្កើត Barcode បានទេ។');
                    }

                    this.barcode = result.barcode;
                } catch (error) {
                    this.barcodeError = error instanceof Error ? error.message : 'មានបញ្ហាក្នុងការបង្កើត Barcode។';
                } finally {
                    this.generatingBarcode = false;
                }
            },
            openCompanyModal() {
                this.companyMenuOpen = false;
                this.companyError = '';
                this.companyNotice = '';
                this.companyModalOpen = true;
                this.$nextTick(() => document.getElementById('new_company_name')?.focus());
            },
            async createCompany() {
                if (this.creatingCompany || !this.newCompanyName.trim()) {
                    return;
                }

                this.creatingCompany = true;
                this.companyError = '';

                try {
                    const response = await fetch(this.companyStoreUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: JSON.stringify({ name: this.newCompanyName.trim() }),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        this.companyError = result.errors?.name?.[0] || result.message || 'មិនអាចរក្សាទុកក្រុមហ៊ុនបានទេ។';
                        return;
                    }

                    this.companies = [...this.companies, result.company]
                        .sort((left, right) => left.name.localeCompare(right.name));
                    this.selectCompany(result.company);
                    this.companyModalOpen = false;
                    this.newCompanyName = '';
                    this.companyNotice = 'ក្រុមហ៊ុនថ្មីត្រូវបានបន្ថែម និងជ្រើសរើសរួចហើយ។';
                } catch (error) {
                    this.companyError = error instanceof Error ? error.message : 'មានបញ្ហាក្នុងការភ្ជាប់ទៅម៉ាស៊ីនមេ។';
                } finally {
                    this.creatingCompany = false;
                }
            },
        };
    }
</script>
