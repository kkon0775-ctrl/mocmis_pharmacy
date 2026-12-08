<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                        <x-icon name="chart-bar" class="w-3.5 h-3.5" /> {{ __('ម៉ូឌុលទី ១៤ (Module 14)') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ method_exists($data, 'total') ? $data->total() : count($data) }} {{ __('ជួរទិន្នន័យ') }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="chart-bar" class="w-7 h-7 text-emerald-600 dark:text-emerald-400 shrink-0" /> <span>{{ __('របាយការណ៍ និងស្ថិតិឃ្លាំង') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Warehouse Reports & Audits</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('ទាញយក និងបោះពុម្ពរបាយការណ៍ស្តុក ទទួល បញ្ចេញ ផុតកំណត់ គម្លាតស្តុក និងដៃគូផ្គត់ផ្គង់') }}
                </p>
            </div>

            <!-- Export & Print Actions -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-sm transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>{{ __('ទាញយក Excel (CSV)') }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['print' => 'true']) }}" target="_blank"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 dark:hover:bg-slate-100 transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>{{ __('បោះពុម្ព (Print)') }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Report Type Quick Pills (17 Standard & Interview Reports) -->
        <div class="overflow-x-auto pb-2 -mx-4 sm:mx-0 px-4 sm:px-0">
            <div class="flex items-center gap-2 min-w-max">
                @php
                    $reportsList = [
                        'current_stock'   => ['icon' => 'box', 'label' => 'ស្តុកបច្ចុប្បន្ន (Current Stock)'],
                        'daily_summary'   => ['icon' => 'clock', 'label' => 'របាយការណ៍ប្រចាំថ្ងៃ (Daily Summary)'],
                        'monthly_balance' => ['icon' => 'document-text', 'label' => 'សរុបប្រចាំខែ (ដើម+ចូល-ចេញ=សល់)'],
                        'inventory'       => ['icon' => 'clipboard-list', 'label' => 'សារពើភ័ណ្ឌថ្នាំ (Inventory)'],
                        'receiving'       => ['icon' => 'download', 'label' => 'ទទួលថ្នាំចូល (Receiving)'],
                        'issuing'         => ['icon' => 'upload', 'label' => 'បញ្ចេញថ្នាំ (Issuing)'],
                        'requests'        => ['icon' => 'clipboard-list', 'label' => 'សំណើសុំថ្នាំ (Requests)'],
                        'transfers'       => ['icon' => 'swap', 'label' => 'ផ្ទេររវាងឃ្លាំង (Transfers)'],
                        'slow_moving'     => ['icon' => 'clock', 'label' => 'ឱសថកកស្ទះ / ដើរយឺត (Stagnant / Slow-Moving)'],
                        'damaged_quality' => ['icon' => 'warning', 'label' => 'ខូច / បញ្ហាគុណភាព (Damaged/Quality)'],
                        'low_stock'       => ['icon' => 'warning', 'label' => 'ស្តុកទាប (Low Stock)'],
                        'out_of_stock'    => ['icon' => 'ban', 'label' => 'អស់ពីស្តុក (Out of Stock)'],
                        'expired'         => ['icon' => 'x-circle', 'label' => 'ថ្នាំផុតកំណត់ (Expired)'],
                        'near_expiration' => ['icon' => 'clock', 'label' => 'ជិតផុតកំណត់ (Near Expiry)'],
                        'movements'       => ['icon' => 'swap', 'label' => 'ចលនាស្តុក (Movements)'],
                        'suppliers'       => ['icon' => 'building', 'label' => 'អ្នកផ្គត់ផ្គង់ (Suppliers)'],
                        'adjustments'     => ['icon' => 'scale', 'label' => 'កែតម្រូវស្តុក (Adjustments)'],
                    ];
                @endphp

                @foreach($reportsList as $typeKey => $rep)
                    <a href="{{ route('reports.index', ['type' => $typeKey]) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 {{ $reportType === $typeKey ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/20' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200/80 dark:border-slate-800 hover:bg-slate-50' }}">
                        <x-icon :name="$rep['icon']" class="w-4 h-4 shrink-0" />
                        <span>{{ $rep['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Filter Controls -->
        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm">
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                <input type="hidden" name="type" value="{{ $reportType }}">

                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ស្វែងរក (Search)') }}</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('ឈ្មោះថ្នាំ កូដ Batch...') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ចាប់ពីថ្ងៃ') }}</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ដល់ថ្ងៃ') }}</label>
                    <input type="date" name="to_date" value="{{ $toDate }}"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                @if(in_array($reportType, ['current_stock', 'inventory', 'low_stock', 'out_of_stock', 'monthly_balance']))
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ប្រភេទថ្នាំ (Category)') }}</label>
                    <select name="category_id" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">{{ __('គ្រប់ប្រភេទទាំងអស់') }}</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                @elseif($reportType === 'receiving')
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('អ្នកផ្គត់ផ្គង់ (Supplier)') }}</label>
                    <select name="supplier_id" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">{{ __('គ្រប់អ្នកផ្គត់ផ្គង់') }}</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ $supplierId == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                @else
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ថ្នាំ (Medicine)') }}</label>
                    <select name="medicine_id" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">{{ __('ថ្នាំទាំងអស់') }}</option>
                        @foreach($allMedicines as $med)
                            <option value="{{ $med->id }}" {{ $medicineId == $med->id ? 'selected' : '' }}>{{ $med->name }} ({{ $med->code }})</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="sm:col-span-2 flex items-end gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 transition-all flex items-center justify-center gap-1.5">
                        <span>{{ __('ច្រោះរបាយការណ៍') }}</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Report Data Table -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-200/80 dark:border-slate-800/80 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo" class="w-11 h-11 rounded-xl object-contain bg-white p-1 border border-slate-200 dark:border-slate-700 shadow-xs shrink-0">
                    <div>
                        <h3 class="font-bold text-base text-slate-900 dark:text-white flex items-center gap-2">
                            <x-icon :name="$reportsList[$reportType]['icon']" class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" />
                            <span>{{ $reportsList[$reportType]['label'] }}</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            ចន្លោះកាលបរិច្ឆេទ៖ <span class="font-bold font-mono">{{ $fromDate }}</span> ដល់ <span class="font-bold font-mono">{{ $toDate }}</span> • សរុប {{ method_exists($data, 'total') ? $data->total() : count($data) }} ជួរ
                        </p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto w-full">
                <!-- 1. Current Stock / Inventory / Low Stock / Out of Stock Table -->
                @if(in_array($reportType, ['current_stock', 'inventory', 'low_stock', 'out_of_stock']))
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កូដថ្នាំ</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3 px-4">ប្រភេទ</th>
                            <th class="py-3 px-4">ទម្រង់/ឯកតា</th>
                            <th class="py-3 px-4 text-center">ស្តុកអប្បបរមា</th>
                            <th class="py-3 px-4 text-right">ស្តុកបច្ចុប្បន្ន</th>
                            <th class="py-3 px-4 text-center">ស្ថានភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $med)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">{{ $med->code }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $med->name }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $med->category->name ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $med->dosage_form }} / {{ $med->unit }}</td>
                            <td class="py-3 px-4 text-center font-mono text-slate-500">{{ number_format($med->min_stock_level) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-white text-sm">
                                {{ number_format($med->total_stock) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $med->stock_status_badge_class }}">
                                    {{ $med->stock_status_label }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 2. Expired / Near Expiration Table -->
                @elseif(in_array($reportType, ['expired', 'near_expiration']))
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">លេខ Batch</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3 px-4">អ្នកផ្គត់ផ្គង់</th>
                            <th class="py-3 px-4">ថ្ងៃផុតកំណត់</th>
                            <th class="py-3 px-4 text-right">ស្តុកនៅសល់</th>
                            <th class="py-3 px-4 text-center">រយៈពេលនៅសល់</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $b)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-white">{{ $b->batch_number }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $b->medicine->name ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $b->supplier->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono font-bold {{ $b->is_expired ? 'text-rose-600' : 'text-amber-600' }}">
                                {{ $b->expiration_date ? $b->expiration_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-white">
                                {{ number_format($b->remaining_quantity) }} {{ $b->medicine->unit ?? '' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $b->expiration_badge['class'] }}">
                                    {{ $b->expiration_badge['text'] }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 3. Receiving Report Table -->
                @elseif($reportType === 'receiving')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">លេខប័ណ្ណ</th>
                            <th class="py-3 px-4">អ្នកផ្គត់ផ្គង់</th>
                            <th class="py-3 px-4">ថ្នាំ</th>
                            <th class="py-3 px-4">លេខ Batch</th>
                            <th class="py-3 px-4 text-right">បរិមាណ</th>
                            <th class="py-3 px-4 text-right">តម្លៃរាយ</th>
                            <th class="py-3 px-4 text-right">សរុប</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $item)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $item->receiving->receiving_date ? $item->receiving->receiving_date->format('d/m/Y') : '-' }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $item->receiving->receiving_number ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-700 dark:text-slate-300">{{ $item->receiving->supplier->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $item->medicine->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">{{ $item->batch_number }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-white">{{ number_format($item->quantity) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-slate-500">${{ number_format($item->unit_price, 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-600">${{ number_format($item->total_price, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 4. Issuing Report Table -->
                @elseif($reportType === 'issuing')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">លេខប័ណ្ណ</th>
                            <th class="py-3 px-4">ដេប៉ាតឺម៉ង់ / ផ្នែកទទួល</th>
                            <th class="py-3 px-4">ថ្នាំ</th>
                            <th class="py-3 px-4">លេខ Batch</th>
                            <th class="py-3 px-4 text-right">បរិមាណ</th>
                            <th class="py-3 px-4">អ្នកបញ្ចេញ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $item)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $item->issuing->issuing_date ? $item->issuing->issuing_date->format('d/m/Y') : '-' }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $item->issuing->issuing_number ?? '-' }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800 dark:text-slate-200">{{ $item->issuing->receiving_department ?? '-' }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $item->medicine->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">{{ $item->batch->batch_number ?? '-' }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-rose-600">{{ number_format($item->quantity) }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $item->issuing->issuer->name ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 5. Movements / Audit Trail -->
                @elseif($reportType === 'movements')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">លេខយោង</th>
                            <th class="py-3 px-4">ប្រភេទ</th>
                            <th class="py-3 px-4">ថ្នាំ</th>
                            <th class="py-3 px-4">លេខ Batch</th>
                            <th class="py-3 px-4 text-right">បរិមាណចលនា</th>
                            <th class="py-3 px-4 text-right">ស្តុកបច្ចុប្បន្ន</th>
                            <th class="py-3 px-4">អ្នកអនុវត្ត</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $m)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $m->movement_date ? $m->movement_date->format('d/m/Y') : '-' }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-white">{{ $m->reference_number }}</td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $m->type_badge_class }}">
                                    {{ $m->type_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $m->medicine->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">{{ $m->batch->batch_number ?? '-' }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $m->is_incoming ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $m->is_incoming ? '+' : '-' }}{{ number_format(abs($m->quantity)) }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-black text-slate-900 dark:text-white">{{ number_format($m->current_stock) }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $m->user->name ?? 'System' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 6. Supplier Report Table -->
                @elseif($reportType === 'suppliers')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កូដ</th>
                            <th class="py-3 px-4">ឈ្មោះអ្នកផ្គត់ផ្គង់</th>
                            <th class="py-3 px-4">អ្នកទំនាក់ទំនង</th>
                            <th class="py-3 px-4">ទូរស័ព្ទ / អ៊ីមែល</th>
                            <th class="py-3 px-4 text-center">ប័ណ្ណនាំចូល</th>
                            <th class="py-3 px-4 text-center">ចំនួន Batch</th>
                            <th class="py-3 px-4 text-center">ស្ថានភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $sup)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono font-bold text-slate-400">{{ $sup->code }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $sup->name }}</td>
                            <td class="py-3 px-4 text-slate-700 dark:text-slate-300">{{ $sup->contact_person ?: '-' }}</td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">{{ $sup->phone ?: '-' }}</td>
                            <td class="py-3 px-4 text-center font-mono font-bold text-slate-900 dark:text-white">{{ $sup->receivings_count }}</td>
                            <td class="py-3 px-4 text-center font-mono font-bold text-blue-600">{{ $sup->batches_count }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sup->status === 'active' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-slate-500/10 text-slate-500' }}">
                                    {{ $sup->status === 'active' ? 'សកម្ម' : 'អសកម្ម' }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 7. Adjustments Report Table -->
                @elseif($reportType === 'adjustments')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">លេខប័ណ្ណកែតម្រូវ</th>
                            <th class="py-3 px-4">មូលហេតុ</th>
                            <th class="py-3 px-4 text-center">ចំនួនមុខថ្នាំ</th>
                            <th class="py-3 px-4">អ្នករៀបចំ</th>
                            <th class="py-3 px-4">អ្នកអនុម័ត</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $adj)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $adj->adjustment_date ? $adj->adjustment_date->format('d/m/Y') : '-' }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-amber-600">{{ $adj->adjustment_number }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800 dark:text-slate-200">{{ $adj->reason_label }}</td>
                            <td class="py-3 px-4 text-center font-mono font-bold text-slate-900 dark:text-white">{{ $adj->items->count() }} មុខ</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $adj->adjuster->name ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $adj->authorizer->name ?? ($adj->adjuster->name ?? '-') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 8. Monthly Stock Balance Summary (MoH Format: Opening + In - Out = Closing) -->
                @elseif($reportType === 'monthly_balance')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4 text-center w-12">ល.រ</th>
                            <th class="py-3 px-4">កូដថ្នាំ</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3 px-4">ប្រភេទ</th>
                            <th class="py-3 px-4">ឯកតា</th>
                            <th class="py-3 px-4 text-right">សល់ដើមគ្រា</th>
                            <th class="py-3 px-4 text-right text-emerald-600 dark:text-emerald-400">ចូលក្នុងគ្រា (+)</th>
                            <th class="py-3 px-4 text-right text-rose-600 dark:text-rose-400">ចេញក្នុងគ្រា (-)</th>
                            <th class="py-3 px-4 text-right text-blue-600 dark:text-blue-400">សល់ចុងគ្រា (=)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $idx => $row)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 text-center font-mono text-slate-500">{{ (method_exists($data, 'firstItem') ? ($data->firstItem() ?? 1) : 1) + $idx }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">{{ $row->code }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $row->name }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $row->category_name }}</td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">{{ $row->unit }}</td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-slate-700 dark:text-slate-300">{{ number_format($row->opening_stock) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">+{{ number_format($row->total_in) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-rose-600 dark:text-rose-400">-{{ number_format($row->total_out) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-black text-slate-900 dark:text-white text-sm">{{ number_format($row->closing_stock) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យ</td></tr>
                        @endforelse
                    </tbody>
                    @if((method_exists($data, 'total') ? $data->total() : count($data)) > 0)
                    <tfoot>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-t-2 border-slate-200 dark:border-slate-700 font-black text-xs">
                            <td colspan="5" class="py-3 px-4 text-right text-slate-700 dark:text-slate-200">សរុបរួមទាំងអស់៖</td>
                            <td class="py-3 px-4 text-right font-mono text-slate-800 dark:text-slate-200">{{ number_format($summaryTotals['opening_stock'] ?? $data->sum('opening_stock')) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-emerald-600 dark:text-emerald-400">+{{ number_format($summaryTotals['total_in'] ?? $data->sum('total_in')) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-rose-600 dark:text-rose-400">-{{ number_format($summaryTotals['total_out'] ?? $data->sum('total_out')) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-blue-600 dark:text-blue-400 text-sm">{{ number_format($summaryTotals['closing_stock'] ?? $data->sum('closing_stock')) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>

                <!-- 9. Daily Summary Report -->
                @elseif($reportType === 'daily_summary')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">កូដ</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3 px-4">ឯកតា</th>
                            <th class="py-3 px-4 text-right">ទទួលចូល (+)</th>
                            <th class="py-3 px-4 text-right">បញ្ចេញ (-)</th>
                            <th class="py-3 px-4 text-right">ផ្ទេរឃ្លាំង</th>
                            <th class="py-3 px-4 text-right">កែតម្រូវសុទ្ធ</th>
                            <th class="py-3 px-4 text-right">ស្តុកចុងគ្រា</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $r)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50">
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $r->date }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $r->code }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $r->name }}</td>
                            <td class="py-3 px-4">{{ $r->unit }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-600">+{{ number_format($r->received_qty) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-rose-600">-{{ number_format($r->issued_qty) }}</td>
                            <td class="py-3 px-4 text-right font-mono">{{ number_format($r->transfer_qty) }}</td>
                            <td class="py-3 px-4 text-right font-mono">{{ number_format($r->adjusted_net) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-black">{{ number_format($r->closing_stock) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="py-8 text-center text-slate-400">មិនមានចលនាប្រចាំថ្ងៃក្នុងកាលបរិច្ឆេទនេះ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 10. Requests Report -->
                @elseif($reportType === 'requests')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">លេខសំណើ</th>
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">ប្រភេទ / គ្រា</th>
                            <th class="py-3 px-4 text-center">មុខថ្នាំ</th>
                            <th class="py-3 px-4 text-center">ស្ថានភាព</th>
                            <th class="py-3 px-4">អ្នកស្នើសុំ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $req)
                        <tr>
                            <td class="py-3 px-4 font-mono font-bold text-indigo-600">{{ $req->request_number }}</td>
                            <td class="py-3 px-4 font-mono">{{ $req->request_date?->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 font-semibold">{{ $req->type_label }} @if($req->period_label) ({{ $req->period_label }}) @endif</td>
                            <td class="py-3 px-4 text-center font-mono font-bold">{{ $req->items->count() }} មុខ</td>
                            <td class="py-3 px-4 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $req->status_badge['class'] }}">{{ $req->status_badge['text'] }}</span></td>
                            <td class="py-3 px-4">{{ $req->requester?->name ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យសំណើសុំថ្នាំ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 11. Transfers Report -->
                @elseif($reportType === 'transfers')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">លេខផ្ទេរ</th>
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">ឃ្លាំងប្រភព</th>
                            <th class="py-3 px-4">ឃ្លាំងគោលដៅ</th>
                            <th class="py-3 px-4 text-center">ការអនុម័ត</th>
                            <th class="py-3 px-4 text-center">ស្ថានភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $tr)
                        <tr>
                            <td class="py-3 px-4 font-mono font-bold text-purple-600">{{ $tr->transfer_number }}</td>
                            <td class="py-3 px-4 font-mono">{{ $tr->transfer_date?->format('d/m/Y') }}</td>
                            <td class="py-3 px-4">{{ $tr->sourceWarehouse?->name ?? '-' }}</td>
                            <td class="py-3 px-4 font-semibold">{{ $tr->destinationWarehouse?->name ?? '-' }}</td>
                            <td class="py-3 px-4 text-center font-mono">{{ $tr->approved_count }}/{{ $tr->required_approvals }}</td>
                            <td class="py-3 px-4 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $tr->status_badge['class'] }}">{{ $tr->status_badge['text'] }}</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">មិនមានទិន្នន័យផ្ទេរថ្នាំ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 12. Slow-Moving Report -->
                @elseif($reportType === 'slow_moving')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កូដ</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3 px-4">ប្រភេទ</th>
                            <th class="py-3 px-4">ឯកតា</th>
                            <th class="py-3 px-4 text-right">ស្តុកនៅសល់</th>
                            <th class="py-3 px-4 text-right">បញ្ចេញក្នុងគ្រា</th>
                            <th class="py-3 px-4">ចលនាចុងក្រោយ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $sm)
                        <tr>
                            <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $sm->code }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $sm->name }}</td>
                            <td class="py-3 px-4">{{ $sm->category_name }}</td>
                            <td class="py-3 px-4">{{ $sm->unit }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold">{{ number_format($sm->total_stock) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-amber-600 font-bold">{{ number_format($sm->issued_recent) }}</td>
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $sm->last_movement_date }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">មិនមានថ្នាំដើរយឺតក្នុងរយៈពេលកំណត់ទេ</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- 13. Damaged & Quality Problem Report -->
                @elseif($reportType === 'damaged_quality')
                <table class="w-full min-w-187.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">លេខយោង</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3 px-4">Batch</th>
                            <th class="py-3 px-4 text-right">បរិមាណ</th>
                            <th class="py-3 px-4">មូលហេតុ / ស្ថានភាព</th>
                            <th class="py-3 px-4">អ្នកកត់ត្រា / ប្រភព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($data as $dq)
                        <tr>
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $dq->date }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-rose-600">{{ $dq->reference }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $dq->medicine_name }} ({{ $dq->medicine_code }})</td>
                            <td class="py-3 px-4 font-mono">{{ $dq->batch_number }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-rose-600">{{ number_format($dq->quantity) }} {{ $dq->unit }}</td>
                            <td class="py-3 px-4 font-semibold">{{ $dq->issue_label }}</td>
                            <td class="py-3 px-4">{{ $dq->actor }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">មិនមានកំណត់ត្រាថ្នាំខូច ឬមានបញ្ហាគុណភាព</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @endif
            </div>

            @if(method_exists($data, 'hasPages') && $data->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $data->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
