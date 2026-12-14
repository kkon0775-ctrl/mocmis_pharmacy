<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                        <x-icon name="scale" class="w-3.5 h-3.5" /> {{ __('ម៉ូឌុលទី ១០ (Module 10)') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $adjustments->total() }} {{ __('ប័ណ្ណកែតម្រូវ') }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="scale" class="w-7 h-7 text-amber-500 shrink-0" /> <span>{{ __('កែតម្រូវស្តុកថ្នាំ') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Stock Adjustments & Physical Audit</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('កត់ត្រាការរាប់ស្តុកជាក់ស្តែង ប្រៀបធៀបទិន្នន័យប្រព័ន្ធ ស្វែងរកគម្លាត និងកែសម្រួលតុល្យភាពស្តុក') }}
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                @if(auth()->user()?->hasPermission('stock.adjust'))
                <a href="{{ route('adjustments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-amber-600/20 active:scale-95 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>{{ __('បង្កើតប័ណ្ណកែតម្រូវស្តុក') }}</span>
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if(session('success'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl flex items-center justify-between gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0"><x-icon name="check" class="w-4 h-4" /></span>
                <p class="text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-800 p-1"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
        @endif

        <!-- Filter Bar -->
        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm">
            <form method="GET" action="{{ route('adjustments.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                <div class="sm:col-span-4">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ស្វែងរក (Search)') }}</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('លេខប័ណ្ណ កំណត់សម្គាល់...') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('មូលហេតុ (Reason)') }}</label>
                    <select name="reason" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <option value="">{{ __('ទាំងអស់ (All Reasons)') }}</option>
                        <option value="physical_count" {{ request('reason') == 'physical_count' ? 'selected' : '' }}>រាប់ស្តុកជាក់ស្តែង (Physical Count)</option>
                        <option value="damaged" {{ request('reason') == 'damaged' ? 'selected' : '' }}>ខូចគុណភាព/បែកបាក់ (Damaged)</option>
                        <option value="expired" {{ request('reason') == 'expired' ? 'selected' : '' }}>ផុតកំណត់ (Expired)</option>
                        <option value="loss" {{ request('reason') == 'loss' ? 'selected' : '' }}>បាត់បង់ស្តុក (Loss)</option>
                        <option value="return" {{ request('reason') == 'return' ? 'selected' : '' }}>ប្រគល់ត្រឡប់ (Return)</option>
                        <option value="other" {{ request('reason') == 'other' ? 'selected' : '' }}>ផ្សេងៗ (Other)</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ចាប់ពីថ្ងៃ') }}</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ដល់ថ្ងៃ') }}</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="sm:col-span-1 flex items-end">
                    <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold hover:bg-slate-800 transition-all flex items-center justify-center">
                        <x-icon name="search" class="w-4 h-4" />
                    </button>
                </div>
            </form>
        </div>

        <!-- Adjustments Table -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-175 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3.5 px-4">លេខប័ណ្ណកែតម្រូវ</th>
                            <th class="py-3.5 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3.5 px-4">មូលហេតុ</th>
                            <th class="py-3.5 px-4">ចំនួនមុខថ្នាំ</th>
                            <th class="py-3.5 px-4">អ្នកធ្វើការកែសម្រួល</th>
                            <th class="py-3.5 px-4">អ្នកអនុម័ត</th>
                            <th class="py-3.5 px-4 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($adjustments as $adj)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-amber-600 dark:text-amber-400">
                                <a href="{{ route('adjustments.show', $adj) }}" class="hover:underline">
                                    {{ $adj->adjustment_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-400">
                                {{ $adj->adjustment_date ? $adj->adjustment_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-800 dark:text-slate-200">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/20">
                                    {{ $adj->reason_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-slate-900 dark:text-white font-mono">
                                {{ $adj->items->count() }} មុខ
                            </td>
                            <td class="py-3.5 px-4 text-slate-700 dark:text-slate-300">
                                {{ $adj->adjuster->name ?? 'System' }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-400">
                                {{ $adj->authorizer->name ?? ($adj->adjuster->name ?? '-') }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <x-row-actions
                                    :view="route('adjustments.show', $adj)"
                                    view-title="មើលប័ណ្ណ"
                                    :edit="route('adjustments.edit', $adj)"
                                    :delete="route('adjustments.destroy', $adj)"
                                    confirm="តើអ្នកប្រាកដថាចង់លុបប័ណ្ណកែតម្រូវស្តុកនេះទេ? ស្តុកនឹងត្រូវបង្វិលត្រឡប់វិញ។"
                                />
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <div class="text-3xl mb-2">⚖️</div>
                                <div class="font-bold text-slate-700 dark:text-slate-300">មិនមានទិន្នន័យប័ណ្ណកែតម្រូវស្តុក</div>
                                <div class="text-xs text-slate-400 mt-0.5">ចុច «បង្កើតប័ណ្ណកែតម្រូវស្តុក» ដើម្បីបញ្ចូលលទ្ធផលរាប់ស្តុកជាក់ស្តែង</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($adjustments->hasPages())
            <div class="p-4 border-t border-slate-200/80 dark:border-slate-800/80">
                {{ $adjustments->links() }}
            </div>
            @endif
        </div>

    </div>
</x-app-layout>
