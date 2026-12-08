<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('adjustments.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីប័ណ្ណកែតម្រូវ') }}</a>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="scale" class="w-7 h-7 text-amber-500 shrink-0" /> <span>{{ __('បង្កើតប័ណ្ណកែតម្រូវស្តុក') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">New Stock Adjustment Voucher</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('បញ្ចូលលទ្ធផលរាប់ស្តុកជាក់ស្តែង ប្រៀបធៀបជាមួយចំនួនក្នុងប្រព័ន្ធ និងកែសម្រួលតុល្យភាពឃ្លាំង') }}
                </p>
            </div>
            <div>
                <span class="font-mono text-xs px-3 py-1.5 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/20 font-bold">
                    លេខប័ណ្ណបណ្តោះអាសន្ន៖ {{ $defaultNumber }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl">
            <h4 class="font-bold text-sm mb-1">សូមពិនិត្យព័ត៌មានដែលបានបញ្ចូល៖</h4>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('adjustments.store') }}" method="POST" id="adjustment-form" class="space-y-6">
            @csrf

            <!-- Header Info Card -->
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-5 sm:p-6 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">ព័ត៌មានប័ណ្ណកែតម្រូវស្តុក (Adjustment Details)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កាលបរិច្ឆេទធ្វើប័ណ្ណ') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" name="adjustment_date" value="{{ old('adjustment_date', date('Y-m-d')) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('មូលហេតុកែតម្រូវ') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="reason" id="reason-select" required onchange="onReasonChange(this.value)"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            @foreach($reasons as $key => $label)
                                <option value="{{ $key }}" {{ old('reason') == $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('កំណត់សម្គាល់បន្ថែម') }}
                        </label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="ឧ. រាប់ស្តុកប្រចាំត្រីមាសទី១ ឆ្នាំ២០២៦"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <!-- Items Table Card -->
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200/80 dark:border-slate-800/80 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-base text-slate-900 dark:text-white">បញ្ជីថ្នាំដែលត្រូវកែតម្រូវ (Adjustment Line Items)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">១. រើសថ្នាំ (ប្រព័ន្ធរើស Batch ឱ្យស្វ័យប្រវត្តិ) → ២. វាយចំនួនរាប់ឃើញជាក់ស្តែង ឬចុចប៊ូតុងកាត់លឿន</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" id="btn-load-expired" onclick="loadExpiredBatches()"
                                class="hidden px-3.5 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 text-xs font-bold border border-rose-500/30 items-center gap-1.5 transition-all cursor-pointer">
                            <x-icon name="bolt" class="w-3.5 h-3.5" />
                            <span>ទាញថ្នាំផុតកំណត់ទាំងអស់ (ដាក់ 0)</span>
                        </button>
                        <button type="button" onclick="addRow()" class="px-3.5 py-2 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-700 dark:text-amber-400 text-xs font-bold border border-amber-500/30 flex items-center gap-1.5 transition-all cursor-pointer">
                            <x-icon name="plus" class="w-3.5 h-3.5" />
                            <span>បន្ថែមជួរថ្នាំ</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" id="items-table">
                        <thead>
                            <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                                <th class="py-3 px-4 w-12 text-center">#</th>
                                <th class="py-3 px-4 w-72">ឈ្មោះថ្នាំ</th>
                                <th class="py-3 px-4 w-48">លេខឡូត៍ (Batch)</th>
                                <th class="py-3 px-4 w-32 text-right">ស្តុកក្នុងប្រព័ន្ធ</th>
                                <th class="py-3 px-4 w-36 text-right">ស្តុករាប់ជាក់ស្តែង</th>
                                <th class="py-3 px-4 w-32 text-right">គម្លាតស្តុក (Diff)</th>
                                <th class="py-3 px-4">កំណត់សម្គាល់</th>
                                <th class="py-3 px-4 w-16 text-center">លុប</th>
                            </tr>
                        </thead>
                        <tbody id="items-body" class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                            <!-- Rows added dynamically via JS -->
                        </tbody>
                    </table>
                </div>

                <div class="p-4 bg-slate-50/50 dark:bg-slate-800/30 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span>
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 mr-1"></span> កើនស្តុក៖ <strong id="summary-in" class="font-mono text-emerald-600 dark:text-emerald-400">+0</strong>
                        </span>
                        <span>
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-rose-500 mr-1"></span> ថយស្តុក៖ <strong id="summary-out" class="font-mono text-rose-600 dark:text-rose-400">0</strong>
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('adjustments.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs sm:text-sm font-bold hover:bg-slate-200 transition-all">
                            {{ __('បោះបង់') }}
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-amber-600/20 active:scale-95 transition-all cursor-pointer">
                            {{ __('រក្សាទុក និងកែតម្រូវស្តុក') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>

    </div>

    <!-- Pass Medicines Data to Script -->
    <script>
        const medicinesData = @json($medicines);
        let rowIndex = 0;

        function formatExpDate(dateStr) {
            if (!dateStr) return 'N/A';
            const clean = String(dateStr).split('T')[0];
            const parts = clean.split('-');
            return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : clean;
        }

        function addRow(presetMedId = '', presetBatchId = '', presetPhysQty = null) {
            const tbody = document.getElementById('items-body');
            const idx = rowIndex++;
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors';
            tr.id = `row-${idx}`;
            tr.dataset.rowIdx = idx;

            let medOptions = '<option value="">-- ជ្រើសរើសថ្នាំ --</option>';
            medicinesData.forEach(m => {
                const totalBatchQty = (m.batches || []).reduce((sum, b) => sum + Number(b.remaining_quantity || 0), 0);
                const selected = presetMedId && Number(presetMedId) === Number(m.id) ? 'selected' : '';
                medOptions += `<option value="${m.id}" ${selected}>${m.name} (${m.code}) [ស្តុក: ${totalBatchQty}]</option>`;
            });

            tr.innerHTML = `
                <td class="py-3 px-4 text-center font-mono text-slate-400">${tbody.children.length + 1}</td>
                <td class="py-3 px-4">
                    <select name="items[${idx}][medicine_id]" required onchange="onMedicineChange(${idx}, this.value)"
                            class="w-full min-w-52 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        ${medOptions}
                    </select>
                </td>
                <td class="py-3 px-4">
                    <select name="items[${idx}][batch_id]" id="batch-select-${idx}" required onchange="onBatchChange(${idx})"
                            class="w-full min-w-44 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-mono focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <option value="">-- ជ្រើសរើស Batch --</option>
                    </select>
                </td>
                <td class="py-3 px-4 text-right">
                    <input type="number" id="system-qty-${idx}" readonly value="0"
                           class="w-24 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-400 font-mono text-xs text-right cursor-not-allowed">
                </td>
                <td class="py-3 px-4 text-right">
                    <div class="flex items-center justify-end gap-1">
                        <button type="button" onclick="stepQty(${idx}, -1)" class="px-2 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-slate-700 dark:text-slate-200 font-bold text-xs cursor-pointer" title="ដក ១">-</button>
                        <input type="number" name="items[${idx}][physical_qty]" id="physical-qty-${idx}" min="0" required oninput="calcDiff(${idx})"
                               class="w-20 px-2.5 py-2 rounded-xl border border-amber-300 dark:border-amber-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono font-bold text-xs text-right focus:ring-2 focus:ring-amber-500 focus:outline-none"
                               placeholder="0">
                        <button type="button" onclick="stepQty(${idx}, 1)" class="px-2 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-slate-700 dark:text-slate-200 font-bold text-xs cursor-pointer" title="បូក ១">+</button>
                        <button type="button" onclick="setQtyZero(${idx})" class="px-2 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 text-rose-600 dark:text-rose-400 font-bold text-[10px] cursor-pointer" title="ដាក់សូន្យ (អស់/ខូច)">0</button>
                    </div>
                </td>
                <td class="py-3 px-4 text-right">
                    <span id="diff-badge-${idx}" class="font-mono font-bold text-slate-400 text-xs">
                        0
                    </span>
                </td>
                <td class="py-3 px-4">
                    <input type="text" name="items[${idx}][notes]" placeholder="មូលហេតុជាក់លាក់..."
                           class="w-full min-w-36 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </td>
                <td class="py-3 px-4 text-center">
                    <button type="button" onclick="removeRow(${idx})" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-500/10 font-bold text-sm cursor-pointer">
                        ✕
                    </button>
                </td>
            `;

            tbody.appendChild(tr);

            if (presetMedId) {
                onMedicineChange(idx, presetMedId, presetBatchId, presetPhysQty);
            }
        }

        function removeRow(idx) {
            const row = document.getElementById(`row-${idx}`);
            if (row) row.remove();
            updateTotals();
        }

        function onMedicineChange(idx, medId, presetBatchId = '', presetPhysQty = null) {
            const batchSelect = document.getElementById(`batch-select-${idx}`);
            batchSelect.innerHTML = '<option value="">-- ជ្រើសរើស Batch --</option>';
            document.getElementById(`system-qty-${idx}`).value = 0;
            document.getElementById(`physical-qty-${idx}`).value = '';
            calcDiff(idx);

            if (!medId) return;

            const medicine = medicinesData.find(m => m.id == medId);
            if (medicine && medicine.batches && medicine.batches.length > 0) {
                const sorted = [...medicine.batches].sort((a, b) => (a.expiration_date || '').localeCompare(b.expiration_date || ''));
                sorted.forEach(b => {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.dataset.qty = b.remaining_quantity;
                    opt.textContent = `${b.batch_number} (សល់: ${b.remaining_quantity} | EXP: ${formatExpDate(b.expiration_date)})`;
                    if (presetBatchId && Number(presetBatchId) === Number(b.id)) {
                        opt.selected = true;
                    }
                    batchSelect.appendChild(opt);
                });

                // Auto-select first batch if no preset was provided
                if (!presetBatchId && sorted.length >= 1) {
                    batchSelect.selectedIndex = 1;
                }
                onBatchChange(idx, presetPhysQty);
            }
        }

        function onBatchChange(idx, presetPhysQty = null) {
            const batchSelect = document.getElementById(`batch-select-${idx}`);
            const selectedOpt = batchSelect.options[batchSelect.selectedIndex];
            const sysQty = selectedOpt && selectedOpt.dataset.qty ? parseFloat(selectedOpt.dataset.qty) : 0;
            document.getElementById(`system-qty-${idx}`).value = sysQty;

            const physInput = document.getElementById(`physical-qty-${idx}`);
            if (presetPhysQty !== null) {
                physInput.value = presetPhysQty;
            } else if (selectedOpt && selectedOpt.value) {
                physInput.value = sysQty;
            } else {
                physInput.value = '';
            }
            calcDiff(idx);
        }

        function stepQty(idx, delta) {
            const physInput = document.getElementById(`physical-qty-${idx}`);
            const current = parseInt(physInput.value || document.getElementById(`system-qty-${idx}`).value || 0, 10);
            physInput.value = Math.max(0, current + delta);
            calcDiff(idx);
        }

        function setQtyZero(idx) {
            const physInput = document.getElementById(`physical-qty-${idx}`);
            physInput.value = 0;
            calcDiff(idx);
        }

        function calcDiff(idx) {
            const sysQty = parseFloat(document.getElementById(`system-qty-${idx}`).value) || 0;
            const physQtyInput = document.getElementById(`physical-qty-${idx}`);
            const diffBadge = document.getElementById(`diff-badge-${idx}`);

            if (physQtyInput.value === '') {
                diffBadge.textContent = '0';
                diffBadge.className = 'font-mono font-bold text-slate-400 text-xs';
                updateTotals();
                return;
            }

            const physQty = parseFloat(physQtyInput.value) || 0;
            const diff = physQty - sysQty;

            if (diff > 0) {
                diffBadge.textContent = `+${diff}`;
                diffBadge.className = 'font-mono font-bold text-emerald-600 dark:text-emerald-400 text-xs';
            } else if (diff < 0) {
                diffBadge.textContent = `${diff}`;
                diffBadge.className = 'font-mono font-bold text-rose-600 dark:text-rose-400 text-xs';
            } else {
                diffBadge.textContent = '0 (ស្មើគ្នា)';
                diffBadge.className = 'font-mono font-bold text-slate-400 text-xs';
            }
            updateTotals();
        }

        function updateTotals() {
            let totalIn = 0;
            let totalOut = 0;
            document.querySelectorAll('#items-body tr').forEach(tr => {
                const idx = tr.dataset.rowIdx;
                const sysQty = parseFloat(document.getElementById(`system-qty-${idx}`)?.value) || 0;
                const physEl = document.getElementById(`physical-qty-${idx}`);
                if (!physEl || physEl.value === '') return;
                const diff = (parseFloat(physEl.value) || 0) - sysQty;
                if (diff > 0) totalIn += diff;
                if (diff < 0) totalOut += diff;
            });
            document.getElementById('summary-in').textContent = `+${totalIn}`;
            document.getElementById('summary-out').textContent = `${totalOut}`;
        }

        function onReasonChange(reason) {
            const btn = document.getElementById('btn-load-expired');
            if (!btn) return;
            if (reason === 'expired') {
                btn.classList.remove('hidden');
                btn.classList.add('flex');
            } else {
                btn.classList.add('hidden');
                btn.classList.remove('flex');
            }
        }

        function loadExpiredBatches() {
            const today = new Date().toISOString().split('T')[0];
            const expiredList = [];
            medicinesData.forEach(m => {
                (m.batches || []).forEach(b => {
                    const exp = b.expiration_date ? String(b.expiration_date).split('T')[0] : '';
                    if (exp && exp <= today && Number(b.remaining_quantity) > 0) {
                        expiredList.push({ medId: m.id, batchId: b.id });
                    }
                });
            });

            if (expiredList.length === 0) {
                if (window.showToast) {
                    window.showToast('info', 'មិនមានថ្នាំផុតកំណត់ដែលនៅសល់ក្នុងស្តុកទេ!');
                } else {
                    alert('មិនមានថ្នាំផុតកំណត់ដែលនៅសល់ក្នុងស្តុកទេ!');
                }
                return;
            }

            document.getElementById('items-body').innerHTML = '';
            expiredList.forEach(item => addRow(item.medId, item.batchId, 0));
        }

        // Initialize with 1 empty row & check reason
        document.addEventListener('DOMContentLoaded', () => {
            addRow();
            const reasonEl = document.getElementById('reason-select');
            if (reasonEl) onReasonChange(reasonEl.value);
        });
    </script>
</x-app-layout>
