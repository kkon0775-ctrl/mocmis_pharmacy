<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>OMCMIS - ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន របស់មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</title>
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

<body class="bg-slate-50 dark:bg-slate-950 font-sans antialiased text-slate-800 dark:text-slate-100 min-h-screen selection:bg-blue-600 selection:text-white relative overflow-x-hidden transition-colors duration-200">

    <!-- Ambient Subtle Background Orbs -->
    <div class="fixed top-0 left-1/4 w-120 h-120 bg-blue-500/10 dark:bg-blue-500/15 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="fixed bottom-10 right-10 w-120 h-120 bg-sky-500/10 dark:bg-sky-500/15 rounded-full blur-[140px] pointer-events-none"></div>

    <!-- Top Announcement Bar -->
    <div class="bg-linear-to-r from-blue-700 via-blue-600 to-indigo-700 text-white text-xs py-2 px-4 shadow-sm relative z-30">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/20 text-white border border-white/30 backdrop-blur-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                    <span>ប្រព័ន្ធផ្លូវការ</span>
                </span>
                <span>មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ • Oddar Meanchey Provincial Referral Hospital</span>
            </div>
            <div class="flex items-center gap-4 text-[11px] text-blue-100">
                <span>ទូរស័ព្ទ៖ 065 941 114</span>
                <span>•</span>
                <span>ក្រុងសំរោង ខេត្តឧត្តរមានជ័យ</span>
            </div>
        </div>
    </div>

    <!-- Navigation Header -->
    <header class="sticky top-0 z-40 bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border-b border-slate-200/80 dark:border-slate-800/80 shadow-xs transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            
            <!-- Logo & Title -->
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 sm:gap-3.5 group min-w-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl object-contain bg-white p-1 border border-slate-200 dark:border-slate-700 shadow-sm group-hover:scale-105 transition-transform shrink-0">
                <div class="min-w-0">
                    <div class="text-base sm:text-xl font-black text-slate-900 dark:text-white leading-tight truncate">
                        OMCMIS <span class="text-blue-600 dark:text-blue-400 text-xs sm:text-sm font-bold">PHARMACY</span>
                    </div>
                    <div class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium hidden sm:block truncate">
                        ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ
                    </div>
                </div>
            </a>

            <!-- Right Buttons -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <button type="button" onclick="toggleDarkMode()" class="p-2 sm:p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" title="Toggle Theme">
                    <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                    <svg class="w-4 h-4 block dark:hidden text-slate-700" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                </button>

                @auth
                    <a href="{{ route('dashboard') }}" class="px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-blue-600 hover:bg-blue-700 transition-all shadow-md shadow-blue-500/25 flex items-center gap-1.5 sm:gap-2">
                        <span class="hidden sm:inline">ចូលផ្ទាំងគ្រប់គ្រង (Dashboard)</span>
                        <span class="sm:hidden">Dashboard</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-blue-600 hover:bg-blue-700 transition-all shadow-md shadow-blue-500/25 flex items-center gap-1.5 sm:gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                        <span class="hidden sm:inline">ចូលប្រើប្រព័ន្ធ (Sign In)</span>
                        <span class="sm:hidden">ចូល</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <main class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <!-- Left: Title, Description & CTA -->
            <div class="lg:col-span-7 text-center lg:text-left space-y-6">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/60 shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-blue-500 animate-ping"></span>
                    <span>ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថានកម្រិតមន្ទីរពេទ្យខេត្ត</span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white tracking-tight leading-tight">
                    ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន <br>
                    <span class="text-transparent bg-clip-text bg-linear-to-r from-blue-600 via-sky-500 to-emerald-500">
                        មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ
                    </span>
                </h1>

                <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                    គ្រប់គ្រងស្តុកថ្នាំ ទទួលថ្នាំពីអ្នកផ្គត់ផ្គង់ បញ្ចេញថ្នាំតាមគោលការណ៍ FEFO (First Expired, First Out) តាមដានលេខ Batch និងកាលបរិច្ឆេទផុតកំណត់ ដើម្បីធានាបាននូវការផ្គត់ផ្គង់ថ្នាំទាន់ពេលវេលា និងសុវត្ថិភាពខ្ពស់បំផុត។
                </p>

                <div class="pt-2 flex flex-wrap items-center justify-center lg:justify-start gap-4">
                    <a href="{{ route('login') }}" class="px-8 py-4 rounded-2xl font-black text-sm text-white bg-blue-600 hover:bg-blue-700 active:scale-95 transition-all shadow-xl shadow-blue-500/25 flex items-center gap-2.5">
                        <span>ចូលប្រើប្រព័ន្ធឃ្លាំងឱសថស្ថាន</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                    <a href="{{ route('register') }}" class="px-6 py-4 rounded-2xl font-bold text-sm text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/80 active:scale-95 transition-all shadow-xs">
                        ចុះឈ្មោះគណនីបុគ្គលិកថ្មី
                    </a>
                </div>
            </div>

            <!-- Right: Pharmacy & Medicine Visual -->
            <div class="lg:col-span-5 relative">
                <div class="absolute -inset-2 bg-linear-to-tr from-blue-600/25 via-sky-400/15 to-emerald-500/25 rounded-3xl blur-2xl pointer-events-none"></div>
                <div class="relative rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-800 shadow-2xl bg-slate-900">
                    <img src="{{ asset('images/pharmacy-hero.svg') }}" alt="OMCMIS Hospital Pharmacy Medicines"
                         class="w-full h-72 sm:h-88 object-cover">
                    <div class="absolute inset-x-0 bottom-0 p-4 bg-linear-to-t from-slate-950/90 via-slate-950/50 to-transparent flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span class="text-xs font-bold text-white">OMCMIS Pharmacy Inventory • FEFO Ready</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-blue-600/90 text-white text-[10px] font-bold">v2.5</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Core Feature Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-16 sm:mt-24">
            <!-- Card 1 -->
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xl space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                </div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white">គ្រប់គ្រងថ្នាំ & ប្រភេទ</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    កត់ត្រាព័ត៌មានលម្អិតនៃថ្នាំ កម្រិត ឯកតារាប់ ប្រភេទថ្នាំ និងកំណត់កម្រិតស្តុកអប្បបរមា (Minimum Stock Level)។
                </p>
            </div>

            <!-- Card 2 -->
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xl space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white">គោលការណ៍ FEFO</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    First Expired, First Out បញ្ចេញថ្នាំដែលកៀកថ្ងៃផុតកំណត់មុនគេ បង្ការការខូចខាតថ្នាំក្នុងឃ្លាំងមន្ទីរពេទ្យ។
                </p>
            </div>

            <!-- Card 3 -->
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xl space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                </div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white">តាមដានថ្ងៃផុតកំណត់</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    ប្រព័ន្ធជូនដំណឹងជាមុននូវថ្នាំដែលជិតផុតកំណត់ក្នុងរយៈពេល ៣០, ៦០ និង ៩០ ថ្ងៃ ព្រមទាំងហាមឃាត់ការបញ្ចេញថ្នាំផុតកំណត់។
                </p>
            </div>

            <!-- Card 4 -->
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xl space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white">របាយការណ៍ & ស្ថិតិស្តុក</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    របាយការណ៍ស្តុកជាក់ស្តែង ចលនាស្តុក ទទួលចូល បញ្ចេញ កែតម្រូវស្តុក និងទាញយកជា Excel/CSV ឬបោះពុម្ពបានភ្លាមៗ។
                </p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="mt-20 border-t border-slate-200 dark:border-slate-800 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
        <div>
            © {{ date('Y') }} OMCMIS — មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ (Oddar Meanchey Provincial Referral Hospital).
        </div>
        <div class="mt-1 text-[11px] text-slate-400">
            ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន • Hospital Pharmacy Warehouse Management System
        </div>
    </footer>
</body>
</html>
