<x-app-layout>
    <x-slot name="header">
        <div>
            <div class="text-xs text-slate-500 font-bold uppercase tracking-wider mb-1">សុវត្ថិភាព និងតម្លាភាព (System Audit Trail)</div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">កំណត់ត្រាសវនកម្មប្រព័ន្ធ (Audit Logs)</h1>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ស្វែងរក User, IP, Action..." class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <select name="module" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                    <option value="">គ្រប់ម៉ូឌុល</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                    @endforeach
                </select>
                <select name="action" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                    <option value="">គ្រប់សកម្មភាព</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold">ច្រោះទិន្នន័យ</button>
                    @if(request()->anyFilled(['search', 'module', 'action', 'user_id', 'from_date', 'to_date']))
                        <a href="{{ route('audit-logs.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 text-xs font-bold flex items-center">សម្អាត</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-black uppercase text-slate-400">
                            <th class="py-3 px-4">ពេលវេលា</th>
                            <th class="py-3 px-4">អ្នកប្រើប្រាស់</th>
                            <th class="py-3 px-4">សកម្មភាព (Action)</th>
                            <th class="py-3 px-4">ម៉ូឌុល (Module)</th>
                            <th class="py-3 px-4">ព័ត៌មានលម្អិត</th>
                            <th class="py-3 px-4">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="py-3 px-4 font-mono text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $log->user->name ?? 'System' }}</td>
                            <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400">{{ $log->action }}</span></td>
                            <td class="py-3 px-4 font-semibold text-slate-700 dark:text-slate-300">{{ $log->module }} @if($log->record_id)#{{ $log->record_id }}@endif</td>
                            <td class="py-3 px-4 font-mono text-[11px] text-slate-500 max-w-md truncate">{{ json_encode($log->new_values ?: $log->old_values, JSON_UNESCAPED_UNICODE) }}</td>
                            <td class="py-3 px-4 font-mono text-slate-400">{{ $log->ip_address ?: '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="py-12 text-center text-slate-400">មិនទាន់មានកំណត់ត្រាសវនកម្មឡើយ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
            <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
