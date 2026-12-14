<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('departments.show', $department) }}" class="text-xs text-cyan-600 dark:text-cyan-400 hover:underline">← {{ app()->getLocale() === 'en' ? 'Back to department' : 'ត្រឡប់ទៅផ្នែក' }}</a>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="chart-bar" class="w-7 h-7 text-emerald-600 dark:text-emerald-400 shrink-0" />
                    <span>{{ app()->getLocale() === 'en' ? 'Department Reports' : 'របាយការណ៍ផ្នែក' }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">{{ $department->name }}</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ app()->getLocale() === 'en' ? 'This report is limited to this department.' : 'របាយការណ៍នេះកំណត់ត្រឹមផ្នែកនេះតែមួយប៉ុណ្ណោះ។' }}
                </p>
            </div>
            <a href="{{ route('departments.reports.export', ['department' => $department, 'from_date' => $fromDate, 'to_date' => $toDate]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-sm transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>{{ app()->getLocale() === 'en' ? 'Export CSV' : 'ទាញយក CSV' }}</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        <form method="GET" action="{{ route('departments.reports', $department) }}"
              class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5 flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ app()->getLocale() === 'en' ? 'From date' : 'ចាប់ពីថ្ងៃ' }}</label>
                <input type="date" name="from_date" value="{{ $fromDate }}"
                       class="px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">{{ app()->getLocale() === 'en' ? 'To date' : 'ដល់ថ្ងៃ' }}</label>
                <input type="date" name="to_date" value="{{ $toDate }}"
                       class="px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold">
                {{ app()->getLocale() === 'en' ? 'Filter' : 'ចម្រាញ់' }}
            </button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ app()->getLocale() === 'en' ? 'Vouchers' : 'ប័ណ្ណ' }}</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($totals['issuings']) }}</p>
            </div>
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ app()->getLocale() === 'en' ? 'Item lines' : 'ជួរមុខថ្នាំ' }}</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($totals['items']) }}</p>
            </div>
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ app()->getLocale() === 'en' ? 'Quantity' : 'ចំនួន' }}</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($totals['quantity']) }}</p>
            </div>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Voucher' : 'លេខប័ណ្ណ' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Date' : 'កាលបរិច្ឆេទ' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Department' : 'ផ្នែក' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Purpose' : 'គោលបំណង' }}</th>
                            <th class="px-4 py-3 text-right">{{ app()->getLocale() === 'en' ? 'Items' : 'មុខថ្នាំ' }}</th>
                            <th class="px-4 py-3 text-right">{{ app()->getLocale() === 'en' ? 'Quantity' : 'ចំនួន' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Issued By' : 'អ្នកបញ្ចេញ' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($issuings as $issuing)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-mono font-bold text-blue-600 dark:text-blue-400">{{ $issuing->issuing_number }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->issuing_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->receiving_department }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->purpose ?: '-' }}</td>
                            <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-300">{{ $issuing->items_count }}</td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-white">{{ number_format((int) ($issuing->items_sum_quantity ?? 0)) }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->issuer?->name ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                {{ app()->getLocale() === 'en' ? 'No data for this period.' : 'មិនមានទិន្នន័យសម្រាប់គ្រានេះទេ។' }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($issuings->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $issuings->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
