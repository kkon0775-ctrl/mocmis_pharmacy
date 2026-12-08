<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('transfers.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline">← ត្រឡប់ទៅបញ្ជីផ្ទេរថ្នាំ</a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight mt-1">
                    ប័ណ្ណផ្ទេរថ្នាំ <span class="font-mono text-purple-600">#{{ $transfer->transfer_number }}</span>
                </h1>
            </div>
            <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold">បោះពុម្ព (Print)</button>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        @if(session('success'))<div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm font-semibold">{{ session('success') }}</div>@endif
        @if(session('info'))<div class="p-4 bg-blue-500/10 border border-blue-500/30 text-blue-800 dark:text-blue-300 rounded-2xl text-sm font-semibold">{{ session('info') }}</div>@endif
        @if(session('error'))<div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl text-sm font-semibold">{{ session('error') }}</div>@endif

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 p-6 space-y-5">
            <div class="flex flex-wrap justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4 text-xs">
                <div class="space-y-1">
                    <div><span class="text-slate-500">ពីឃ្លាំងប្រភព៖</span> <strong class="text-slate-900 dark:text-white">{{ $transfer->sourceWarehouse?->name }}</strong></div>
                    <div><span class="text-slate-500">ទៅឃ្លាំងគោលដៅ៖</span> <strong class="text-teal-700 dark:text-teal-400">{{ $transfer->destinationWarehouse?->name }}</strong></div>
                    <div><span class="text-slate-500">កាលបរិច្ឆេទ៖</span> <strong class="font-mono">{{ $transfer->transfer_date?->format('d/m/Y') }}</strong></div>
                    <div><span class="text-slate-500">អ្នកស្នើផ្ទេរ៖</span> <strong>{{ $transfer->requester?->name ?? '-' }}</strong></div>
                    @if($transfer->reason_label)
                        <div><span class="text-slate-500">មូលហេតុផ្ទេរ៖</span> <strong class="text-purple-700 dark:text-purple-300">{{ $transfer->reason_label }}</strong></div>
                    @endif
                </div>
                <div class="text-right space-y-1.5">
                    <div><span class="px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $transfer->status_badge['class'] }}">{{ $transfer->status_badge['text'] }}</span></div>
                    <div class="text-slate-500">តម្រូវការអនុម័ត៖ <strong class="font-mono">{{ $transfer->approved_count }} / {{ $transfer->required_approvals }} នាក់</strong></div>
                    @if($transfer->completed_at)
                        <div class="text-emerald-600 font-semibold">ផ្ទេរសម្រេច៖ {{ $transfer->completed_at->format('d/m/Y H:i') }}</div>
                    @endif
                </div>
            </div>

            @if(auth()->user() && $transfer->canUserApprove(auth()->user()))
            <div class="p-4 rounded-2xl bg-purple-50/70 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800 space-y-3">
                <div class="font-bold text-xs text-purple-800 dark:text-purple-300">ការអនុម័តផ្ទេរថ្នាំ (ជំហានទី {{ $transfer->approved_count + 1 }} នៃ {{ $transfer->required_approvals }})</div>
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('transfers.approve', $transfer) }}" method="POST" class="flex-1 flex flex-wrap gap-2">
                        @csrf
                        <input type="text" name="comments" placeholder="មតិយោបល់អនុម័ត..." class="flex-1 px-3 py-1.5 rounded-xl border border-purple-200 text-xs bg-white dark:bg-slate-900">
                        <button type="submit" class="px-5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">✓ អនុម័តផ្ទេរ</button>
                    </form>
                    <form action="{{ route('transfers.reject', $transfer) }}" method="POST" class="flex gap-2">
                        @csrf
                        <button type="submit" class="px-4 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">✕ បដិសេធ</button>
                    </form>
                </div>
            </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-175 text-left text-xs border-collapse border border-slate-200 dark:border-slate-700">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800 text-[11px] uppercase text-slate-500">
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">#</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">ឈ្មោះថ្នាំ</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">Batch ប្រភព (FEFO)</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right">ស្នើផ្ទេរ</th>
                            <th class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right">បានផ្ទេរជាក់ស្តែង</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transfer->items as $idx => $item)
                        <tr>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 font-mono">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">
                                <span class="font-bold text-slate-900 dark:text-white">{{ $item->medicine?->name }}</span>
                                <span class="block text-[11px] text-slate-400 font-mono">{{ $item->medicine?->code }}</span>
                            </td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 font-mono">{{ $item->sourceBatch?->batch_number ?? '-' }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right font-mono">{{ $item->requested_quantity > 0 ? number_format($item->requested_quantity) : '-' }}</td>
                            <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-right font-mono font-bold text-emerald-600">{{ number_format($item->transferred_quantity) }} {{ $item->medicine?->unit }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($transfer->approvals->isNotEmpty())
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                <div class="font-bold text-slate-700 dark:text-slate-300">ប្រវត្តិការអនុម័ត (Approval Trail):</div>
                @foreach($transfer->approvals as $ap)
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex justify-between">
                    <span>ជំហាន #{{ $ap->step_number }} — <strong>{{ $ap->approver?->name }}</strong> ({{ $ap->decision === 'approved' ? '✓ អនុម័ត' : '✕ បដិសេធ' }}) {{ $ap->comments ? "— {$ap->comments}" : '' }}</span>
                    <span class="font-mono text-slate-400">{{ $ap->decided_at?->format('d/m/Y H:i') }}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
