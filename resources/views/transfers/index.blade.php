<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-purple-600 dark:text-purple-400 font-bold uppercase tracking-wider mb-1">
                    ការផ្ទេរថ្នាំរវាងឃ្លាំង (Stock Transfers)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បញ្ជីការផ្ទេរថ្នាំរវាងឃ្លាំងធំ និងឃ្លាំងរង
                </h1>
            </div>
            @if(auth()->user()?->hasPermission('transfers.manage'))
            <a href="{{ route('transfers.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs">
                <x-icon name="plus" class="w-4 h-4" />
                <span>បង្កើតប័ណ្ណផ្ទេរថ្នាំថ្មី</span>
            </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))<div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm font-semibold">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl text-sm font-semibold">{{ session('error') }}</div>@endif

        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800">
            <form method="GET" action="{{ route('transfers.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="លេខប័ណ្ណផ្ទេរ..." class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <select name="warehouse_id" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                    <option value="">គ្រប់ឃ្លាំង</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                    <option value="">គ្រប់ស្ថានភាព</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>រង់ចាំអនុម័ត</option>
                    <option value="partially_approved" {{ request('status') === 'partially_approved' ? 'selected' : '' }}>អនុម័តមួយផ្នែក</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>បានផ្ទេររួចរាល់</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>បានបដិសេធ</option>
                </select>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold">ស្វែងរក</button>
                    @if(request()->anyFilled(['search', 'warehouse_id', 'status', 'from_date']))
                        <a href="{{ route('transfers.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 text-xs font-bold flex items-center">សម្អាត</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-black uppercase text-slate-400">
                            <th class="py-3.5 px-4">លេខផ្ទេរ</th>
                            <th class="py-3.5 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3.5 px-4">ពីឃ្លាំងប្រភព</th>
                            <th class="py-3.5 px-4">ទៅឃ្លាំងគោលដៅ</th>
                            <th class="py-3.5 px-4 text-center">មុខថ្នាំ</th>
                            <th class="py-3.5 px-4 text-center">ការអនុម័ត</th>
                            <th class="py-3.5 px-4 text-center">ស្ថានភាព</th>
                            <th class="py-3.5 px-4 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($transfers as $tr)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono font-bold text-purple-600 dark:text-purple-400">
                                <a href="{{ route('transfers.show', $tr) }}" class="hover:underline">{{ $tr->transfer_number }}</a>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-500">{{ $tr->transfer_date?->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-800 dark:text-slate-200">{{ $tr->sourceWarehouse?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4 font-semibold text-teal-700 dark:text-teal-400">{{ $tr->destinationWarehouse?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-center font-mono font-bold">{{ $tr->items->where('requested_quantity', '>', 0)->count() }} មុខ</td>
                            <td class="py-3.5 px-4 text-center font-mono font-bold">{{ $tr->approved_count }} / {{ $tr->required_approvals }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $tr->status_badge['class'] }}">{{ $tr->status_badge['text'] }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <x-row-actions
                                    :view="route('transfers.show', $tr)"
                                    :edit="$tr->status !== 'completed' ? route('transfers.edit', $tr) : null"
                                    :delete="route('transfers.destroy', $tr)"
                                    confirm="តើអ្នកប្រាកដថាចង់លុបប័ណ្ណផ្ទេរនេះទេ? ស្តុកនឹងត្រូវបង្វិលត្រឡប់វិញ។"
                                />
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="py-12 text-center text-slate-400">មិនទាន់មានប្រតិបត្តិការផ្ទេរថ្នាំរវាងឃ្លាំងឡើយ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transfers->hasPages())
            <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">{{ $transfers->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
