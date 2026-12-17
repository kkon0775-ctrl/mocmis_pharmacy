<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('users.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីអ្នកប្រើប្រាស់') }}</a>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="users" class="w-7 h-7 text-violet-600 dark:text-violet-400 shrink-0" /> <span>{{ __('បង្កើតគណនីបុគ្គលិកថ្មី') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">New Pharmacy Staff Account</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('បង្កើតគណនីប្រើប្រាស់ប្រព័ន្ធឃ្លាំងឱសថស្ថាន OMCMIS និងចាត់តាំងតួនាទីសមស្រប') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8">
            <form action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- Full Name -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('គោត្តនាម និងនាម (Full Name)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="ឧ. ជា វិបុល"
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
                        <input type="text" name="employee_id" value="{{ old('employee_id', $suggestedEmployeeId ?? '') }}" maxlength="20" pattern="OMH-[0-9]{6}" placeholder="OMH-000001"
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
                        <input type="text" name="job_title" value="{{ old('job_title') }}" maxlength="100"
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
                        <input type="text" name="username" value="{{ old('username') }}" required placeholder="ឧ. vibol.chea"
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
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="ឧ. vibol.chea@omcmis.gov.kh"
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
                        <input type="text" name="phone_number" value="{{ old('phone_number') }}" placeholder="ឧ. 012 999 888"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-violet-500 focus:outline-none">
                    </div>

                    <!-- Gender -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ភេទ (Gender)') }}
                        </label>
                        <select name="gender" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                            <option value="" {{ old('gender') ? '' : 'selected' }}>{{ __('មិនបានបញ្ជាក់') }}</option>
                            <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>{{ __('ប្រុស (Male)') }}</option>
                            <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>{{ __('ស្រី (Female)') }}</option>
                            <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>{{ __('ផ្សេងៗ (Other)') }}</option>
                        </select>
                    </div>

                    <!-- Date of Birth -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ថ្ងៃខែឆ្នាំកំណើត (Date of Birth)') }}
                        </label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"
                               min="1900-01-02" max="{{ now()->format('Y-m-d') }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-violet-500 focus:outline-none">
                    </div>

                    <!-- Profile Photo (optional on admin create) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('រូបថត Profile (JPG, JPEG, PNG, WEBP មិនលើសពី 2 MB — រូបធំនឹងត្រូវបង្រួមដោយស្វ័យប្រវត្តិ)') }}
                        </label>
                        <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"
                               class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-violet-50 file:text-violet-700 dark:file:bg-slate-800 dark:file:text-violet-400 hover:file:bg-violet-100 cursor-pointer">
                    </div>

                    <!-- Active Status -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ស្ថានភាពដំណើរការ (Status)') }}
                        </label>
                        <select name="is_active" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                            <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>សកម្ម (Active)</option>
                            <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>ផ្អាកដំណើរការ (Inactive)</option>
                        </select>
                    </div>

                    <!-- Department Assignment (Admin approves one department) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ផ្នែកទទួលបន្ទុក (Department)') }}
                        </label>
                        <select name="department_id"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none @error('department_id') border-rose-500 @enderror">
                            <option value="">{{ __('គ្មានផ្នែក (No department)') }}</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string) old('department_id') === (string) $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-500 mt-1">{{ __('Selecting a department approves access to it immediately.') }}</p>
                        @error('department_id')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('ពាក្យសម្ងាត់ (Password)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="password" required placeholder="យ៉ាងតិច ៨ តួអក្សរ"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none @error('password') border-rose-500 @enderror">
                        @error('password')
                        <p class="text-xs text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('បញ្ជាក់ពាក្យសម្ងាត់ (Confirm Password)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="password_confirmation" required placeholder="បញ្ចូលពាក្យសម្ងាត់ម្តងទៀត"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-violet-500 focus:outline-none">
                    </div>

                    <!-- Role Assignment Checkboxes -->
                    <div class="sm:col-span-2 pt-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            {{ __('តួនាទីក្នុងប្រព័ន្ធ (Assign Roles)') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($roles as $role)
                            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer transition-colors">
                                <input type="checkbox" name="role_ids[]" value="{{ $role->id }}"
                                       {{ in_array($role->id, old('role_ids', [])) ? 'checked' : '' }}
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

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-700">
                    <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-200 transition-all">
                        {{ __('បោះបង់') }}
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-bold shadow-md shadow-violet-600/20 active:scale-95 transition-all">
                        {{ __('បង្កើតគណនី') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
