<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-500/10 text-violet-600 dark:text-violet-400 border border-violet-500/20">
                        <x-icon name="users" class="w-3.5 h-3.5" /> {{ __('ម៉ូឌុលទី ១២ (Module 12)') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $users->total() }} {{ __('គណនីបុគ្គលិក') }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="users" class="w-7 h-7 text-violet-600 dark:text-violet-400 shrink-0" /> <span>{{ __('គ្រប់គ្រងអ្នកប្រើប្រាស់') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Hospital Pharmacy Staff Management</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('គ្រប់គ្រងគណនីបុគ្គលិកឱសថស្ថាន បង្កើតគណនីថ្មី កំណត់តួនាទី និងបើក/បិទដំណើរការគណនី') }}
                </p>
            </div>

            @if(auth()->user()->isAdmin())
            <div class="flex items-center gap-2.5">
                <a href="{{ route('users.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-violet-600/20 active:scale-95 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>{{ __('បង្កើតគណនីបុគ្គលិកថ្មី') }}</span>
                </a>
                <a href="{{ route('module-access-requests.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold shadow-md shadow-amber-500/20 active:scale-95 transition-all">
                    <span>{{ __('សំណើសុំសិទ្ធិ Module') }}</span>
                </a>
            </div>
            @endif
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

        @if(session('error'))
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl flex items-center justify-between gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0"><x-icon name="x" class="w-4 h-4" /></span>
                <p class="text-sm font-semibold">{{ session('error') }}</p>
            </div>
            <button type="button" @click="show = false" class="text-rose-500 hover:text-rose-800 p-1"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
        @endif

        <!-- Filter Bar -->
        <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm">
            <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                <div class="sm:col-span-5">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ស្វែងរក (Search)') }}</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('ស្វែងរកតាមឈ្មោះ Username អ៊ីមែល ទូរស័ព្ទ...') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('តួនាទី (Role)') }}</label>
                    <select name="role" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                        <option value="">{{ __('តួនាទីទាំងអស់ (All Roles)') }}</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}" {{ request('role') == $r->name ? 'selected' : '' }}>
                                {{ $r->display_name_km }} ({{ $r->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('ស្ថានភាព (Status)') }}</label>
                    <select name="is_active" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                        <option value="">{{ __('ទាំងអស់ (All)') }}</option>
                        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>សកម្ម (Active)</option>
                        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>ផ្អាកដំណើរការ (Inactive)</option>
                    </select>
                </div>

                <div class="sm:col-span-2 flex items-end gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 transition-all flex items-center justify-center gap-1.5">
                        <span>{{ __('ច្រោះ') }}</span>
                    </button>
                    @if(request()->anyFilled(['search', 'role', 'is_active']))
                    <a href="{{ route('users.index') }}" class="py-2.5 px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 text-xs font-bold inline-flex items-center justify-center" title="សម្អាត">
                        <x-icon name="x" class="w-4 h-4" />
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-175 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3.5 px-4">បុគ្គលិក</th>
                            <th class="py-3.5 px-4">ឈ្មោះគណនី (Username)</th>
                            <th class="py-3.5 px-4">អ៊ីមែល & ទូរស័ព្ទ</th>
                            <th class="py-3.5 px-4">តួនាទីក្នុងប្រព័ន្ធ</th>
                            <th class="py-3.5 px-4 text-center">ស្ថានភាព</th>
                            <th class="py-3.5 px-4 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($users as $user)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                                         class="w-10 h-10 rounded-xl object-cover border border-slate-200 dark:border-slate-700">
                                    <div>
                                        <div class="font-bold text-slate-900 dark:text-white text-sm">
                                            {{ $user->name }}
                                            @if($user->id === auth()->id())
                                                <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 font-bold ml-1">គណនីអ្នក</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400">ID: #OMH-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-700 dark:text-slate-300">
                                {{ $user->username }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-mono text-slate-800 dark:text-slate-200">{{ $user->email }}</div>
                                <div class="font-mono text-[11px] text-slate-400 mt-0.5">{{ $user->phone_number ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($user->roles as $role)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-violet-500/10 text-violet-700 dark:text-violet-300 border border-violet-500/20">
                                            {{ $role->display_name_km }}
                                        </span>
                                    @empty
                                        <span class="text-slate-400 text-[11px]">គ្មានតួនាទី</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($user->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                                        ● សកម្ម (Active)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">
                                        ○ ផ្អាក (Inactive)
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('users.show', $user) }}" class="p-1.5 rounded-lg bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 hover:bg-blue-200 dark:hover:bg-blue-900/50 inline-flex items-center justify-center" title="មើលព័ត៌មាន">
                                        <x-icon name="eye" class="w-4 h-4" />
                                    </a>
                                    @if($user->id !== auth()->id())
                                    <form action="{{ route('users.toggle-active', $user) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $user->is_active ? 'bg-amber-500/10 text-amber-700 dark:text-amber-400 hover:bg-amber-500/20' : 'bg-emerald-500/10 text-emerald-600 hover:bg-emerald-500/20' }}"
                                                title="{{ $user->is_active ? 'ផ្អាកដំណើរការ' : 'បើកដំណើរការឡើងវិញ' }}">
                                            {{ $user->is_active ? '⏸️ ផ្អាក' : '▶️ បើក' }}
                                        </button>
                                    </form>
                                    @endif

                                    <a href="{{ route('users.edit', $user) }}" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 inline-flex items-center justify-center" title="កែប្រែ">
                                        <x-icon name="pencil" class="w-4 h-4" />
                                    </a>
                                    @if($user->id !== auth()->id())
                                    <form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('តើអ្នកពិតជាចង់លុបគណនីនេះមែនទេ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 hover:bg-rose-200 dark:hover:bg-rose-900/50 inline-flex items-center justify-center" title="លុប">
                                            <x-icon name="trash" class="w-4 h-4" />
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                មិនមានគណនីបុគ្គលិកត្រូវនឹងលក្ខខណ្ឌស្វែងរកឡើយ
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
            <div class="p-4 border-t border-slate-200/80 dark:border-slate-800/80">
                {{ $users->links() }}
            </div>
            @endif
        </div>

    </div>
</x-app-layout>
