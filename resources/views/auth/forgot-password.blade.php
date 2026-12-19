<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('ភ្លេចពាក្យសម្ងាត់') }} - OMCMIS (ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន)</title>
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

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Kantumruy Pro', 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>

<body class="bg-slate-50 dark:bg-slate-950 font-sans antialiased text-slate-800 dark:text-slate-100 min-h-screen selection:bg-blue-600 selection:text-white relative overflow-x-hidden transition-colors duration-200">

    <!-- Ambient Subtle Background Glows -->
    <div class="fixed top-0 left-0 w-120 h-120 bg-blue-500/10 dark:bg-blue-500/15 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="fixed bottom-0 right-0 w-120 h-120 bg-sky-500/10 dark:bg-sky-500/15 rounded-full blur-[140px] pointer-events-none"></div>

    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 lg:p-8 relative z-10">
        <div class="w-full max-w-xl bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl p-6 sm:p-10 transition-colors">

            <!-- Top Header & Brand -->
            <div class="flex items-center justify-between pb-6 border-b border-slate-100 dark:border-slate-800">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo" class="w-10 h-10 rounded-2xl object-contain bg-slate-50 dark:bg-slate-800 p-1 border border-slate-200 dark:border-slate-700 shadow-sm">
                    <div>
                        <span class="text-xl font-black text-slate-900 dark:text-white">OMCMIS</span>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</p>
                    </div>
                </a>

                <button type="button" onclick="toggleDarkMode()" class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="Toggle Dark/Light Mode">
                    <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                    <svg class="w-4 h-4 block dark:hidden text-slate-700" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                </button>
            </div>

            <div class="mt-6 mb-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/60 mb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    <span>Password Recovery</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white">
                    {{ __('ភ្លេចពាក្យសម្ងាត់?') }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                    {{ __('បញ្ចូលអ៊ីមែលផ្ទាល់ខ្លួនរបស់អ្នកដែលបានចុះឈ្មោះក្នុងប្រព័ន្ធ OMCMIS។ ប្រព័ន្ធនឹងផ្ញើតំណកំណត់ពាក្យសម្ងាត់ថ្មីទៅអ្នក។ តំណនេះមានសុពលភាព ១៥ នាទី និងប្រើបានតែម្តងប៉ុណ្ណោះ។') }}
                </p>
            </div>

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

            <form method="POST" action="{{ route('password.email') }}" class="space-y-5" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        {{ __('អាសយដ្ឋានអ៊ីមែល (Email)') }} <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            maxlength="255"
                            autocomplete="email"
                            placeholder="example@gmail.com"
                            class="w-full pl-11 pr-4 py-3 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                        >
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                        {{ __('ប្រើអ៊ីមែលដែលអ្នកបានចុះឈ្មោះក្នុងប្រព័ន្ធ OMCMIS។') }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full py-3.5 px-4 rounded-xl font-bold text-sm text-white bg-blue-600 hover:bg-blue-700 active:scale-[0.99] transition-all shadow-md shadow-blue-500/25 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>{{ __('ផ្ញើតំណកំណត់ពាក្យសម្ងាត់') }}</span>
                </button>
            </form>

            <!-- Admin-assisted reset when email delivery is unavailable -->
            <div class="mt-6 rounded-2xl border {{ $mailAvailable ? 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50' : 'border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30' }} p-4">
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-xl {{ $mailAvailable ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }} flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xs font-bold text-slate-900 dark:text-white">
                            {{ __('ត្រូវការជំនួយពីអ្នកគ្រប់គ្រង (Administrator Assisted Reset)') }}
                        </h2>
                        @if ($mailAvailable)
                            <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                {{ __('ប្រសិនបើអ្នកមិនទទួលបានអ៊ីមែល ឬមិនអាចប្រើតំណបានទេ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator)។ អ្នកគ្រប់គ្រងអាចកំណត់ពាក្យសម្ងាត់ថ្មីជូនអ្នកនៅទំព័រ គ្រប់គ្រងអ្នកប្រើប្រាស់ ដោយមិនប៉ះពាល់ដល់តួនាទី ផ្នែក ឬស្ថានភាពគណនីឡើយ។') }}
                            </p>
                        @else
                            <p class="text-[11px] sm:text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                                {{ __('ប្រព័ន្ធផ្ញើអ៊ីមែលមិនទាន់ដំណើរការនៅពេលនេះទេ។ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator) ដើម្បីកំណត់ពាក្យសម្ងាត់ថ្មីជូនអ្នក។ អ្នកគ្រប់គ្រងប្រើប៊ូតុង «កំណត់ពាក្យសម្ងាត់ឡើងវិញ» នៅទំព័រ គ្រប់គ្រងអ្នកប្រើប្រាស់។ ប្រព័ន្ធនឹងបង្កើតពាក្យសម្ងាត់បណ្តោះអាសន្ន បង្ហាញវាតែម្តងដល់អ្នកគ្រប់គ្រង និងកត់ត្រាក្នុង Audit Log។') }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Back to Login -->
            <div class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('login') }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7 7-7m-7 7h18"/></svg>
                    {{ __('ត្រឡប់ទៅទំព័រចូលប្រើប្រព័ន្ធ') }}
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if (session('swal_alert'))
                window.setTimeout(function () {
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire(@json(session('swal_alert')));
                    }
                }, 150);
            @elseif ($errors->any())
                window.setTimeout(function () {
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            icon: 'error',
                            title: 'មិនអាចផ្ញើសំណើបានទេ',
                            text: @json($errors->first())
                        });
                    }
                }, 150);
            @endif
        });
    </script>
</body>
</html>
