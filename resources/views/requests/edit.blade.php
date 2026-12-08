<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('requests.show', $medicineRequest) }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline">← ត្រឡប់ទៅព័ត៌មានសំណើ</a>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight mt-1">
                កែប្រែសេចក្តីព្រាងសំណើសុំថ្នាំ <span class="font-mono text-indigo-600">#{{ $medicineRequest->request_number }}</span>
            </h1>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6" x-data="requestEditForm()">
        @if($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl text-xs">
            <ul class="list-disc list-inside space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
        @endif

        <form action="{{ route('requests.update', $medicineRequest) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">លេខសំណើ</label>
                    <input type="text" value="{{ $medicineRequest->request_number }}" disabled class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono font-bold text-slate-600 dark:text-slate-300">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">ប្រភេទសំណើ *</label>
                    <select name="request_type" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="quarterly" {{ old('request_type', $medicineRequest->request_type) === 'quarterly' ? 'selected' : '' }}>សំណើប្រចាំត្រីមាស (Quarterly)</option>
                        <option value="additional_shortage" {{ old('request_type', $medicineRequest->request_type) === 'additional_shortage' ? 'selected' : '' }}>សំណើបន្ថែមពេលខ្វះស្តុក (Additional Shortage)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">គ្រា / ត្រីមាស (Period Label)</label>
                    <input type="text" name="period_label" value="{{ old('period_label', $medicineRequest->period_label) }}" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">កាលបរិច្ឆេទស្នើ *</label>
                    <input type="date" name="request_date" value="{{ old('request_date', $medicineRequest->request_date?->toDateString()) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">ឃ្លាំងពាក់ព័ន្ធ</label>
                    <select name="warehouse_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="">-- ជ្រើសរើសឃ្លាំង --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ old('warehouse_id', $medicineRequest->warehouse_id) == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">អាទិភាព *</label>
                    <select name="priority" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="normal" {{ old('priority', $medicineRequest->priority) === 'normal' ? 'selected' : '' }}>ធម្មតា (Normal)</option>
                        <option value="high" {{ old('priority', $medicineRequest->priority) === 'high' ? 'selected' : '' }}>អាទិភាពខ្ពស់ (High)</option>
                        <option value="urgent" {{ old('priority', $medicineRequest->priority) === 'urgent' ? 'selected' : '' }}>បន្ទាន់ខ្លាំង (Urgent)</option>
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">កំណត់សម្គាល់</label>
                    <textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">{{ old('notes', $medicineRequest->notes) }}</textarea>
                </div>
            </div>

            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">បញ្ជីមុខថ្នាំត្រូវស្នើសុំ</h3>
                    <button type="button" @click="addRow()" class="px-3.5 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100">
                        + បន្ថែមជួរថ្នាំ
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-175 text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase text-slate-400">
                                <th class="py-2 px-2">ថ្នាំ (Code • Generic • Strength • Form)</th>
                                <th class="py-2 px-2 text-center">ស្តុកបច្ចុប្បន្ន</th>
                                <th class="py-2 px-2 text-center">ប្រើ ៩០ ថ្ងៃ</th>
                                <th class="py-2 px-2 text-right">ចំនួនស្នើ *</th>
                                <th class="py-2 px-2 text-center">អាទិភាព</th>
                                <th class="py-2 px-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <tr>
                                    <td class="py-2.5 px-2">
                                        <select :name="`items[${idx}][medicine_id]`" x-model="row.medicine_id" @change="onMedSelect(row)" required class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                                            <option value="">-- ជ្រើសរើសថ្នាំ --</option>
                                            @foreach($medicines as $med)
                                                <option value="{{ $med->id }}">
                                                    [{{ $med->code }}] {{ $med->name }} {{ $med->generic_name ? "({$med->generic_name})" : '' }} — {{ $med->strength }} {{ $med->dosage_form }} ({{ $med->unit }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-2.5 px-2 text-center font-mono font-bold" x-text="row.stock ?? '-'"></td>
                                    <td class="py-2.5 px-2 text-center font-mono text-blue-600 font-bold" x-text="row.usage ?? '-'"></td>
                                    <td class="py-2.5 px-2">
                                        <input type="number" min="1" :name="`items[${idx}][requested_quantity]`" x-model="row.quantity" required class="w-28 ml-auto block px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-right font-mono font-bold">
                                    </td>
                                    <td class="py-2.5 px-2 text-center">
                                        <input type="checkbox" :name="`items[${idx}][is_prioritized]`" value="1" x-model="row.prioritized" class="rounded text-indigo-600">
                                    </td>
                                    <td class="py-2.5 px-2 text-right">
                                        <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" class="text-rose-500 hover:text-rose-700 font-bold px-2 py-1">✕</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                <a href="{{ route('requests.show', $medicineRequest) }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">បោះបង់</a>
                <button type="submit" name="submit_mode" value="draft" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-200 text-xs font-bold">រក្សាទុកជាសេចក្តីព្រាង (Save Draft)</button>
                <button type="submit" name="submit_mode" value="submitted" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">រក្សាទុក និងបញ្ជូន (Save & Submit)</button>
            </div>
        </form>
    </div>

    @php
        $medMeta = $medicines->mapWithKeys(fn($m) => [
            $m->id => [
                'stock' => $m->total_stock,
                'usage' => $m->recent_usage_90d,
                'low'   => $m->stock_status !== 'in_stock',
            ],
        ]);
        $initialRows = $medicineRequest->items->map(fn($it) => [
            'medicine_id' => (string) $it->medicine_id,
            'quantity'    => $it->requested_quantity,
            'stock'       => $it->current_stock_snapshot,
            'usage'       => $it->avg_usage_snapshot,
            'prioritized' => (bool) $it->is_prioritized,
        ])->values();
    @endphp

    <script>
        function requestEditForm() {
            const medMeta = @json($medMeta);
            const initialRows = @json($initialRows);

            return {
                rows: initialRows.length ? initialRows : [{ medicine_id: '', quantity: 10, stock: '-', usage: '-', prioritized: false }],
                addRow() {
                    this.rows.push({ medicine_id: '', quantity: 10, stock: '-', usage: '-', prioritized: false });
                },
                removeRow(i) {
                    this.rows.splice(i, 1);
                },
                onMedSelect(row) {
                    const info = medMeta[row.medicine_id];
                    if (info) {
                        row.stock = info.stock;
                        row.usage = info.usage;
                        row.prioritized = Boolean(info.low || info.usage > 0);
                    } else {
                        row.stock = '-';
                        row.usage = '-';
                        row.prioritized = false;
                    }
                }
            };
        }
    </script>
</x-app-layout>
