<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('users.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីអ្នកប្រើប្រាស់') }}</a>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="pencil" class="w-6 h-6 text-amber-500 shrink-0" /> <span>{{ __('កែប្រែគណនីបុគ្គលិក') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">{{ $user->name }}</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('កែប្រែព័ត៌មានបុគ្គលិក កំណត់ពាក្យសម្ងាត់ថ្មី និងកែប្រែតួនាទីទទួលខុសត្រូវ') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Department Access (Admin assigns and approves exactly one department) -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-cyan-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                <span>{{ __('ផ្នែកទទួលបន្ទុក (Department Access)') }}</span>
            </h3>
            <form action="{{ route('users.department.update', $user) }}" method="POST" class="flex flex-col sm:flex-row sm:items-end gap-4">
                @csrf
                @method('PATCH')
                <div class="flex-1">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('ផ្នែក (Department)') }}</label>
                    <select name="department_id" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                        <option value="">{{ __('គ្មានផ្នែក (No department)') }}</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ (string) old('department_id', $user->department_id) === (string) $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 pb-2.5">
                    <input type="checkbox" name="department_approved" value="1" {{ $user->department_approved_at ? 'checked' : '' }} class="w-4 h-4 rounded text-cyan-600 border-slate-300 dark:border-slate-600">
                    <span>{{ __('អនុម័តការចូលប្រើផ្នែក (Approve)') }}</span>
                </label>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-cyan-600/20 active:scale-95 transition-all">
                    {{ __('ធ្វើបច្ចុប្បន្នភាពផ្នែក') }}
                </button>
            </form>
            <p class="text-[10px] text-slate-500 mt-2">
                @if($user->department_id)
                    {{ __('ស្ថានភាព') }}: {{ $user->department_approved_at ? __('អនុម័តរួច (Approved)') : __('រង់ចាំការអនុម័ត (Pending)') }}
                @else
                    {{ __('មិនទាន់មានផ្នែក (No approved department)') }}
                @endif
            </p>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <form action="{{ route('users.update', $user) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Full Name -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('គោត្តនាម និងនាម (Full Name)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none @error('name') border-rose-500 @enderror">
                        @error('name')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Employee ID -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('លេខសម្គាល់បុគ្គលិក (Employee ID)') }}
                        </label>
                        <input type="text" name="employee_id" value="{{ old('employee_id', $user->employee_id) }}" maxlength="20" pattern="OMH-[0-9]{6}" placeholder="OMH-000001"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono uppercase focus:ring-2 focus:ring-violet-500 focus:outline-none @error('employee_id') border-rose-500 @enderror">
                        @error('employee_id')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Job Position -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('មុខតំណែង (Job Position)') }}
                        </label>
                        <input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}" maxlength="100"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none @error('job_title') border-rose-500 @enderror">
                        @error('job_title')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Username -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ឈ្មោះគណនី (Username)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-violet-500 focus:outline-none @error('username') border-rose-500 @enderror">
                        @error('username')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('អ៊ីមែល (Email Address)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none @error('email') border-rose-500 @enderror">
                        @error('email')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Phone Number -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('លេខទូរស័ព្ទ (Phone Number)') }}
                        </label>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-violet-500 focus:outline-none">
                    </div>

                    <!-- Gender -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ភេទ (Gender)') }}
                        </label>
                        <select name="gender" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                            <option value="" {{ old('gender', $user->gender) ? '' : 'selected' }}>{{ __('មិនបានបញ្ជាក់') }}</option>
                            <option value="male" {{ old('gender', $user->gender) === 'male' ? 'selected' : '' }}>{{ __('ប្រុស (Male)') }}</option>
                            <option value="female" {{ old('gender', $user->gender) === 'female' ? 'selected' : '' }}>{{ __('ស្រី (Female)') }}</option>
                            <option value="other" {{ old('gender', $user->gender) === 'other' ? 'selected' : '' }}>{{ __('ផ្សេងៗ (Other)') }}</option>
                        </select>
                    </div>

                    <!-- Date of Birth -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ថ្ងៃខែឆ្នាំកំណើត (Date of Birth)') }}
                        </label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $user->date_of_birth?->format('Y-m-d')) }}"
                               min="1900-01-02" max="{{ now()->format('Y-m-d') }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-violet-500 focus:outline-none">
                    </div>

                    <!-- Profile Photo (optional on admin edit) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('រូបថត Profile (JPG, JPEG, PNG, WEBP មិនលើសពី 2 MB — រូបធំនឹងត្រូវបង្រួមដោយស្វ័យប្រវត្តិ)') }}
                        </label>
                        <div class="flex items-center gap-3">
                            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"
                                   class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-violet-50 file:text-violet-700 dark:file:bg-slate-800 dark:file:text-violet-400 hover:file:bg-violet-100 cursor-pointer">
                        </div>
                    </div>

                    <!-- Active Status -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ស្ថានភាពដំណើរការ (Status)') }}
                        </label>
                        <select name="is_active" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                            <option value="1" {{ old('is_active', $user->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>សកម្ម (Active)</option>
                            <option value="0" {{ old('is_active', $user->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>ផ្អាកដំណើរការ (Inactive)</option>
                        </select>
                    </div>

                    <!-- Password (Optional on Edit) -->
                    <div class="sm:col-span-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">ប្តូរពាក្យសម្ងាត់ (ទុកទទេបើមិនចង់ប្តូរ)</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">ពាក្យសម្ងាត់ថ្មី</label>
                                <input type="password" name="password" placeholder="យ៉ាងតិច ៨ តួអក្សរ"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none @error('password') border-rose-500 @enderror">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">បញ្ជាក់ពាក្យសម្ងាត់ថ្មី</label>
                                <input type="password" name="password_confirmation" placeholder="បញ្ចូលពាក្យសម្ងាត់ម្តងទៀត"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                            </div>
                        </div>
                        @error('password')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Role Assignment Checkboxes -->
                    <div class="sm:col-span-2 pt-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('តួនាទីក្នុងប្រព័ន្ធ (Assign Roles)') }} <span class="text-rose-500">*</span>
                        </label>
                        @php
                            $userRoleIds = old('role_ids', $user->roles->pluck('id')->toArray());
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($roles as $role)
                            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer transition-colors">
                                <input type="checkbox" name="role_ids[]" value="{{ $role->id }}"
                                       {{ in_array($role->id, $userRoleIds) ? 'checked' : '' }}
                                       class="mt-1 w-4 h-4 rounded text-violet-600 focus:ring-violet-500 border-slate-300 dark:border-slate-600">
                                <div class="text-xs">
                                    <span class="font-bold text-slate-900 dark:text-white block">{{ $role->display_name_km }}</span>
                                    <span class="text-[11px] text-slate-400 font-mono">{{ $role->name }}</span>
                                    @if($role->description)
                                    <span class="text-[10px] text-slate-500 block mt-0.5">{{ $role->description }}</span>
                                    @endif
                                </div>
                            </label>
                            @endforeach
                        </div>
                        @error('role_ids')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-slate-200 dark:border-slate-700">
                    @if($user->id !== auth()->id())
                    <button type="button" onclick="document.getElementById('delete-user-form').requestSubmit();"
                            class="px-4 py-2.5 rounded-xl bg-rose-500/10 text-rose-600 hover:bg-rose-500/20 text-xs sm:text-sm font-bold transition-all inline-flex items-center gap-1.5">
                        <x-icon name="trash" class="w-4 h-4" /> <span>{{ __('លុបគណនី') }}</span>
                    </button>
                    @else
                    <div></div>
                    @endif

                    <div class="flex items-center gap-3">
                        <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-200 transition-all">
                            {{ __('បោះបង់') }}
                        </a>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-bold shadow-md shadow-violet-600/20 active:scale-95 transition-all">
                            {{ __('រក្សាទុកការកែប្រែ') }}
                        </button>
                    </div>
                </div>
            </form>

            @if($user->id !== auth()->id())
            <form id="delete-user-form" action="{{ route('users.destroy', $user) }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
            @endif
        </div>
    </div>
</x-app-layout>
