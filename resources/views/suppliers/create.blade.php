<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('suppliers.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីអ្នកផ្គត់ផ្គង់') }}</a>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="building" class="w-7 h-7 text-blue-600 dark:text-blue-400 shrink-0" /> <span>{{ __('បន្ថែមអ្នកផ្គត់ផ្គង់ថ្មី') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Add Pharmaceutical Supplier</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('បញ្ចូលព័ត៌មានក្រុមហ៊ុនផ្គត់ផ្គង់ថ្នាំ អាសយដ្ឋាន និងលេខទំនាក់ទំនងផ្លូវការ') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <form action="{{ route('suppliers.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6"
                  x-data="{ logoPreview: null, onLogoChange(e) { const f = e.target.files[0]; if (f) this.logoPreview = URL.createObjectURL(f); } }">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Company Logo (Optional) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('Logo ក្រុមហ៊ុន (Company Logo - មិនដាក់ក៏បាន)') }}
                        </label>
                        <div class="flex items-center gap-4 p-3 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50">
                            <div class="w-14 h-14 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden shrink-0">
                                <template x-if="logoPreview">
                                    <img :src="logoPreview" alt="Logo Preview" class="w-full h-full object-contain p-1">
                                </template>
                                <template x-if="!logoPreview">
                                    <x-icon name="building" class="w-6 h-6 text-slate-400" />
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <input type="file" name="logo" accept="image/jpeg,image/png,image/jpg,image/webp"
                                       @change="onLogoChange($event)"
                                       class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 dark:file:bg-slate-800 dark:file:text-blue-400 hover:file:bg-blue-100 cursor-pointer">
                                <p class="text-[11px] text-slate-400 mt-1">បើមិនដាក់ Logo ទេ ប្រព័ន្ធនឹងបង្ហាញអក្សរកាត់ឈ្មោះក្រុមហ៊ុនស្វ័យប្រវត្តិ (JPG, PNG, WEBP អតិបរមា 2MB — រូបធំនឹងត្រូវបង្រួមដោយស្វ័យប្រវត្តិ)</p>
                            </div>
                        </div>
                        @error('logo')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Supplier Name -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ឈ្មោះអ្នកផ្គត់ផ្គង់ / ក្រុមហ៊ុន') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="supplier_name" type="text" name="name" value="{{ old('name') }}" required placeholder="ឧ. Central Medical Store (CMS) ឬ Mega Lifesciences"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none @error('name') border-rose-500 @enderror">
                        @error('name')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Supplier Code -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កូដអ្នកផ្គត់ផ្គង់ (Supplier Code)') }}
                        </label>
                        <div class="flex items-center gap-2">
                            <input id="supplier_code" type="text" name="code" value="{{ old('code') }}" placeholder="ឧ. SUP-CMS"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none @error('code') border-rose-500 @enderror">
                            <button
                                type="button"
                                onclick="(function(){
                                    const nameEl = document.getElementById('supplier_name');
                                    const codeEl = document.getElementById('supplier_code');
                                    const alpha = (nameEl ? nameEl.value : '').replace(/[^A-Za-z]/g, '').toUpperCase();
                                    const prefix = alpha.length >= 3 ? alpha.substring(0, 4) : String(Math.floor(100 + Math.random() * 900));
                                    const candidate = 'SUP-' + prefix;
                                    codeEl.value = (codeEl.value === candidate)
                                        ? 'SUP-' + String(Math.floor(100 + Math.random() * 900))
                                        : candidate;
                                })()"
                                class="px-3.5 py-2.5 bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/60 border border-blue-200 dark:border-blue-800 rounded-xl text-xs font-bold whitespace-nowrap transition-colors cursor-pointer shrink-0 inline-flex items-center gap-1.5"
                                title="បង្កើតកូដអ្នកផ្គត់ផ្គង់ដោយស្វ័យប្រវត្តិ"
                            >
                                <x-icon name="bolt" class="w-3.5 h-3.5" /> <span>Generate</span>
                            </button>
                        </div>
                        @error('code')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ស្ថានភាព (Status)') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="status" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                            <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>អសកម្ម (Inactive)</option>
                        </select>
                    </div>

                    <!-- Contact Person -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('បុគ្គលទំនាក់ទំនង (Contact Person)') }}
                        </label>
                        <input type="text" name="contact_person" value="{{ old('contact_person') }}" placeholder="ឧ. លោក សុខ សាន្ត"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Phone Number -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('លេខទូរស័ព្ទ (Phone Number)') }}
                        </label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="ឧ. 012 345 678"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Email -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អ៊ីមែលផ្លូវការ (Email)') }}
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="ឧ. sales@supplier.com"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <!-- Address -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អាសយដ្ឋាន (Office Address)') }}
                        </label>
                        <textarea name="address" rows="2" placeholder="ឧ. រាជធានីភ្នំពេញ ឬ ខេត្តសៀមរាប..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('address') }}</textarea>
                    </div>

                    <!-- Description / Notes -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កំណត់សម្គាល់បន្ថែម (Description / Notes)') }}
                        </label>
                        <textarea name="description" rows="3" placeholder="ព័ត៌មានលម្អិតផ្សេងៗ..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                    <a href="{{ route('suppliers.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-200 transition-all">
                        {{ __('បោះបង់') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-electric hover:bg-blue-600 text-white text-sm font-bold shadow-md shadow-blue-600/20 active:scale-95 transition-all">
                        {{ __('រក្សាទុកអ្នកផ្គត់ផ្គង់') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
