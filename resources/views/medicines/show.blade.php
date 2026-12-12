<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('medicines.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline mb-1 inline-flex items-center gap-1">
                    ← ត្រឡប់ទៅបញ្ជីថ្នាំ
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-2.5">
                    <span>{{ $medicine->name }}</span>
                    <span class="text-sm font-mono font-bold px-2.5 py-0.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/60">
                        {{ $medicine->code }}
                    </span>
                </h1>
            </div>

            <div class="flex items-center gap-2">
                @if(auth()->user()?->isAdmin() && auth()->user()?->hasPermission('medicines.edit'))
                <a href="{{ route('medicines.edit', $medicine) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>{{ __('កែប្រែ') }}</span>
                </a>
                @endif

                @if(auth()->user()?->isAdmin() && auth()->user()?->hasPermission('medicines.delete'))
                <form action="{{ route('medicines.destroy', $medicine) }}" method="POST" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>{{ __('លុប') }}</span>
                    </button>
                </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if(isset($similarMedicines) && $similarMedicines->isNotEmpty())
        <div class="p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-xs space-y-2">
            <div class="font-bold text-amber-800 dark:text-amber-300 flex items-center gap-2">
                <x-icon name="warning" class="w-4 h-4 shrink-0" />
                <span>ប្រុងប្រយ័ត្នថ្នាំឈ្មោះស្រដៀងគ្នា (Look-Alike / Sound-Alike Caution): សូមផ្ទៀងផ្ទាត់កូដ និងកម្រិតមុនបញ្ចេញ</span>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($similarMedicines as $sim)
                <a href="{{ route('medicines.show', $sim) }}" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800 hover:border-blue-500 font-semibold text-slate-800 dark:text-slate-200">
                    [{{ $sim->code }}] {{ $sim->name }} {{ $sim->strength ? "• {$sim->strength}" : '' }}
                </a>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Top Overview Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <!-- Total Stock -->
            <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">ស្តុកបច្ចុប្បន្នសរុប</div>
                <div class="text-2xl font-black mt-1 {{ $medicine->total_stock == 0 ? 'text-rose-600' : ($medicine->total_stock <= $medicine->min_stock_level ? 'text-amber-600' : 'text-emerald-600') }}">
                    {{ number_format($medicine->total_stock) }}
                    <span class="text-xs font-medium text-slate-400">{{ $medicine->unit }}</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-1">កម្រិតអប្បបរមា៖ {{ $medicine->min_stock_level }} {{ $medicine->unit }}</div>
            </div>

            <!-- Available Stock (Not Expired) -->
            <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">ស្តុកអាចបញ្ចេញបាន (FEFO)</div>
                <div class="text-2xl font-black text-blue-600 dark:text-blue-400 mt-1">
                    {{ number_format($medicine->available_stock) }}
                    <span class="text-xs font-medium text-slate-400">{{ $medicine->unit }}</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-1">មិនទាន់ផុតកំណត់</div>
            </div>

            <!-- Total Received -->
            <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">ទទួលចូលសរុបពីមុនមក</div>
                <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">
                    {{ number_format($medicine->total_received) }}
                    <span class="text-xs font-medium text-slate-400">{{ $medicine->unit }}</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-1">តាមរយៈ {{ $medicine->receivingItems->count() }} ប័ណ្ណ</div>
            </div>

            <!-- Total Issued -->
            <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">បញ្ចេញទៅផ្នែកផ្សេងៗ</div>
                <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">
                    {{ number_format($medicine->total_issued) }}
                    <span class="text-xs font-medium text-slate-400">{{ $medicine->unit }}</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-1">តាមរយៈ {{ $medicine->issuingItems->count() }} ប័ណ្ណ</div>
            </div>
        </div>

        <!-- Medicine Specifications Card -->
        <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-4">
                លក្ខណៈបច្ចេកទេស និងព័ត៌មានលម្អិត
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-slate-400 block text-[11px]">ប្រភេទថ្នាំ៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->category?->name ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">ឈ្មោះ Generic៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->generic_name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">ឈ្មោះយីហោ (Brand)៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->brand_name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">ក្រុមហ៊ុនផលិត / អ្នកផ្គត់ផ្គង់៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->manufacturer?->name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">ទម្រង់ & កម្រិត៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->dosage_form ?? '-' }} {{ $medicine->strength ?? '' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">លេខ Barcode៖</span>
                    <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ $medicine->barcode ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">ពណ៌ / រូបរាង (LASA)៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->appearance_notes ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">ឯកតារាប់៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->unit }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">កម្រិតស្តុកសុវត្ថិភាពអប្បបរមា៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->min_stock_level }} {{ $medicine->unit }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">ស្ថានភាព៖</span>
                    <span class="font-bold {{ $medicine->status === 'active' ? 'text-emerald-600' : 'text-slate-400' }}">
                        {{ $medicine->status === 'active' ? 'សកម្ម (Active)' : 'អសកម្ម (Inactive)' }}
                    </span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">កាលបរិច្ឆេទបង្កើត៖</span>
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $medicine->created_at->format('d/m/Y H:i') }}</span>
                </div>
            </div>

            @if($medicine->description)
                <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 text-xs">
                    <span class="text-slate-400 block text-[11px] mb-1">ការពិពណ៌នា & សេចក្តីណែនាំ៖</span>
                    <p class="text-slate-700 dark:text-slate-300 leading-relaxed">{{ $medicine->description }}</p>
                </div>
            @endif
        </div>

        <!-- Batches List -->
        <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                        កញ្ចប់ថ្នាំក្នុងឃ្លាំង (Batches & Expiry Dates)
                    </h3>
                    <p class="text-xs text-slate-500">តម្រៀបតាមគោលការណ៍ FEFO (កញ្ចប់ផុតកំណត់មុនគេ ស្ថិតនៅខាងលើ)</p>
                </div>
                <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400">
                    {{ $medicine->batches->count() }} Batches
                </span>
            </div>

            @if($medicine->batches->isEmpty())
                <div class="text-center py-8 text-xs text-slate-400">
                    ពុំទាន់មានកញ្ចប់ថ្នាំ (Batch) ណាមួយត្រូវបានទទួលចូលសម្រាប់ថ្នាំនេះនៅឡើយទេ
                </div>
            @else
                <div class="overflow-x-auto w-full">
                    <table class="w-full min-w-175 text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/60 text-[11px] text-slate-500 uppercase">
                                <th class="py-3 px-3 font-bold">លេខ Batch</th>
                                <th class="py-3 px-3 font-bold">អ្នកផ្គត់ផ្គង់</th>
                                <th class="py-3 px-3 font-bold">ថ្ងៃផលិត</th>
                                <th class="py-3 px-3 font-bold">ថ្ងៃផុតកំណត់</th>
                                <th class="py-3 px-3 font-bold text-center">ចំនួនទទួល</th>
                                <th class="py-3 px-3 font-bold text-center">ចំនួននៅសល់</th>
                                <th class="py-3 px-3 font-bold text-right">តម្លៃឯកតា</th>
                                <th class="py-3 px-3 font-bold text-center">ស្ថានភាពផុតកំណត់</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                            @foreach($medicine->batches->sortBy('expiration_date') as $batch)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                    <td class="py-3 px-3 font-mono font-bold text-slate-900 dark:text-white">
                                        {{ $batch->batch_number }}
                                    </td>
                                    <td class="py-3 px-3 text-slate-500">
                                        {{ $batch->supplier?->name ?? 'N/A' }}
                                    </td>
                                    <td class="py-3 px-3 text-slate-500">
                                        {{ $batch->manufacturing_date?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="py-3 px-3 font-bold">
                                        {{ $batch->expiration_date->format('d/m/Y') }}
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        {{ number_format($batch->received_quantity) }}
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="font-extrabold text-sm {{ $batch->remaining_quantity == 0 ? 'text-slate-400' : 'text-blue-600 dark:text-blue-400' }}">
                                            {{ number_format($batch->remaining_quantity) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono">
                                        ${{ number_format($batch->unit_cost, 2) }}
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $batch->expiration_badge['class'] }}">
                                            {{ $batch->expiration_badge['text'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Recent Stock Movement History for this Medicine -->
        <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-4">
                ប្រវត្តិចលនាស្តុកនៃថ្នាំនេះ (Stock Movements Trail)
            </h3>

            @if($medicine->stockMovements->isEmpty())
                <div class="text-center py-8 text-xs text-slate-400">
                    ពុំទាន់មានកំណត់ត្រាចលនាស្តុកនៅឡើយទេ
                </div>
            @else
                <div class="overflow-x-auto w-full">
                    <table class="w-full min-w-175 text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/60 text-[11px] text-slate-500 uppercase">
                                <th class="py-3 px-3 font-bold">កាលបរិច្ឆេទ</th>
                                <th class="py-3 px-3 font-bold">ប្រភេទប្រតិបត្តិការ</th>
                                <th class="py-3 px-3 font-bold">លេខប័ណ្ណយោង</th>
                                <th class="py-3 px-3 font-bold text-center">ចំនួនចលនា</th>
                                <th class="py-3 px-3 font-bold text-center">ស្តុកមុន</th>
                                <th class="py-3 px-3 font-bold text-center">ស្តុកក្រោយ</th>
                                <th class="py-3 px-3 font-bold">បុគ្គលិកទទួលខុសត្រូវ</th>
                                <th class="py-3 px-3 font-bold">កំណត់សម្គាល់</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                            @foreach($medicine->stockMovements->take(15) as $mv)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                    <td class="py-3 px-3 text-slate-500">{{ $mv->movement_date?->format('d/m/Y') }}</td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $mv->type_badge['class'] }}">
                                            {{ $mv->type_badge['text'] }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 font-mono font-bold">{{ $mv->reference_number ?? '-' }}</td>
                                    <td class="py-3 px-3 text-center font-bold {{ $mv->quantity > 0 ? 'text-emerald-600' : 'text-blue-600' }}">
                                        {{ $mv->quantity > 0 ? '+' . $mv->quantity : $mv->quantity }}
                                    </td>
                                    <td class="py-3 px-3 text-center text-slate-400">{{ $mv->previous_stock }}</td>
                                    <td class="py-3 px-3 text-center font-bold">{{ $mv->current_stock }}</td>
                                    <td class="py-3 px-3 text-slate-500">{{ $mv->user?->name ?? 'System' }}</td>
                                    <td class="py-3 px-3 text-slate-500 text-[11px]">{{ $mv->notes ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
