<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-indigo-600 dark:text-indigo-400 font-bold uppercase tracking-wider mb-1">
                    សំណើសុំថ្នាំ (Medicine Requests)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បញ្ជីសំណើសុំថ្នាំប្រចាំត្រីមាស និងសំណើបន្ថែម
                </h1>
            </div>

            @if(auth()->user()?->hasPermission('requests.manage'))
            <a href="{{ route('requests.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all active:scale-95">
                <x-icon name="plus" class="w-4 h-4" />
                <span>បង្កើតសំណើសុំថ្នាំថ្មី</span>
            </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm font-semibold">{{ session('success') }}</div>
        @endif
        @if(session('info'))
        <div class="p-4 bg-blue-500/10 border border-blue-500/30 text-blue-800 dark:text-blue-300 rounded-2xl text-sm font-semibold">{{ session('info') }}</div>
        @endif

        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800">
            <form method="GET" action="{{ route('requests.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="លេខសំណើ, ត្រីមាស..." class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <select name="request_type" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                    <option value="">គ្រប់ប្រភេទសំណើ</option>
                    <option value="quarterly" {{ request('request_type') === 'quarterly' ? 'selected' : '' }}>ប្រចាំត្រីមាស (Quarterly)</option>
                    <option value="additional_shortage" {{ request('request_type') === 'additional_shortage' ? 'selected' : '' }}>បន្ថែមពេលខ្វះស្តុក (Additional)</option>
                </select>
                <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                    <option value="">គ្រប់ស្ថានភាព</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>សេចក្តីព្រាង</option>
                    <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>រង់ចាំអនុម័ត</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>បានអនុម័ត</option>
                    <option value="fulfilled" {{ request('status') === 'fulfilled' ? 'selected' : '' }}>បានបំពេញរួច</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>បានបដិសេធ</option>
                </select>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-bold">ស្វែងរក</button>
                    @if(request()->anyFilled(['search', 'request_type', 'status', 'from_date', 'to_date']))
                        <a href="{{ route('requests.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 text-xs font-bold flex items-center">សម្អាត</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-black uppercase text-slate-400">
                            <th class="py-3.5 px-4">លេខសំណើ</th>
                            <th class="py-3.5 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3.5 px-4">ប្រភេទ / គ្រា</th>
                            <th class="py-3.5 px-4">ឃ្លាំង / ផ្នែក</th>
                            <th class="py-3.5 px-4 text-center">មុខថ្នាំ</th>
                            <th class="py-3.5 px-4 text-center">អាទិភាព</th>
                            <th class="py-3.5 px-4 text-center">ស្ថានភាព</th>
                            <th class="py-3.5 px-4">អ្នកស្នើសុំ</th>
                            <th class="py-3.5 px-4 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($requests as $req)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                <a href="{{ route('requests.show', $req) }}" class="hover:underline">{{ $req->request_number }}</a>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-500">{{ $req->request_date?->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-900 dark:text-white block">{{ $req->type_label }}</span>
                                @if($req->period_label)<span class="text-[11px] text-slate-400">{{ $req->period_label }}</span>@endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-700 dark:text-slate-300">{{ $req->warehouse?->name ?? ($req->department_name ?: '-') }}</td>
                            <td class="py-3.5 px-4 text-center font-mono font-bold">{{ $req->items->count() }} មុខ</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $req->priority_badge['class'] }}">{{ $req->priority_badge['text'] }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $req->status_badge['class'] }}">{{ $req->status_badge['text'] }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-400">{{ $req->requester?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-right">
                                <x-row-actions
                                    :view="route('requests.show', $req)"
                                    :edit="$req->status === 'draft' ? route('requests.edit', $req) : null"
                                    :delete="route('requests.destroy', $req)"
                                    confirm="តើអ្នកប្រាកដថាចង់លុបប័ណ្ណសំណើសុំថ្នាំនេះទេ?"
                                />
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="py-12 text-center text-slate-400">មិនទាន់មានប័ណ្ណសំណើសុំថ្នាំនៅឡើយទេ</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($requests->hasPages())
            <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">{{ $requests->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
