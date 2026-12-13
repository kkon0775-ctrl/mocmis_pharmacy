<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('receivings.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline mb-1 inline-flex items-center gap-1">
                    ← ត្រឡប់ទៅបញ្ជីទទួលចូល
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    {{ isset($receiving) ? 'កែប្រែប័ណ្ណទទួលថ្នាំចូលឃ្លាំង' : 'បង្កើតប័ណ្ណទទួលថ្នាំចូលឃ្លាំង' }} (Stock Receiving Voucher)
                </h1>
            </div>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto" x-data="receivingForm()">
        <div class="p-6 sm:p-8 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            
            @if ($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <form action="{{ isset($receiving) ? route('receivings.update', $receiving) : route('receivings.store') }}" method="POST" class="space-y-6">
                @csrf
                @if(isset($receiving)) @method('PUT') @endif

                <!-- Voucher Header Grid -->
                @php
                    $defaultRecWhId = old(
                        'warehouse_id',
                        $receiving->warehouse_id ?? $warehouses->firstWhere('code', 'WH-MAIN')?->id
                            ?? $warehouses->firstWhere('type', 'main')?->id
                            ?? ''
                    );
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60">
                    <!-- Receiving Warehouse -->
                    <div>
                        <label for="warehouse_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ឃ្លាំងទទួលថ្នាំ (Warehouse)') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="warehouse_id"
                            name="warehouse_id"
                            required
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                        >
                            <option value="">-- ជ្រើសរើសឃ្លាំង --</option>
                            @foreach($warehouses as $wh)
                                <option value="{{ $wh->id }}" {{ (string) $defaultRecWhId === (string) $wh->id ? 'selected' : '' }}>
                                    {{ $wh->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Supplier -->
                    <div>
                        <label for="supplier_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('អ្នកផ្គត់ផ្គង់ (Supplier)') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="supplier_id"
                            name="supplier_id"
                            x-model="supplierId"
                            @change="onSupplierChange()"
                            required
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                        >
                            <option value="">-- ជ្រើសរើសអ្នកផ្គត់ផ្គង់ --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ (string) old('supplier_id', $receiving->supplier_id ?? '') === (string) $sup->id ? 'selected' : '' }}>
                                    {{ $sup->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Receiving Date -->
                    <div>
                        <label for="receiving_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('កាលបរិច្ឆេទទទួល (Date)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="receiving_date"
                            type="date"
                            name="receiving_date"
                            value="{{ old('receiving_date', isset($receiving) ? $receiving->receiving_date->format('Y-m-d') : date('Y-m-d')) }}"
                            required
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                        >
                    </div>

                    <!-- Invoice / Bill Number -->
                    <div>
                        <label for="invoice_bill_number" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('លេខវិក្កយបត្រយោង (Invoice / Bill No)') }}
                        </label>
                        <input
                            id="invoice_bill_number"
                            type="text"
                            name="invoice_bill_number"
                            x-model="invoiceNumber"
                            placeholder="ឧ. CMS-INV-2026-001"
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 font-mono"
                        >
                    </div>
                </div>

                <!-- Multi-Item Table -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                                បញ្ជីថ្នាំទទួលចូល (Medicine Items & Batches)
                            </h3>
                            <p class="text-xs text-slate-500">បញ្ចូលថ្នាំ លេខ Batch កាលបរិច្ឆេទផុតកំណត់ និងចំនួនទទួល</p>
                        </div>
                        <button
                            type="button"
                            @click="addItem()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/60 border border-blue-200 dark:border-blue-800 text-xs font-bold rounded-xl transition-colors cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>{{ __('+ បន្ថែមថ្នាំ') }}</span>
                        </button>
                    </div>

                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse min-w-187.5">
                            <thead>
                                <tr class="bg-slate-100/80 dark:bg-slate-800/80 text-[11px] text-slate-500 uppercase tracking-wider">
                                    <th class="py-2.5 px-3 font-bold w-1/5">ថ្នាំ</th>
                                    <th class="py-2.5 px-3 font-bold w-1/5">ជំងឺ</th>
                                    <th class="py-2.5 px-3 font-bold">លេខ Batch</th>
                                    <th class="py-2.5 px-3 font-bold">ថ្ងៃផុតកំណត់</th>
                                    <th class="py-2.5 px-3 font-bold w-24 text-center">ចំនួនទទួល</th>
                                    <th class="py-2.5 px-3 font-bold w-28 text-right">តម្លៃឯកតា ($)</th>
                                    <th class="py-2.5 px-3 font-bold w-28 text-right">សរុប ($)</th>
                                    <th class="py-2.5 px-3 text-center w-12">លុប</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                        <!-- Medicine Select -->
                                        <td class="p-2">
                                            <select
                                                :name="'items[' + index + '][medicine_id]'"
                                                x-model="item.medicine_id"
                                                @change="onMedicineChange(index)"
                                                required
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                            >
                                                <option value="">-- ជ្រើសរើសថ្នាំ --</option>
                                                @foreach($categories as $cat)
                                                    @if($cat->medicines->isNotEmpty())
                                                        <optgroup label="{{ $cat->name }}">
                                                            @foreach($cat->medicines as $med)
                                                                <option value="{{ $med->id }}">
                                                                    {{ $med->name }} ({{ $med->code }}) - {{ $med->unit }}
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </td>

                                        <!-- Disease / Medicine Category Column -->
                                        <td class="p-2">
                                            <span x-show="item.medicine_id"
                                                  x-text="getCategoryName(item.medicine_id)"
                                                  class="inline-flex items-center px-2 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold border border-indigo-200/80 dark:border-indigo-800">
                                            </span>
                                            <span x-show="!item.medicine_id" class="text-slate-400 text-[11px]">-</span>
                                        </td>

                                        <!-- Batch Number -->
                                        <td class="p-2">
                                            <input
                                                type="text"
                                                :name="'items[' + index + '][batch_number]'"
                                                x-model="item.batch_number"
                                                required
                                                placeholder="BAT-XXXX"
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white font-mono focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                            >
                                        </td>

                                        <!-- Expiration Date -->
                                        <td class="p-2">
                                            <input
                                                type="date"
                                                :name="'items[' + index + '][exp_date]'"
                                                x-model="item.exp_date"
                                                @if(!isset($receiving) || $receiving->verification_status !== 'verified')
                                                min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                                                @endif
                                                required
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                            >
                                        </td>

                                        <!-- Quantity -->
                                        <td class="p-2">
                                            <input
                                                type="number"
                                                :name="'items[' + index + '][quantity]'"
                                                x-model.number="item.quantity"
                                                min="1"
                                                required
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white text-center font-bold focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                            >
                                        </td>

                                        <!-- Unit Price -->
                                        <td class="p-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                :name="'items[' + index + '][unit_price]'"
                                                x-model.number="item.unit_price"
                                                min="0"
                                                required
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white text-right font-mono focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                            >
                                        </td>

                                        <!-- Subtotal -->
                                        <td class="p-2 text-right font-mono font-bold text-slate-900 dark:text-white">
                                            $<span x-text="(item.quantity * item.unit_price).toFixed(2)"></span>
                                        </td>

                                        <!-- Remove Row Button -->
                                        <td class="p-2 text-center">
                                            <button
                                                type="button"
                                                @click="removeItem(index)"
                                                :disabled="items.length <= 1"
                                                class="p-1 text-slate-400 hover:text-rose-600 disabled:opacity-30 disabled:hover:text-slate-400"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50 dark:bg-slate-800/60 font-bold border-t border-slate-200 dark:border-slate-700">
                                    <td colspan="4" class="py-3 px-3 text-right uppercase text-slate-500">
                                        បរិមាណសរុប & ទឹកប្រាក់សរុប៖
                                    </td>
                                    <td class="py-3 px-3 text-center text-sm font-black text-slate-900 dark:text-white" x-text="totalQuantity"></td>
                                    <td></td>
                                    <td class="py-3 px-3 text-right font-mono text-base font-black text-emerald-600 dark:text-emerald-400">
                                        $<span x-text="totalAmount.toFixed(2)"></span>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Notes -->
                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('កំណត់សម្គាល់បន្ថែម (Notes)') }}
                    </label>
                    <textarea
                        id="notes"
                        name="notes"
                        x-model="notes"
                        rows="2"
                        placeholder="ព័ត៌មានលម្អិតអំពីការដឹកជញ្ជូន ឬស្ថានភាពកញ្ចប់ទំនិញ..."
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                    ></textarea>
                </div>

                <!-- Submit Buttons -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3">
                    <a href="{{ route('receivings.index') }}" class="px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                        {{ __('បោះបង់') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition-all active:scale-95">
                         {{ isset($receiving) ? __('រក្សាទុកការកែប្រែ') : __('រក្សាទុក និងបញ្ចូលស្តុក') }}
                    </button>
                </div>

            </form>
        </div>
    </div>

    @php
        $medicineDefaults = [];
        $defaultExpDate = date('Y-m-d', strtotime('+18 months'));
        $ym = date('Ym');
        foreach ($medicines as $m) {
            $latestBatch = $m->batches->first();
            $alphaOnly = strtoupper(preg_replace('/[^A-Za-z]/', '', $m->name));
            $prefix = substr($alphaOnly ?: 'MED', 0, 3);
            $medicineDefaults[$m->id] = [
                'prefix' => $prefix,
                'category_name' => $m->disease_indication,
                'unit_price' => $latestBatch ? (float) $latestBatch->unit_cost : 1.00,
                'default_qty' => $latestBatch ? (int) $latestBatch->received_quantity : max((int) $m->min_stock_level, 20),
                'exp_date' => $defaultExpDate,
                'last_supplier_id' => $latestBatch?->supplier_id,
            ];
        }

        $supplierDefaults = [];
        foreach ($suppliers as $sup) {
            $supPrefix = strtoupper(str_replace('SUP-', '', $sup->code));
            $supItems = [];
            $seenMeds = [];
            $seq = 1;

            foreach ($sup->batches as $b) {
                if (!$b->medicine || $b->medicine->status !== 'active' || isset($seenMeds[$b->medicine_id])) {
                    continue;
                }
                $seenMeds[$b->medicine_id] = true;
                $medInfo = $medicineDefaults[$b->medicine_id] ?? null;
                $prefix = $medInfo ? $medInfo['prefix'] : 'MED';
                $supItems[] = [
                    'medicine_id' => (string) $b->medicine_id,
                    'batch_number' => $prefix . '-' . $ym . '-' . str_pad($seq++, 2, '0', STR_PAD_LEFT),
                    'exp_date' => $defaultExpDate,
                    'quantity' => (int) $b->received_quantity,
                    'unit_price' => (float) $b->unit_cost,
                ];
            }

            // Fallback for newly created suppliers without prior batches
            if (empty($supItems)) {
                foreach ($medicines->take(3) as $m) {
                    $medInfo = $medicineDefaults[$m->id];
                    $supItems[] = [
                        'medicine_id' => (string) $m->id,
                        'batch_number' => $medInfo['prefix'] . '-' . $ym . '-' . str_pad($seq++, 2, '0', STR_PAD_LEFT),
                        'exp_date' => $defaultExpDate,
                        'quantity' => $medInfo['default_qty'],
                        'unit_price' => $medInfo['unit_price'],
                    ];
                }
            }

            $supplierDefaults[$sup->id] = [
                'invoice_number' => $supPrefix . '-INV-' . $ym . '-01',
                'notes' => 'ទទួលថ្នាំចូលឃ្លាំងពី ' . $sup->name,
                'items' => $supItems,
            ];
        }

        $categoryMedicinesMap = [];
        $diseaseMapByCode = [
            'CAT-ANTI' => ['រលាកបំពង់ក', 'រលាកទងសួត / រលាកសួត', 'រលាកផ្លូវទឹកនោម (UTI)', 'រលាកស្បែក និងមុខរបួស', 'រលាកត្រចៀក', 'ជំងឺឆ្លងដោយបាក់តេរី'],
            'CAT-ANAL' => ['គ្រុនក្តៅ', 'ឈឺក្បាល / ប្រកាំង', 'ឈឺសន្លាក់ និងសាច់ដុំ', 'ឈឺធ្មេញ', 'ឈឺចាប់ក្រោយការវះកាត់'],
            'CAT-CARD' => ['ជំងឺលើសសម្ពាធឈាម', 'ជំងឺខ្សោយបេះដូង', 'លើសជាតិខ្លាញ់ក្នុងឈាម', 'ហើមជើង / ហើមសួត', 'បង្ការដាច់សរសៃឈាមខួរក្បាល'],
            'CAT-GAST' => ['រលាកក្រពះ / ដំបៅក្រពះ', 'ច្រាលអាស៊ីតក្រពះ (GERD)', 'ក្អួតចង្អោរ និងហើមពោះ', 'ជំងឺរាក និងបាត់បង់ជាតិទឹក'],
            'CAT-RESP' => ['ជំងឺហឺត / តឹងទ្រូង', 'ក្អកមានស្លេស្ម', 'រលាកច្រមុះអាឡែស៊ី', 'រមាស់ស្បែក និងកន្ទាលត្រអាក'],
            'CAT-VITA' => ['ខ្វះជាតិទឹក និងអេឡិចត្រូលីត្រ', 'ខ្វះគ្រាប់ឈាមក្រហម (ស្លេកស្លាំង)', 'បំប៉នស្ត្រីមានផ្ទៃពោះ', 'ខ្សោយកម្លាំង និងស្ពឹកស្រពន់សរសៃប្រសាទ'],
            'CAT-DIAB' => ['ជំងឺទឹកនោមផ្អែមប្រភេទ ១', 'ជំងឺទឹកនោមផ្អែមប្រភេទ ២', 'គ្រប់គ្រងជាតិស្ករក្នុងឈាមខ្ពស់'],
            'CAT-ANES' => ['ដេរមុខរបួស និងវះកាត់តូចៗ', 'លាងសម្អាតមុខរបួសសម្លាប់មេរោគ', 'ប្រតិកម្មអាឡែស៊ីធ្ងន់ធ្ងរ (សង្គ្រោះបន្ទាន់)'],
        ];
        $categoryDiseasesMap = [];
        foreach ($categories as $cat) {
            $categoryMedicinesMap[$cat->id] = $cat->medicines->pluck('id')->map(fn ($id) => (string) $id)->values()->toArray();
            $categoryDiseasesMap[$cat->id] = $diseaseMapByCode[$cat->code] ?? ($cat->description ? [$cat->description] : []);
        }
        $initialItems = old('items');
        if ($initialItems === null) {
            if (isset($receiving)) {
                if ($receiving->items->isNotEmpty()) {
                    $initialItems = $receiving->items->map(fn ($item) => [
                        'medicine_id' => (string) $item->medicine_id,
                        'batch_number' => $item->batch_number,
                        'exp_date' => $item->expiration_date?->format('Y-m-d') ?? '',
                        'quantity' => (int) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                    ])->values()->all();
                } else {
                    $initialItems = collect($receiving->pending_items ?? [])->map(fn ($item) => [
                        'medicine_id' => (string) ($item['medicine_id'] ?? ''),
                        'batch_number' => $item['batch_number'] ?? '',
                        'exp_date' => $item['exp_date'] ?? '',
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'unit_price' => (float) ($item['unit_price'] ?? 0),
                    ])->values()->all();
                }
            } else {
                $initialItems = [[
                    'medicine_id' => '',
                    'batch_number' => '',
                    'exp_date' => '',
                    'quantity' => 10,
                    'unit_price' => 1.00,
                ]];
            }
        }
    @endphp

    <script>
        const medicineDefaultsMap = @json($medicineDefaults);
        const supplierDefaultsMap = @json($supplierDefaults);
        const categoryMedicinesMap = @json($categoryMedicinesMap);
        const categoryDiseasesMap = @json($categoryDiseasesMap);

        function receivingForm() {
            return {
                supplierId: @json(old('supplier_id', $receiving->supplier_id ?? '')),
                selectedCategoryId: '',
                invoiceNumber: @json(old('invoice_bill_number', $receiving->invoice_bill_number ?? '')),
                notes: @json(old('notes', $receiving->notes ?? '')),
                items: @json($initialItems),
                addByCategory() {
                    if (!this.selectedCategoryId) return;
                    const medIds = categoryMedicinesMap[this.selectedCategoryId] || [];
                    if (medIds.length === 0) return;

                    // Remove single blank starter row if untouched
                    if (this.items.length === 1 && !this.items[0].medicine_id) {
                        this.items = [];
                    }

                    const existingIds = new Set(this.items.map(i => String(i.medicine_id)));
                    for (const medId of medIds) {
                        if (existingIds.has(String(medId))) continue;
                        const info = medicineDefaultsMap[medId];
                        if (!info) continue;

                        const seq = String(this.items.length + 1).padStart(2, '0');
                        this.items.push({
                            medicine_id: String(medId),
                            batch_number: `${info.prefix}-{{ date('Ym') }}-${seq}`,
                            exp_date: info.exp_date,
                            quantity: info.default_qty,
                            unit_price: info.unit_price,
                        });

                        if (!this.supplierId && info.last_supplier_id) {
                            this.supplierId = String(info.last_supplier_id);
                        }
                    }

                    if (this.items.length === 0) {
                        this.addItem();
                    }
                },
                onSupplierChange() {
                    const sup = supplierDefaultsMap[this.supplierId];
                    if (!sup) {
                        this.invoiceNumber = '';
                        this.notes = '';
                        this.items = [{ medicine_id: '', batch_number: '', exp_date: '', quantity: 10, unit_price: 1.00 }];
                        return;
                    }

                    this.invoiceNumber = sup.invoice_number;
                    this.notes = sup.notes;
                    if (sup.items && sup.items.length > 0) {
                        this.items = sup.items.map(row => ({ ...row }));
                    }
                },
                onMedicineChange(index) {
                    const item = this.items[index];
                    const info = medicineDefaultsMap[item.medicine_id];
                    if (!info) return;

                    const seq = String(index + 1).padStart(2, '0');
                    item.batch_number = `${info.prefix}-{{ date('Ym') }}-${seq}`;
                    item.exp_date = info.exp_date;
                    item.quantity = info.default_qty;
                    item.unit_price = info.unit_price;

                    if (!this.supplierId && info.last_supplier_id) {
                        this.supplierId = String(info.last_supplier_id);
                    }
                },
                get selectedCategoryDiseases() {
                    return categoryDiseasesMap[this.selectedCategoryId] || [];
                },
                getCategoryName(medId) {
                    const info = medicineDefaultsMap[medId];
                    return info ? info.category_name : '-';
                },
                addItem() {
                    this.items.push({ medicine_id: '', batch_number: '', exp_date: '', quantity: 10, unit_price: 1.00 });
                },
                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },
                get totalQuantity() {
                    return this.items.reduce((sum, item) => sum + (parseInt(item.quantity) || 0), 0);
                },
                get totalAmount() {
                    return this.items.reduce((sum, item) => sum + ((parseInt(item.quantity) || 0) * (parseFloat(item.unit_price) || 0)), 0);
                }
            }
        }
    </script>
</x-app-layout>
