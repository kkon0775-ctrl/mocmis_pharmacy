<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                        <x-icon name="cog" class="w-3.5 h-3.5" /> {{ __('ម៉ូឌុលទី ១៥ (Module 15)') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">OMCMIS v2.5.0</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="cog" class="w-7 h-7 text-blue-600 dark:text-blue-400 shrink-0" /> <span>{{ __('ការកំណត់ប្រព័ន្ធឃ្លាំងឱសថស្ថាន') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Pharmacy Warehouse Settings</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('កំណត់អត្តសញ្ញាណមន្ទីរពេទ្យ កម្រិតព្រមានស្តុកអប្បបរមា គោលការណ៍ FEFO និងការជូនដំណឹងផុតកំណត់') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">

        @if(session('success'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl flex items-center justify-between gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0"><x-icon name="check" class="w-4 h-4" /></span>
                <p class="text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-800 p-1"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
        @endif

        @if($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl">
            <h4 class="font-bold text-sm mb-1">សូមពិនិត្យព័ត៌មានដែលបានបញ្ចូល៖</h4>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('settings.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- 1. Hospital Organization Identity -->
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-5 sm:p-7 shadow-sm space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0"><x-icon name="building" class="w-5 h-5" /></span>
                    <div>
                        <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">អត្តសញ្ញាណអង្គភាព (Hospital Identity)</h3>
                        <p class="text-xs text-slate-500">ឈ្មោះមន្ទីរពេទ្យ ឈ្មោះប្រព័ន្ធ និងពាក្យកាត់សម្រាប់ប័ណ្ណផ្លូវការ</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ឈ្មោះមន្ទីរពេទ្យ (ភាសាខ្មែរ)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="hospital_name_km" value="{{ old('hospital_name_km', $settings['hospital_name_km']) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ឈ្មោះមន្ទីរពេទ្យ (English)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="hospital_name_en" value="{{ old('hospital_name_en', $settings['hospital_name_en']) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ចំណងជើងប្រព័ន្ធ (ភាសាខ្មែរ)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="system_title_km" value="{{ old('system_title_km', $settings['system_title_km']) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ចំណងជើងប្រព័ន្ធ (English)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="system_title_en" value="{{ old('system_title_en', $settings['system_title_en']) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អក្សរកាត់ប្រព័ន្ធ (System Abbr)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="system_abbr" value="{{ old('system_abbr', $settings['system_abbr']) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('រូបិយប័ណ្ណ (Currency)') }}
                        </label>
                        <input type="text" name="currency" value="{{ old('currency', $settings['currency']) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('លេខទូរស័ព្ទទំនាក់ទំនង') }}
                        </label>
                        <input type="text" name="hospital_phone" value="{{ old('hospital_phone', $settings['hospital_phone']) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អ៊ីមែលផ្លូវការ') }}
                        </label>
                        <input type="email" name="hospital_email" value="{{ old('hospital_email', $settings['hospital_email']) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អាសយដ្ឋានមន្ទីរពេទ្យ') }}
                        </label>
                        <textarea name="hospital_address" rows="2"
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('hospital_address', $settings['hospital_address']) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Pharmacy Warehouse Rules & Automation -->
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-5 sm:p-7 shadow-sm space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0"><x-icon name="bolt" class="w-5 h-5" /></span>
                    <div>
                        <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">គោលការណ៍ឃ្លាំង និងប្រព័ន្ធស្វ័យប្រវត្តិកម្ម</h3>
                        <p class="text-xs text-slate-500">ការគណនា FEFO កម្រិតព្រមានស្តុក និងការជូនដំណឹងផុតកំណត់</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កម្រិតស្តុកទាបស្តង់ដារ (Low Stock Threshold)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" min="1" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">កម្រិតស្តុកលំនាំដើមពេលបង្កើតមុខថ្នាំថ្មី</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('រយៈពេលព្រមានជិតផុតកំណត់ (Near Expiry Days)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="near_expiry_days" value="{{ old('near_expiry_days', $settings['near_expiry_days']) }}" min="1" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">ចំនួនថ្ងៃមុនពេលថ្នាំផុតកំណត់ដែលប្រព័ន្ធត្រូវព្រមាន (លំនាំដើម៖ ៩០ ថ្ងៃ)</p>
                    </div>

                    <!-- Toggle: Enable FEFO Enforcement -->
                    <div class="sm:col-span-2 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 flex items-start justify-between gap-4">
                        <div class="space-y-0.5">
                            <span class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white block">អនុវត្តគោលការណ៍ FEFO ជាកាតព្វកិច្ច (Strict FEFO Dispatch)</span>
                            <p class="text-xs text-slate-500">
                                តម្រូវឱ្យជ្រើសរើសឡូត៍ថ្នាំដែលជិតផុតកំណត់ជាងគេចេញមុនគេជាស្វ័យប្រវត្តិ និងហាមឃាត់ការបញ្ចេញថ្នាំដែលផុតកំណត់ជាដាច់ខាត
                            </p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-1">
                            <input type="checkbox" name="enable_fefo_enforcement" value="1"
                                   {{ $settings['enable_fefo_enforcement'] == '1' ? 'checked' : '' }}
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <!-- Toggle: Enable Expiry Alerts -->
                    <div class="sm:col-span-2 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 flex items-start justify-between gap-4">
                        <div class="space-y-0.5">
                            <span class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white block">បើកការជូនដំណឹងលើផ្ទាំង Dashboard (Real-time Expiry Telemetry)</span>
                            <p class="text-xs text-slate-500">
                                បង្ហាញផ្ទាំងព្រមានបន្ទាន់លើ Dashboard សម្រាប់ថ្នាំដែលជិតផុតកំណត់ក្នុងរយៈពេល ៣០, ៦០ និង ៩០ ថ្ងៃ
                            </p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-1">
                            <input type="checkbox" name="enable_expiry_alerts" value="1"
                                   {{ $settings['enable_expiry_alerts'] == '1' ? 'checked' : '' }}
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('រយៈពេលឱសថកកស្ទះ / ដើរយឺត (Stagnant / Slow-Moving Days)') }}
                        </label>
                        <input type="number" name="slow_moving_days" value="{{ old('slow_moving_days', $settings['slow_moving_days']) }}" min="1" max="365"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">ចំនួនថ្ងៃគ្មានចលនាបញ្ចេញ សម្រាប់តាមដានឱសថកកស្ទះ ឬប្រើយឺតក្នុងឃ្លាំង</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កាលវិភាគសំណើសុំថ្នាំ (Request Schedule)') }}
                        </label>
                        <select name="request_schedule_mode" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                            <option value="quarterly" {{ $settings['request_schedule_mode'] === 'quarterly' ? 'selected' : '' }}>ប្រចាំត្រីមាស (Quarterly)</option>
                            <option value="monthly" {{ $settings['request_schedule_mode'] === 'monthly' ? 'selected' : '' }}>ប្រចាំខែ (Monthly)</option>
                            <option value="flexible" {{ $settings['request_schedule_mode'] === 'flexible' ? 'selected' : '' }}>បត់បែនតាមតម្រូវការ (Flexible)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 3. Configurable Approval & Verification Procedures -->
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-5 sm:p-7 shadow-sm space-y-4">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0"><x-icon name="check" class="w-5 h-5" /></span>
                    <div>
                        <h3 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">គោលការណ៍ផ្ទៀងផ្ទាត់ និងការអនុម័ត (Configurable Approvals)</h3>
                        <p class="text-xs text-slate-500">កំណត់ជំហានផ្ទៀងផ្ទាត់ការទទួល ការអនុម័តបញ្ចេញ ការកែតម្រូវ និងចំនួនអ្នកអនុម័តការផ្ទេរឃ្លាំង</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 flex items-start justify-between gap-4">
                        <div>
                            <span class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white block">តម្រូវការផ្ទៀងផ្ទាត់មុនបញ្ចូលស្តុក (Receiving Verification)</span>
                            <p class="text-xs text-slate-500">កត់ត្រាការទទួលជា Pending Verification រង់ចាំអ្នកមានសិទ្ធិពិនិត្យផ្ទៀងផ្ទាត់បរិមាណ-ថ្ងៃផុតកំណត់មុនបូកចូលស្តុក</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-1">
                            <input type="checkbox" name="require_receiving_verification" value="1" {{ $settings['require_receiving_verification'] == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>

                    <div class="sm:col-span-2 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 flex items-start justify-between gap-4">
                        <div>
                            <span class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white block">តម្រូវការអនុម័តមុនបញ្ចេញថ្នាំ (Issuing Authorization)</span>
                            <p class="text-xs text-slate-500">ប័ណ្ណបញ្ចេញថ្នាំត្រូវរក្សាទុកជាស្ថានភាពរង់ចាំ រហូតដល់ប្រធានឃ្លាំង ឬអ្នកគ្រប់គ្រងមានសិទ្ធិអនុម័តមុនពេលកាត់ស្តុក</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-1">
                            <input type="checkbox" name="require_issuing_approval" value="1" {{ $settings['require_issuing_approval'] == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>

                    <div class="sm:col-span-2 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 flex items-start justify-between gap-4">
                        <div>
                            <span class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white block">តម្រូវការអនុម័តការកែតម្រូវស្តុក / ខូចគុណភាព (Adjustment Approval)</span>
                            <p class="text-xs text-slate-500">តម្រូវឱ្យប្រធានឃ្លាំង ឬអ្នកគ្រប់គ្រងមានសិទ្ធិពិនិត្យ និងអនុម័តគម្លាតរាប់ស្តុក ឬថ្នាំខូចគុណភាពមុនពេលកាត់/បន្ថែមស្តុក</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-1">
                            <input type="checkbox" name="require_adjustment_approval" value="1" {{ $settings['require_adjustment_approval'] == '1' ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                        </label>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ចំនួនអ្នកអនុម័តសម្រាប់ការផ្ទេររវាងឃ្លាំង (Transfer Required Approvals: 1-5)') }}
                        </label>
                        <input type="number" name="transfer_required_approvals" value="{{ old('transfer_required_approvals', $settings['transfer_required_approvals']) }}" min="1" max="5"
                               class="w-full sm:w-48 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="w-full sm:w-auto px-7 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-600/20 active:scale-95 transition-all">
                    {{ __('រក្សាទុកការកំណត់ទាំងអស់') }}
                </button>
            </div>
        </form>

    </div>
</x-app-layout>
