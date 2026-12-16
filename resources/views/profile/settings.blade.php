<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                        <x-icon name="cog" class="w-3.5 h-3.5" /> {{ app()->getLocale() === 'en' ? 'Personal Settings' : 'ការកំណត់ផ្ទាល់ខ្លួន' }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">ID: #OMH-{{ str_pad(auth()->id(), 4, '0', STR_PAD_LEFT) }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-2.5">
                    <x-icon name="cog" class="w-7 h-7 text-blue-600 dark:text-blue-400 shrink-0" />
                    <span>{{ app()->getLocale() === 'en' ? 'Settings' : 'ការកំណត់' }}</span>
                    <span class="text-slate-500 font-light text-xl hidden md:inline">|</span>
                    <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 hidden md:inline">User Settings</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ app()->getLocale() === 'en' ? 'Choose your language and display theme.' : 'ជ្រើសរើសភាសា និង theme សម្រាប់បង្ហាញប្រព័ន្ធ' }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">

        <!-- Language -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-6 shadow-sm space-y-4" x-data="{ lang: '{{ app()->getLocale() }}' }">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h4 class="font-bold text-base text-slate-900 dark:text-white">{{ app()->getLocale() === 'en' ? 'Language' : 'ភាសា' }}</h4>
                <p class="text-xs text-slate-500">{{ app()->getLocale() === 'en' ? 'Select the language of the system.' : 'ជ្រើសរើសភាសាដែលអ្នកចង់ប្រើក្នុងប្រព័ន្ធ' }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('lang.switch', 'km') }}"
                   class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl border text-sm font-bold transition-all"
                   :class="lang === 'km' ? 'bg-blue-600 text-white border-blue-600 shadow-md shadow-blue-600/20' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700'">
                    <span>🇰🇭</span> <span>ភាសាខ្មែរ (Khmer)</span>
                </a>
                <a href="{{ route('lang.switch', 'en') }}"
                   class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl border text-sm font-bold transition-all"
                   :class="lang === 'en' ? 'bg-blue-600 text-white border-blue-600 shadow-md shadow-blue-600/20' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700'">
                    <span>🇬🇧</span> <span>English (UK)</span>
                </a>
            </div>
        </div>

        <!-- Theme -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-6 shadow-sm space-y-4" x-data="{ dark: document.documentElement.classList.contains('dark') }">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h4 class="font-bold text-base text-slate-900 dark:text-white">{{ app()->getLocale() === 'en' ? 'Display Theme' : 'រូបរាងបង្ហាញ (Theme)' }}</h4>
                <p class="text-xs text-slate-500">{{ app()->getLocale() === 'en' ? 'Select light or dark mode.' : 'ជ្រើសរើសរបៀបភ្លឺ ឬងងឹត' }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="document.documentElement.classList.remove('dark'); localStorage.setItem('color-theme', 'light'); dark = false"
                        class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl border text-sm font-bold transition-all"
                        :class="!dark ? 'bg-blue-600 text-white border-blue-600 shadow-md shadow-blue-600/20' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700'">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                    <span>{{ app()->getLocale() === 'en' ? 'Light Mode' : 'ភ្លឺ (Light)' }}</span>
                </button>
                <button type="button" @click="document.documentElement.classList.add('dark'); localStorage.setItem('color-theme', 'dark'); dark = true"
                        class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl border text-sm font-bold transition-all"
                        :class="dark ? 'bg-blue-600 text-white border-blue-600 shadow-md shadow-blue-600/20' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700'">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                    <span>{{ app()->getLocale() === 'en' ? 'Dark Mode' : 'ងងឹត (Dark)' }}</span>
                </button>
            </div>
        </div>

        <!-- Account links -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-6 shadow-sm space-y-4">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h4 class="font-bold text-base text-slate-900 dark:text-white">{{ app()->getLocale() === 'en' ? 'Account' : 'គណនី' }}</h4>
                <p class="text-xs text-slate-500">{{ app()->getLocale() === 'en' ? 'Manage your profile and password.' : 'គ្រប់គ្រងព័ត៌មាន Profile និងពាក្យសម្ងាត់' }}</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <a href="{{ route('profile.show') }}"
                   class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-700 transition-all">
                    <x-icon name="user" class="w-4 h-4" />
                    <span>{{ app()->getLocale() === 'en' ? 'User Profile' : 'ព័ត៌មានគណនី' }}</span>
                </a>
                <a href="{{ route('profile.show') }}#password"
                   class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-700 transition-all">
                    <x-icon name="shield" class="w-4 h-4" />
                    <span>{{ app()->getLocale() === 'en' ? 'Change Password' : 'ប្តូរពាក្យសម្ងាត់' }}</span>
                </a>
            </div>
        </div>

    </div>
</x-app-layout>
