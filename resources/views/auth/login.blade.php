<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('ចូលប្រើប្រព័ន្ធ') }} - OMCMIS (ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន)</title>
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
      x-data="loginManager()">

    <!-- Ambient Subtle Glows in Background -->
    <div class="fixed top-0 left-0 w-120 h-120 bg-blue-500/10 dark:bg-blue-500/15 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="fixed bottom-0 right-0 w-120 h-120 bg-sky-500/10 dark:bg-sky-500/15 rounded-full blur-[140px] pointer-events-none"></div>

    <div class="min-h-screen flex flex-col lg:grid lg:grid-cols-12 relative z-10">

        <!-- Left Showcase Brand Panel (lg+) -->
        <div class="hidden lg:flex lg:col-span-5 xl:col-span-6 bg-linear-to-br from-slate-950 via-blue-950 to-slate-900 border-r border-blue-500/20 p-12 flex-col justify-between relative overflow-hidden text-white">
            <div class="absolute inset-0 bg-[radial-gradient(#3b82f6_1px,transparent_1px)] bg-size-[24px_24px] opacity-15 pointer-events-none"></div>

            <!-- Top Brand Header -->
            <div class="relative z-10 flex items-center justify-between">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 group">
                    <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo" class="w-12 h-12 rounded-2xl object-contain shadow-lg shadow-blue-500/25 group-hover:scale-105 transition-transform bg-white p-1">
                    <div>
                        <span class="text-2xl font-black tracking-tight text-white group-hover:text-blue-300 transition-colors">OMCMIS</span>
                        <p class="text-[11px] text-blue-300/80 font-semibold tracking-wider">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</p>
                    </div>
                </a>

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-blue-500/15 text-blue-300 border border-blue-500/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>ឃ្លាំងឱសថស្ថាន ២៤/៧</span>
                </span>
            </div>

            <!-- Center Presentation -->
            <div class="relative z-10 my-auto py-10 space-y-6 max-w-lg">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-blue-500/15 border border-blue-500/30 text-xs font-semibold text-blue-300">
                        <svg class="w-4 h-4 text-blue-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                        <span>Hospital Pharmacy Warehouse Management System</span>
                    </div>
                    <h2 class="text-3xl xl:text-4xl font-extrabold text-white tracking-tight leading-snug">
                        ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន <br>
                        <span class="text-transparent bg-clip-text bg-linear-to-r from-blue-400 via-sky-300 to-emerald-300">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</span>
                    </h2>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        គ្រប់គ្រងការទទួលថ្នាំចូល ការបញ្ចេញថ្នាំតាមគោលការណ៍ FEFO តាមដានលេខ Batch កាលបរិច្ឆេទផុតកំណត់ និងស្ថិតិស្តុកក្នុងឃ្លាំងបានច្បាស់លាស់ ១០០%។
                    </p>
                </div>

                <!-- 3 Highlights -->
                <div class="space-y-3 pt-2">
                    <div class="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-md border border-slate-800/80 flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-blue-500/15 text-blue-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">FEFO Inventory Tracking</h4>
                            <p class="text-xs text-slate-400 mt-0.5">បញ្ចេញថ្នាំដែលជិតផុតកំណត់មុនគេ បង្ការការខូចខាតថ្នាំក្នុងឃ្លាំង។</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-900/60 backdrop-blur-md border border-slate-800/80 flex items-start gap-4">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">Batch & Expiration Alerts</h4>
                            <p class="text-xs text-slate-400 mt-0.5">ជូនដំណឹងស្វ័យប្រវត្តិនូវថ្នាំជិតផុតកំណត់ ៣០, ៦០ និង ៩០ ថ្ងៃ។</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Left Info -->
            <div class="relative z-10 pt-6 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
                <span>© {{ date('Y') }} OMCMIS. All rights reserved.</span>
                <span>ខេត្តឧត្តរមានជ័យ</span>
            </div>
        </div>

        <!-- Right Login Form Panel -->
        <div class="flex-1 lg:col-span-7 xl:col-span-6 flex flex-col justify-between p-6 sm:p-10 lg:p-14 bg-white dark:bg-slate-900 transition-colors">
            <!-- Top Controls (Theme Toggle & Home link) -->
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="lg:hidden flex items-center gap-2.5">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-9 h-9 rounded-xl object-contain bg-white p-0.5 shadow-sm">
                    <span class="font-extrabold text-slate-900 dark:text-white text-base">OMCMIS</span>
                </a>

                <div class="ml-auto flex items-center gap-2">
                    <button type="button" onclick="toggleDarkMode()" class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="Toggle Dark/Light Mode">
                        <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                        <svg class="w-4 h-4 block dark:hidden text-slate-700" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                    </button>
                </div>
            </div>

            <!-- Login Form Container -->
            <div class="my-auto py-8 max-w-md w-full mx-auto">
                <div class="text-center sm:text-left space-y-2 mb-8">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/60 mb-2">
                        <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                        <span>OMCMIS Portal</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">
                        {{ __('ចូលប្រើប្រព័ន្ធ') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        {{ __('ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ') }}
                    </p>
                </div>

                <!-- Session Flash Alerts -->
                @if (session('success'))
                    <div class="mb-5 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs sm:text-sm flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('info'))
                    <div class="mb-5 p-4 rounded-2xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-300 text-xs sm:text-sm flex items-start gap-3 shadow-sm" role="status" data-account-pending>
                        <svg class="w-5 h-5 shrink-0 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8h.01"/></svg>
                        <span class="font-semibold leading-relaxed">{{ session('info') }}</span>
                    </div>
                @endif

                @if (session('approved'))
                    <div class="mb-5 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs sm:text-sm flex items-start gap-3 shadow-sm" role="status" data-account-approved>
                        <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/></svg>
                        <span class="font-semibold leading-relaxed">{{ session('approved') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs sm:text-sm space-y-1">
                        @foreach ($errors->all() as $error)
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Pending status indicator (shown while the server says Pending Approval) -->
                <div x-show="isPending" x-cloak
                     class="mb-4 flex items-center gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-semibold text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300"
                     role="status" aria-live="polite">
                    <span class="relative flex h-2.5 w-2.5 shrink-0">
                        <span class="absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75 animate-ping"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                    </span>
                    <span class="leading-relaxed">Waiting for Administrator Approval</span>
                    <span class="ml-auto shrink-0 text-[10px] font-bold uppercase tracking-wider text-amber-600/80 dark:text-amber-400/70">5s check</span>
                </div>

                <!-- Login Form -->
                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <!-- Username / Email Field -->
                    <div>
                        <label for="login" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ឈ្មោះអ្នកប្រើប្រាស់ ឬ អ៊ីមែល (Username / Email)') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <input
                                id="login"
                                type="text"
                                name="login"
                                x-model="loginInput"
                                value="{{ old('login') }}"
                                required
                                autofocus
                                placeholder="admin ឬ admin@omcmis.gov.kh"
                                class="w-full pl-11 pr-4 py-3 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            >
                        </div>
                    </div>

                    <!-- Password Field with Show/Hide Toggle -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                {{ __('ពាក្យសម្ងាត់ (Password)') }} <span class="text-rose-500">*</span>
                            </label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                {{ __('ភ្លេចពាក្យសម្ងាត់?') }}
                            </a>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                x-model="passwordInput"
                                required
                                placeholder="••••••••"
                                class="w-full pl-11 pr-11 py-3 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors focus:outline-none"
                                title="Show / Hide Password"
                            >
                                <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded-md border-slate-300 dark:border-slate-700 text-blue-600 focus:ring-blue-500/30">
                            <span class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">{{ __('ចងចាំការចូលប្រើ (Remember Me)') }}</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        class="w-full py-3.5 px-4 rounded-xl font-bold text-sm text-white bg-blue-600 hover:bg-blue-700 active:scale-[0.99] transition-all shadow-md shadow-blue-500/25 flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span>{{ __('ចូលប្រើប្រព័ន្ធ (Sign In)') }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </form>

                <!-- Demo Account Quick Login Helpers (Local Environment Only) -->
                @if(app()->isLocal())
                <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-800">
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400 mb-3 flex items-center justify-between">
                        <span>{{ __('គណនីគំរូសម្រាប់តេស្ត (Demo Accounts):') }}</span>
                        <span class="text-[10px] text-blue-500 font-semibold cursor-default">{{ __('ចុចលើឈ្មោះដើម្បី Auto-fill') }}</span>
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" @click="fillDemo('admin', 'Password@123')" class="p-2.5 text-left rounded-xl border border-slate-200 dark:border-slate-800 hover:border-blue-500/50 hover:bg-blue-50/50 dark:hover:bg-blue-950/30 transition-all text-xs">
                            <div class="font-bold text-slate-900 dark:text-white">Admin</div>
                            <div class="text-[10px] text-slate-500">Full Access</div>
                        </button>
                        <button type="button" @click="fillDemo('manager', 'Password@123')" class="p-2.5 text-left rounded-xl border border-slate-200 dark:border-slate-800 hover:border-blue-500/50 hover:bg-blue-50/50 dark:hover:bg-blue-950/30 transition-all text-xs">
                            <div class="font-bold text-slate-900 dark:text-white">Manager</div>
                            <div class="text-[10px] text-slate-500">Pharmacy Lead</div>
                        </button>
                        <button type="button" @click="fillDemo('warehouse', 'Password@123')" class="p-2.5 text-left rounded-xl border border-slate-200 dark:border-slate-800 hover:border-blue-500/50 hover:bg-blue-50/50 dark:hover:bg-blue-950/30 transition-all text-xs">
                            <div class="font-bold text-slate-900 dark:text-white">Warehouse</div>
                            <div class="text-[10px] text-slate-500">Stock Operations</div>
                        </button>
                    </div>
                </div>
                @endif

                <!-- Link to Register -->
                <div class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
                    {{ __('មិនទាន់មានគណនីបុគ្គលិក?') }}
                    <a href="{{ route('register') }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline ml-1">
                        {{ __('ចុះឈ្មោះគណនីថ្មីនៅទីនេះ') }}
                    </a>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center text-xs text-slate-400 pt-6 border-t border-slate-100 dark:border-slate-800/80">
                OMCMIS — Oddar Meanchey Referral Hospital Pharmacy Warehouse
            </div>
        </div>
    </div>

    <script>
        function loginManager() {
            const statusUrl = '{{ route('account.status') }}';
            const pendingStatusUrl = '{{ route('account.status.pending') }}';
            const loginUrl = '{{ route('login') }}';
            const logoSrc = '{{ asset('images/logo.png') }}';
            const hasPendingAccount = {{ session()->has('pending_account_id') ? 'true' : 'false' }};

            return {
                loginInput: '',
                passwordInput: '',
                showPassword: false,
                isPending: false,
                checkingStatus: false,
                currentCheck: null,
                statusTimer: null,
                pendingTimer: null,
                checkingPending: false,
                pendingCheckActive: hasPendingAccount,
                inputTimer: null,
                lastStatus: null,
                approvedShown: false,
                suspendedShown: false,
                pendingStartedAt: null,
                pendingMaxMs: 30 * 60 * 1000,

                init() {
                    // Do not keep polling when the page is hidden or left.
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            this.stopPendingPolling();
                            this.stopPolling();
                        } else if (this.pendingCheckActive && !this.approvedShown && !this.suspendedShown) {
                            this.pollPendingStatus();
                        }
                    });
                    window.addEventListener('pagehide', () => {
                        this.pendingCheckActive = false;
                        this.stopPendingPolling();
                        this.stopPolling();
                    });
                    const startCheck = () => {
                        window.clearTimeout(this.inputTimer);
                        this.inputTimer = window.setTimeout(() => this.checkStatus(), 400);
                    };

                    this.$watch('loginInput', () => {
                        // An approval popup is never shown again after it is dismissed.
                        this.suspendedShown = false;
                        this.lastStatus = null;
                        this.isPending = this.pendingCheckActive;
                        this.stopPolling();
                        startCheck();
                    });
                    this.$watch('passwordInput', () => startCheck());

                    if (this.loginInput.trim() !== '' && this.passwordInput !== '') {
                        startCheck();
                    }

                    // A user who just registered or tried to sign in waits on this
                    // page. Keep checking so the approval alert shows by itself.
                    if (hasPendingAccount) {
                        this.isPending = true;
                        this.pollPendingStatus();
                    }
                },

                checkStatus(intervalMs = 5000) {
                    const login = this.loginInput.trim();
                    const password = this.passwordInput || '';

                    // Nothing to check until an identifier and password are entered.
                    if (login === '' || password === '') {
                        this.stopPolling();
                        this.isPending = this.pendingCheckActive;
                        return;
                    }

                    if (this.checkingStatus || this.currentCheck !== null) {
                        return;
                    }

                    this.checkingStatus = true;
                    this.currentCheck = { login: login };

                    fetch(statusUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ login: login, password: password })
                    })
                        .then((response) => {
                            if (!response.ok) {
                                throw new Error('status response ' + response.status);
                            }

                            return response.json();
                        })
                        .then((data) => {
                            if (this.currentCheck && this.currentCheck.login !== login) {
                                this.resetCheck();
                                return;
                            }

                            this.resetCheck();

                            if (data.status === 'blocked') {
                                // Unknown account or wrong password: say nothing new.
                                this.lastStatus = 'blocked';
                                this.isPending = false;
                                this.stopPolling();
                                return;
                            }

                            if (data.status === 'pending') {
                                this.lastStatus = 'pending';
                                this.isPending = true;
                                this.scheduleCheck(intervalMs);
                                return;
                            }

                            const wasPending = this.lastStatus === 'pending';
                            this.lastStatus = data.status;
                            this.isPending = false;
                            this.stopPolling();

                            if (data.status === 'active') {
                                if (wasPending) {
                                    this.showApproved();
                                }
                                return;
                            }

                            if (data.status === 'suspended') {
                                if (wasPending) {
                                    this.showSuspended();
                                }
                            }
                        })
                        .catch(() => {
                            // Network or server error: keep the form usable and retry later.
                            this.resetCheck();
                            this.scheduleCheck(intervalMs);
                        });
                },

                resetCheck() {
                    this.checkingStatus = false;
                    this.currentCheck = null;
                },

                scheduleCheck(intervalMs) {
                    window.clearTimeout(this.statusTimer);
                    this.statusTimer = window.setTimeout(() => this.checkStatus(intervalMs), intervalMs);
                },

                stopPolling() {
                    window.clearTimeout(this.statusTimer);
                    this.statusTimer = null;
                },

                pollPendingStatus(intervalMs = 5000) {
                    if (!this.pendingCheckActive || this.checkingPending) {
                        return;
                    }

                    // Stop the waiting check after the time limit.
                    if (this.pendingStartedAt === null) {
                        this.pendingStartedAt = Date.now();
                    } else if (Date.now() - this.pendingStartedAt > this.pendingMaxMs) {
                        this.pendingCheckActive = false;
                        this.isPending = false;
                        this.stopPendingPolling();
                        return;
                    }

                    if (document.hidden) {
                        return;
                    }

                    this.checkingPending = true;

                    fetch(pendingStatusUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        credentials: 'same-origin'
                    })
                        .then((response) => {
                            if (!response.ok) {
                                throw new Error('pending status response ' + response.status);
                            }

                            return response.json();
                        })
                        .then((data) => {
                            this.checkingPending = false;

                            if (data.status === 'pending') {
                                this.lastStatus = 'pending';
                                this.isPending = true;
                                this.schedulePendingCheck(intervalMs);
                                return;
                            }

                            this.pendingCheckActive = false;
                            this.stopPendingPolling();
                            this.isPending = false;

                            if (data.status === 'active') {
                                this.showApproved();
                                return;
                            }

                            if (data.status === 'suspended') {
                                this.showSuspended();
                            }
                        })
                        .catch(() => {
                            // Network or server error: try again later.
                            this.checkingPending = false;
                            this.schedulePendingCheck(intervalMs);
                        });
                },

                schedulePendingCheck(intervalMs) {
                    window.clearTimeout(this.pendingTimer);
                    this.pendingTimer = window.setTimeout(() => this.pollPendingStatus(intervalMs), intervalMs);
                },

                stopPendingPolling() {
                    window.clearTimeout(this.pendingTimer);
                    this.pendingTimer = null;
                },

                showApproved() {
                    if (this.approvedShown || window.Swal === undefined) {
                        return;
                    }

                    this.approvedShown = true;
                    this.stopPolling();
                    this.stopPendingPolling();

                    const approvedHtml = `
                        <header class="oa-header">
                            <div class="oa-brand">
                                <img src="${logoSrc}" alt="OMCMIS Pharmacy logo" class="oa-logo" width="48" height="48">
                                <div class="oa-brand-text">
                                    <div class="oa-brand-name">OMCMIS <span>PHARMACY</span></div>
                                    <div class="oa-brand-sub">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</div>
                                </div>
                            </div>
                        </header>
                        <div class="oa-main">
                            <div class="oa-decor oa-decor-left" aria-hidden="true">
                                <svg viewBox="0 0 160 180" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="28" y="26" width="96" height="126" rx="14" stroke="currentColor" stroke-width="4"/>
                                    <rect x="56" y="14" width="40" height="22" rx="8" fill="#071A33" stroke="currentColor" stroke-width="4"/>
                                    <path d="M48 66h56M48 90h40M48 114h30" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                                    <circle cx="112" cy="132" r="22" fill="#0D2342" stroke="currentColor" stroke-width="4"/>
                                    <path d="M103 132l6 6 12-12" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                                    <rect x="40" y="128" width="26" height="12" rx="6" transform="rotate(-28 40 128)" stroke="currentColor" stroke-width="4"/>
                                </svg>
                            </div>
                            <div class="oa-decor oa-decor-right" aria-hidden="true">
                                <svg viewBox="0 0 200 190" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M30 66l70-34 70 34v98H30V66z" stroke="currentColor" stroke-width="4" stroke-linejoin="round"/>
                                    <rect x="76" y="42" width="48" height="26" rx="10" fill="#0D2342" stroke="currentColor" stroke-width="4"/>
                                    <path d="M100 49v12M94 55h12" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                                    <rect x="22" y="74" width="156" height="26" rx="8" fill="#0D2342" stroke="currentColor" stroke-width="4"/>
                                    <text x="100" y="92" text-anchor="middle" font-size="15" font-weight="700" fill="currentColor" font-family="Plus Jakarta Sans, sans-serif" letter-spacing="2">PHARMACY</text>
                                    <rect x="44" y="112" width="112" height="38" rx="6" stroke="currentColor" stroke-width="4"/>
                                    <path d="M82 112v38M118 112v38M44 131h112" stroke="currentColor" stroke-width="3"/>
                                    <path d="M54 150v10M146 150v10" stroke="currentColor" stroke-width="4"/>
                                    <rect x="56" y="118" width="12" height="8" rx="2" fill="currentColor" opacity=".7"/>
                                    <rect x="92" y="118" width="12" height="8" rx="2" fill="currentColor" opacity=".7"/>
                                    <rect x="128" y="118" width="12" height="8" rx="2" fill="currentColor" opacity=".7"/>
                                </svg>
                            </div>
                            <div class="oa-content">
                                <div class="oa-success" role="img" aria-label="Account approved">
                                    <span class="oa-success-ring" aria-hidden="true"></span>
                                    <span class="oa-particle p1" aria-hidden="true"></span>
                                    <span class="oa-particle p2" aria-hidden="true"></span>
                                    <span class="oa-particle p3" aria-hidden="true"></span>
                                    <span class="oa-particle p4" aria-hidden="true"></span>
                                    <span class="oa-particle p5" aria-hidden="true"></span>
                                    <span class="oa-particle p6" aria-hidden="true"></span>
                                    <span class="oa-success-circle">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path class="oa-success-check" d="M5 12.5l4.2 4.2L19 7"/>
                                        </svg>
                                    </span>
                                </div>
                                <h2 class="oa-title">Account Approved!</h2>
                                <div class="oa-title-accent" aria-hidden="true"></div>
                                <div class="oa-badge">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8.5 12.2 2.4 2.4 4.6-5"/></svg>
                                    <span>គណនីត្រូវបានអនុម័ត</span>
                                </div>
                                <p class="oa-desc-km">គណនីរបស់អ្នកត្រូវបានអនុម័តដោយជោគជ័យ!<br>អ្នកអាចចូលប្រើប្រាស់ប្រព័ន្ធ OMCMIS Pharmacy បានហើយ។</p>
                                <p class="oa-desc-en">Your account has been successfully approved!<br>You can now sign in and use the OMCMIS Pharmacy system.</p>
                            </div>
                        </div>`;

                    const continueIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/></svg>';

                    window.Swal.fire({
                        html: approvedHtml,
                        confirmButtonText: continueIcon + '<span>Continue to Sign In</span>',
                        showConfirmButton: true,
                        showCloseButton: true,
                        buttonsStyling: false,
                        allowOutsideClick: false,
                        focusConfirm: true,
                        confirmButtonAriaLabel: 'Continue to Sign In',
                        customClass: {
                            container: 'omcmis-approved-container',
                            popup: 'omcmis-approved-popup',
                            htmlContainer: 'omcmis-approved-body',
                            actions: 'omcmis-approved-actions',
                            confirmButton: 'omcmis-approved-btn',
                            closeButton: 'omcmis-approved-close'
                        },
                        showClass: { popup: 'omcmis-approved-pop-in' }
                    }).then((result) => {
                        // Stop all checks after approval is seen or dismissed.
                        this.stopPolling();
                        this.stopPendingPolling();

                        if (result.isConfirmed) {
                            // Go to the existing sign in route to start a clean sign in.
                            window.location.href = loginUrl;
                            return;
                        }

                        // Dismissed: stay on the page and never show the popup again.
                        document.getElementById('login')?.focus();
                    });
                },

                showSuspended() {
                    if (this.suspendedShown || window.Swal === undefined) {
                        return;
                    }

                    this.suspendedShown = true;
                    this.stopPolling();
                    this.stopPendingPolling();

                    window.Swal.fire({
                        icon: 'warning',
                        title: 'Account Suspended',
                        html: '<div class="font-sans"><p class="text-xs sm:text-sm leading-relaxed">គណនីរបស់អ្នកត្រូវបានផ្អាកការប្រើប្រាស់។ សូមទាក់ទង Administrator ដើម្បីសួរអំណាច។</p></div>',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#e11d48'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            document.getElementById('login')?.focus();
                        }
                    });
                },

                fillDemo(u, p) {
                    this.loginInput = u;
                    this.passwordInput = p;
                }
            }
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if (session('swal_alert'))
                window.setTimeout(function () {
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire(@json(session('swal_alert')));
                    }
                }, 150);
            @endif
        });
    </script>
</body>
</html>
