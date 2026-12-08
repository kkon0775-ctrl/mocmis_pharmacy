<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('roles.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីតួនាទី') }}</a>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="shield" class="w-7 h-7 text-purple-600 dark:text-purple-400 shrink-0" /> <span>{{ __('កំណត់សិទ្ធិអនុញ្ញាត') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-purple-600 dark:text-purple-400 hidden md:inline">{{ $role->display_name_km }}</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('ជ្រើសរើសសកម្មភាព និងម៉ូឌុលដែលតួនាទីនេះត្រូវបានអនុញ្ញាតឱ្យចូលប្រើប្រាស់') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">

        <!-- Role Overview Banner -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20">
                    <x-icon name="shield" class="w-6 h-6" />
                </div>
                <div>
                    <h3 class="font-bold text-base text-slate-900 dark:text-white">{{ $role->display_name_km }}</h3>
                    <p class="text-xs text-slate-500 font-mono">{{ $role->name }} • {{ $role->description }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                @if($role->users->isNotEmpty())
                    <div class="flex -space-x-2 overflow-hidden">
                        @foreach($role->users->take(5) as $u)
                            <img src="{{ $u->profile_photo_url }}" alt="{{ $u->name }}" title="{{ $u->name }}"
                                 class="inline-block h-8 w-8 rounded-full ring-2 ring-white dark:ring-slate-900 object-cover bg-white">
                        @endforeach
                    </div>
                @endif
                <div class="text-xs text-slate-400">
                    បុគ្គលិកដែលមានតួនាទីនេះ៖ <strong class="text-slate-900 dark:text-white font-mono">{{ $role->users->count() }} នាក់</strong>
                </div>
            </div>
        </div>

        <!-- Permissions Form -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <form action="{{ route('roles.update', $role) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                @php
                    $rolePermissionIds = $role->permissions->pluck('id')->toArray();
                @endphp

                <div class="space-y-6">
                    @foreach($permissions as $group => $items)
                    <div class="p-5 rounded-2xl border border-slate-200/70 dark:border-slate-700/70 bg-slate-50/50 dark:bg-slate-800/30 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-200/60 dark:border-slate-700/60 pb-3">
                            <div>
                                <h4 class="text-xs font-black uppercase tracking-wider text-purple-700 dark:text-purple-400">
                                    {{ ucfirst($group) }} Permissions
                                </h4>
                                <p class="text-[11px] text-slate-400">សិទ្ធិពាក់ព័ន្ធនឹងក្រុម {{ $group }}</p>
                            </div>
                            <button type="button" onclick="toggleGroup('{{ $group }}')"
                                    class="text-[11px] font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                ជ្រើសរើសទាំងអស់ (Toggle All)
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($items as $item)
                            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-purple-300 dark:hover:border-purple-600 cursor-pointer transition-all shadow-2xs">
                                <input type="checkbox" name="permission_ids[]" value="{{ $item->id }}"
                                       data-group="{{ $group }}"
                                       {{ in_array($item->id, old('permission_ids', $rolePermissionIds)) ? 'checked' : '' }}
                                       class="mt-1 w-4 h-4 rounded text-purple-600 focus:ring-purple-500 border-slate-300 dark:border-slate-600">
                                <div class="text-xs">
                                    <span class="font-bold text-slate-900 dark:text-white block">{{ $item->display_name_km }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono block mt-0.5">{{ $item->name }}</span>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                    <a href="{{ route('roles.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-200 transition-all">
                        {{ __('បោះបង់') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-sm font-bold shadow-md shadow-purple-600/20 active:scale-95 transition-all">
                        {{ __('រក្សាទុកសិទ្ធិអនុញ្ញាត') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleGroup(groupName) {
            const checkboxes = document.querySelectorAll(`input[data-group="${groupName}"]`);
            if (checkboxes.length === 0) return;
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => cb.checked = !allChecked);
        }
    </script>
</x-app-layout>
