<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-blue-600 dark:text-blue-400 font-bold uppercase tracking-wider mb-1">
                    គ្រប់គ្រងថ្នាំ (Medicine Management)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    បញ្ជីថ្នាំ និងផលិតផលវេជ្ជសាស្ត្រ
                </h1>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                @if(auth()->user()?->hasPermission('categories.manage'))
                <a href="{{ route('categories.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all">
                    <x-icon name="clipboard-list" class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                    <span>{{ __('គ្រប់គ្រងប្រភេទថ្នាំ') }}</span>
                </a>
                @endif
                @if(auth()->user()?->hasPermission('medicines.create'))
                <a href="{{ route('medicines.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>{{ __('បង្កើតថ្នាំថ្មី') }}</span>
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Search & Filter Bar -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <form action="{{ route('medicines.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                
                <!-- Keyword Search -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្វែងរក (Search)</label>
                    <div class="relative">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="ឈ្មោះ, កូដ, Generic..."
                            class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                        >
                    </div>
                </div>

                <!-- Category Filter -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ប្រភេទថ្នាំ (Category)</label>
                    <select name="category_id" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        <option value="">-- គ្រប់ប្រភេទទាំងអស់ --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្ថានភាព (Status)</label>
                    <select name="status" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                        <option value="">-- ស្ថានភាពទាំងអស់ --</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>អសកម្ម (Inactive)</option>
                    </select>
                </div>

                <!-- Submit / Reset Buttons -->
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                        {{ __('ស្វែងរក') }}
                    </button>
                    <a href="{{ route('medicines.index') }}" class="py-2 px-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs rounded-xl transition-colors">
                        {{ __('សម្អាត') }}
                    </a>
                </div>

            </form>
        </div>

        <!-- Medicines Table / Grid -->
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4 font-bold">កូដថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">ឈ្មោះថ្នាំ & Generic</th>
                            <th class="py-3.5 px-4 font-bold">ប្រភេទ</th>
                            <th class="py-3.5 px-4 font-bold">ទម្រង់ & កម្រិត</th>
                            <th class="py-3.5 px-4 font-bold">ឯកតារាប់</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្តុកអប្បបរមា</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្តុកជាក់ស្តែង</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្ថានភាពស្តុក</th>
                            <th class="py-3.5 px-4 font-bold text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-slate-700 dark:text-slate-200">
                        @forelse($medicines as $med)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">
                                    {{ $med->code }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <a href="{{ route('medicines.show', $med) }}" class="font-bold text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 hover:underline">
                                        {{ $med->name }}
                                    </a>
                                    @if($med->generic_name)
                                        <div class="text-[11px] text-slate-400 italic">{{ $med->generic_name }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-block px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                        {{ $med->category?->name ?? 'N/A' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div>{{ $med->dosage_form ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $med->strength ?? '' }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-medium">
                                    {{ $med->unit }}
                                </td>
                                <td class="py-3.5 px-4 text-center font-bold text-slate-500">
                                    {{ $med->min_stock_level }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="font-extrabold text-sm {{ $med->total_stock == 0 ? 'text-rose-600' : ($med->total_stock <= $med->min_stock_level ? 'text-amber-600' : 'text-emerald-600') }}">
                                        {{ number_format($med->total_stock) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($med->stock_status === 'out_of_stock')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border border-rose-200 dark:border-rose-900/60">
                                            អស់ពីស្តុក
                                        </span>
                                    @elseif($med->stock_status === 'low_stock')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-400 border border-amber-200 dark:border-amber-900/60">
                                            ស្តុកទាប
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/60">
                                            មានក្នុងស្តុក
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('medicines.show', $med) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="មើលលម្អិត">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        @if(auth()->user()?->isAdmin() && auth()->user()?->hasPermission('medicines.edit'))
                                        <a href="{{ route('medicines.edit', $med) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="កែប្រែ">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-400">
                                    ពុំមានទិន្នន័យថ្នាំត្រូវនឹងលក្ខខណ្ឌស្វែងរកឡើយ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($medicines->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $medicines->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
