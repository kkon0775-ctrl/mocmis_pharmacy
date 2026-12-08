<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('transfers.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline">← ត្រឡប់ទៅបញ្ជីផ្ទេរថ្នាំ</a>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight mt-1">បង្កើតប័ណ្ណផ្ទេរថ្នាំរវាងឃ្លាំង (Stock Transfer)</h1>
            <p class="text-xs text-slate-500 mt-0.5">ចំនួនអ្នកអនុម័តដែលកំណត់បច្ចុប្បន្ន៖ <strong class="font-mono text-purple-600">{{ $requiredApprovals }} នាក់</strong> (Configurable ក្នុង Settings)</p>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6" x-data="transferForm()">
        @if($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl text-xs">
            <ul class="list-disc list-inside space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
        @endif

        <form action="{{ route('transfers.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">លេខប័ណ្ណផ្ទេរ</label>
                    <input type="text" value="{{ $defaultNumber }}" disabled class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">កាលបរិច្ឆេទផ្ទេរ *</label>
                    <input type="date" name="transfer_date" value="{{ old('transfer_date', date('Y-m-d')) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                @php
                    $defaultSourceWhId = old('source_warehouse_id', $warehouses->firstWhere('code', 'WH-MAIN')?->id ?? '');
                @endphp
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">ពីឃ្លាំងប្រភព *</label>
                    <select name="source_warehouse_id" x-model="sourceId" @change="refreshAllStocks()" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="">-- ជ្រើសរើសឃ្លាំង --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string) $defaultSourceWhId === (string) $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">ទៅឃ្លាំងគោលដៅ *</label>
                    <select name="destination_warehouse_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="">-- ជ្រើសរើសឃ្លាំង --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ (string) old('destination_warehouse_id') === (string) $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">មូលហេតុផ្ទេរ (Optional — ផ្ទេរតាមតម្រូវការ)</label>
                    <select name="transfer_reason" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="">-- មិនបញ្ជាក់ / ផ្ទេរទូទៅ --</option>
                        @foreach(\App\Models\StockTransfer::REASON_LABELS as $rKey => $rLabel)
                            <option value="{{ $rKey }}" {{ old('transfer_reason') === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">កំណត់សម្គាល់</label>
                    <textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-sm text-slate-900 dark:text-white">បញ្ជីមុខថ្នាំត្រូវផ្ទេរ (អនុវត្ត FEFO ពេលអនុម័តគ្រប់ចំនួន)</h3>
                    <button type="button" @click="addRow()" class="px-3.5 py-2 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 text-xs font-bold">+ បន្ថែមថ្នាំ</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-175 text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] uppercase text-slate-400">
                                <th class="py-2 px-2">ឈ្មោះថ្នាំ</th>
                                <th class="py-2 px-2 text-center">ស្តុកអាចផ្ទេរក្នុងឃ្លាំងប្រភព</th>
                                <th class="py-2 px-2 text-right">បរិមាណផ្ទេរ *</th>
                                <th class="py-2 px-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <tr>
                                    <td class="py-2.5 px-2">
                                        <select :name="`items[${idx}][medicine_id]`" x-model="row.medicine_id" @change="updateStock(row)" required class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                                            <option value="">-- ជ្រើសរើសថ្នាំ --</option>
                                            @foreach($medicines as $med)
                                                <option value="{{ $med->id }}">[{{ $med->code }}] {{ $med->name }} ({{ $med->strength }} {{ $med->dosage_form }}) — {{ $med->unit }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-2.5 px-2 text-center font-mono font-bold text-emerald-600" x-text="row.available"></td>
                                    <td class="py-2.5 px-2">
                                        <input type="number" min="1" :name="`items[${idx}][quantity]`" x-model="row.quantity" required class="w-28 ml-auto block px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-right font-mono font-bold">
                                    </td>
                                    <td class="py-2.5 px-2 text-right">
                                        <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" class="text-rose-500 font-bold px-2 py-1">✕</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                @if(auth()->user()?->hasPermission('transfers.approve'))
                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="approve_immediately" value="1" class="rounded text-purple-600">
                    <span>អនុម័តជំហានទី ១ ភ្លាមៗ (សម្រាប់អ្នកមានសិទ្ធិអនុម័ត)</span>
                </label>
                @else
                <div></div>
                @endif
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-sm">រក្សាទុកប័ណ្ណផ្ទេរថ្នាំ</button>
            </div>
        </form>
    </div>

    <script>
        function transferForm() {
            const matrix = @json($stockMatrix);
            const firstSource = @json((string) ($defaultSourceWhId ?? ''));
            return {
                sourceId: firstSource,
                rows: [{ medicine_id: '', quantity: 1, available: '-' }],
                addRow() {
                    this.rows.push({ medicine_id: '', quantity: 1, available: '-' });
                },
                removeRow(i) {
                    this.rows.splice(i, 1);
                },
                updateStock(row) {
                    if (!row.medicine_id) { row.available = '-'; return; }
                    row.available = (matrix[String(this.sourceId)] && matrix[String(this.sourceId)][row.medicine_id]) ? matrix[String(this.sourceId)][row.medicine_id] : 0;
                },
                refreshAllStocks() {
                    this.rows.forEach(r => this.updateStock(r));
                }
            };
        }
    </script>
</x-app-layout>
