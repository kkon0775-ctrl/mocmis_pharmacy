<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-blue-600 dark:text-blue-400 font-bold uppercase tracking-wider mb-1">
                    ប្រតិបត្តិការឃ្លាំង (Warehouse Outbound)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បញ្ចេញថ្នាំ និងចែកចាយ (Stock Issuing)
                </h1>
            </div>

            <a href="{{ route('issuings.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>{{ __('+ បង្កើតប័ណ្ណបញ្ចេញថ្នាំ') }}</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Search & Filter Bar -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <form action="{{ route('issuings.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្វែងរក (Search)</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="លេខប័ណ្ណ, ផ្នែកទទួល, គោលបំណង..."
                        class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                    >
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ផ្នែកទទួល (Department)</label>
                    <select name="department" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        <option value="">-- គ្រប់ផ្នែកទាំងអស់ --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" {{ request('department') === $dept ? 'selected' : '' }}>
                                {{ $dept }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ប្រភេទជំងឺ / ថ្នាំ (Category)</label>
                    <select name="category_id" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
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
                        class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                    >
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                        {{ __('ស្វែងរក') }}
                    </button>
                    <a href="{{ route('issuings.index') }}" class="py-2 px-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs rounded-xl transition-colors">
                        {{ __('សម្អាត') }}
                    </a>
                </div>
            </form>
        </div>

        <!-- Issuings List Table -->
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4 font-bold">លេខប័ណ្ណបញ្ចេញ</th>
                            <th class="py-3.5 px-4 font-bold">កាលបរិច្ឆេទ</th>
                            <th class="py-3.5 px-4 font-bold">ផ្នែក/អគារទទួល</th>
                            <th class="py-3.5 px-4 font-bold">ថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">ជំងឺ</th>
                            <th class="py-3.5 px-4 font-bold">គោលបំណង</th>
                            <th class="py-3.5 px-4 font-bold text-center">ចំនួនមុខថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold text-center">បរិមាណសរុប</th>
                            <th class="py-3.5 px-4 font-bold">អ្នកបញ្ចេញ</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្ថានភាព</th>
                            <th class="py-3.5 px-4 font-bold text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($issuings as $iss)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="py-3.5 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">
                                    <a href="{{ route('issuings.show', $iss) }}" class="hover:underline">
                                        {{ $iss->issuing_number }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 font-medium">
                                    {{ $iss->issuing_date->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-4 font-bold text-slate-900 dark:text-white">
                                    {{ $iss->receiving_department }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @php
                                        $medNames = $iss->items->pluck('medicine.name')->filter()->unique();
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
                                        $diseases = $iss->items->map(fn ($it) => $it->medicine?->disease_indication)->filter()->unique();
                                    @endphp
                                    @if($diseases->isNotEmpty())
                                        <div class="flex items-center gap-1.5">
                                            @foreach($diseases->take(2) as $dName)
                                                <span class="px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-[11px] font-semibold border border-blue-200/70 dark:border-blue-800 whitespace-nowrap" title="{{ $dName }}">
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
                                <td class="py-3.5 px-4 text-slate-500 text-[11px]">
                                    {{ $iss->purpose ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="font-bold px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        {{ $iss->items->count() }} មុខ
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold text-slate-800 dark:text-slate-200">
                                    {{ number_format($iss->items->sum('quantity')) }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $iss->issuer?->name ?? 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                                        បានបញ្ចេញរួចរាល់
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="{{ route('issuings.show', $iss) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold transition-colors">
                                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>មើលប័ណ្ណ</span>
                                    </a>
                                     @if(auth()->user()?->isAdmin() && $iss->status !== 'cancelled')
                                     <form action="{{ route('issuings.cancel', $iss) }}" method="POST" class="inline" onsubmit="return confirm('បោះបង់ប័ណ្ណនេះ? ប្រព័ន្ធនឹងរក្សាប្រវត្តិទិន្នន័យ។')">
                                         @csrf
                                         <button type="submit" class="inline-flex items-center gap-1 px-3 py-1 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 text-rose-700 dark:text-rose-300 rounded-lg text-xs font-semibold transition-colors">លុប/បោះបង់</button>
                                     </form>
                                     @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="py-12 text-center text-slate-400">
                                    ពុំមានទិន្នន័យប័ណ្ណបញ្ចេញថ្នាំត្រូវនឹងការស្វែងរកឡើយ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($issuings->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $issuings->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
