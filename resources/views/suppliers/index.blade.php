<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                        <x-icon name="box" class="w-3.5 h-3.5" /> {{ __('ម៉ូឌុលទី ៩ (Module 09)') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $suppliers->total() }} {{ __('ក្រុមហ៊ុនផ្គត់ផ្គង់') }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="building" class="w-7 h-7 text-blue-600 dark:text-blue-400 shrink-0" /> <span>{{ __('គ្រប់គ្រងអ្នកផ្គត់ផ្គង់') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Pharmaceutical Suppliers</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('បញ្ជីក្រុមហ៊ុនថ្នាំ ដៃគូផ្គត់ផ្គង់ ព័ត៌មានទំនាក់ទំនង និងប្រវត្តិនៃការនាំចូលថ្នាំ') }}
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                @if(auth()->user()?->hasPermission('suppliers.manage'))
                <a href="{{ route('suppliers.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-electric hover:bg-blue-600 text-white text-xs sm:text-sm font-bold shadow-md shadow-blue-600/20 active:scale-95 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>{{ __('បន្ថែមអ្នកផ្គត់ផ្គង់ថ្មី') }}</span>
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if(session('success'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl flex items-center justify-between gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0"><x-icon name="check" class="w-4 h-4" /></span>
                <p class="text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-800 p-1"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
        @endif

        @if(session('info'))
        <div class="p-4 bg-blue-500/10 border border-blue-500/30 text-blue-800 dark:text-blue-300 rounded-2xl flex items-center justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-blue-500 text-white flex items-center justify-center font-bold text-sm">ℹ</span>
                <p class="text-sm font-semibold">{{ session('info') }}</p>
            </div>
        </div>
        @endif

        <!-- Filter & Search Bar -->
        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm">
            <form method="GET" action="{{ route('suppliers.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                <div class="sm:col-span-8">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ស្វែងរកអ្នកផ្គត់ផ្គង់ (Search)') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400"><x-icon name="search" class="w-4 h-4" /></span>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('ស្វែងរកតាមឈ្មោះ កូដ លេខទូរស័ព្ទ អ៊ីមែល...') }}"
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ស្ថានភាព (Status)') }}</label>
                    <select name="status" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="">{{ __('ទាំងអស់ (All Status)') }}</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>អសកម្ម (Inactive)</option>
                    </select>
                </div>

                <div class="sm:col-span-2 flex items-end gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 dark:hover:bg-slate-100 transition-all flex items-center justify-center gap-1.5">
                        <span>{{ __('ច្រោះ') }}</span>
                    </button>
                    @if(request()->anyFilled(['search', 'status']))
                    <a href="{{ route('suppliers.index') }}" class="py-2.5 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 text-xs font-bold inline-flex items-center justify-center" title="សម្អាត">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Suppliers Table (Rows) -->
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-200 text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4 font-bold">កូដ</th>
                            <th class="py-3.5 px-4 font-bold">ក្រុមហ៊ុនផ្គត់ផ្គង់</th>
                            <th class="py-3.5 px-4 font-bold">អ្នកទំនាក់ទំនង</th>
                            <th class="py-3.5 px-4 font-bold">ទូរស័ព្ទ & អ៊ីមែល</th>
                            <th class="py-3.5 px-4 font-bold text-center">ប័ណ្ណនាំចូល</th>
                            <th class="py-3.5 px-4 font-bold text-center">ចំនួន Batch</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្ថានភាព</th>
                            <th class="py-3.5 px-4 font-bold text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-slate-700 dark:text-slate-200">
                        @forelse($suppliers as $supplier)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">
                                    {{ $supplier->code }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        @if($supplier->logo_url)
                                            <img src="{{ $supplier->logo_url }}" alt="{{ $supplier->name }}" class="w-9 h-9 rounded-xl object-contain bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-0.5 shrink-0">
                                        @else
                                            <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 flex items-center justify-center font-black text-xs shrink-0">
                                                {{ $supplier->initials }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('suppliers.show', $supplier) }}" class="font-bold text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 hover:underline">
                                                {{ $supplier->name }}
                                            </a>
                                            @if($supplier->address)
                                                <div class="text-[11px] text-slate-400 line-clamp-1 mt-0.5 flex items-center gap-1"><x-icon name="map-pin" class="w-3 h-3 shrink-0" /><span>{{ $supplier->address }}</span></div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-medium text-slate-700 dark:text-slate-200">
                                    {{ $supplier->contact_person ?: '-' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ $supplier->phone ?: '-' }}</div>
                                    @if($supplier->email)
                                        <div class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $supplier->email }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 font-extrabold text-slate-800 dark:text-slate-200">
                                        {{ $supplier->receivings_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-lg bg-blue-50 dark:bg-blue-950/60 font-extrabold text-blue-600 dark:text-blue-400">
                                        {{ $supplier->batches_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($supplier->status === 'active')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900/60">
                                            ● សកម្ម
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                            ○ អសកម្ម
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('suppliers.show', $supplier) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="មើលប្រវត្តិផ្គត់ផ្គង់">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        @if(auth()->user()?->isAdmin())
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="កែប្រែ">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-3 text-slate-400"><x-icon name="building" class="w-6 h-6" /></div>
                                    <div class="font-bold text-slate-700 dark:text-slate-200">មិនមានទិន្នន័យអ្នកផ្គត់ផ្គង់</div>
                                    <div class="text-xs mt-1">សូមចុច «បន្ថែមអ្នកផ្គត់ផ្គង់ថ្មី» ដើម្បីបញ្ចូលក្រុមហ៊ុនថ្នាំ</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($suppliers->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $suppliers->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
