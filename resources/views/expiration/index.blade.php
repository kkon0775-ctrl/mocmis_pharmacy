<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-rose-600 dark:text-rose-400 font-bold uppercase tracking-wider mb-1">
                    តាមដានសុវត្ថិភាពថ្នាំ (Expiration Control)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    ការគ្រប់គ្រងថ្ងៃផុតកំណត់ និងការព្រមាន (Expiration Alerts)
                </h1>
            </div>

            <div class="flex items-center gap-2">
                @if(auth()->user()?->hasPermission('stock.issue'))
                <a href="{{ route('issuings.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    <span>{{ __('បញ្ចេញតាម FEFO') }}</span>
                </a>
                @endif
                @if(auth()->user()?->hasPermission('stock.adjust'))
                <a href="{{ route('adjustments.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ __('កាត់កែតម្រូវថ្នាំខូច/ផុត') }}</span>
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Expiration Alert Tabs -->
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-3">
            
            <!-- All Alerts (<= 90 days) -->
            <a href="{{ route('expiration.index', ['tab' => 'all_alerts']) }}"
               class="p-4 rounded-2xl border transition-all text-left {{ $tab === 'all_alerts' ? 'bg-blue-600 text-white border-blue-600 shadow-md shadow-blue-500/20' : 'bg-white dark:bg-slate-900 border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 hover:border-blue-400' }}">
                <div class="text-[11px] font-bold uppercase tracking-wider {{ $tab === 'all_alerts' ? 'text-blue-100' : 'text-slate-400' }}">ការព្រមានទាំងអស់</div>
                <div class="text-xl font-black mt-0.5">{{ $expiredCount + $expiring30Count + $expiring60Count + $expiring90Count }} <span class="text-xs font-normal">Batches</span></div>
                <div class="text-[10px] mt-0.5 {{ $tab === 'all_alerts' ? 'text-blue-200' : 'text-slate-400' }}">ផុតកំណត់ ឬ ≤ ៩០ ថ្ងៃ</div>
            </a>

            <!-- Expired (<= Today) -->
            <a href="{{ route('expiration.index', ['tab' => 'expired']) }}"
               class="p-4 rounded-2xl border transition-all text-left {{ $tab === 'expired' ? 'bg-rose-600 text-white border-rose-600 shadow-md shadow-rose-500/20' : 'bg-white dark:bg-slate-900 border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 hover:border-rose-400' }}">
                <div class="text-[11px] font-bold uppercase tracking-wider {{ $tab === 'expired' ? 'text-rose-100' : 'text-rose-600 dark:text-rose-400' }}">ផុតកំណត់ហើយ</div>
                <div class="text-xl font-black mt-0.5">{{ $expiredCount }} <span class="text-xs font-normal">Batches</span></div>
                <div class="text-[10px] mt-0.5 {{ $tab === 'expired' ? 'text-rose-200' : 'text-rose-500' }}">ហាមឃាត់ការបញ្ចេញ</div>
            </a>

            <!-- Expiring <= 30 Days -->
            <a href="{{ route('expiration.index', ['tab' => '30_days']) }}"
               class="p-4 rounded-2xl border transition-all text-left {{ $tab === '30_days' ? 'bg-amber-500 text-white border-amber-500 shadow-md shadow-amber-500/20' : 'bg-white dark:bg-slate-900 border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 hover:border-amber-400' }}">
                <div class="text-[11px] font-bold uppercase tracking-wider {{ $tab === '30_days' ? 'text-amber-100' : 'text-amber-600 dark:text-amber-400' }}">ជិតផុតក្នុង ៣០ ថ្ងៃ</div>
                <div class="text-xl font-black mt-0.5">{{ $expiring30Count }} <span class="text-xs font-normal">Batches</span></div>
                <div class="text-[10px] mt-0.5 {{ $tab === '30_days' ? 'text-amber-100' : 'text-amber-500' }}">អាទិភាពបញ្ចេញមុនគេ</div>
            </a>

            <!-- Expiring <= 60 Days -->
            <a href="{{ route('expiration.index', ['tab' => '60_days']) }}"
               class="p-4 rounded-2xl border transition-all text-left {{ $tab === '60_days' ? 'bg-yellow-500 text-white border-yellow-500 shadow-md shadow-yellow-500/20' : 'bg-white dark:bg-slate-900 border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 hover:border-yellow-400' }}">
                <div class="text-[11px] font-bold uppercase tracking-wider {{ $tab === '60_days' ? 'text-yellow-100' : 'text-yellow-600 dark:text-yellow-400' }}">ជិតផុតក្នុង ៦០ ថ្ងៃ</div>
                <div class="text-xl font-black mt-0.5">{{ $expiring60Count }} <span class="text-xs font-normal">Batches</span></div>
                <div class="text-[10px] mt-0.5 {{ $tab === '60_days' ? 'text-yellow-100' : 'text-yellow-600' }}">តាមដានស្តុក</div>
            </a>

            <!-- Expiring <= 90 Days -->
            <a href="{{ route('expiration.index', ['tab' => '90_days']) }}"
               class="p-4 rounded-2xl border transition-all text-left {{ $tab === '90_days' ? 'bg-sky-600 text-white border-sky-600 shadow-md shadow-sky-500/20' : 'bg-white dark:bg-slate-900 border-slate-200/80 dark:border-slate-800 text-slate-800 dark:text-slate-100 hover:border-sky-400' }}">
                <div class="text-[11px] font-bold uppercase tracking-wider {{ $tab === '90_days' ? 'text-sky-100' : 'text-sky-600 dark:text-sky-400' }}">ជិតផុតក្នុង ៩០ ថ្ងៃ</div>
                <div class="text-xl font-black mt-0.5">{{ $expiring90Count }} <span class="text-xs font-normal">Batches</span></div>
                <div class="text-[10px] mt-0.5 {{ $tab === '90_days' ? 'text-sky-100' : 'text-sky-600' }}">ផែនការប្រើប្រាស់</div>
            </a>

        </div>

        <!-- Search Bar -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <form action="{{ route('expiration.index') }}" method="GET" class="flex flex-col sm:flex-row items-center gap-3">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="flex-1 w-full relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="ស្វែងរកតាមលេខ Batch ឬឈ្មោះថ្នាំ..."
                        class="w-full px-4 py-2.5 text-xs sm:text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-500/30"
                    >
                </div>
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition-colors">
                    ស្វែងរក
                </button>
            </form>
        </div>

        <!-- Expiration Batches Table -->
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4 font-bold">លេខ Batch</th>
                            <th class="py-3.5 px-4 font-bold">ឈ្មោះថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">ប្រភេទ</th>
                            <th class="py-3.5 px-4 font-bold">អ្នកផ្គត់ផ្គង់</th>
                            <th class="py-3.5 px-4 font-bold">ថ្ងៃផុតកំណត់ (EXP)</th>
                            <th class="py-3.5 px-4 font-bold text-center">ថ្ងៃនៅសល់</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្តុកនៅសល់</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្ថានភាពការព្រមាន</th>
                            <th class="py-3.5 px-4 font-bold text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($batches as $batch)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 {{ $batch->is_expired ? 'bg-rose-50/30 dark:bg-rose-950/20' : '' }}">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-900 dark:text-white">
                                    {{ $batch->batch_number }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <a href="{{ route('medicines.show', $batch->medicine) }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                        {{ $batch->medicine->name }}
                                    </a>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $batch->medicine->code }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $batch->medicine->category?->name ?? 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $batch->supplier?->name ?? 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4 font-bold {{ $batch->is_expired ? 'text-rose-600' : 'text-slate-900 dark:text-white' }}">
                                    {{ $batch->expiration_date->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold">
                                    @if($batch->days_until_expiration <= 0)
                                        <span class="text-rose-600">ហួស {{ abs($batch->days_until_expiration) }} ថ្ងៃ</span>
                                    @else
                                        <span class="text-amber-600">នៅសល់ {{ $batch->days_until_expiration }} ថ្ងៃ</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center font-black text-sm">
                                    {{ number_format($batch->remaining_quantity) }} {{ $batch->medicine->unit }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $batch->expiration_badge['class'] }}">
                                        {{ $batch->expiration_badge['text'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    @if($batch->is_expired)
                                        @if(auth()->user()?->hasPermission('stock.adjust'))
                                        <a href="{{ route('adjustments.create') }}" class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900/60 rounded-lg text-xs font-bold hover:bg-rose-100 transition-colors">
                                            <span>កាត់កែតម្រូវ</span>
                                        </a>
                                        @endif
                                    @else
                                        @if(auth()->user()?->hasPermission('stock.issue'))
                                        <a href="{{ route('issuings.create') }}" class="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/60 rounded-lg text-xs font-bold hover:bg-blue-100 transition-colors">
                                            <span>បញ្ចេញ (FEFO)</span>
                                        </a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-400">
                                    ពុំមានកញ្ចប់ថ្នាំណាត្រូវនឹងការព្រមានក្នុងជម្រើសនេះឡើយ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($batches->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $batches->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
