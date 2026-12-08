<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('issuings.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline mb-1 inline-flex items-center gap-1">
                    ← ត្រឡប់ទៅបញ្ជីបញ្ចេញថ្នាំ
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បង្កើតប័ណ្ណបញ្ចេញថ្នាំ (Stock Issuing Voucher - FEFO)
                </h1>
            </div>
        </div>
    </x-slot>

    <div class="max-w-6xl mx-auto" x-data="issuingForm()">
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

            <form action="{{ route('issuings.store') }}" method="POST" class="space-y-6">
                @csrf

                <!-- Issuing Header Grid -->
                @php
                    $defaultIssueWhId = old(
                        'warehouse_id',
                        $warehouses->firstWhere('code', 'WH-MAIN')?->id
                            ?? $warehouses->firstWhere('type', 'main')?->id
                            ?? ''
                    );
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60">
                    <!-- Issuing Warehouse -->
                    <div>
                        <label for="warehouse_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ឃ្លាំងបញ្ចេញថ្នាំ (Warehouse)') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="warehouse_id"
                            name="warehouse_id"
                            x-model="warehouseId"
                            @change="onWarehouseChange()"
                            required
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                        >
                            <option value="">-- ជ្រើសរើសឃ្លាំង --</option>
                            @foreach($warehouses as $wh)
                                <option value="{{ $wh->id }}" {{ (string) $defaultIssueWhId === (string) $wh->id ? 'selected' : '' }}>
                                    {{ $wh->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Receiving Department -->
                    <div>
                        <label for="receiving_department" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ផ្នែក ឬអគារទទួលថ្នាំ (Department)') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="receiving_department"
                            name="receiving_department"
                            x-model="receivingDepartment"
                            @change="onDepartmentChange()"
                            required
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                        >
                            <option value="">-- ជ្រើសរើសផ្នែកទទួល --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}" {{ old('receiving_department') === $dept ? 'selected' : '' }}>
                                    {{ $dept }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Issuing Date -->
                    <div>
                        <label for="issuing_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('កាលបរិច្ឆេទបញ្ចេញ (Date)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="issuing_date"
                            type="date"
                            name="issuing_date"
                            value="{{ old('issuing_date', date('Y-m-d')) }}"
                            required
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                        >
                    </div>

                    <!-- Purpose -->
                    <div>
                        <label for="purpose" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('គោលបំណងនៃការប្រើប្រាស់ (Purpose)') }}
                        </label>
                        <input
                            id="purpose"
                            type="text"
                            name="purpose"
                            x-model="purpose"
                            placeholder="ឧ. ព្យាបាលអ្នកជំងឺក្រៅប្រចាំថ្ងៃ"
                            class="w-full px-3.5 py-2 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                        >
                    </div>
                </div>

                <!-- FEFO Recommendation Notice Banner -->
                <div class="p-3.5 rounded-2xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-900/60 text-xs text-blue-800 dark:text-blue-300 flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>
                        <strong>គោលការណ៍ FEFO (First Expired, First Out)៖</strong> ប្រព័ន្ធនឹងកាត់ស្តុកស្វ័យប្រវត្តិពីកញ្ចប់ Batch ដែលជិតផុតកំណត់ជាងគេមុន និងបន្តកាត់ឆ្លងទៅ Batch បន្ទាប់ដោយស្វ័យប្រវត្តិប្រសិនបើបរិមាណបញ្ចេញលើសពីមួយ Batch។ មិនអាចបញ្ចេញកញ្ចប់ដែលផុតកំណត់ឡើយ។
                    </span>
                </div>

                <!-- Multi-Item Table -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                                បញ្ជីថ្នាំត្រូវបញ្ចេញ (Medicine Items & Batches)
                            </h3>
                            <p class="text-xs text-slate-500">ជ្រើសរើសថ្នាំ និងកញ្ចប់ Batch ដែលត្រូវកាត់ស្តុក</p>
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
                        <table class="w-full text-left text-xs border-collapse min-w-175">
                            <thead>
                                <tr class="bg-slate-100/80 dark:bg-slate-800/80 text-[11px] text-slate-500 uppercase tracking-wider">
                                    <th class="py-2.5 px-3 font-bold w-1/4">ថ្នាំ</th>
                                    <th class="py-2.5 px-3 font-bold w-1/5">ជំងឺ</th>
                                    <th class="py-2.5 px-3 font-bold w-1/4">កញ្ចប់ Batch (FEFO - ផុតកំណត់មុន)</th>
                                    <th class="py-2.5 px-3 font-bold w-28 text-center">ចំនួនបញ្ចេញ</th>
                                    <th class="py-2.5 px-3 font-bold text-center w-24">ស្តុកនៅសល់</th>
                                    <th class="py-2.5 px-3 text-center w-12">លុប</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="(item, index) in items" :key="index">
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                        <!-- Medicine Select -->
                                        <td class="p-2 align-top">
                                            <select
                                                :name="'items[' + index + '][medicine_id]'"
                                                x-model="item.medicine_id"
                                                @change="onMedicineChange(index)"
                                                required
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                                            >
                                                <option value="">-- ជ្រើសរើសថ្នាំ --</option>
                                                @foreach($categories as $cat)
                                                    @php
                                                        $availMeds = $cat->medicines->filter(fn ($m) => $m->available_stock > 0);
                                                    @endphp
                                                    @if($availMeds->isNotEmpty())
                                                        <optgroup label="{{ $cat->name }}">
                                                            @foreach($availMeds as $med)
                                                                <option value="{{ $med->id }}">
                                                                    [{{ $med->code }}] {{ $med->name }} {{ $med->strength ? "({$med->strength})" : '' }} {{ $med->appearance_notes ? "• {$med->appearance_notes}" : '' }} (ស្តុក៖ {{ $med->available_stock }} {{ $med->unit }})
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </td>

                                        <!-- Disease / Medicine Category Column -->
                                        <td class="p-2 align-top">
                                            <span x-show="item.medicine_id"
                                                  x-text="getCategoryName(item.medicine_id)"
                                                  class="inline-flex items-center px-2 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-[11px] font-semibold border border-blue-200/80 dark:border-blue-800">
                                            </span>
                                            <span x-show="!item.medicine_id" class="text-slate-400 text-[11px]">-</span>
                                        </td>

                                        <!-- Batch Select (Auto-FEFO Multi-Batch or Manual Batch) -->
                                        <td class="p-2 align-top">
                                            <select
                                                :name="'items[' + index + '][batch_id]'"
                                                x-model="item.batch_id"
                                                @change="onBatchChange(index)"
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 font-mono"
                                            >
                                                <option value="">✨ ស្វ័យប្រវត្តិតាម FEFO (កាត់ឆ្លង Batch)</option>
                                                <template x-for="b in getBatchesForMedicine(item.medicine_id)" :key="b.id">
                                                    <option :value="b.id" x-text="b.batch_number + ' (EXP: ' + b.exp_date + ' | សល់: ' + b.remaining + ')'"></option>
                                                </template>
                                            </select>

                                            <!-- Live Auto-FEFO Multi-Batch Allocation Preview -->
                                            <div x-show="item.medicine_id && !item.batch_id && getFefoPreview(item).length > 0" class="mt-1.5 flex flex-wrap gap-1">
                                                <template x-for="alloc in getFefoPreview(item)" :key="alloc.batch_number">
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                                        <span x-text="alloc.batch_number"></span>
                                                        <span class="text-slate-400">|</span>
                                                        <span class="text-emerald-600 dark:text-emerald-400" x-text="'-' + alloc.take"></span>
                                                        <span class="text-[9px] text-slate-400" x-text="'(' + alloc.exp_date + ')'"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </td>

                                        <!-- Quantity to Issue -->
                                        <td class="p-2 align-top">
                                            <input
                                                type="number"
                                                :name="'items[' + index + '][quantity]'"
                                                x-model.number="item.quantity"
                                                min="1"
                                                :max="item.available_stock || 999999"
                                                required
                                                class="w-full px-2.5 py-1.5 text-xs bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white text-center font-bold focus:outline-none focus:ring-1 focus:ring-blue-500"
                                            >
                                        </td>

                                        <!-- Remaining Stock Display -->
                                        <td class="p-2 text-center font-bold text-slate-500 align-top pt-3">
                                            <span x-text="item.available_stock !== null ? item.available_stock : '-'"></span>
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
                                    <td colspan="3" class="py-3 px-3 text-right uppercase text-slate-500">
                                        បរិមាណសរុបត្រូវបញ្ចេញ៖
                                    </td>
                                    <td class="py-3 px-3 text-center text-sm font-black text-blue-600 dark:text-blue-400" x-text="totalQuantity"></td>
                                    <td colspan="2"></td>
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
                        placeholder="ព័ត៌មានលម្អិតអំពីការបញ្ចេញថ្នាំ..."
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                    ></textarea>
                </div>

                <!-- Submit Buttons -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3">
                    <a href="{{ route('issuings.index') }}" class="px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                        {{ __('បោះបង់') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-xs transition-all active:scale-95">
                        {{ __('រក្សាទុក និងកាត់ស្តុក (Issue Stock)') }}
                    </button>
                </div>

            </form>
        </div>
    </div>

    @php
        // Prepare medicine and batches dataset for client-side FEFO selection
        $medMap = [];
        $medCategoryMap = [];
        $medsByCode = [];
        foreach($medicines as $m) {
            $batches = [];
            foreach($m->activeBatches as $b) {
                $batches[] = [
                    'id' => $b->id,
                    'warehouse_id' => (int) ($b->warehouse_id ?? 0),
                    'batch_number' => $b->batch_number,
                    'exp_date' => $b->expiration_date->format('d/m/Y'),
                    'remaining' => $b->remaining_quantity,
                ];
            }
            $medMap[$m->id] = $batches;
            $medCategoryMap[$m->id] = $m->disease_indication;
            $medsByCode[$m->code] = $m;
        }

        $deptPresets = [
            'ផ្នែកជំងឺក្រៅ (OPD Consultation)' => [
                'purpose' => 'ព្យាបាល និងផ្តល់ថ្នាំជូនអ្នកជំងឺពិគ្រោះជំងឺក្រៅប្រចាំថ្ងៃ',
                'codes'   => ['MED-0002', 'MED-0001', 'MED-0004', 'MED-0025', 'MED-0016', 'MED-0024'],
            ],
            'ផ្នែកជំងឺសម្រាកពេទ្យ (IPD Ward)' => [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំ និងសេរ៉ូមសម្រាប់អ្នកជំងឺសម្រាកព្យាបាលប្រចាំថ្ងៃ',
                'codes'   => ['MED-0006', 'MED-0007', 'MED-0027', 'MED-0017', 'MED-0013'],
            ],
            'ផ្នែកសង្គ្រោះបន្ទាន់ (Emergency / ER)' => [
                'purpose' => 'បម្រុងថ្នាំ និងសេរ៉ូមសង្គ្រោះបន្ទាន់ប្រចាំផ្នែក',
                'codes'   => ['MED-0007', 'MED-0027', 'MED-0035', 'MED-0017', 'MED-0033', 'MED-0034'],
            ],
            'ផ្នែកសង្គ្រោះបន្ទាន់កម្រិតធ្ងន់ (ICU)' => [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំសង្គ្រោះជីវិត និងសេរ៉ូមសម្រាប់អ្នកជំងឺធ្ងន់ធ្ងរ',
                'codes'   => ['MED-0006', 'MED-0015', 'MED-0028', 'MED-0021', 'MED-0035'],
            ],
            'ផ្នែកសម្ភព និងរោគស្ត្រី (Maternity & Gynecology)' => [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំសម្រាប់ស្ត្រីមានផ្ទៃពោះ និងក្រោយសម្រាល',
                'codes'   => ['MED-0030', 'MED-0027', 'MED-0015', 'MED-0002', 'MED-0034'],
            ],
            'ផ្នែកវះកាត់ (Operation Theater / OT)' => [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំស្ពឹក ទឹកថ្នាំលាងរបួស និងថ្នាំផ្សះសម្រាប់ការវះកាត់',
                'codes'   => ['MED-0033', 'MED-0034', 'MED-0006', 'MED-0017', 'MED-0018'],
            ],
            'ផ្នែកសុខភាពមាត់ធ្មេញ (Dental Clinic)' => [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំបំបាត់ការឈឺចាប់ ថ្នាំស្ពឹក និងថ្នាំផ្សះផ្នែកធ្មេញ',
                'codes'   => ['MED-0011', 'MED-0013', 'MED-0016', 'MED-0033'],
            ],
            'ឱសថស្ថានមន្ទីរពេទ្យ (Hospital Pharmacy Unit)' => [
                'purpose' => 'បំពេញស្តុកថ្នាំប្រចាំបញ្ជរចែកចាយជូនអ្នកជំងឺ',
                'codes'   => ['MED-0001', 'MED-0002', 'MED-0005', 'MED-0008', 'MED-0019', 'MED-0022'],
            ],
            'ផ្នែកជំងឺកុមារ (Pediatrics)' => [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំ និងអំបិលរ៉ែសម្រាប់ព្យាបាលកុមារ',
                'codes'   => ['MED-0024', 'MED-0002', 'MED-0001', 'MED-0009', 'MED-0025'],
            ],
            'ផ្នែកជំងឺឆ្លង (Infectious Diseases)' => [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំផ្សះ និងសេរ៉ូមសម្រាប់អ្នកជំងឺឆ្លង',
                'codes'   => ['MED-0012', 'MED-0014', 'MED-0003', 'MED-0007', 'MED-0029'],
            ],
        ];

        $departmentDefaults = [];
        foreach ($departments as $dept) {
            $preset = $deptPresets[$dept] ?? [
                'purpose' => 'ផ្គត់ផ្គង់ថ្នាំប្រចាំផ្នែក',
                'codes'   => [],
            ];
            $deptItems = [];
            foreach ($preset['codes'] as $code) {
                if (!isset($medsByCode[$code])) {
                    continue;
                }
                $m = $medsByCode[$code];
                $avail = (int) $m->available_stock;
                if ($avail <= 0) {
                    continue;
                }
                $defaultQty = min(10, $avail);
                $deptItems[] = [
                    'medicine_id'     => (string) $m->id,
                    'batch_id'        => '',
                    'quantity'        => $defaultQty,
                    'available_stock' => $avail,
                ];
            }
            if (empty($deptItems)) {
                foreach ($medicines->take(3) as $m) {
                    $avail = (int) $m->available_stock;
                    if ($avail > 0) {
                        $deptItems[] = [
                            'medicine_id'     => (string) $m->id,
                            'batch_id'        => '',
                            'quantity'        => min(5, $avail),
                            'available_stock' => $avail,
                        ];
                    }
                }
            }
            $departmentDefaults[$dept] = [
                'purpose' => $preset['purpose'],
                'notes'   => 'បញ្ចេញថ្នាំតាមគោលការណ៍ FEFO ជូន ' . $dept,
                'items'   => $deptItems,
            ];
        }
    @endphp

    <script>
        const medicinesBatchMap = @json($medMap);
        const medicinesCategoryMap = @json($medCategoryMap);
        const departmentDefaultsMap = @json($departmentDefaults);

        function issuingForm() {
            return {
                warehouseId: @json((string) $defaultIssueWhId),
                receivingDepartment: @json(old('receiving_department', '')),
                purpose: @json(old('purpose', '')),
                notes: @json(old('notes', '')),
                items: [
                    { medicine_id: '', batch_id: '', quantity: 1, available_stock: null }
                ],
                onWarehouseChange() {
                    this.items.forEach((item) => {
                        item.batch_id = '';
                        if (item.medicine_id) {
                            const batches = this.getBatchesForMedicine(item.medicine_id);
                            item.available_stock = batches.reduce((sum, b) => sum + (parseInt(b.remaining) || 0), 0);
                        } else {
                            item.available_stock = null;
                        }
                    });
                },
                onDepartmentChange() {
                    const dept = departmentDefaultsMap[this.receivingDepartment];
                    if (!dept) {
                        this.purpose = '';
                        this.notes = '';
                        this.items = [{ medicine_id: '', batch_id: '', quantity: 1, available_stock: null }];
                        return;
                    }

                    this.purpose = dept.purpose;
                    this.notes = dept.notes;
                    if (dept.items && dept.items.length > 0) {
                        const scopedItems = dept.items
                            .map(row => {
                                const batches = this.getBatchesForMedicine(row.medicine_id);
                                const whStock = batches.reduce((sum, b) => sum + (parseInt(b.remaining) || 0), 0);
                                if (whStock <= 0) return null;
                                return {
                                    ...row,
                                    batch_id: '',
                                    quantity: Math.min(parseInt(row.quantity) || 1, whStock),
                                    available_stock: whStock,
                                };
                            })
                            .filter(Boolean);
                        this.items = scopedItems.length > 0
                            ? scopedItems
                            : [{ medicine_id: '', batch_id: '', quantity: 1, available_stock: null }];
                    }
                },
                addItem() {
                    this.items.push({ medicine_id: '', batch_id: '', quantity: 1, available_stock: null });
                },
                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },
                getCategoryName(medId) {
                    return medicinesCategoryMap[medId] || '-';
                },
                getBatchesForMedicine(medId) {
                    const allBatches = medicinesBatchMap[medId] || [];
                    if (!this.warehouseId) {
                        return allBatches;
                    }
                    return allBatches.filter(b => String(b.warehouse_id) === String(this.warehouseId));
                },
                onMedicineChange(index) {
                    const item = this.items[index];
                    const batches = this.getBatchesForMedicine(item.medicine_id);
                    // Default to Auto-FEFO multi-batch mode
                    item.batch_id = '';
                    item.available_stock = batches.reduce((sum, b) => sum + (parseInt(b.remaining) || 0), 0);
                },
                onBatchChange(index) {
                    const item = this.items[index];
                    const batches = this.getBatchesForMedicine(item.medicine_id);
                    if (!item.batch_id) {
                        item.available_stock = batches.reduce((sum, b) => sum + (parseInt(b.remaining) || 0), 0);
                    } else {
                        const selected = batches.find(b => b.id == item.batch_id);
                        item.available_stock = selected ? selected.remaining : 0;
                    }
                },
                getFefoPreview(item) {
                    if (!item.medicine_id || item.batch_id) return [];
                    let need = parseInt(item.quantity) || 0;
                    if (need <= 0) return [];
                    const batches = this.getBatchesForMedicine(item.medicine_id);
                    const allocations = [];
                    for (const b of batches) {
                        if (need <= 0) break;
                        const take = Math.min(b.remaining, need);
                        if (take > 0) {
                            allocations.push({
                                batch_number: b.batch_number,
                                exp_date: b.exp_date,
                                take: take,
                            });
                            need -= take;
                        }
                    }
                    return allocations;
                },
                get totalQuantity() {
                    return this.items.reduce((sum, item) => sum + (parseInt(item.quantity) || 0), 0);
                }
            }
        }
    </script>
</x-app-layout>
