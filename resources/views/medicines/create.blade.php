<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('medicines.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline mb-1 inline-flex items-center gap-1">
                    ← ត្រឡប់ទៅបញ្ជីថ្នាំ
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បង្កើតថ្នាំថ្មី (New Medicine)
                </h1>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto" x-data="medicineCategoryDiseases()">
        <div class="p-6 sm:p-8 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            
            @if ($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('medicines.store') }}" method="POST" class="space-y-7">
                @csrf

                <!-- Section 1: Essential Information -->
                <div class="space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                        <div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-blue-600 text-white text-xs inline-flex items-center justify-center font-bold">១</span>
                                ព័ត៌មានសំខាន់ៗ (ចាំបាច់ត្រូវបំពេញ)
                            </h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">បំពេញតែប្រអប់មានសញ្ញា <span class="text-rose-500 font-bold">*</span> ក៏អាចរក្សាទុកថ្នាំបានដែរ</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Medicine Name -->
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ឈ្មោះថ្នាំ (Medicine Name) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                required
                                placeholder="ឧ. Paracetamol 500mg ឬ Amoxicillin 500mg"
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">ដាក់ឈ្មោះថ្នាំដែលហៅទូទៅ ឬឈ្មោះលើប្រអប់ថ្នាំ (បូកកម្រិត mg បើមាន)</p>
                        </div>

                        <!-- Category -->
                        <div>
                            <label for="category_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ប្រភេទថ្នាំ (Category) <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="category_id"
                                name="category_id"
                                x-model="selectedCategoryId"
                                @change="onCategoryChange()"
                                required
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                                <option value="">-- ជ្រើសរើសប្រភេទថ្នាំ --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">រើសប្រភេទថ្នាំ ដើម្បីឱ្យប្រព័ន្ធបង្ហាញជំងឺពាក់ព័ន្ធដោយស្វ័យប្រវត្តិ</p>
                        </div>

                        <!-- Medicine Code -->
                        <div>
                            <label for="code" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                កូដថ្នាំ (Medicine Code)
                            </label>
                            <div class="flex items-center gap-2">
                                <input
                                    id="code"
                                    type="text"
                                    name="code"
                                    value="{{ old('code') }}"
                                    placeholder="ឧ. {{ $nextCode }}"
                                    class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 font-mono"
                                >
                                <button
                                    type="button"
                                    onclick="(function(){
                                        const el = document.getElementById('code');
                                        if (!el.value || el.value === '{{ $nextCode }}') {
                                            el.value = el.value === '{{ $nextCode }}'
                                                ? 'MED-' + String(Math.floor(1000 + Math.random() * 9000))
                                                : '{{ $nextCode }}';
                                        } else {
                                            el.value = 'MED-' + String(Math.floor(1000 + Math.random() * 9000));
                                        }
                                    })()"
                                    class="px-3.5 py-2.5 bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/60 border border-blue-200 dark:border-blue-800 rounded-xl text-xs font-bold whitespace-nowrap transition-colors cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                                    title="បង្កើតកូដថ្នាំដោយស្វ័យប្រវត្តិ"
                                >
                                    <x-icon name="bolt" class="w-3.5 h-3.5" /> <span>Generate</span>
                                </button>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">ទុកទទេ ឬចុច <span class="font-bold text-blue-600 dark:text-blue-400">Generate</span> ដើម្បីបង្កើតកូដស្វ័យប្រវត្តិ</p>
                        </div>

                        <!-- Auto-Detected Diseases Panel for Selected Category -->
                        <div class="sm:col-span-2" x-show="diseases.length > 0" x-transition x-cloak>
                            <div class="p-4 rounded-2xl bg-indigo-50/80 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/80 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 text-xs font-bold text-indigo-800 dark:text-indigo-300">
                                        <x-icon name="medical" class="w-4 h-4 shrink-0" />
                                        <span>ជំងឺដែលត្រូវនឹងប្រភេទថ្នាំនេះ (Auto Indications)៖</span>
                                    </div>
                                    <button
                                        type="button"
                                        @click="fillDescription()"
                                        class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors cursor-pointer"
                                    >
                                        + បញ្ចូលទៅក្នុងការពិពណ៌នា
                                    </button>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="d in diseases" :key="d">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-700 text-xs font-semibold shadow-2xs" x-text="d"></span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Unit with Quick Pick -->
                        <div>
                            <label for="unit" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ឯកតារាប់ស្តុក (Packaging Unit) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="unit"
                                type="text"
                                name="unit"
                                x-model="unit"
                                required
                                placeholder="ឧ. ប្រអប់, ដប, បន្ទះ..."
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach(['ប្រអប់ (Box)', 'ដប (Bottle)', 'បន្ទះ (Strip)', 'គ្រាប់ (Tab/Cap)', 'អំពូល (Ampoule)', 'បំពង់ (Tube)', 'កញ្ចប់ (Sachet)'] as $u)
                                    <button
                                        type="button"
                                        @click="unit = '{{ $u }}'"
                                        :class="unit === '{{ $u }}' ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                        class="px-2 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer"
                                    >{{ $u }}</button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Minimum Stock Level with Quick Pick -->
                        <div>
                            <label for="min_stock_level" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ស្តុកអប្បបរមាជូនដំណឹង (Min Stock Alert) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="min_stock_level"
                                type="number"
                                name="min_stock_level"
                                x-model="minStock"
                                min="0"
                                required
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 mr-1">ជ្រើសរហ័ស៖</span>
                                @foreach([5, 10, 20, 50, 100] as $lvl)
                                    <button
                                        type="button"
                                        @click="minStock = {{ $lvl }}"
                                        :class="Number(minStock) === {{ $lvl }} ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                        class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer"
                                    >{{ $lvl }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Optional Details -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-5">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white flex items-center gap-2">
                            <span class="w-6 h-6 rounded-lg bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs inline-flex items-center justify-center font-bold">២</span>
                            ព័ត៌មានលម្អិតបន្ថែម (មិនបំពេញក៏បាន)
                        </h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">អាចចុចជ្រើសរើសរហ័សខាងក្រោម ឬទុកទទេសិនបាន</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- Dosage Form with Quick Pick -->
                        <div>
                            <label for="dosage_form" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ទម្រង់ថ្នាំ (Dosage Form)
                            </label>
                            <input
                                id="dosage_form"
                                type="text"
                                name="dosage_form"
                                x-model="dosageForm"
                                placeholder="ឧ. ថ្នាំគ្រាប់ (Tablet), ទឹកសេរ៉ូ..."
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach(['Tablet (ថ្នាំគ្រាប់)', 'Capsule (កន្សោម)', 'Syrup (ទឹកសេរ៉ូ)', 'Injection (ថ្នាំចាក់)', 'Cream (ក្រែមលាប)', 'Drops (ដំណក់)', 'IV Fluid (សេរ៉ូម)'] as $df)
                                    <button
                                        type="button"
                                        @click="dosageForm = '{{ $df }}'"
                                        :class="dosageForm === '{{ $df }}' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                        class="px-2 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer"
                                    >{{ $df }}</button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Strength with Quick Pick -->
                        <div>
                            <label for="strength" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                កម្រិតសារធាតុ (Strength)
                            </label>
                            <input
                                id="strength"
                                type="text"
                                name="strength"
                                x-model="strength"
                                placeholder="ឧ. 500mg, 250mg/5ml, 1g..."
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach(['500mg', '250mg', '100mg', '50mg', '1g', '250mg/5ml', '0.9%'] as $str)
                                    <button
                                        type="button"
                                        @click="strength = '{{ $str }}'"
                                        :class="strength === '{{ $str }}' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                                        class="px-2 py-1 rounded-lg border text-[11px] font-mono font-semibold transition-colors cursor-pointer"
                                    >{{ $str }}</button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Generic Name -->
                        <div>
                            <label for="generic_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ឈ្មោះធាតុផ្សំទូទៅ (Generic Name)
                            </label>
                            <input
                                id="generic_name"
                                type="text"
                                name="generic_name"
                                value="{{ old('generic_name') }}"
                                placeholder="ឧ. Amoxicillin Trihydrate (មិនដាក់ក៏បាន)"
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                        </div>

                        <!-- Brand Name -->
                        <div>
                            <label for="brand_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ឈ្មោះយីហោ / ម៉ាក (Brand Name)
                            </label>
                            <input
                                id="brand_name"
                                type="text"
                                name="brand_name"
                                value="{{ old('brand_name') }}"
                                placeholder="ឧ. Panadol, Amoxil (មិនដាក់ក៏បាន)"
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                        </div>

                        <!-- Barcode (Optional LASA Aid) -->
                        <div>
                            <label for="barcode" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                លេខ Barcode (សម្គាល់បន្ថែម - Optional)
                            </label>
                            <input
                                id="barcode"
                                type="text"
                                name="barcode"
                                value="{{ old('barcode') }}"
                                placeholder="ស្កេន ឬវាយលេខ Barcode ប្រអប់ថ្នាំ..."
                                class="w-full px-4 py-2.5 text-sm font-mono bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                        </div>

                        <!-- Physical Appearance / Color Notes (LASA Prevention) -->
                        <div>
                            <label for="appearance_notes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ពណ៌ / រូបរាងសម្បកថ្នាំ (សម្គាល់ការពារភាន់ច្រឡំ LASA)
                            </label>
                            <input
                                id="appearance_notes"
                                type="text"
                                name="appearance_notes"
                                value="{{ old('appearance_notes') }}"
                                placeholder="ឧ. ប្រអប់ពណ៌ស-ខៀវ, គ្រាប់មូលពណ៌លឿង..."
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                        </div>

                        <!-- Status -->
                        <div>
                            <label for="status" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ស្ថានភាព (Status) <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="status"
                                name="status"
                                required
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >
                                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>សកម្ម (Active - កំពុងប្រើប្រាស់)</option>
                                <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>អសកម្ម (Inactive - ផ្អាកប្រើ)</option>
                            </select>
                        </div>

                        <!-- Description -->
                        <div class="sm:col-span-2">
                            <label for="description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                ការពិពណ៌នា និងការណែនាំប្រើប្រាស់ (Description / Usage Notes)
                            </label>
                            <textarea
                                id="description"
                                name="description"
                                rows="3"
                                placeholder="ព័ត៌មានបន្ថែមអំពីជំងឺពាក់ព័ន្ធ លក្ខខណ្ឌរក្សាទុក ឬការប្រើប្រាស់..."
                                class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                            >{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3">
                    <a href="{{ route('medicines.index') }}" class="px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                        {{ __('បោះបង់') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition-all active:scale-95">
                        {{ __('រក្សាទុកថ្នាំ') }}
                    </button>
                </div>

            </form>
        </div>
    </div>

    @php
        $diseaseMapByCode = [
            'CAT-ANTI' => ['រលាកបំពង់ក', 'រលាកទងសួត / រលាកសួត', 'រលាកផ្លូវទឹកនោម (UTI)', 'រលាកស្បែក និងមុខរបួស', 'រលាកត្រចៀក', 'ជំងឺឆ្លងដោយបាក់តេរី'],
            'CAT-ANAL' => ['គ្រុនក្តៅ', 'ឈឺក្បាល / ប្រកាំង', 'ឈឺសន្លាក់ និងសាច់ដុំ', 'ឈឺធ្មេញ', 'ឈឺចាប់ក្រោយការវះកាត់'],
            'CAT-CARD' => ['ជំងឺលើសសម្ពាធឈាម', 'ជំងឺខ្សោយបេះដូង', 'លើសជាតិខ្លាញ់ក្នុងឈាម', 'ហើមជើង / ហើមសួត', 'បង្ការដាច់សរសៃឈាមខួរក្បាល'],
            'CAT-GAST' => ['រលាកក្រពះ / ដំបៅក្រពះ', 'ច្រាលអាស៊ីតក្រពះ (GERD)', 'ក្អួតចង្អោរ និងហើមពោះ', 'ជំងឺរាក និងបាត់បង់ជាតិទឹក'],
            'CAT-RESP' => ['ផ្តាសាយ និងហៀរសំបោរ', 'ជំងឺហឺត / តឹងទ្រូង', 'ក្អកមានស្លេស្ម', 'រលាកច្រមុះអាឡែស៊ី'],
            'CAT-VITA' => ['ខ្វះជាតិទឹក និងអេឡិចត្រូលីត្រ', 'ខ្វះគ្រាប់ឈាមក្រហម (ស្លេកស្លាំង)', 'បំប៉នស្ត្រីមានផ្ទៃពោះ', 'ខ្សោយកម្លាំង និងស្ពឹកស្រពន់សរសៃប្រសាទ'],
            'CAT-DIAB' => ['ជំងឺទឹកនោមផ្អែមប្រភេទ ១', 'ជំងឺទឹកនោមផ្អែមប្រភេទ ២', 'គ្រប់គ្រងជាតិស្ករក្នុងឈាមខ្ពស់'],
            'CAT-ANES' => ['ដេរមុខរបួស និងវះកាត់តូចៗ', 'លាងសម្អាតមុខរបួសសម្លាប់មេរោគ', 'ប្រតិកម្មអាឡែស៊ីធ្ងន់ធ្ងរ (សង្គ្រោះបន្ទាន់)'],
            'CAT-DERM' => ['ផ្សិតស្បែក / កមរមាស់', 'រលាកស្បែក និងកន្ទួលក្រហម', 'អាលែកហ្ស៊ីស្បែក'],
            'CAT-EENT' => ['រលាកភ្នែក / ភ្នែកក្រហម', 'តឹងច្រមុះ / លាងច្រមុះ', 'រលាកត្រចៀក'],
            'CAT-PARA' => ['ទម្លាក់ព្រូនពោះវៀន', 'សត្វល្អិតក្នុងពោះវៀន'],
        ];
        $categoryDiseases = [];
        foreach ($categories as $cat) {
            $categoryDiseases[$cat->id] = $diseaseMapByCode[$cat->code] ?? ($cat->description ? [$cat->description] : []);
        }
    @endphp

    <script>
        const categoryDiseasesMap = @json($categoryDiseases);

        function medicineCategoryDiseases() {
            return {
                selectedCategoryId: @json(old('category_id', '')),
                unit: @json(old('unit', 'ប្រអប់ (Box)')),
                minStock: @json(old('min_stock_level', 10)),
                dosageForm: @json(old('dosage_form', '')),
                strength: @json(old('strength', '')),
                lastAutoDesc: '',
                get diseases() {
                    return categoryDiseasesMap[this.selectedCategoryId] || [];
                },
                onCategoryChange() {
                    const descEl = document.getElementById('description');
                    if (!descEl) return;
                    if (!descEl.value.trim() || descEl.value === this.lastAutoDesc) {
                        this.fillDescription();
                    }
                },
                fillDescription() {
                    const descEl = document.getElementById('description');
                    if (!descEl || this.diseases.length === 0) return;
                    const text = 'ព្យាបាលជំងឺ៖ ' + this.diseases.join(', ');
                    descEl.value = text;
                    this.lastAutoDesc = text;
                }
            }
        }
    </script>
</x-app-layout>
