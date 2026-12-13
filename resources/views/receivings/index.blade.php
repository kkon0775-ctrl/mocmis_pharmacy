<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-emerald-600 dark:text-emerald-400 font-bold uppercase tracking-wider mb-1">
                    ប្រតិបត្តិការឃ្លាំង (Warehouse Inbound)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    ទទួលថ្នាំចូលឃ្លាំង (Stock Receiving)
                </h1>
            </div>

            <a href="{{ route('receivings.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>{{ __('+ បង្កើតប័ណ្ណទទួលចូល') }}</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Search & Filter Bar -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <form action="{{ route('receivings.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្វែងរក (Search)</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="លេខប័ណ្ណ, វិក្កយបត្រ, អ្នកផ្គត់ផ្គង់..."
                        class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                    >
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">អ្នកផ្គត់ផ្គង់ (Supplier)</label>
                    <select name="supplier_id" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                        <option value="">-- គ្រប់អ្នកផ្គត់ផ្គង់ --</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                                {{ $sup->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ប្រភេទថ្នាំ / ជំងឺ (Category)</label>
                    <select name="category_id" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                        <option value="">-- គ្រប់ប្រភេទទាំងអស់ --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ចាប់ពីថ្ងៃ (From Date)</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ request('from_date') }}"
                        class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                    >
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                        {{ __('ស្វែងរក') }}
                    </button>
                    <a href="{{ route('receivings.index') }}" class="py-2 px-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs rounded-xl transition-colors">
                        {{ __('សម្អាត') }}
                    </a>
                </div>
            </form>
        </div>

        <!-- Receivings List Table -->
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4 font-bold">លេខប័ណ្ណទទួល</th>
                            <th class="py-3.5 px-4 font-bold">កាលបរិច្ឆេទ</th>
                            <th class="py-3.5 px-4 font-bold">អ្នកផ្គត់ផ្គង់</th>
                            <th class="py-3.5 px-4 font-bold">ថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">ជំងឺ</th>
                            <th class="py-3.5 px-4 font-bold">លេខវិក្កយបត្រយោង</th>
                            <th class="py-3.5 px-4 font-bold text-center">ចំនួនមុខថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold text-right">ទឹកប្រាក់សរុប</th>
                            <th class="py-3.5 px-4 font-bold">អ្នកទទួលខុសត្រូវ</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្ថានភាព</th>
                            <th class="py-3.5 px-4 font-bold text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($receivings as $rec)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="py-3.5 px-4 font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                    <a href="{{ route('receivings.show', $rec) }}" class="hover:underline">
                                        {{ $rec->receiving_number }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 font-medium">
                                    {{ $rec->receiving_date->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-4 font-bold text-slate-900 dark:text-white">
                                    {{ $rec->supplier->name }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @php
                                        $medNames = $rec->items->pluck('medicine.name')->filter()->unique();
                                    @endphp
                                    @if($medNames->isNotEmpty())
                                        <div class="flex items-center gap-1.5">
                                            @foreach($medNames->take(2) as $mName)
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 text-[11px] font-semibold whitespace-nowrap" title="{{ $mName }}">
                                                    {{ $mName }}
                                                </span>
                                            @endforeach
                                            @if($medNames->count() > 2)
                                                <span class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[10px] text-slate-600 dark:text-slate-300 font-bold" title="{{ $medNames->implode(', ') }}">+{{ $medNames->count() - 2 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    @php
                                        $diseases = $rec->items->map(fn ($it) => $it->medicine?->disease_indication)->filter()->unique();
                                    @endphp
                                    @if($diseases->isNotEmpty())
                                        <div class="flex items-center gap-1.5">
                                            @foreach($diseases->take(2) as $dName)
                                                <span class="px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold border border-indigo-200/70 dark:border-indigo-800 whitespace-nowrap" title="{{ $dName }}">
                                                    {{ $dName }}
                                                </span>
                                            @endforeach
                                            @if($diseases->count() > 2)
                                                <span class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[10px] text-slate-600 dark:text-slate-300 font-bold" title="{{ $diseases->implode(' | ') }}">+{{ $diseases->count() - 2 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-500">
                                    {{ $rec->invoice_bill_number ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="font-bold px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        {{ $rec->items->count() }} មុខ
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                    ${{ number_format($rec->total_amount, 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $rec->receiver?->name ?? 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                        បានទទួលរួចរាល់
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('receivings.show', $rec) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold transition-colors">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>មើលប័ណ្ណ</span>
                                    </a>
                                    @if($rec->canBeEditedBy(auth()->user()))
                                        <a href="{{ route('receivings.edit', $rec) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-amber-50 dark:bg-amber-950/30 hover:bg-amber-100 dark:hover:bg-amber-900/40 text-amber-700 dark:text-amber-300 rounded-lg text-xs font-semibold transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>កែប្រែ</span>
                                        </a>
                                    @endif
                                    @if($rec->canBeDeletedBy(auth()->user()))
                                        <form action="{{ route('receivings.destroy', $rec) }}" method="POST" class="inline" onsubmit="return confirm('តើអ្នកប្រាកដថាចង់លុបប័ណ្ណនេះមែនទេ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1 bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>លុប</span>
                                            </button>
                                        </form>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="py-12 text-center text-slate-400">
                                    ពុំមានទិន្នន័យប័ណ្ណទទួលថ្នាំចូលត្រូវនឹងការស្វែងរកឡើយ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($receivings->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $receivings->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
