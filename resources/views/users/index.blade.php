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

            <div class="flex items-center gap-2.5">
                <a href="{{ route('users.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-violet-600/20 active:scale-95 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>{{ __('បង្កើតគណនីបុគ្គលិកថ្មី') }}</span>
                </a>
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
                    <select name="status" class="w-full py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                        <option value="">{{ __('ទាំងអស់ (All)') }}</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>រង់ចាំការអនុម័ត (Pending Approval)</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>ផ្អាកដំណើរការ (Suspended)</option>
                    </select>
                </div>

                <div class="sm:col-span-2 flex items-end gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 transition-all flex items-center justify-center gap-1.5">
                        <span>{{ __('ច្រោះ') }}</span>
                    </button>
                    @if(request()->anyFilled(['search', 'role', 'status', 'is_active']))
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
                                    <div class="relative w-11 h-11 rounded-full overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700 bg-gradient-to-br from-slate-400 to-slate-600 flex items-center justify-center text-white font-bold text-sm">
                                        <span class="select-none">{{ strtoupper(mb_substr(trim($user->name), 0, 1)) }}</span>
                                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"
                                             class="absolute inset-0 w-full h-full object-cover"
                                             loading="lazy"
                                             onerror="this.onerror=null;this.style.display='none';">
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 dark:text-white text-sm">
                                            {{ $user->name }}
                                            @if($user->id === auth()->id())
                                                <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 font-bold ml-1">គណនីអ្នក</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $user->employee_id_label }}</div>
                                        @if($user->job_title)
                                            <div class="text-[11px] text-slate-400">{{ $user->job_title }}</div>
                                        @endif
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
                                @php($accountStatus = $user->accountStatus())
                                @if($accountStatus === \App\Models\User::ACCOUNT_ACTIVE)
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                        <x-icon name="circle-check" class="w-3.5 h-3.5" />
                                        សកម្ម (Active)
                                    </span>
                                @elseif($accountStatus === \App\Models\User::ACCOUNT_SUSPENDED)
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                        <x-icon name="user-x" class="w-3.5 h-3.5" />
                                        ផ្អាកដំណើរការ (Suspended)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                        <x-icon name="clock" class="w-3.5 h-3.5" />
                                        រង់ចាំការអនុម័ត (Pending Approval)
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @php($isSelf = $user->id === auth()->id())
                                @php($canManage = auth()->user()?->hasPermission('users.manage') ?? false)
                                <div class="flex items-center justify-end gap-1">
                                    @if($canManage)
                                        @if($accountStatus === \App\Models\User::ACCOUNT_PENDING)
                                            <form action="{{ route('users.approve', $user) }}" method="POST" class="inline"
                                                  data-swal-confirm data-swal-icon="question"
                                                  data-swal-title="Approve Account?"
                                                  data-swal-text="Are you sure you want to approve this account?"
                                                  data-swal-confirm-text="Approve" data-swal-cancel-text="Cancel" data-swal-color="#059669">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 hover:bg-emerald-500/20 active:scale-95 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                                                        title="អនុម័តគណនី (Approve Account)" aria-label="អនុម័តគណនី (Approve Account)">
                                                    <x-icon name="shield-check" class="w-4 h-4" />
                                                </button>
                                            </form>
                                        @elseif($accountStatus === \App\Models\User::ACCOUNT_ACTIVE)
                                            @if(!$isSelf)
                                            <form action="{{ route('users.suspend', $user) }}" method="POST" class="inline"
                                                  data-swal-confirm data-swal-icon="warning"
                                                  data-swal-title="Suspend Account?"
                                                  data-swal-text="Are you sure you want to suspend this account?"
                                                  data-swal-confirm-text="Yes, Suspend" data-swal-cancel-text="Cancel" data-swal-color="#d97706">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 hover:bg-amber-500/20 active:scale-95 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-amber-500/40"
                                                        title="ផ្អាកគណនី (Suspend Account)" aria-label="ផ្អាកគណនី (Suspend Account)">
                                                    <x-icon name="user-x" class="w-4 h-4" />
                                                </button>
                                            </form>
                                            @endif
                                        @else
                                            <form action="{{ route('users.activate', $user) }}" method="POST" class="inline"
                                                  data-swal-confirm data-swal-icon="question"
                                                  data-swal-title="Reactivate Account?"
                                                  data-swal-text="Are you sure you want to reactivate this account?"
                                                  data-swal-confirm-text="Yes, Reactivate" data-swal-cancel-text="Cancel" data-swal-color="#059669">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 hover:bg-emerald-500/20 active:scale-95 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                                                        title="បើកគណនីឡើងវិញ (Activate Account)" aria-label="បើកគណនីឡើងវិញ (Activate Account)">
                                                    <x-icon name="user-check" class="w-4 h-4" />
                                                </button>
                                            </form>
                                        @endif

                                        @if(!$isSelf)
                                        <form action="{{ route('users.reset-password', $user) }}" method="POST" class="inline"
                                              data-swal-confirm data-swal-icon="warning"
                                              data-swal-title="Reset Password?"
                                              data-swal-text="ប្រព័ន្ធនឹងបង្កើតពាក្យសម្ងាត់បណ្តោះអាសន្នថ្មី និងបង្ហាញវាតែម្តង។ តួនាទី ផ្នែក និងស្ថានភាពគណនីនឹងមិនផ្លាស់ប្តូរឡើយ។"
                                              data-swal-confirm-text="Reset" data-swal-cancel-text="Cancel" data-swal-color="#2563eb">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 hover:bg-blue-500/20 active:scale-95 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/40"
                                                    title="កំណត់ពាក្យសម្ងាត់ឡើងវិញ (Reset Password)" aria-label="កំណត់ពាក្យសម្ងាត់ឡើងវិញ (Reset Password)">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                                            </button>
                                        </form>
                                        @endif

                                        <a href="{{ route('users.show', $user) }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-500/10 active:scale-95 transition-all focus:outline-none focus:ring-2 focus:ring-blue-500/40"
                                           title="មើលលម្អិត (View Details)" aria-label="មើលលម្អិត (View Details)">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>

                                        <a href="{{ route('users.edit', $user) }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-violet-600 dark:hover:text-violet-400 hover:bg-violet-500/10 active:scale-95 transition-all focus:outline-none focus:ring-2 focus:ring-violet-500/40"
                                           title="កែប្រែគណនី (Edit User)" aria-label="កែប្រែគណនី (Edit User)">
                                            <x-icon name="user-pen" class="w-4 h-4" />
                                        </a>

                                        @if(!$isSelf)
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline" data-no-confirm>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 hover:bg-rose-500/20 active:scale-95 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-rose-500/40"
                                                    title="លុបគណនី (Delete User)" aria-label="លុបគណនី (Delete User)">
                                                <x-icon name="trash-2" class="w-4 h-4" />
                                            </button>
                                        </form>
                                        @endif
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

    <script>
        (function () {
            let confirmOpen = false;

            // Confirmation dialog for account suspend and activate forms.
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.matches('form[data-swal-confirm]')) {
                    return;
                }

                if (form.dataset.confirmed === 'true') {
                    return;
                }

                e.preventDefault();
                e.stopImmediatePropagation();

                if (confirmOpen) {
                    return;
                }

                const submitConfirmed = function () {
                    if (form.dataset.submitting === 'true') {
                        return;
                    }
                    form.dataset.submitting = 'true';
                    form.dataset.confirmed = 'true';
                    form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
                    HTMLFormElement.prototype.submit.call(form);
                };

                if (typeof window.Swal?.fire !== 'function') {
                    if (window.confirm((form.dataset.swalTitle || '') + '\n' + (form.dataset.swalText || ''))) {
                        submitConfirmed();
                    }
                    return;
                }

                confirmOpen = true;
                const theme = window.getSwalTheme ? window.getSwalTheme() : {};

                window.Swal.fire({
                    title: form.dataset.swalTitle,
                    text: form.dataset.swalText,
                    icon: form.dataset.swalIcon || 'warning',
                    showCancelButton: true,
                    confirmButtonText: form.dataset.swalConfirmText || 'Yes',
                    cancelButtonText: form.dataset.swalCancelText || 'Cancel',
                    confirmButtonColor: form.dataset.swalColor || '#d97706',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true,
                    ...theme
                }).then(function (result) {
                    confirmOpen = false;
                    if (result.isConfirmed) {
                        submitConfirmed();
                    }
                }).catch(function () {
                    confirmOpen = false;
                });
            }, true);

            // Prevent duplicate submissions (double click on Approve).
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.matches('form[data-single-submit]')) {
                    return;
                }

                form.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
            }, false);
        })();
    </script>
</x-app-layout>
