<!-- Left Sidebar Navigation for OMCMIS -->
<style>
/* 1. Eliminate any scrollbar gutter completely in all browsers */
.no-scrollbar::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
    height: 0 !important;
}
.no-scrollbar {
    -ms-overflow-style: none !important;
    scrollbar-width: none !important;
}

/* 2. Carved Active Navigation Tab (Inverted Border Radius) */
.nav-curved-active {
    position: relative !important;
    background-color: var(--color-canvas, #edf1f5) !important;
    color: #2563eb !important;
    border-radius: 9999px 0 0 9999px !important;
    margin-right: -2px !important;
    width: calc(100% + 2px) !important;
    font-weight: 700 !important;
    z-index: 30 !important;
}

.nav-curved-active svg,
.nav-curved-active div svg {
    color: #2563eb !important;
}

/* Top Concave Inverted Curve */
.nav-curved-active::before {
    content: "" !important;
    position: absolute !important;
    top: -20px !important;
    right: 0 !important;
    width: 20px !important;
    height: 20px !important;
    background: radial-gradient(circle at top left, transparent 19.5px, var(--color-canvas, #edf1f5) 20px) !important;
    pointer-events: none !important;
    z-index: 30 !important;
}

/* Bottom Concave Inverted Curve */
.nav-curved-active::after {
    content: "" !important;
    position: absolute !important;
    bottom: -20px !important;
    right: 0 !important;
    width: 20px !important;
    height: 20px !important;
    background: radial-gradient(circle at bottom left, transparent 19.5px, var(--color-canvas, #edf1f5) 20px) !important;
    pointer-events: none !important;
    z-index: 30 !important;
}

/* Dark Mode Inverted Curves */
:where(.dark, .dark *) .nav-curved-active,
html.dark .nav-curved-active {
    background-color: #020617 !important;
    color: #60a5fa !important;
}

:where(.dark, .dark *) .nav-curved-active svg,
:where(.dark, .dark *) .nav-curved-active div svg,
html.dark .nav-curved-active svg,
html.dark .nav-curved-active div svg {
    color: #60a5fa !important;
}

:where(.dark, .dark *) .nav-curved-active::before,
html.dark .nav-curved-active::before {
    background: radial-gradient(circle at top left, transparent 19.5px, #020617 20px) !important;
}

:where(.dark, .dark *) .nav-curved-active::after,
html.dark .nav-curved-active::after {
    background: radial-gradient(circle at bottom left, transparent 19.5px, #020617 20px) !important;
}

/* 3. Smooth Modern Hover Effect for Inactive Sidebar Menu Items */
#sidebar-nav-scroll a:not(.nav-curved-active) {
    position: relative;
    cursor: pointer;
    transition: background 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
}

#sidebar-nav-scroll a:not(.nav-curved-active) svg,
#sidebar-nav-scroll a:not(.nav-curved-active) span {
    transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), color 0.2s ease;
}

#sidebar-nav-scroll a:not(.nav-curved-active):hover {
    background: linear-gradient(90deg, var(--nav-hover-bg, rgba(37, 99, 235, 0.22)) 0%, rgba(30, 41, 59, 0.65) 100%) !important;
    color: #ffffff !important;
    box-shadow: inset 3px 0 0 var(--nav-accent, #3b82f6);
}

#sidebar-nav-scroll a:not(.nav-curved-active):hover svg {
    transform: scale(1.1);
}

#sidebar-nav-scroll a:not(.nav-curved-active):hover span {
    transform: translateX(4px);
}
</style>

<aside
    :class="{
        'translate-x-0': sidebarOpen,
        '-translate-x-full': !sidebarOpen,
        'lg:translate-x-0': true,
        'lg:w-64': !sidebarCollapsed,
        'lg:w-20': sidebarCollapsed
    }"
    class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-300 flex flex-col transition-all duration-300 ease-in-out shadow-2xl shrink-0"
    x-cloak
>
    <!-- Sidebar Header / Brand Logo -->
    <div class="h-16 shrink-0 flex items-center justify-between px-4 border-b border-slate-200 bg-white transition-colors">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 overflow-hidden group">
            <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo"
                class="w-10 h-10 rounded-xl object-contain bg-white p-1 border border-slate-200 shrink-0 group-hover:scale-105 transition-transform duration-300 shadow-xs">
            <div class="flex flex-col whitespace-nowrap transition-opacity duration-200" :class="{ 'lg:hidden': sidebarCollapsed, 'block': !sidebarCollapsed }">
                <span class="font-extrabold text-slate-900 text-base tracking-tight leading-none">OMCMIS <span class="text-blue-600 text-xs font-semibold">PHARMACY</span></span>
                <span class="text-[10px] text-slate-600 font-semibold tracking-wide mt-0.5 truncate">
                    {{ app()->getLocale() === 'en' ? 'Oddar Meanchey Referral Hospital' : 'មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ' }}
                </span>
            </div>
        </a>

        <!-- Mobile Close Button -->
        <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <!-- Navigation Scrollable Area -->
    <div id="sidebar-nav-scroll" class="flex-1 overflow-y-auto no-scrollbar py-4 pl-3 pr-0 space-y-1">
        
        <!-- Section Header: Overview -->
        <div class="px-3 pt-1 pb-1" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                {{ app()->getLocale() === 'en' ? 'Overview' : 'ទិដ្ឋភាពទូទៅ' }}
            </span>
        </div>

        <!-- 1. Dashboard / ផ្ទាំងគ្រប់គ្រង -->
        <a href="{{ route('dashboard') }}"
           style="--nav-accent: #60a5fa; --nav-hover-bg: rgba(59, 130, 246, 0.22);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('dashboard') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Dashboard' : 'ផ្ទាំងគ្រប់គ្រង' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-blue-600' : 'text-slate-400 group-hover:text-blue-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Dashboard' : 'ផ្ទាំងគ្រប់គ្រង' }}
            </span>
        </a>

        {{-- Departments: ONE unified list. Only the approved department unlocks
             and shows its child modules. Every other department stays visible
             but locked: no link, no expansion. --}}
        @php
            $sidebarDepartments = $sidebarDepartments ?? collect();
            $sidebarDepartmentId = $sidebarDepartmentId ?? null;
            $sidebarAllDepartments = $sidebarAllDepartments ?? false;
            $sidebarModuleDepartmentId = $sidebarModuleDepartmentId ?? null;
            $sidebarReportDepartment = $sidebarReportDepartment ?? null;
            $sidebarModules = $sidebarModules ?? [];
        @endphp
        @if($sidebarDepartments->isNotEmpty() || !empty($sidebarModules))
        <div class="px-3 pt-3 pb-1" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                {{ app()->getLocale() === 'en' ? 'Departments' : 'ផ្នែកទទួលបន្ទុក' }}
            </span>
        </div>

        @foreach($sidebarDepartments as $department)
            @php
                $currentDepartment = request()->route('department');
                $currentDepartmentId = $currentDepartment instanceof \App\Models\Department ? $currentDepartment->id : $currentDepartment;
                $departmentIsCurrent = (string) $currentDepartmentId === (string) $department->id && request()->routeIs('departments.*');
                $departmentUnlocked = $sidebarAllDepartments || $sidebarDepartmentId === (int) $department->id;
                $showModules = $departmentUnlocked && $sidebarModuleDepartmentId !== null && (int) $sidebarModuleDepartmentId === (int) $department->id;
            @endphp

            @if($departmentUnlocked)
            <a href="{{ route('departments.show', $department) }}"
               data-department-unlocked="{{ $department->id }}"
               style="--nav-accent: #22d3ee; --nav-hover-bg: rgba(6, 182, 212, 0.2);"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ $departmentIsCurrent ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
               title="{{ $department->name }}">
                <x-icon name="building" class="w-5 h-5 shrink-0 {{ $departmentIsCurrent ? 'text-blue-600' : 'text-slate-400 group-hover:text-cyan-400' }}" />
                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                    {{ $department->name }}
                </span>
            </a>

                @if($showModules && !empty($sidebarModules))
                    @foreach($sidebarModules as $module)
                    <a href="{{ $module['url'] }}"
                       data-department-module="{{ $module['slug'] }}"
                       class="flex items-center gap-2.5 pl-10 pr-3 py-1.5 rounded-l-full text-[11px] font-semibold transition-all {{ $module['active'] ? 'text-blue-300 bg-slate-800/60' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
                       :class="{ 'lg:hidden': sidebarCollapsed }"
                       title="{{ app()->getLocale() === 'en' ? $module['en'] : $module['km'] }}">
                        <x-icon :name="$module['icon']" class="w-3.5 h-3.5 shrink-0" />
                        <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                            {{ app()->getLocale() === 'en' ? $module['en'] : $module['km'] }}
                        </span>
                    </a>
                    @endforeach
                @endif
            @else
            <div data-department-locked="{{ $department->id }}"
                 aria-disabled="true"
                 title="You do not have permission to access this department."
                 class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold text-slate-500/80 opacity-70 cursor-not-allowed select-none">
                <svg class="w-5 h-5 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                    {{ $department->name }}
                </span>
                <span class="sr-only">You do not have permission to access this department.</span>
            </div>
            @endif
        @endforeach

        {{-- When the approved department repeats a module name, its row is not
             drawn. Its modules stay here, once, under the section header. --}}
        @if(!empty($sidebarModules) && !$sidebarDepartments->contains('id', $sidebarModuleDepartmentId))
            @foreach($sidebarModules as $module)
            <a href="{{ $module['url'] }}"
               data-department-module="{{ $module['slug'] }}"
               class="flex items-center gap-2.5 pl-8 pr-3 py-1.5 rounded-l-full text-[11px] font-semibold transition-all {{ $module['active'] ? 'text-blue-300 bg-slate-800/60' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
               :class="{ 'lg:hidden': sidebarCollapsed }"
               title="{{ app()->getLocale() === 'en' ? $module['en'] : $module['km'] }}">
                <x-icon :name="$module['icon']" class="w-3.5 h-3.5 shrink-0" />
                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                    {{ app()->getLocale() === 'en' ? $module['en'] : $module['km'] }}
                </span>
            </a>
            @endforeach
        @endif
        @endif

        {{-- Department reports: the approved department only --}}
        @if($sidebarReportDepartment && auth()->user()?->hasPermission('reports.view'))
        <div class="px-3 pt-3 pb-1" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                {{ app()->getLocale() === 'en' ? 'Reports' : 'របាយការណ៍' }}
            </span>
        </div>

        <a href="{{ route('departments.reports', $sidebarReportDepartment) }}"
           data-department-reports="{{ $sidebarReportDepartment->id }}"
           style="--nav-accent: #34d399; --nav-hover-bg: rgba(16, 185, 129, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('departments.reports*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Department Reports' : 'របាយការណ៍ផ្នែក' }}">
            <x-icon name="chart-bar" class="w-5 h-5 shrink-0 {{ request()->routeIs('departments.reports*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-emerald-400' }}" />
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Department Reports' : 'របាយការណ៍ផ្នែក' }}
            </span>
        </a>
        @endif

        <!-- Section Header: Administration -->
        <div class="px-3 pt-3 pb-1" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                {{ app()->getLocale() === 'en' ? 'Administration' : 'រដ្ឋបាល' }}
            </span>
        </div>

        @if(auth()->user()?->hasPermission('users.manage'))
        <!-- 12. គ្រប់គ្រងអ្នកប្រើប្រាស់ (User Management) -->
        <a href="{{ route('users.index') }}"
           style="--nav-accent: #a78bfa; --nav-hover-bg: rgba(139, 92, 246, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('users.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'User Management' : 'គ្រប់គ្រងអ្នកប្រើប្រាស់' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('users.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-violet-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'User Management' : 'គ្រប់គ្រងអ្នកប្រើប្រាស់' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('roles.manage'))
        <!-- 13. តួនាទី និងសិទ្ធិ (Roles and Permissions) -->
        <a href="{{ route('roles.index') }}"
           style="--nav-accent: #c084fc; --nav-hover-bg: rgba(168, 85, 247, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('roles.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Roles & Permissions' : 'តួនាទី និងសិទ្ធិ' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('roles.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-purple-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Roles & Permissions' : 'តួនាទី និងសិទ្ធិ' }}
            </span>
        </a>
        @endif

        {{-- Employees use the department reports menu above. The global report
             page stays for admin and super admin only. --}}
        @if(auth()->user()?->hasPermission('reports.view') && auth()->user()?->hasFullDepartmentAccess())
        <!-- 14. របាយការណ៍ និងស្ថិតិ (Reports and Statistics) -->
        <a href="{{ route('reports.index') }}"
           style="--nav-accent: #34d399; --nav-hover-bg: rgba(16, 185, 129, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('reports.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Reports & Statistics' : 'របាយការណ៍ និងស្ថិតិ' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('reports.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-emerald-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Reports & Statistics' : 'របាយការណ៍ និងស្ថិតិ' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('settings.manage'))
        <!-- 15. ការកំណត់ប្រព័ន្ធ (System Settings) -->
        <a href="{{ route('settings.index') }}"
           style="--nav-accent: #60a5fa; --nav-hover-bg: rgba(59, 130, 246, 0.22);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('settings.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'System Settings' : 'ការកំណត់ប្រព័ន្ធ' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('settings.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-blue-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'System Settings' : 'ការកំណត់ប្រព័ន្ធ' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('audit_logs.view'))
        <!-- 16. កំណត់ត្រាសវនកម្ម (Audit Logs) -->
        <a href="{{ route('audit-logs.index') }}"
           style="--nav-accent: #cbd5e1; --nav-hover-bg: rgba(148, 163, 184, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('audit-logs.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Audit Logs' : 'កំណត់ត្រាសវនកម្ម' }}">
            <x-icon name="document-text" class="w-5 h-5 shrink-0 {{ request()->routeIs('audit-logs.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-200' }}" />
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Audit Logs' : 'កំណត់ត្រាសវនកម្ម' }}
            </span>
        </a>
        @endif

    </div>

    <!-- Sidebar Bottom Profile Quick Card -->
    <div class="p-3 border-t border-slate-800 bg-slate-950/60">
        <a href="{{ route('profile.show') }}" class="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-800/80 transition-colors group">
            <img src="{{ auth()->user()?->profile_photo_url ?? asset('images/default-avatar.png') }}" alt="User Avatar"
                 class="w-9 h-9 rounded-xl object-cover bg-slate-800 border border-slate-700 shrink-0">
            <div class="flex flex-col min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
                <span class="text-xs font-bold text-white truncate group-hover:text-blue-400 transition-colors">{{ auth()->user()?->name ?? (app()->getLocale() === 'en' ? 'Staff' : 'បុគ្គលិក') }}</span>
                <span class="text-[10px] text-blue-300/80 truncate">
                    @if(app()->getLocale() === 'en')
                        {{ auth()->user()?->roles->first()?->name ? ucwords(str_replace(['_', '-'], ' ', auth()->user()?->roles->first()?->name)) : 'Warehouse Staff' }}
                    @else
                        {{ auth()->user()?->roles->first()?->display_name_km ?? 'បុគ្គលិកឃ្លាំង' }}
                    @endif
                </span>
            </div>
        </a>
    </div>
</aside>

<script>
    (function () {
        const nav = document.getElementById('sidebar-nav-scroll');
        if (!nav) return;

        // 1. Restore previous scroll position immediately (prevents jumping to top)
        const savedScroll = sessionStorage.getItem('omcmis_sidebar_scroll');
        if (savedScroll !== null) {
            nav.scrollTop = parseInt(savedScroll, 10) || 0;
        }

        // 2. Ensure the active menu item is visible if navigated via in-page links
        const activeLink = nav.querySelector('.nav-curved-active');
        if (activeLink) {
            const navRect = nav.getBoundingClientRect();
            const linkRect = activeLink.getBoundingClientRect();
            if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
                activeLink.scrollIntoView({ block: 'center', behavior: 'instant' });
            }
        }

        // 3. Save scroll position whenever user scrolls or clicks a menu link
        nav.addEventListener('scroll', function () {
            sessionStorage.setItem('omcmis_sidebar_scroll', nav.scrollTop);
        }, { passive: true });

        nav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                sessionStorage.setItem('omcmis_sidebar_scroll', nav.scrollTop);
            });
        });
    })();
</script>
