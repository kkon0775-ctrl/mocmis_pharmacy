<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-sky-600 dark:text-sky-400 font-bold uppercase tracking-wider mb-1">
                    គ្រប់គ្រងស្តុក (Warehouse Inventory)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    ស្តុកថ្នាំជាក់ស្តែងក្នុងឃ្លាំង (Real-time Inventory)
                </h1>
            </div>

            <div class="flex items-center gap-2">
                @if(auth()->user()?->hasPermission('stock.adjust'))
                <a href="{{ route('adjustments.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    <span>{{ __('+ កែតម្រូវស្តុក') }}</span>
                </a>
                @endif
                @if(auth()->user()?->hasPermission('stock.receive'))
                <a href="{{ route('receivings.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>{{ __('+ ទទួលចូល') }}</span>
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Inventory Summary Badges -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between gap-2">
                <div>
                    <div class="text-[11px] font-bold text-slate-400 uppercase">ថ្នាំទាំងអស់ (ស្តុករូបវន្តសរុប)</div>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ $totalItems }} មុខ</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">រាប់បញ្ចូលទាំង Batch ដែលផុតកំណត់នៅលើធ្នើរ</div>
                </div>
                <span class="p-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 font-bold text-xs shrink-0">
                    {{ number_format($totalStockUnits) }} ឯកតា
                </span>
            </div>

            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-slate-400 uppercase">មានស្តុកគ្រប់គ្រាន់</div>
                    <div class="text-xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $inStockCount }} មុខ</div>
                </div>
                <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
            </div>

            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-slate-400 uppercase">ស្តុកទាប (Low Stock)</div>
                    <div class="text-xl font-black text-amber-600 dark:text-amber-400 mt-0.5">{{ $lowStockCount }} មុខ</div>
                </div>
                <span class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"></span>
            </div>

            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-slate-400 uppercase">អស់ពីស្តុក (Out of Stock)</div>
                    <div class="text-xl font-black text-rose-600 dark:text-rose-400 mt-0.5">{{ $outOfStockCount }} មុខ</div>
                </div>
                <span class="w-3 h-3 rounded-full bg-rose-500"></span>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <form action="{{ route('inventory.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្វែងរក (Search)</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="ឈ្មោះ, កូដ, Batch..."
                        class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                    >
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ឃ្លាំងឱសថ (Warehouse)</label>
                    <select name="warehouse_id" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        <option value="">-- គ្រប់ឃ្លាំងទាំងអស់ --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string) request('warehouse_id') === (string) $wh->id ? 'selected' : '' }}>
                                {{ $wh->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ប្រភេទថ្នាំ</label>
                    <select name="category_id" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        <option value="">-- គ្រប់ប្រភេទ --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្ថានភាពស្តុក</label>
                    <select name="stock_status" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        <option value="">-- គ្រប់ស្ថានភាព --</option>
                        <option value="in_stock" {{ request('stock_status') === 'in_stock' ? 'selected' : '' }}>មានក្នុងស្តុក (In Stock)</option>
                        <option value="low_stock" {{ request('stock_status') === 'low_stock' ? 'selected' : '' }}>ស្តុកទាប (Low Stock)</option>
                        <option value="out_of_stock" {{ request('stock_status') === 'out_of_stock' ? 'selected' : '' }}>អស់ពីស្តុក (Out of Stock)</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                        {{ __('ត្រងទិន្នន័យ') }}
                    </button>
                    <a href="{{ route('inventory.index') }}" class="py-2 px-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs rounded-xl transition-colors">
                        {{ __('សម្អាត') }}
                    </a>
                </div>
            </form>
        </div>

        <!-- Inventory Table -->
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4 font-bold">កូដថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">ឈ្មោះថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">ប្រភេទថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">កញ្ចប់ Batches & ថ្ងៃផុតកំណត់</th>
                            <th class="py-3.5 px-4 font-bold text-center">ទទួលសរុប</th>
                            <th class="py-3.5 px-4 font-bold text-center">បញ្ចេញសរុប</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្តុកជាក់ស្តែង</th>
                            <th class="py-3.5 px-4 font-bold">ឯកតា</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្ថានភាពស្តុក</th>
                            <th class="py-3.5 px-4 font-bold text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($medicines as $med)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="py-3.5 px-4 font-mono font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">
                                    {{ $med->code }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <a href="{{ route('medicines.show', $med) }}" class="font-bold text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 hover:underline">
                                        {{ $med->name }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300">
                                    {{ $med->category?->name ?? 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($med->batches->isEmpty())
                                        <span class="text-slate-400 italic">គ្មាន Batch</span>
                                    @else
                                        <div class="space-y-1">
                                            @foreach($med->batches->where('remaining_quantity', '>', 0)->take(3) as $batch)
                                                <div class="flex items-center gap-2 text-[11px]">
                                                    <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ $batch->batch_number }}:</span>
                                                    <span class="text-slate-500">សល់ {{ $batch->remaining_quantity }}</span>
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ $batch->expiration_badge['class'] }}">
                                                        EXP: {{ $batch->expiration_date->format('d/m/y') }}
                                                    </span>
                                                </div>
                                            @endforeach
                                            @if($med->batches->where('remaining_quantity', '>', 0)->count() > 3)
                                                <div class="text-[10px] text-blue-500 font-semibold">+{{ $med->batches->where('remaining_quantity', '>', 0)->count() - 3 }} Batches ទៀត</div>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center text-slate-500">
                                    {{ number_format($med->total_received) }}
                                </td>
                                <td class="py-3.5 px-4 text-center text-slate-500">
                                    {{ number_format(isset($issuedMap) ? (int) ($issuedMap[$med->id] ?? 0) : $med->total_issued) }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="font-black text-sm {{ $med->total_stock == 0 ? 'text-rose-600' : ($med->total_stock <= $med->min_stock_level ? 'text-amber-600' : 'text-emerald-600') }}">
                                        {{ number_format($med->total_stock) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $med->unit }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($med->stock_status === 'out_of_stock')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border border-rose-200">
                                            អស់ពីស្តុក
                                        </span>
                                    @elseif($med->stock_status === 'low_stock')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-400 border border-amber-200">
                                            ស្តុកទាប
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200">
                                            មានក្នុងស្តុក
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        @if(auth()->user()?->hasPermission('stock.adjust'))
                                        <a href="{{ route('adjustments.create') }}" class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-slate-100 dark:hover:bg-slate-800" title="កែតម្រូវស្តុក">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                        </a>
                                        @endif
                                        <a href="{{ route('movements.index', ['medicine_id' => $med->id]) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-800" title="ប្រវត្តិចលនាស្តុក">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-400">
                                    ពុំមានទិន្នន័យស្តុកត្រូវនឹងលក្ខខណ្ឌស្វែងរកឡើយ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($medicines->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $medicines->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
