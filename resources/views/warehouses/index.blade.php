<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-teal-600 dark:text-teal-400 font-bold uppercase tracking-wider mb-1">
                    គ្រប់គ្រងឃ្លាំងឱសថ (Warehouse Management)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បញ្ជីឃ្លាំង និងតំបន់ចែកចាយឱសថ (Warehouses & Distribution Areas)
                </h1>
            </div>

            <a href="{{ route('warehouses.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all active:scale-95">
                <x-icon name="plus" class="w-4 h-4" />
                <span>បង្កើតឃ្លាំងថ្មី</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm font-semibold">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl text-sm font-semibold">{{ session('error') }}</div>
        @endif

        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <form method="GET" action="{{ route('warehouses.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ស្វែងរកតាមកូដ ឈ្មោះ ឬទីតាំង..."
                       class="px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                <select name="type" class="px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    <option value="">គ្រប់ប្រភេទឃ្លាំង</option>
                    @foreach(\App\Models\Warehouse::TYPE_LABELS as $tKey => $tLabel)
                        <option value="{{ $tKey }}" {{ request('type') === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold">ស្វែងរក</button>
                    @if(request()->anyFilled(['search', 'type']))
                        <a href="{{ route('warehouses.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 text-xs font-bold flex items-center">សម្អាត</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-175 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-black uppercase text-slate-400">
                            <th class="py-3.5 px-4">កូដ</th>
                            <th class="py-3.5 px-4">ឈ្មោះឃ្លាំង</th>
                            <th class="py-3.5 px-4">ប្រភេទ</th>
                            <th class="py-3.5 px-4">ទីតាំង</th>
                            <th class="py-3.5 px-4 text-right">បរិមាណស្តុកសរុប</th>
                            <th class="py-3.5 px-4 text-center">ស្ថានភាព</th>
                            <th class="py-3.5 px-4 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($warehouses as $wh)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono font-bold text-teal-600 dark:text-teal-400">{{ $wh->code }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900 dark:text-white">{{ $wh->name }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $wh->type === 'main' ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-400' : 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/60 dark:text-purple-400' }}">
                                    {{ $wh->type_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-400">{{ $wh->location ?: '-' }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-slate-900 dark:text-white">{{ number_format($wh->total_stock ?? 0) }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $wh->is_active ? 'bg-emerald-500/10 text-emerald-600' : 'bg-slate-500/10 text-slate-500' }}">
                                    {{ $wh->is_active ? 'សកម្ម' : 'អសកម្ម' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if(auth()->user()?->isAdmin())
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('warehouses.edit', $wh) }}" title="កែប្រែ" class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-slate-100 dark:hover:bg-slate-800">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <form action="{{ route('warehouses.toggle-active', $wh) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-bold hover:bg-slate-200">
                                            {{ $wh->is_active ? 'ផ្អាក' : 'បើកវិញ' }}
                                        </button>
                                    </form>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="py-12 text-center text-slate-400">មិនទាន់មានទិន្នន័យឃ្លាំងឡើយ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($warehouses->hasPages())
            <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">{{ $warehouses->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
