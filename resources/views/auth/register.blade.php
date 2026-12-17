<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('ចុះឈ្មោះគណនីថ្មី') }} - OMCMIS (ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន)</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Theme Initialization Script -->
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
            return isDark;
        }
    </script>

    <!-- Vite Assets / CSS & Bundled JS (Alpine, Local Fonts) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Kantumruy Pro', 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>

<body class="bg-slate-50 dark:bg-slate-950 font-sans antialiased text-slate-800 dark:text-slate-100 min-h-screen selection:bg-blue-600 selection:text-white relative overflow-x-hidden transition-colors duration-200"
      x-data="{ showPass: false, showConfirm: false, passwordOk: false, pwCount: 0, matchState: 'empty', pwLen: false, pwUpper: false, pwLower: false, pwNumber: false, pwSpecial: false, validatePassword(input) { const v = input.value || ''; const len = Array.from(v).length; this.pwCount = len; this.pwLen = len >= 8 && len <= 15; this.pwUpper = /[A-Z]/.test(v); this.pwLower = /[a-z]/.test(v); this.pwNumber = /[0-9]/.test(v); this.pwSpecial = /[\p{Z}\p{S}\p{P}]/u.test(v); this.passwordOk = this.pwLen && this.pwUpper && this.pwLower && this.pwNumber && this.pwSpecial; this.checkMatch(); }, checkMatch() { const p = document.getElementById('password')?.value || ''; const c = document.getElementById('password_confirmation')?.value || ''; this.matchState = c === '' ? 'empty' : (c === p ? 'match' : 'mismatch'); }, emailError: '', validateEmail(input) { let value = (input.value || '').toLowerCase(); input.value = value; if (value.includes('@')) { this.emailError = 'សូមមិនត្រូវដាក់ @ ឬឈ្មោះដែនផ្សេងឡើយ។ បញ្ចូលតែឈ្មោះអ៊ីមែល (ឧ. sakc) ប្រព័ន្ធនឹងបន្ថែម @omcmis.gov.kh ដោយស្វ័យប្រវត្តិ។'; return; } if (value !== '' && !/^[a-z0-9]+([._-][a-z0-9]+)*$/.test(value)) { this.emailError = 'ឈ្មោះអ៊ីមែលអាចមានតែអក្សរឡាតាំងតូច លេខ សញ្ញាចុច និងសញ្ញាគូសប៉ុណ្ណោះ។'; return; } this.emailError = ''; }, dept: '{{ old('department_id') }}', photoPreview: null, photoName: '', previewPhoto(event) { const input = event.target; const file = input.files[0]; if (!file) { this.photoPreview = null; this.photoName = ''; return; } const allowed = ['image/jpeg', 'image/png', 'image/webp']; if (!allowed.includes(file.type)) { input.value = ''; this.photoPreview = null; this.photoName = ''; this.photoError('Invalid File Type', 'រូបថត Profile ត្រូវតែជា JPG, JPEG, PNG ឬ WEBP ប៉ុណ្ណោះ។'); return; } if (file.size > 2 * 1024 * 1024) { input.value = ''; this.photoPreview = null; this.photoName = ''; this.photoError('File Too Large', 'រូបថត Profile មិនត្រូវលើសពី 2 MB ឡើយ។'); return; } this.photoName = file.name; const reader = new FileReader(); reader.onload = e => { this.photoPreview = e.target.result; }; reader.readAsDataURL(file); }, photoError(title, text) { if (window.Swal?.fire) { window.Swal.fire({ icon: 'error', title: title, text: text, confirmButtonColor: '#e11d48' }); } else { alert(text); } } }">

    <!-- Ambient Subtle Background Glows -->
    <div class="fixed top-0 left-0 w-120 h-120 bg-blue-500/10 dark:bg-blue-500/15 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="fixed bottom-0 right-0 w-120 h-120 bg-sky-500/10 dark:bg-sky-500/15 rounded-full blur-[140px] pointer-events-none"></div>

    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 relative z-10">
        <div class="w-full max-w-xl bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl p-6 sm:p-10 transition-colors">
            
            <!-- Top Header & Brand -->
            <div class="flex items-center justify-between pb-6 border-b border-slate-100 dark:border-slate-800">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-10 h-10 rounded-2xl object-contain bg-slate-50 dark:bg-slate-800 p-1 border border-slate-200 dark:border-slate-700 shadow-sm">
                    <div>
                        <span class="text-xl font-black text-slate-900 dark:text-white">OMCMIS</span>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</p>
                    </div>
                </a>

                <button type="button" onclick="toggleDarkMode()" class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                    <svg class="w-4 h-4 block dark:hidden text-slate-700" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                </button>
            </div>

            <div class="mt-6 mb-6">
                <h1 class="text-2xl font-black text-slate-900 dark:text-white">
                    {{ __('ចុះឈ្មោះគណនីបុគ្គលិកថ្មី') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    {{ __('ការចុះឈ្មោះនេះគឺសម្រាប់បុគ្គលិកផ្នែកឱសថស្ថាន និងឃ្លាំងនៃមន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ') }}
                </p>
            </div>

            <!-- Error Alerts -->
            @if ($errors->any())
                <div class="mb-5 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Register Form -->
            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="space-y-4"
                  onsubmit="const b=this.querySelector('button[type=submit]'); if(b){b.disabled=true; b.classList.add('opacity-60');}">
                @csrf

                <!-- Profile Photo (required) -->
                <div>
                    <label for="profile_photo" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('រូបថត Profile (Profile Photo)') }} <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-4 p-4 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60">
                        <div class="w-20 h-20 rounded-2xl overflow-hidden shrink-0 bg-slate-200 dark:bg-slate-700 border border-slate-300 dark:border-slate-600 flex items-center justify-center">
                            <template x-if="photoPreview">
                                <img :src="photoPreview" alt="Profile Photo Preview" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!photoPreview">
                                <x-icon name="camera" class="w-7 h-7 text-slate-400" />
                            </template>
                        </div>
                        <div class="flex-1 min-w-0">
                            <input
                                id="profile_photo"
                                type="file"
                                name="profile_photo"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                @change="previewPhoto($event)"
                                class="w-full text-xs text-slate-500 dark:text-slate-400 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 dark:file:bg-slate-800 dark:file:text-blue-400 hover:file:bg-blue-100 cursor-pointer @error('profile_photo') text-rose-600 @enderror"
                            >
                            <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ __('រូបថតត្រូវបង្ហាញយ៉ាងច្បាស់ពីមុខម្ចាស់គណនី។ គាំទ្រ JPG, JPEG, PNG, WEBP និងមិនលើសពី 2 MB។ រូបធំនឹងត្រូវបង្រួមដោយស្វ័យប្រវត្តិ។') }}
                            </p>
                            <p class="text-[11px] text-slate-400" x-show="photoName" x-text="photoName" x-cloak></p>
                            @error('profile_photo')
                                <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Full Name -->
                <div>
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('ឈ្មោះពេញ (Full Name)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        placeholder="ឧ. សុខ ចិន្តា"
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Employee ID -->
                <div>
                    <div>
                        <label for="employee_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('លេខសម្គាល់បុគ្គលិក (Employee ID)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="employee_id"
                            type="text"
                            name="employee_id"
                            value="{{ old('employee_id', $suggestedEmployeeId ?? '') }}"
                            required
                            maxlength="20"
                            pattern="OMH-[0-9]{6}"
                            placeholder="OMH-000001"
                            title="{{ __('ទម្រង់៖ OMH-000001') }}"
                            class="w-full px-4 py-2.5 text-sm font-mono uppercase bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs @error('employee_id') border-rose-500 @enderror"
                        >
                        <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ __('ទម្រង់ OMH-000001។ លេខនេះត្រូវតែមិនជាន់គ្នាជាមួយបុគ្គលិកផ្សេង។') }}
                        </p>
                        @error('employee_id')
                            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Email (fixed domain @omcmis.gov.kh) -->
                <div>
                    <label for="email_local" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('អាសយដ្ឋានអ៊ីមែល (Email)') }} <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex w-full">
                        <input
                            id="email_local"
                            type="text"
                            name="email_local"
                            value="{{ old('email_local') }}"
                            required
                            maxlength="64"
                            pattern="[a-z0-9]+([._-][a-z0-9]+)*"
                            autocomplete="off"
                            inputmode="email"
                            x-ref="emailInput"
                            x-init="validateEmail($el)"
                            @input="validateEmail($el)"
                            placeholder="name"
                            title="{{ __('ឈ្មោះអ៊ីមែល: អក្សរឡាតាំងតូច លេខ សញ្ញាចុច និងសញ្ញាគូសប៉ុណ្ណោះ') }}"
                            class="flex-1 min-w-0 px-4 py-2.5 text-sm font-mono bg-slate-50 dark:bg-slate-800/80 border rounded-l-xl border-r-0 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            :class="emailError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-300 dark:border-slate-700'"
                        >
                        <span class="inline-flex items-center px-3 sm:px-4 py-2.5 text-xs sm:text-sm font-mono font-bold bg-slate-200/70 dark:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-300 dark:border-slate-700 rounded-r-xl select-none whitespace-nowrap shrink-0" aria-readonly="true">
                            {{ '@omcmis.gov.kh' }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        {{ __('បញ្ចូលតែឈ្មោះអ៊ីមែល (ឧ. name) ប្រព័ន្ធនឹងបន្ថែម @omcmis.gov.kh ដោយស្វ័យប្រវត្តិ។') }}
                    </p>
                    <p x-show="emailError" x-text="emailError" x-cloak class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 flex items-start gap-1.5" role="alert"></p>
                    @error('email_local')
                        <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Username -->
                <div>
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('ឈ្មោះគណនី (Username)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        minlength="3"
                        maxlength="50"
                        pattern="[A-Za-z0-9._-]+"
                        autocomplete="username"
                        placeholder="ឧ. sok.chanta"
                        title="{{ __('អក្សរឡាតាំង លេខ សញ្ញាចុច និងសញ្ញាគូសប៉ុណ្ណោះ') }}"
                        class="w-full px-4 py-2.5 text-sm font-mono bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs @error('username') border-rose-500 @enderror"
                    >
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        {{ __('ប្រើសម្រាប់ចូលប្រព័ន្ធ។ អាចមានអក្សរឡាតាំង លេខ សញ្ញាចុច និងសញ្ញាគូសប៉ុណ្ណោះ។') }}
                    </p>
                    @error('username')
                        <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Phone Number -->
                <div>
                    <label for="phone_number" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('លេខទូរស័ព្ទ (Phone Number)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="phone_number"
                        type="tel"
                        name="phone_number"
                        value="{{ old('phone_number') }}"
                        required
                        placeholder="012 345 678"
                        class="w-full px-4 py-2.5 text-sm font-mono bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                    >
                    @error('phone_number')
                        <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Gender & Date of Birth -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="gender" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ភេទ (Gender)') }} <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="gender"
                            name="gender"
                            required
                            class="w-full px-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                        >
                            <option value="" disabled {{ old('gender') ? '' : 'selected' }}>{{ __('សូមជ្រើសរើសភេទ') }}</option>
                            <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>{{ __('ប្រុស (Male)') }}</option>
                            <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>{{ __('ស្រី (Female)') }}</option>
                            <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>{{ __('ផ្សេងៗ (Other)') }}</option>
                        </select>
                        @error('gender')
                            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="date_of_birth" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ថ្ងៃខែឆ្នាំកំណើត (Date of Birth)') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <x-icon name="calendar" class="w-4 h-4" />
                            </div>
                            <input
                                id="date_of_birth"
                                type="date"
                                name="date_of_birth"
                                value="{{ old('date_of_birth') }}"
                                min="1900-01-02"
                                max="{{ now()->format('Y-m-d') }}"
                                required
                                class="w-full pl-10 pr-4 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            >
                        </div>
                        @error('date_of_birth')
                            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Department (single choice) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('ផ្នែក (Department)') }} <span class="text-rose-500">*</span>
                    </label>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-2">
                        {{ __('សូមជ្រើសរើសផ្នែកតែមួយប៉ុណ្ណោះ') }}
                    </p>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <x-icon name="building" class="w-5 h-5" />
                        </div>
                        <select
                            id="department_id"
                            name="department_id"
                            x-model="dept"
                            required
                            class="w-full appearance-none pl-11 pr-10 py-3 text-sm font-semibold bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            @if (($departments ?? collect())->isEmpty()) disabled @endif
                        >
                            <option value="" disabled {{ old('department_id') ? '' : 'selected' }}>
                                {{ __('សូមជ្រើសរើសផ្នែក') }}
                            </option>
                            @foreach (($departments ?? []) as $department)
                                <option value="{{ $department->id }}" {{ (string) old('department_id') === (string) $department->id ? 'selected' : '' }}>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                        @if (($departments ?? collect())->isEmpty())
                            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('មិនទាន់មានផ្នែកក្នុងប្រព័ន្ធទេ សូមទាក់ទងអ្នកគ្រប់គ្រង') }}
                            </p>
                        @endif
                    </div>
                    @error('department_id')
                        <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password & Confirm Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ពាក្យសម្ងាត់') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPass ? 'text' : 'password'"
                                name="password"
                                required
                                minlength="8"
                                maxlength="15"
                                pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,15}"
                                x-init="validatePassword($el)"
                                @input="document.getElementById('password_error')?.remove(); validatePassword($el)"
                                placeholder="••••••••"
                                class="w-full px-4 pr-10 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            >
                            <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                                <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                            </button>
                        </div>
                        <div class="mt-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-3">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">{{ __('លក្ខខណ្ឌពាក្យសម្ងាត់') }}</span>
                                <span class="text-[11px] font-mono font-bold transition-colors duration-200"
                                      :class="passwordOk ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'"
                                      x-text="pwCount + '/15'"></span>
                            </div>
                            <ul class="space-y-1">
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwLen ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwLen ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('8–15 តួអក្សរ') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwUpper ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwUpper ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('អក្សរធំយ៉ាងតិចមួយ (A–Z)') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwLower ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwLower ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('អក្សរតូចយ៉ាងតិចមួយ (a–z)') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwNumber ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwNumber ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('លេខយ៉ាងតិចមួយ (0–9)') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwSpecial ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwSpecial ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('សញ្ញាពិសេសយ៉ាងតិចមួយ (@, #, !, $, %)') }}</span>
                                </li>
                            </ul>
                        </div>
                        @error('password')
                            <p id="password_error" class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('បញ្ជាក់ពាក្យសម្ងាត់') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                :type="showConfirm ? 'text' : 'password'"
                                name="password_confirmation"
                                required
                                x-init="checkMatch()"
                                @input="document.getElementById('password_error')?.remove(); checkMatch()"
                                placeholder="••••••••"
                                class="w-full px-4 pr-10 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            >
                            <button type="button" @click="showConfirm = !showConfirm" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                                <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                            </button>
                        </div>
                        <p x-show="matchState === 'match'" x-cloak class="mt-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                            ✓ {{ __('ពាក្យសម្ងាត់ត្រូវគ្នា') }}
                        </p>
                        <p x-show="matchState === 'mismatch'" x-cloak class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                            ✕ {{ __('ពាក្យសម្ងាត់មិនត្រូវគ្នាឡើយ') }}
                        </p>
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="emailError !== '' || !passwordOk || matchState !== 'match'"
                        class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-blue-600 hover:bg-blue-700 active:scale-[0.99] transition-all shadow-md shadow-blue-500/25 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-blue-600"
                    >
                        <span>{{ __('បង្កើតគណនី (Register Account)') }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </div>
            </form>

            <!-- Back to Login -->
            <div class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
                {{ __('មានគណនីរួចហើយ?') }}
                <a href="{{ route('login') }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline ml-1">
                    {{ __('ចូលប្រើប្រព័ន្ធនៅទីនេះ') }}
                </a>
            </div>
        </div>
    </div>
</body>
</html>
