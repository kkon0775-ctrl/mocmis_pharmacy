<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('adjustments.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីប័ណ្ណកែតម្រូវ') }}</a>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="font-mono text-xs text-slate-400">{{ $adjustment->adjustment_number }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="scale" class="w-7 h-7 text-amber-500 shrink-0" /> <span>{{ __('ប័ណ្ណកែតម្រូវស្តុក') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 font-mono">{{ $adjustment->adjustment_number }}</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('ព័ត៌មានលម្អិតអំពីការផ្ទៀងផ្ទាត់ និងកែសម្រួលតុល្យភាពស្តុកថ្នាំជាក់ស្តែង') }}
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 dark:hover:bg-slate-100 transition-all shadow-xs">
                    <x-icon name="printer" class="w-4 h-4" />
                    <span>{{ __('បោះពុម្ពប័ណ្ណ (Print)') }}</span>
                </button>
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

        <!-- Voucher Printable Container -->
        <div class="glass-card rounded-3xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8 space-y-6 print:border-none print:shadow-none print:p-0">

            <!-- Official Hospital Letterhead for Print -->
            <div class="border-b border-slate-200 dark:border-slate-700 pb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo" class="w-14 h-14 rounded-2xl object-contain bg-white p-1 border border-slate-200 dark:border-slate-700 shadow-xs shrink-0">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ • OMCMIS</div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">ប័ណ្ណកែតម្រូវស្តុកថ្នាំ (Stock Adjustment Voucher)</h1>
                        <p class="text-xs text-slate-500 font-mono mt-0.5">លេខប័ណ្ណ៖ {{ $adjustment->adjustment_number }}</p>
                    </div>
                </div>

                <div class="text-left sm:text-right space-y-1 text-xs">
                    <div class="text-slate-500">កាលបរិច្ឆេទធ្វើប័ណ្ណ៖ <span class="font-bold text-slate-900 dark:text-white font-mono">{{ $adjustment->adjustment_date ? $adjustment->adjustment_date->format('d/m/Y') : '-' }}</span></div>
                    <div class="text-slate-500">មូលហេតុ៖ <span class="font-bold text-amber-700 dark:text-amber-400">{{ $adjustment->reason_label }}</span></div>
                    <div class="text-slate-500">ស្ថានភាព៖ <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $adjustment->status_badge['class'] }}">{{ $adjustment->status_badge['text'] }}</span></div>
                </div>
            </div>

            @if($adjustment->status === 'pending' && auth()->user()?->hasPermission('adjustments.approve'))
            <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 flex flex-wrap items-center justify-between gap-3 text-xs">
                <span class="font-bold text-amber-800 dark:text-amber-300">ប័ណ្ណនេះកំពុងរង់ចាំការអនុម័តមុនកែប្រែស្តុកពិត</span>
                <div class="flex gap-2">
                    <form action="{{ route('adjustments.approve', $adjustment) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">✓ អនុម័តកែតម្រូវស្តុក</button>
                    </form>
                    <form action="{{ route('adjustments.reject', $adjustment) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold">✕ បដិសេធ</button>
                    </form>
                </div>
            </div>
            @endif

            <!-- Meta Information Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 text-xs">
                <div>
                    <span class="block text-slate-400 font-medium">អ្នករៀបចំកែតម្រូវ៖</span>
                    <span class="font-bold text-slate-900 dark:text-white mt-0.5 block">{{ $adjustment->adjuster->name ?? 'System' }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 font-medium">អ្នកត្រួតពិនិត្យ/អនុម័ត៖</span>
                    <span class="font-bold text-slate-900 dark:text-white mt-0.5 block">{{ $adjustment->authorizer->name ?? ($adjustment->adjuster->name ?? '-') }}</span>
                </div>
                <div>
                    <span class="block text-slate-400 font-medium">ចំនួនមុខថ្នាំ៖</span>
                    <span class="font-bold text-slate-900 dark:text-white mt-0.5 block font-mono">{{ $adjustment->items->count() }} មុខ</span>
                </div>
                <div>
                    <span class="block text-slate-400 font-medium">កំណត់សម្គាល់៖</span>
                    <span class="text-slate-700 dark:text-slate-300 mt-0.5 block truncate">{{ $adjustment->notes ?: 'មិនមាន' }}</span>
                </div>
            </div>

            <!-- Items Table -->
            <div class="overflow-x-auto w-full rounded-2xl border border-slate-200/80 dark:border-slate-800/80">
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/80 dark:bg-slate-800/80 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4 w-12 text-center">#</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ / កូដ</th>
                            <th class="py-3 px-4">លេខ Batch</th>
                            <th class="py-3 px-4">ថ្ងៃផុតកំណត់</th>
                            <th class="py-3 px-4 text-right">ស្តុកក្នុងប្រព័ន្ធ</th>
                            <th class="py-3 px-4 text-right">ស្តុករាប់ជាក់ស្តែង</th>
                            <th class="py-3 px-4 text-right">គម្លាតស្តុក (Diff)</th>
                            <th class="py-3 px-4 text-center">ប្រភេទកែតម្រូវ</th>
                            <th class="py-3 px-4">កំណត់សម្គាល់</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @foreach($adjustment->items as $index => $item)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="py-3 px-4 text-center font-mono text-slate-400">{{ $index + 1 }}</td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 dark:text-white block">{{ $item->medicine->name ?? '-' }}</span>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $item->medicine->code ?? '' }} • {{ $item->medicine->dosage_form ?? '' }}</span>
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-800 dark:text-slate-200">
                                {{ $item->batch->batch_number ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-slate-500 font-mono">
                                {{ $item->batch && $item->batch->expiration_date ? $item->batch->expiration_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-slate-600 dark:text-slate-400">
                                {{ number_format($item->system_quantity) }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-white">
                                {{ number_format($item->physical_quantity) }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $item->difference_quantity > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($item->difference_quantity < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400') }}">
                                {{ $item->difference_quantity > 0 ? '+' : '' }}{{ number_format($item->difference_quantity) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($item->type === 'increase' || $item->difference_quantity > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20">
                                        + បន្ថែមស្តុក
                                    </span>
                                @elseif($item->type === 'decrease' || $item->difference_quantity < 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-700 dark:text-rose-400 border border-rose-500/20">
                                        - កាត់បន្ថយស្តុក
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-500/10 text-slate-500 border border-slate-500/20">
                                        ស្មើគ្នា
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-500 text-[11px]">
                                {{ $item->notes ?: '-' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Signatures Section for Print -->
            <div class="pt-8 border-t border-slate-200 dark:border-slate-700 grid grid-cols-3 gap-6 text-center text-xs">
                <div>
                    <p class="font-bold text-slate-700 dark:text-slate-300">អ្នករាប់ស្តុក / រៀបចំ</p>
                    <div class="h-16"></div>
                    <p class="font-mono text-slate-900 dark:text-white font-bold">{{ $adjustment->adjuster->name ?? '.......................' }}</p>
                    <p class="text-[10px] text-slate-400">កាលបរិច្ឆេទ៖ {{ $adjustment->adjustment_date ? $adjustment->adjustment_date->format('d/m/Y') : '' }}</p>
                </div>
                <div>
                    <p class="font-bold text-slate-700 dark:text-slate-300">ប្រធានផ្នែកឃ្លាំងថ្នាំ</p>
                    <div class="h-16"></div>
                    <p class="font-mono text-slate-900 dark:text-white font-bold">{{ $adjustment->authorizer->name ?? '.......................' }}</p>
                    <p class="text-[10px] text-slate-400">ហត្ថលេខា និងត្រា</p>
                </div>
                <div>
                    <p class="font-bold text-slate-700 dark:text-slate-300">ប្រធានមន្ទីរពេទ្យ / អនុម័ត</p>
                    <div class="h-16"></div>
                    <p class="font-mono text-slate-900 dark:text-white font-bold">.........................................</p>
                    <p class="text-[10px] text-slate-400">ហត្ថលេខា និងត្រា</p>
                </div>
            </div>

        </div>

    </div>
</x-app-layout>
