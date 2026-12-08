<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                        <x-icon name="swap" class="w-3.5 h-3.5" /> {{ __('ម៉ូឌុលទី ១១ (Module 11)') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $movements->total() }} {{ __('ប្រតិបត្តិការកត់ត្រា') }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="swap" class="w-7 h-7 text-indigo-600 dark:text-indigo-400 shrink-0" /> <span>{{ __('ប្រវត្តិចលនាស្តុក') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Stock Movement Ledger & Audit Trail</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('កំណត់ហេតុសវនកម្មគ្រប់ចលនាថ្នាំ៖ ការទទួលចូល ការបញ្ចេញ ការកែតម្រូវ និងការបំផ្លាញចោល') }}
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('reports.index', ['type' => 'movements']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 text-xs sm:text-sm font-bold shadow-xs transition-all">
                    <x-icon name="chart-bar" class="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
                    <span>{{ __('របាយការណ៍ចលនាស្តុក') }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Search & Filter Card -->
        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm">
            <form method="GET" action="{{ route('movements.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ស្វែងរក (Search)') }}</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('លេខប័ណ្ណ ឈ្មោះថ្នាំ Batch...') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ប្រភេទប្រតិបត្តិការ') }}</label>
                    <select name="type" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="">{{ __('ទាំងអស់ (All Types)') }}</option>
                        <option value="receiving" {{ request('type') == 'receiving' ? 'selected' : '' }}>ទទួលចូល (Receiving)</option>
                        <option value="issuing" {{ request('type') == 'issuing' ? 'selected' : '' }}>បញ្ចេញស្តុក (Issuing)</option>
                        <option value="adjustment_in" {{ request('type') == 'adjustment_in' ? 'selected' : '' }}>កែតម្រូវកើន (Adj +)</option>
                        <option value="adjustment_out" {{ request('type') == 'adjustment_out' ? 'selected' : '' }}>កែតម្រូវថយ (Adj -)</option>
                        <option value="expired_discard" {{ request('type') == 'expired_discard' ? 'selected' : '' }}>ផុតកំណត់បំផ្លាញ (Expired)</option>
                    </select>
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ថ្នាំ (Medicine)') }}</label>
                    <select name="medicine_id" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="">{{ __('ថ្នាំទាំងអស់ (All Medicines)') }}</option>
                        @foreach($medicines as $med)
                            <option value="{{ $med->id }}" {{ request('medicine_id') == $med->id ? 'selected' : '' }}>
                                {{ $med->name }} ({{ $med->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ចាប់ពីថ្ងៃ') }}</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="sm:col-span-2 flex items-end gap-2">
                    <div class="w-full">
                        <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ដល់ថ្ងៃ') }}</label>
                        <input type="date" name="to_date" value="{{ request('to_date') }}"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                    <button type="submit" class="py-2.5 px-3.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold hover:bg-slate-800 transition-all flex items-center justify-center shrink-0">
                        <x-icon name="search" class="w-4 h-4" />
                    </button>
                    @if(request()->anyFilled(['search', 'type', 'medicine_id', 'from_date', 'to_date']))
                    <a href="{{ route('movements.index') }}" class="py-2.5 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 text-xs font-bold shrink-0 inline-flex items-center justify-center" title="សម្អាត">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Ledger Table -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3.5 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3.5 px-4">លេខយោង (Ref #)</th>
                            <th class="py-3.5 px-4">ប្រភេទប្រតិបត្តិការ</th>
                            <th class="py-3.5 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3.5 px-4">លេខ Batch</th>
                            <th class="py-3.5 px-4 text-right">ស្តុកមុន</th>
                            <th class="py-3.5 px-4 text-right">បរិមាណចលនា</th>
                            <th class="py-3.5 px-4 text-right">ស្តុកបច្ចុប្បន្ន</th>
                            <th class="py-3.5 px-4">អ្នកអនុវត្ត</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($movements as $m)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="py-3.5 px-4 text-slate-500 font-mono">
                                {{ $m->movement_date ? $m->movement_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900 dark:text-white">
                                {{ $m->reference_number }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $m->type_badge_class }}">
                                    {{ $m->type_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-900 dark:text-white block">{{ $m->medicine->name ?? '-' }}</span>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $m->medicine->code ?? '' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-slate-800 dark:text-slate-200">
                                {{ $m->batch->batch_number ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-slate-500">
                                {{ number_format($m->previous_stock) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-sm {{ $m->is_incoming ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $m->is_incoming ? '+' : '-' }}{{ number_format(abs($m->quantity)) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-slate-900 dark:text-white">
                                {{ number_format($m->current_stock) }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-400">
                                {{ $m->user->name ?? 'System' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-3 text-slate-400"><x-icon name="swap" class="w-6 h-6" /></div>
                                <div class="font-bold text-slate-700 dark:text-slate-300">មិនមានកំណត់ត្រាចលនាស្តុក</div>
                                <div class="text-xs text-slate-400 mt-0.5">ប្រតិបត្តិការទទួល បញ្ចេញ ឬកែតម្រូវនឹងកត់ត្រាដោយស្វ័យប្រវត្តិនៅទីនេះ</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($movements->hasPages())
            <div class="p-4 border-t border-slate-200/80 dark:border-slate-800/80">
                {{ $movements->links() }}
            </div>
            @endif
        </div>

    </div>
</x-app-layout>
