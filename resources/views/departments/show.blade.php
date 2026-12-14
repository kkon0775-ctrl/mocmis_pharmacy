<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-cyan-600 dark:text-cyan-400 font-bold uppercase tracking-wider mb-0.5">
                    <span>OMCMIS</span>
                    <span>•</span>
                    <span>{{ app()->getLocale() === 'en' ? 'Department Workspace' : 'ការងារផ្នែកទទួលបន្ទុក' }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight flex items-center gap-2.5">
                    <x-icon name="building" class="w-7 h-7 text-cyan-600 dark:text-cyan-400 shrink-0" />
                    <span>{{ $department->name }}</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ app()->getLocale() === 'en' ? 'Modules and reports for this department only.' : 'ម៉ូឌុល និងរបាយការណ៍សម្រាប់ផ្នែកនេះតែមួយប៉ុណ្ណោះ។' }}
                </p>
            </div>
            @if(auth()->user()?->hasPermission('reports.view'))
            <a href="{{ route('departments.reports', $department) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-sm transition-all active:scale-95">
                <x-icon name="chart-bar" class="w-4 h-4" />
                <span>{{ app()->getLocale() === 'en' ? 'Department Reports' : 'របាយការណ៍ផ្នែក' }}</span>
            </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ app()->getLocale() === 'en' ? 'Issuing Vouchers' : 'ប័ណ្ណបញ្ចេញ' }}</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($stats['issuing_count']) }}</p>
            </div>
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ app()->getLocale() === 'en' ? 'This Month' : 'ក្នុងខែនេះ' }}</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($stats['issued_this_month']) }}</p>
            </div>
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ app()->getLocale() === 'en' ? 'Issued Quantity' : 'ចំនួនបញ្ចេញសរុប' }}</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($stats['issued_quantity']) }}</p>
            </div>
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-5">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">{{ app()->getLocale() === 'en' ? 'Last Issuing' : 'បញ្ចេញចុងក្រោយ' }}</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['last_issuing_date'] ?? '-' }}</p>
            </div>
        </div>

        <div id="modules" class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6">
            <h3 class="font-black text-lg text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <x-icon name="clipboard-list" class="w-5 h-5 text-cyan-600" />
                <span>{{ app()->getLocale() === 'en' ? 'Unlocked Modules' : 'ម៉ូឌុលដែលអាចប្រើបាន' }}</span>
            </h3>

            @if(empty($modules))
            <p class="text-sm text-slate-500">{{ app()->getLocale() === 'en' ? 'No module is available for your role.' : 'មិនមានម៉ូឌុលសម្រាប់តួនាទីរបស់អ្នកទេ។' }}</p>
            @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($modules as $module)
                <a href="{{ $module['url'] }}"
                   class="flex items-start gap-3 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/40 hover:border-cyan-400 hover:bg-white dark:hover:bg-slate-800 transition-all">
                    <x-icon :name="$module['icon']" class="w-5 h-5 text-cyan-600 shrink-0 mt-0.5" />
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 dark:text-white truncate">{{ app()->getLocale() === 'en' ? $module['en'] : $module['km'] }}</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $module['description'] }}</span>
                    </span>
                </a>
                @endforeach
            </div>
            @endif
        </div>

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800">
                <h3 class="font-black text-lg text-slate-900 dark:text-white">{{ app()->getLocale() === 'en' ? 'Recent Issuings' : 'ការបញ្ចេញថ្នាំថ្មីៗ' }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Voucher' : 'លេខប័ណ្ណ' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Date' : 'កាលបរិច្ឆេទ' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Purpose' : 'គោលបំណង' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Items' : 'មុខថ្នាំ' }}</th>
                            <th class="px-4 py-3 text-left">{{ app()->getLocale() === 'en' ? 'Issued By' : 'អ្នកបញ្ចេញ' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentIssuings as $issuing)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-mono font-bold text-blue-600 dark:text-blue-400">{{ $issuing->issuing_number }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->issuing_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->purpose ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->items_count }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $issuing->issuer?->name ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                {{ app()->getLocale() === 'en' ? 'No issuing record for this department yet.' : 'មិនទាន់មានការបញ្ចេញថ្នាំសម្រាប់ផ្នែកនេះទេ។' }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($recentIssuings->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">{{ $recentIssuings->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
