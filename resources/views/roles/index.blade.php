<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                        <x-icon name="shield" class="w-3.5 h-3.5" /> {{ __('ម៉ូឌុលទី ១៣ (Module 13)') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $roles->count() }} {{ __('តួនាទីស្តង់ដារ') }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="shield" class="w-7 h-7 text-purple-600 dark:text-purple-400 shrink-0" /> <span>{{ __('តួនាទី និងសិទ្ធិអនុញ្ញាត') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Roles & Granular Permissions (RBAC)</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('កំណត់សិទ្ធិអនុញ្ញាតសម្រាប់មុខតំណែងនីមួយៗក្នុងការគ្រប់គ្រងឃ្លាំងឱសថស្ថានមន្ទីរពេទ្យ') }}
                </p>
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

        <!-- Roles Grid Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($roles as $role)
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-5 shadow-sm hover:shadow-md hover:border-purple-300 dark:hover:border-purple-700 transition-all flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20">
                                <x-icon name="shield" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="font-bold text-base text-slate-900 dark:text-white leading-tight">
                                    {{ $role->display_name_km }}
                                </h3>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="font-mono text-xs font-semibold text-slate-400">{{ $role->name }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">
                                        {{ $role->users_count }} នាក់
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="text-xs text-slate-600 dark:text-slate-400">
                        {{ $role->description ?: 'តួនាទីទទួលខុសត្រូវក្នុងប្រព័ន្ធឃ្លាំងឱសថស្ថាន OMCMIS' }}
                    </p>

                    <!-- Permissions Count Pill & Staff Avatars -->
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 flex items-center justify-between text-xs gap-2">
                        <span class="text-slate-500 font-medium">សិទ្ធិអនុញ្ញាតដែលបានបើក៖</span>
                        <span class="font-mono font-bold text-purple-600 dark:text-purple-400 text-sm">
                            {{ $role->permissions_count }} សិទ្ធិ
                        </span>
                    </div>

                    @if($role->users->isNotEmpty())
                        <div class="flex items-center justify-between pt-1">
                            <div class="flex -space-x-2 overflow-hidden">
                                @foreach($role->users->take(5) as $u)
                                    <img src="{{ $u->profile_photo_url }}" alt="{{ $u->name }}" title="{{ $u->name }}"
                                         class="inline-block h-8 w-8 rounded-full ring-2 ring-white dark:ring-slate-900 object-cover bg-white">
                                @endforeach
                                @if($role->users->count() > 5)
                                    <span class="inline-flex items-center justify-center h-8 w-8 rounded-full ring-2 ring-white dark:ring-slate-900 bg-slate-200 dark:bg-slate-700 text-[10px] font-bold text-slate-700 dark:text-slate-200">
                                        +{{ $role->users->count() - 5 }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-500 truncate max-w-35">
                                {{ $role->users->pluck('name')->take(2)->implode(', ') }}{{ $role->users->count() > 2 ? '...' : '' }}
                            </span>
                        </div>
                    @endif
                </div>

                <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400">
                        @if($role->name === 'admin')
                            ⭐ សិទ្ធិពេញលេញលើប្រព័ន្ធ
                        @else
                            កំណត់តាមម៉ូឌុលការងារ
                        @endif
                    </span>
                    @if(auth()->user()?->isAdmin())
                    <div class="flex items-center gap-2">
                        <a href="{{ route('roles.edit', $role) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-50 dark:bg-purple-900/30 text-purple-700 dark:text-purple-300 hover:bg-purple-100 text-xs font-bold transition-all">
                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                            <span>កែប្រែសិទ្ធិ</span>
                            <span>→</span>
                        </a>
                        @if($role->name !== 'admin' && $role->users_count === 0)
                        <form action="{{ route('roles.destroy', $role) }}" method="POST" class="inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from('តើអ្នកប្រាកដថាចង់លុបតួនាទីនេះទេ?') }})">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="លុប" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 hover:bg-rose-100 text-xs font-bold transition-all cursor-pointer">
                                <x-icon name="trash" class="w-3.5 h-3.5" />
                                <span>លុប</span>
                            </button>
                        </form>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        <!-- Master Permissions Matrix Breakdown -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden p-6 space-y-6">
            <div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white">តារាងសិទ្ធិអនុញ្ញាតតាមផ្នែក (Granular Permission Groups)</h3>
                <p class="text-xs text-slate-500 mt-0.5">សិទ្ធិអនុញ្ញាតទាំង ១៤ មុខងារត្រូវបានបែងចែកជា ៥ ក្រុមសំខាន់ៗ</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($permissions as $group => $items)
                <div class="p-4 rounded-xl border border-slate-200/60 dark:border-slate-700/60 bg-slate-50/50 dark:bg-slate-800/40 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">
                            {{ ucfirst($group) }} Management
                        </span>
                        <span class="text-[10px] font-mono font-bold text-slate-400">{{ $items->count() }} សិទ្ធិ</span>
                    </div>
                    <ul class="text-xs space-y-1.5 pt-1">
                        @foreach($items as $item)
                        <li class="flex items-start gap-2">
                            <span class="text-emerald-500 font-bold shrink-0 mt-0.5">✓</span>
                            <div>
                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $item->display_name_km }}</span>
                                <span class="text-[10px] text-slate-400 font-mono block">{{ $item->name }}</span>
                            </div>
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endforeach
            </div>
        </div>

    </div>
</x-app-layout>
