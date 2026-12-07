<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('categories.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline mb-1 inline-flex items-center gap-1">
                    ← ត្រឡប់ទៅប្រភេទថ្នាំ
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បង្កើតប្រភេទថ្នាំថ្មី
                </h1>
            </div>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="p-6 sm:p-8 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            
            <form action="{{ route('categories.store') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('ឈ្មោះប្រភេទថ្នាំ (Category Name)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        placeholder="ឧ. ថ្នាំផ្សះ / អង់ទីប៊ីយ៉ូទិក (Antibiotics)"
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                    >
                </div>

                <div>
                    <label for="code" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('កូដប្រភេទ (Category Code)') }}
                    </label>
                    <div class="flex items-center gap-2">
                        <input
                            id="code"
                            type="text"
                            name="code"
                            value="{{ old('code') }}"
                            placeholder="ឧ. CAT-ANTI"
                            class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 font-mono"
                        >
                        <button
                            type="button"
                            onclick="(function(){
                                const nameEl = document.getElementById('name');
                                const codeEl = document.getElementById('code');
                                const alpha = (nameEl ? nameEl.value : '').replace(/[^A-Za-z]/g, '').toUpperCase();
                                const prefix = alpha.length >= 3 ? alpha.substring(0, 4) : String(Math.floor(1000 + Math.random() * 9000));
                                const candidate = 'CAT-' + prefix;
                                codeEl.value = (codeEl.value === candidate)
                                    ? 'CAT-' + String(Math.floor(1000 + Math.random() * 9000))
                                    : candidate;
                            })()"
                            class="px-3.5 py-2.5 bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/60 border border-blue-200 dark:border-blue-800 rounded-xl text-xs font-bold whitespace-nowrap transition-colors cursor-pointer shrink-0"
                            title="បង្កើតកូដប្រភេទដោយស្វ័យប្រវត្តិ"
                        >
                            ⚡ Generate
                        </button>
                    </div>
                </div>

                <div>
                    <label for="status" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('ស្ថានភាព (Status)') }} <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="status"
                        name="status"
                        required
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                    >
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>អសកម្ម (Inactive)</option>
                    </select>
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('ការពិពណ៌នា (Description)') }}
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600"
                    >{{ old('description') }}</textarea>
                </div>

                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3">
                    <a href="{{ route('categories.index') }}" class="px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                        {{ __('បោះបង់') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition-all active:scale-95">
                        {{ __('រក្សាទុក') }}
                    </button>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>
