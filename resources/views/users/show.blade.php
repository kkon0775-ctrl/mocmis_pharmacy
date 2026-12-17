<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('users.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីអ្នកប្រើប្រាស់') }}</a>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="eye" class="w-6 h-6 text-blue-600 dark:text-blue-400 shrink-0" />
                    <span>{{ __('ព័ត៌មានលម្អិតគណនីបុគ្គលិក') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">{{ $user->name }}</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('មើលព័ត៌មានគណនី តួនាទី ផ្នែកទទួលបន្ទុក និងស្ថានភាពដំណើរការ') }}
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-violet-600/20 active:scale-95 transition-all">
                    <x-icon name="user-pen" class="w-4 h-4" />
                    <span>{{ __('កែប្រែគណនី') }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Account summary -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <img src="{{ $user->profile_photo_url }}" alt="{{ __('រូបថត Profile របស់') }} {{ $user->name }}"
                     class="w-20 h-20 rounded-2xl object-cover border border-slate-200 dark:border-slate-700">
                <div class="flex-1 min-w-0">
                    <div class="font-black text-lg text-slate-900 dark:text-white truncate">{{ $user->name }}</div>
                    <div class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $user->employee_id_label }} · {{ $user->username }}</div>
                    @if($user->job_title)
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $user->job_title }}</div>
                    @endif
                </div>

                @php($accountStatus = $user->accountStatus())
                @if($accountStatus === \App\Models\User::ACCOUNT_ACTIVE)
                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                        <x-icon name="circle-check" class="w-4 h-4" />
                        សកម្ម (Active)
                    </span>
                @elseif($accountStatus === \App\Models\User::ACCOUNT_SUSPENDED)
                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                        <x-icon name="user-x" class="w-4 h-4" />
                        ផ្អាកដំណើរការ (Suspended)
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                        <x-icon name="clock" class="w-4 h-4" />
                        រង់ចាំការអនុម័ត (Pending Approval)
                    </span>
                @endif
            </div>
        </div>

        <!-- Details -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-4">{{ __('ព័ត៌មានគណនី (Account Details)') }}</h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('ឈ្មោះពេញ (Full Name)') }}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white mt-0.5">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('លេខសម្គាល់បុគ្គលិក (Employee ID)') }}</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white mt-0.5">{{ $user->employee_id_label }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('មុខតំណែង (Job Position)') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $user->job_title ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('ឈ្មោះគណនី (Username)') }}</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white mt-0.5">{{ $user->username }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('អ៊ីមែល (Email)') }}</dt>
                    <dd class="font-mono text-slate-800 dark:text-slate-200 mt-0.5 break-all">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('លេខទូរស័ព្ទ (Phone)') }}</dt>
                    <dd class="font-mono text-slate-800 dark:text-slate-200 mt-0.5">{{ $user->phone_number ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('ភេទ (Gender)') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $user->gender_label }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('ថ្ងៃខែឆ្នាំកំណើត (Date of Birth)') }}</dt>
                    <dd class="font-mono text-slate-800 dark:text-slate-200 mt-0.5">{{ $user->date_of_birth?->format('d/m/Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('ផ្នែកទទួលបន្ទុក (Department)') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $user->department?->name ?? __('គ្មានផ្នែក (No department)') }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('តួនាទី (Roles)') }}</dt>
                    <dd class="flex flex-wrap gap-1 mt-1">
                        @forelse($user->roles as $role)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-violet-500/10 text-violet-700 dark:text-violet-300 border border-violet-500/20">
                                {{ $role->display_name_km ?: $role->name }}
                            </span>
                        @empty
                            <span class="text-slate-400 text-[11px]">{{ __('គ្មានតួនាទី') }}</span>
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('កាលបរិច្ឆេទចុះឈ្មោះ (Registration Date)') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('ស្ថានភាពគណនី (Account Status)') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 mt-0.5">
                        @if($accountStatus === \App\Models\User::ACCOUNT_ACTIVE)
                            សកម្ម (Active / Approved)
                        @elseif($accountStatus === \App\Models\User::ACCOUNT_SUSPENDED)
                            ផ្អាកដំណើរការ (Suspended)
                        @else
                            រង់ចាំការអនុម័ត (Pending Approval)
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('កាលបរិច្ឆេទអនុម័ត (Approved)') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 mt-0.5">{{ $user->approved_at?->format('Y-m-d H:i') ?? __('មិនទាន់អនុម័ត (Not approved yet)') }}</dd>
                </div>
                @if($user->suspended_at)
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('កាលបរិច្ឆេទផ្អាក (Suspended)') }}</dt>
                    <dd class="text-amber-700 dark:text-amber-400 font-semibold mt-0.5">{{ $user->suspended_at->format('Y-m-d H:i') }}</dd>
                </div>
                @endif
            </dl>
        </div>

        <!-- Recent account activity -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-4">{{ __('សកម្មភាពថ្មីៗ (Recent Activity)') }}</h3>
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-125 text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-2.5 pr-4">{{ __('សកម្មភាព (Action)') }}</th>
                            <th class="py-2.5 pr-4">{{ __('ម៉ូឌុល (Module)') }}</th>
                            <th class="py-2.5 text-right">{{ __('ពេលវេលា (Time)') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($auditLogs as $log)
                        <tr>
                            <td class="py-2.5 pr-4 font-mono font-bold text-slate-700 dark:text-slate-300">{{ $log->action }}</td>
                            <td class="py-2.5 pr-4 text-slate-500 dark:text-slate-400">{{ $log->module }}</td>
                            <td class="py-2.5 text-right text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-slate-400">{{ __('មិនទាន់មានសកម្មភាពឡើយ') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
