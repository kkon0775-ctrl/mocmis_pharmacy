<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                        <x-icon name="user" class="w-3.5 h-3.5" /> {{ __('គណនីបុគ្គលិក') }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $user->employee_id_label }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="user" class="w-7 h-7 text-blue-600 dark:text-blue-400 shrink-0" /> <span>{{ __('ព័ត៌មានគណនីបុគ្គលិក') }}</span>
                    <span class="text-slate-400 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">Staff Digital Profile</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('គ្រប់គ្រងរូបថត Profile ព័ត៌មានទំនាក់ទំនងផ្ទាល់ខ្លួន និងពាក្យសម្ងាត់ចូលប្រើប្រព័ន្ធ') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6" x-data="{
        photoPreview: '{{ $user->profile_photo_url }}',
        emailError: '',
        validateEmail(input) {
            let value = (input.value || '').toLowerCase();
            input.value = value;
            if (value.includes('@')) {
                this.emailError = 'សូមមិនត្រូវដាក់ @ ឬឈ្មោះដែនផ្សេងឡើយ។ បញ្ចូលតែឈ្មោះអ៊ីមែល (ឧ. sakc) ប្រព័ន្ធនឹងបន្ថែម @omcmis.gov.kh ដោយស្វ័យប្រវត្តិ។';
                return;
            }
            if (value !== '' && !/^[a-z0-9]+([._-][a-z0-9]+)*$/.test(value)) {
                this.emailError = 'ឈ្មោះអ៊ីមែលអាចមានតែអក្សរឡាតាំងតូច លេខ សញ្ញាចុច និងសញ្ញាគូសប៉ុណ្ណោះ។';
                return;
            }
            this.emailError = '';
        },
        previewPhoto(event) {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = e => { this.photoPreview = e.target.result; };
            reader.readAsDataURL(file);
        }
    }">

        @if(session('success'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl flex items-center justify-between gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0"><x-icon name="check" class="w-4 h-4" /></span>
                <p class="text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-800 p-1"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
        @endif

        @if($errors->any())
        <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-800 dark:text-rose-300 rounded-2xl">
            <h4 class="font-bold text-sm mb-1">សូមពិនិត្យកំហុសដូចខាងក្រោម៖</h4>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Profile Header Badge Card -->
        <div class="glass-card rounded-3xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 text-center sm:text-left w-full sm:w-auto">
                <div class="relative group shrink-0">
                    <img :src="photoPreview" alt="{{ $user->name }}"
                         class="w-24 h-24 rounded-2xl object-cover border-2 border-blue-500 shadow-md group-hover:scale-105 transition-transform duration-300">
                    <button type="button"
                            onclick="document.getElementById('profile_photo_input').click()"
                            title="ប្តូររូបថត Profile"
                            class="absolute -bottom-1.5 -right-1.5 w-8 h-8 rounded-xl bg-blue-600 hover:bg-blue-700 border-2 border-white dark:border-slate-900 flex items-center justify-center text-white shadow-md cursor-pointer transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </button>
                </div>
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                        <h3 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">{{ $user->name }}</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-600 text-white">
                            {{ $user->role_names }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 space-y-0.5">
                        <p><span class="text-slate-400">Employee ID:</span> <strong class="font-mono text-slate-700 dark:text-slate-300">{{ $user->employee_id_label }}</strong></p>
                        <p><span class="text-slate-400">Job Position:</span> <strong class="text-slate-700 dark:text-slate-300">{{ $user->job_title ?: 'មិនមាន' }}</strong></p>
                        <p><span class="text-slate-400">Username:</span> <strong class="font-mono text-slate-700 dark:text-slate-300">{{ $user->username }}</strong></p>
                        <p><span class="text-slate-400">Email:</span> <strong class="font-mono text-slate-700 dark:text-slate-300">{{ $user->email }}</strong></p>
                        <p><span class="text-slate-400">Phone:</span> <strong class="font-mono text-slate-700 dark:text-slate-300">{{ $user->phone_number ?: 'មិនមាន' }}</strong></p>
                        <p><span class="text-slate-400">Gender:</span> <strong class="text-slate-700 dark:text-slate-300">{{ $user->gender_label }}</strong></p>
                        <p><span class="text-slate-400">Date of Birth:</span> <strong class="font-mono text-slate-700 dark:text-slate-300">{{ $user->date_of_birth?->format('d/m/Y') ?? 'មិនមាន' }}</strong></p>
                    </div>
                </div>
            </div>

            <div class="w-full md:w-auto flex flex-col sm:flex-row md:flex-col items-center justify-center gap-2 p-3 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-100 dark:border-slate-800 text-xs shrink-0">
                <span class="text-slate-400">អង្គភាព៖</span>
                <span class="font-bold text-slate-900 dark:text-white text-center">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</span>
                <span class="text-[11px] text-blue-600 dark:text-blue-400 font-mono">OMCMIS Warehouse</span>
            </div>
        </div>

        <!-- Pharmacy Warehouse Activity Statistics -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-xs">
                <div class="text-slate-400 text-xs font-bold uppercase">ទទួលចូលសរុប</div>
                <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($stats['total_receivings']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">ប័ណ្ណទទួលថ្នាំ</div>
            </div>
            <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-xs">
                <div class="text-slate-400 text-xs font-bold uppercase">បញ្ចេញថ្នាំសរុប</div>
                <div class="text-2xl font-black text-blue-600 dark:text-blue-400 mt-1">{{ number_format($stats['total_issuings']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">ប័ណ្ណបញ្ចេញស្តុក</div>
            </div>
            <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-xs">
                <div class="text-slate-400 text-xs font-bold uppercase">កែតម្រូវស្តុក</div>
                <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ number_format($stats['total_adjustments']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">ប័ណ្ណកែតម្រូវ</div>
            </div>
            <div class="glass-card p-4 sm:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-xs">
                <div class="text-slate-400 text-xs font-bold uppercase">សវនកម្មចលនា</div>
                <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($stats['total_movements']) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">ប្រតិបត្តិការកត់ត្រា</div>
            </div>
        </div>

        <!-- 2 Forms: Profile Details & Password Update -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <!-- Profile Info Form -->
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h4 class="font-bold text-base text-slate-900 dark:text-white">ព័ត៌មានផ្ទាល់ខ្លួន (Personal Info)</h4>
                    <p class="text-xs text-slate-500">កែប្រែឈ្មោះ ភេទ ថ្ងៃខែឆ្នាំកំណើត លេខទូរស័ព្ទ អ៊ីមែល និងរូបថត Profile។ លេខសម្គាល់បុគ្គលិក មុខតំណែង ផ្នែក និងតួនាទី គ្រប់គ្រងដោយអ្នកគ្រប់គ្រងប្រព័ន្ធ។</p>
                </div>

                <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                            {{ __('គោត្តនាម និងនាម') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="profile_email_local" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                            {{ __('អ៊ីមែល') }} <span class="text-rose-500">*</span>
                        </label>
                        @php
                            $fixedEmailDomain = \App\Http\Controllers\Auth\RegisteredUserController::EMAIL_DOMAIN;
                            $currentEmailIsFixed = \Illuminate\Support\Str::endsWith(strtolower((string) $user->email), $fixedEmailDomain);
                            $emailLocalDefault = $currentEmailIsFixed
                                ? \Illuminate\Support\Str::beforeLast(strtolower((string) $user->email), '@')
                                : '';
                        @endphp
                        <div class="flex w-full">
                            <input id="profile_email_local" type="text" name="email_local" value="{{ old('email_local', $emailLocalDefault) }}" required
                                   maxlength="64" pattern="[a-z0-9]+([._-][a-z0-9]+)*" autocomplete="off" inputmode="email" placeholder="name"
                                   x-init="validateEmail($el)" @input="validateEmail($el)"
                                   class="flex-1 min-w-0 px-3.5 py-2 rounded-l-xl border border-r-0 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                   :class="emailError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200 dark:border-slate-700'">
                            <span class="inline-flex items-center px-2.5 sm:px-3.5 py-2 text-[11px] sm:text-sm font-mono font-bold bg-slate-200/70 dark:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 rounded-r-xl select-none whitespace-nowrap shrink-0" aria-readonly="true">
                                {{ '@omcmis.gov.kh' }}
                            </span>
                        </div>
                        @if(!$currentEmailIsFixed)
                            <p class="mt-1 text-[11px] text-amber-600 dark:text-amber-400">
                                {{ __('អ៊ីមែលបច្ចុប្បន្ន:') }} <span class="font-mono">{{ $user->email }}</span> — {{ __('សូមបញ្ចូលឈ្មោះអ៊ីមែលថ្មីសម្រាប់ @omcmis.gov.kh') }}
                            </p>
                        @endif
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ __('បញ្ចូលតែឈ្មោះអ៊ីមែល (ឧ. name) ប្រព័ន្ធនឹងបន្ថែម @omcmis.gov.kh ដោយស្វ័យប្រវត្តិ។') }}
                        </p>
                        <p x-show="emailError" x-text="emailError" x-cloak class="mt-1 text-xs font-semibold text-rose-600 dark:text-rose-400" role="alert"></p>
                        @error('email_local')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                            {{ __('លេខទូរស័ព្ទ') }}
                        </label>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="profile_gender" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                                {{ __('ភេទ (Gender)') }}
                            </label>
                            <select id="profile_gender" name="gender"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                <option value="" {{ old('gender', $user->gender) ? '' : 'selected' }}>{{ __('មិនបានបញ្ជាក់') }}</option>
                                <option value="male" {{ old('gender', $user->gender) === 'male' ? 'selected' : '' }}>{{ __('ប្រុស (Male)') }}</option>
                                <option value="female" {{ old('gender', $user->gender) === 'female' ? 'selected' : '' }}>{{ __('ស្រី (Female)') }}</option>
                                <option value="other" {{ old('gender', $user->gender) === 'other' ? 'selected' : '' }}>{{ __('ផ្សេងៗ (Other)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="profile_date_of_birth" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                                {{ __('ថ្ងៃខែឆ្នាំកំណើត (Date of Birth)') }}
                            </label>
                            <input id="profile_date_of_birth" type="date" name="date_of_birth"
                                   value="{{ old('date_of_birth', $user->date_of_birth?->format('Y-m-d')) }}"
                                   min="1900-01-02" max="{{ now()->format('Y-m-d') }}"
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            {{ __('រូបថត Profile (JPG, JPEG, PNG, WEBP មិនលើសពី 2 MB — រូបធំនឹងត្រូវបង្រួមដោយស្វ័យប្រវត្តិ)') }}
                        </label>
                        <div class="flex items-center gap-3">
                            <img :src="photoPreview" alt="Preview" class="w-12 h-12 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            <input id="profile_photo_input" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"
                                   @change="previewPhoto($event)"
                                   class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 dark:file:bg-slate-800 dark:file:text-blue-400 hover:file:bg-blue-100 cursor-pointer">
                            @if($user->profile_photo)
                                <button type="submit" form="remove-photo-form"
                                        class="px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 hover:bg-rose-100 text-xs font-bold shrink-0 transition-colors cursor-pointer">
                                    លុប
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" :disabled="emailError !== ''" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-blue-600/20 active:scale-95 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-blue-600">
                            {{ __('រក្សាទុកការកែប្រែព័ត៌មាន') }}
                        </button>
                    </div>
                </form>

                @if($user->profile_photo)
                    <form id="remove-photo-form" action="{{ route('profile.photo.destroy') }}" method="POST" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>

            <!-- Password Change Form -->
            <div id="password" class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h4 class="font-bold text-base text-slate-900 dark:text-white">ប្តូរពាក្យសម្ងាត់ (Change Password)</h4>
                    <p class="text-xs text-slate-500">ដើម្បីសុវត្ថិភាព សូមប្រើប្រាស់ពាក្យសម្ងាត់ខ្លាំង</p>
                </div>

                <form action="{{ route('profile.password') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                            {{ __('ពាក្យសម្ងាត់បច្ចុប្បន្ន') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="current_password" required
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                            {{ __('ពាក្យសម្ងាត់ថ្មី') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="password" required placeholder="យ៉ាងតិច ៨ តួអក្សរ"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                            {{ __('បញ្ជាក់ពាក្យសម្ងាត់ថ្មី') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" name="password_confirmation" required placeholder="បញ្ចូលពាក្យសម្ងាត់ម្តងទៀត"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 dark:hover:bg-slate-100 active:scale-95 transition-all">
                            {{ __('ធ្វើបច្ចុប្បន្នភាពពាក្យសម្ងាត់') }}
                        </button>
                    </div>
                </form>
            </div>

        </div>

    </div>
</x-app-layout>
