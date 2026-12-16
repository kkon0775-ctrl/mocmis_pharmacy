<!-- Top Header Bar for OMCMIS -->
<header class="sticky top-0 z-30 bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border-b border-slate-200/80 dark:border-slate-800/80 shadow-xs transition-colors">
    <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        
        <!-- Left: Mobile/Desktop Sidebar Toggle & Search Bar -->
        <div class="flex items-center gap-2.5 sm:gap-3 lg:gap-4 flex-1 min-w-0" x-data="{ mobileSearchOpen: false }">
            <!-- Mobile Sidebar Toggle -->
            <button
                @click="sidebarOpen = !sidebarOpen"
                class="lg:hidden p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors focus:outline-none shrink-0"
                aria-label="Toggle Navigation Menu"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <!-- Mobile Brand Indicator (when sidebar is hidden on mobile) -->
            <a href="{{ route('dashboard') }}" class="lg:hidden flex items-center gap-2 shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo" class="w-8 h-8 rounded-lg object-contain bg-white p-0.5 border border-slate-200 dark:border-slate-700 shadow-2xs">
                <span class="font-black text-sm text-slate-900 dark:text-white tracking-tight">OMCMIS</span>
            </a>

            <!-- Desktop Sidebar Toggle Button (when collapsed) -->
            <button
                @click="sidebarCollapsed = !sidebarCollapsed"
                class="hidden lg:flex items-center justify-center p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors focus:outline-none shrink-0"
                title="Toggle Sidebar"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h8M4 18h16"/>
                </svg>
            </button>

            <!-- Global Medicine Search Input (Desktop & Tablet) -->
            <div class="relative max-w-md w-full hidden sm:block">
                <form action="{{ route('medicines.index') }}" method="GET" class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input
                        id="globalSearchInput"
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="{{ app()->getLocale() === 'en' ? 'Search medicines (Name, Code, Generic, Batch)...' : 'ស្វែងរកថ្នាំ (ឈ្មោះ, កូដ, Generic, Batch)...' }}"
                        class="w-full pl-10 pr-4 py-2 text-xs sm:text-sm bg-slate-100/70 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700/80 rounded-xl text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 focus:bg-white dark:focus:bg-slate-900 transition-all shadow-inner"
                    >
                </form>
            </div>

            <!-- Mobile Search Icon Trigger (Screens < sm) -->
            <div class="sm:hidden ml-auto">
                <button @click="mobileSearchOpen = !mobileSearchOpen" type="button" class="p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>

                <!-- Mobile Expandable Search Bar Overlay -->
                <div x-show="mobileSearchOpen" @click.outside="mobileSearchOpen = false" x-cloak
                     class="absolute top-16 left-0 right-0 p-3 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 shadow-lg z-50">
                    <form action="{{ route('medicines.index') }}" method="GET" class="relative">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="{{ app()->getLocale() === 'en' ? 'Search medicines...' : 'ស្វែងរកថ្នាំ...' }}"
                            class="w-full pl-4 pr-10 py-2.5 text-xs bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                        <button type="submit" class="absolute right-2.5 top-2 p-1 text-slate-400 hover:text-blue-600">
                            <x-icon name="search" class="w-4 h-4" />
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Clock, Quick Actions, Dark/Light Mode & User Profile Dropdown -->
        <div class="flex items-center gap-2 sm:gap-3">

            <!-- Live Digital Clock -->
            <div class="hidden xl:flex items-center gap-2 px-3 py-1.5 bg-linear-to-r from-slate-900 to-slate-800 text-white dark:from-slate-900 dark:to-slate-950 rounded-xl text-xs font-mono font-bold border border-slate-700/80">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="header_live_clock" class="text-blue-300 font-bold">--:--:--</span>
            </div>
            
            @if(auth()->user()?->hasPermission('stock.receive'))
            <!-- Quick Action: + ទទួលថ្នាំចូល -->
            <a href="{{ route('receivings.create') }}" class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-all active:scale-95" title="{{ app()->getLocale() === 'en' ? 'Receive Stock' : 'ទទួលថ្នាំចូល' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>{{ app()->getLocale() === 'en' ? '+ Receive Stock' : '+ ទទួលថ្នាំចូល' }}</span>
            </a>
            @endif

            @if(auth()->user()?->hasPermission('stock.issue'))
            <!-- Quick Action: + បញ្ចេញថ្នាំ -->
            <a href="{{ route('issuings.create') }}" class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition-all active:scale-95" title="{{ app()->getLocale() === 'en' ? 'Issue Stock' : 'បញ្ចេញថ្នាំ' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                <span>{{ app()->getLocale() === 'en' ? '+ Issue Stock' : '+ បញ្ចេញថ្នាំ' }}</span>
            </a>
            @endif

            <!-- Multi-Language Switcher -->
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" type="button" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/80 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 transition-colors focus:outline-none">
                    @if(app()->getLocale() === 'en')
                        <span>🇬🇧</span> <span class="hidden sm:inline">EN</span>
                    @else
                        <span>🇰🇭</span> <span class="hidden sm:inline">KH</span>
                    @endif
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-36 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xl py-1 z-50 text-xs">
                    <a href="{{ route('lang.switch', 'km') }}" class="flex items-center gap-2 px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200">
                        <span>🇰🇭</span> <span>ភាសាខ្មែរ (Khmer)</span>
                    </a>
                    <a href="{{ route('lang.switch', 'en') }}" class="flex items-center gap-2 px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200">
                        <span>🇬🇧</span> <span>English (UK)</span>
                    </a>
                </div>
            </div>

            <!-- Dark / Light Mode Toggle Button -->
            <button
                type="button"
                onclick="toggleDarkMode()"
                class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/80 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 transition-colors focus:outline-none"
                title="{{ app()->getLocale() === 'en' ? 'Toggle Dark/Light Mode' : 'ប្តូរ Theme ងងឹត/ភ្លឺ' }}"
            >
                <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                <svg class="w-4 h-4 block dark:hidden text-slate-700" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
            </button>

            <!-- User Profile Dropdown -->
            <div x-data="{ open: false }" class="relative">
                <button
                    @click="open = !open"
                    class="flex items-center gap-2.5 p-1 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors focus:outline-none"
                >
                    <img
                        src="{{ auth()->user()?->profile_photo_url ?? asset('images/default-avatar.png') }}"
                        alt="Profile Photo"
                        class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shadow-xs"
                    >
                    <div class="hidden md:flex flex-col text-left">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-tight">
                            {{ auth()->user()->name ?? (app()->getLocale() === 'en' ? 'Staff' : 'បុគ្គលិក') }}
                        </span>
                        <span class="text-[10px] text-blue-600 dark:text-blue-400 font-medium">
                            @if(app()->getLocale() === 'en')
                                {{ auth()->user()?->roles->first()?->name ? ucwords(str_replace(['_', '-'], ' ', auth()->user()?->roles->first()?->name)) : 'Warehouse Staff' }}
                            @else
                                {{ auth()->user()?->roles->first()?->display_name_km ?? 'បុគ្គលិកឃ្លាំង' }}
                            @endif
                        </span>
                    </div>
                    <svg class="w-4 h-4 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <!-- Dropdown Menu -->
                <div
                    x-show="open"
                    @click.outside="open = false"
                    x-cloak
                    class="absolute right-0 mt-2 w-52 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xl py-2 z-50 transition-all"
                >
                    <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800">
                        <div class="font-bold text-xs text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</div>
                    </div>

                    <a href="{{ route('profile.show') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>{{ app()->getLocale() === 'en' ? 'User Profile' : 'ព័ត៌មានគណនី' }}</span>
                    </a>

                    @if(auth()->user()?->hasPermission('settings.manage'))
                    <a href="{{ route('settings.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>{{ app()->getLocale() === 'en' ? 'System Settings' : 'ការកំណត់ប្រព័ន្ធ' }}</span>
                    </a>
                    @else
                    <a href="{{ route('profile.settings') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>{{ app()->getLocale() === 'en' ? 'Settings' : 'ការកំណត់' }}</span>
                    </a>
                    @endif

                    <div class="border-t border-slate-100 dark:border-slate-800 my-1"></div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-xs text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>{{ app()->getLocale() === 'en' ? 'Sign Out' : 'ចាកចេញ' }}</span>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</header>

<script>
    // Live ticking clock in header
    (function () {
        function updateClock() {
            const el = document.getElementById('header_live_clock');
            if (!el) return;
            const now = new Date();
            el.textContent = now.toLocaleTimeString();
        }
        setInterval(updateClock, 1000);
        updateClock();
    })();
</script>
