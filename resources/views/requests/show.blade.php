<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('requests.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline">← ត្រឡប់ទៅបញ្ជីសំណើ</a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight mt-1">
                    ប័ណ្ណសំណើសុំថ្នាំ <span class="font-mono text-indigo-600">#{{ $medicineRequest->request_number }}</span>
                </h1>
            </div>
            <div class="flex items-center gap-2">
                @if($medicineRequest->status === 'draft' && auth()->user()?->isAdmin() && auth()->user()?->hasPermission('requests.manage'))
                <a href="{{ route('requests.edit', $medicineRequest) }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">កែប្រែសេចក្តីព្រាង (Edit Draft)</a>
                @endif
                <a href="{{ route('requests.show', [$medicineRequest, 'print' => 1]) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold">បោះពុម្ព (Print)</a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        @if(session('success'))<div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm font-semibold">{{ session('success') }}</div>@endif
        @if(session('info'))<div class="p-4 bg-blue-500/10 border border-blue-500/30 text-blue-800 dark:text-blue-300 rounded-2xl text-sm font-semibold">{{ session('info') }}</div>@endif
        @if(session('error'))<div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl text-sm font-semibold">{{ session('error') }}</div>@endif

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 p-6 space-y-5">
            <div class="flex flex-wrap justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4 text-xs">
                <div class="space-y-1">
                    <div><span class="text-slate-500">ប្រភេទសំណើ៖</span> <strong class="text-slate-900 dark:text-white">{{ $medicineRequest->type_label }}</strong></div>
                    <div><span class="text-slate-500">គ្រា / ត្រីមាស៖</span> <strong class="font-mono">{{ $medicineRequest->period_label ?: '-' }}</strong></div>
                    <div><span class="text-slate-500">ឃ្លាំង៖</span> <strong>{{ $medicineRequest->warehouse?->name ?? '-' }}</strong></div>
                    <div><span class="text-slate-500">អ្នកស្នើសុំ៖</span> <strong>{{ $medicineRequest->requester?->name ?? '-' }}</strong> ({{ $medicineRequest->request_date?->format('d/m/Y') }})</div>
                </div>
                <div class="text-right space-y-1.5">
                    <div><span class="px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $medicineRequest->status_badge['class'] }}">{{ $medicineRequest->status_badge['text'] }}</span></div>
                    <div><span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $medicineRequest->priority_badge['class'] }}">{{ $medicineRequest->priority_badge['text'] }}</span></div>
                    <div><span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $medicineRequest->phd_status_badge['class'] }}">{{ $medicineRequest->phd_status_badge['text'] }}</span></div>
                    @if($medicineRequest->approver)
                        <div class="text-slate-500">អ្នកអនុម័ត/បដិសេធ៖ <strong>{{ $medicineRequest->approver->name }}</strong> ({{ $medicineRequest->approved_at?->format('d/m/Y H:i') }})</div>
                    @endif
                </div>
            </div>

            @if($medicineRequest->status === 'draft' && auth()->user()?->hasPermission('requests.manage'))
            <form action="{{ route('requests.submit', $medicineRequest) }}" method="POST" class="flex justify-end">
                @csrf
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">បញ្ជូនសុំការអនុម័ត (Submit Request)</button>
            </form>
            @endif

            @if(in_array($medicineRequest->status, ['submitted', 'draft']) && auth()->user()?->hasPermission('requests.approve'))
            <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 space-y-3">
                <div class="font-bold text-xs text-amber-800 dark:text-amber-300">សកម្មភាពសម្រាប់អ្នកគ្រប់គ្រង / អ្នកអនុម័ត</div>
                <form action="{{ route('requests.approve', $medicineRequest) }}" method="POST" id="approve-request-form" class="space-y-3">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-amber-200 text-[11px] text-slate-500">
                                    <th class="py-2 px-2">ថ្នាំ</th>
                                    <th class="py-2 px-2 text-right">ស្តុកពេលស្នើ</th>
                                    <th class="py-2 px-2 text-right">ប្រើ ៩០ថ្ងៃ</th>
                                    <th class="py-2 px-2 text-right">ចំនួនស្នើ</th>
                                    <th class="py-2 px-2 text-right">ចំនួនអនុម័ត</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($medicineRequest->items as $item)
                                <tr class="border-b border-amber-100/60">
                                    <td class="py-2 px-2 font-bold">{{ $item->medicine?->name }} ({{ $item->medicine?->code }})</td>
                                    <td class="py-2 px-2 text-right font-mono">{{ number_format($item->current_stock_snapshot) }}</td>
                                    <td class="py-2 px-2 text-right font-mono text-blue-600">{{ number_format($item->avg_usage_snapshot) }}</td>
                                    <td class="py-2 px-2 text-right font-mono font-bold">{{ number_format($item->requested_quantity) }}</td>
                                    <td class="py-2 px-2 text-right">
                                        <input type="number" min="0" name="approved_quantities[{{ $item->id }}]" value="{{ $item->approved_quantity ?? $item->requested_quantity }}" class="w-24 px-2.5 py-1 rounded-lg border border-amber-300 text-right font-mono font-bold bg-white dark:bg-slate-900">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap gap-2 justify-end">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">✓ អនុម័តសំណើ (Approve)</button>
                    </div>
                </form>

                <form action="{{ route('requests.reject', $medicineRequest) }}" method="POST" class="flex flex-wrap gap-2 items-center pt-2 border-t border-amber-200/60">
                    @csrf
                    <input type="text" name="rejection_reason" placeholder="មូលហេតុបដិសេធ (បើមាន)..." class="flex-1 px-3 py-1.5 rounded-xl border border-rose-200 text-xs bg-white dark:bg-slate-900">
                    <button type="submit" class="px-4 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">✕ បដិសេធ</button>
                </form>
            </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-175 text-left text-xs border-collapse border border-slate-200 dark:border-slate-700">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800 text-[11px] uppercase text-slate-500">
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">#</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">ថ្នាំ (កូដ / Generic / កម្រិត)</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right">ស្តុកពេលស្នើ</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right">ប្រើ ៩០ ថ្ងៃ</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right">ចំនួនស្នើ</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right">ចំនួនអនុម័ត</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-center">អាទិភាព</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($medicineRequest->items as $idx => $item)
                        <tr>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 font-mono">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">
                                <span class="font-bold text-slate-900 dark:text-white">{{ $item->medicine?->name }}</span>
                                <span class="block text-[11px] text-slate-400 font-mono">{{ $item->medicine?->code }} • {{ $item->medicine?->strength }} {{ $item->medicine?->dosage_form }}</span>
                            </td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right font-mono">{{ number_format($item->current_stock_snapshot) }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right font-mono text-blue-600">{{ number_format($item->avg_usage_snapshot) }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right font-mono font-bold">{{ number_format($item->requested_quantity) }} {{ $item->medicine?->unit }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right font-mono font-black text-emerald-600">{{ $item->approved_quantity !== null ? number_format($item->approved_quantity) : '-' }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-center">{{ $item->is_prioritized ? '★ អាទិភាព' : '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            @if($medicineRequest->status === 'approved' && auth()->user()?->hasPermission('requests.approve'))
            <form action="{{ route('requests.fulfill', $medicineRequest) }}" method="POST" class="flex justify-end">
                @csrf
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">✓ សម្គាល់ថាបានបំពេញសំណើរួច (Mark Fulfilled)</button>
            </form>
            @endif

            @if(auth()->user()?->hasPermission('requests.approve'))
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-3 text-xs">
                <div class="font-bold text-slate-800 dark:text-slate-200">
                    កំណត់ត្រាការអនុញ្ញាតពីប្រធានមន្ទីរសុខាភិបាលខេត្ត (PHD Director Permission — Record Keeping)
                </div>
                <form action="{{ route('requests.phd-permission', $medicineRequest) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">ស្ថានភាព PHD</label>
                        <select name="phd_permission_status" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                            <option value="not_recorded" {{ ($medicineRequest->phd_permission_status ?? 'not_recorded') === 'not_recorded' ? 'selected' : '' }}>មិនទាន់កត់ត្រា</option>
                            <option value="pending_phd" {{ $medicineRequest->phd_permission_status === 'pending_phd' ? 'selected' : '' }}>កំពុងស្នើ PHD</option>
                            <option value="granted" {{ $medicineRequest->phd_permission_status === 'granted' ? 'selected' : '' }}>PHD បានអនុញ្ញាត</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">កាលបរិច្ឆេទអនុញ្ញាត PHD</label>
                        <input type="date" name="phd_permission_date" value="{{ $medicineRequest->phd_permission_date?->toDateString() }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">លេខលិខិត / កំណត់ចំណាំ PHD</label>
                        <input type="text" name="phd_permission_reference" value="{{ $medicineRequest->phd_permission_reference }}" placeholder="លេខយោង ឬសម្គាល់..." class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-indigo-600 text-white font-bold text-xs">រក្សាទុកកំណត់ត្រា PHD</button>
                    </div>
                </form>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
