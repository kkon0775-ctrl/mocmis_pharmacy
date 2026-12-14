<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('adjustments.show', $adjustment) }}" class="text-xs text-amber-600 dark:text-amber-400 font-bold hover:underline mb-1 inline-flex items-center gap-1">
                    ← ត្រឡប់ទៅប័ណ្ណកែតម្រូវស្តុក
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    កែប្រែប័ណ្ណកែតម្រូវស្តុក #{{ $adjustment->adjustment_number }}
                </h1>
            </div>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-sm font-semibold">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('adjustments.update', $adjustment) }}" method="POST" class="p-5 sm:p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">កាលបរិច្ឆេទ (Date)</label>
                <input type="date" name="adjustment_date" value="{{ old('adjustment_date', $adjustment->adjustment_date?->toDateString()) }}" required
                       class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500/30">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">មូលហេតុ (Reason)</label>
                <select name="reason" required
                        class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500/30">
                    @foreach($reasons as $value => $label)
                        <option value="{{ $value }}" {{ old('reason', $adjustment->reason) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">កំណត់សម្គាល់ (Notes)</label>
                <textarea name="notes" rows="3"
                          class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-amber-500/30">{{ old('notes', $adjustment->notes) }}</textarea>
            </div>

            <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 text-[11px] text-amber-800 dark:text-amber-300 font-semibold">
                កែបានតែព័ត៌មានក្បាលប័ណ្ណ។ ចំនួនរាប់ជាក់ស្តែង និងគម្លាតស្តុកមិនអាចកែបានទេ។
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('adjustments.show', $adjustment) }}" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold">បោះបង់</a>
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold active:scale-95 transition-all">រក្សាទុកការកែប្រែ</button>
            </div>
        </form>

        <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <h2 class="text-sm font-black text-slate-900 dark:text-white mb-3">ថ្នាំក្នុងប័ណ្ណ (មិនអាចកែបាន)</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-150 text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/60 text-[11px] uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 px-3 font-bold">ថ្នាំ</th>
                            <th class="py-2.5 px-3 font-bold">Batch</th>
                            <th class="py-2.5 px-3 font-bold text-center">ស្តុកប្រព័ន្ធ</th>
                            <th class="py-2.5 px-3 font-bold text-center">ស្តុកជាក់ស្តែង</th>
                            <th class="py-2.5 px-3 font-bold text-center">គម្លាត</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($adjustment->items as $item)
                            <tr>
                                <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white">{{ $item->medicine?->name ?? 'N/A' }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-500">{{ $item->batch?->batch_number ?? '-' }}</td>
                                <td class="py-2.5 px-3 text-center">{{ number_format($item->system_quantity) }}</td>
                                <td class="py-2.5 px-3 text-center">{{ number_format($item->physical_quantity) }}</td>
                                <td class="py-2.5 px-3 text-center font-bold {{ $item->difference_quantity > 0 ? 'text-emerald-600' : ($item->difference_quantity < 0 ? 'text-rose-600' : 'text-slate-500') }}">
                                    {{ $item->difference_quantity > 0 ? '+' : '' }}{{ number_format($item->difference_quantity) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">មិនទាន់មានថ្នាំក្នុងប័ណ្ណនេះឡើយ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
