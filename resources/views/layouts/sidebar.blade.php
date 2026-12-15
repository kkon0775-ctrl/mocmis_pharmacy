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

        @php
            $sidebarUser = auth()->user();
            $sidebarFullAccess = $sidebarUser ? $sidebarUser->hasFullDepartmentAccess() : false;
            $sidebarAssignedDepartment = ($sidebarUser && $sidebarUser->hasApprovedDepartment()) ? $sidebarUser->department : null;
            $sidebarDepartmentCode = $sidebarAssignedDepartment?->code;
            $sidebarModuleDepartmentCodes = \App\Models\Department::MODULE_DEPARTMENT_CODES;
            $sidebarCanSeeModule = function (string $slug) use ($sidebarFullAccess, $sidebarDepartmentCode, $sidebarModuleDepartmentCodes): bool {
                if ($sidebarFullAccess) {
                    return true;
                }
                if (!isset($sidebarModuleDepartmentCodes[$slug])) {
                    return false;
                }
                return $sidebarDepartmentCode === $sidebarModuleDepartmentCodes[$slug];
            };

            // A section header shows only when at least one of its items is visible.
            $sidebarWarehouseModules = [
                ['receivings', ['stock.receive']],
                ['issuings', ['stock.issue']],
                ['requests', ['requests.manage', 'requests.approve']],
                ['transfers', ['transfers.manage', 'transfers.approve']],
                ['warehouses', ['warehouses.manage']],
                ['inventory', ['medicines.view']],
                ['batches', ['medicines.view', 'batches.manage']],
                ['expiration', ['medicines.view', 'batches.manage']],
                ['suppliers', ['suppliers.manage']],
                ['adjustments', ['stock.adjust']],
                ['movements', ['medicines.view', 'reports.view']],
            ];
            $sidebarShowWarehouseSection = false;
            foreach ($sidebarWarehouseModules as [$sidebarSlug, $sidebarPermissions]) {
                if (!$sidebarCanSeeModule($sidebarSlug)) {
                    continue;
                }
                foreach ($sidebarPermissions as $sidebarPermission) {
                    if ($sidebarUser?->hasPermission($sidebarPermission)) {
                        $sidebarShowWarehouseSection = true;
                        break 2;
                    }
                }
            }
        @endphp
        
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

        @if($sidebarCanSeeModule('medicines'))
        <!-- Section Header: Medicine & Inventory -->
        <div class="px-3 pt-3 pb-1" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                {{ app()->getLocale() === 'en' ? 'Medicine & Inventory' : 'គ្រប់គ្រងថ្នាំ & ស្តុក' }}
            </span>
        </div>
        @endif

        @if(auth()->user()?->hasPermission('medicines.view') && $sidebarCanSeeModule('medicines'))
        <!-- 2. គ្រប់គ្រងថ្នាំ (Medicine Management) -->
        <a href="{{ route('medicines.index') }}"
           style="--nav-accent: #22d3ee; --nav-hover-bg: rgba(6, 182, 212, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('medicines.*', 'categories.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Medicine Management' : 'គ្រប់គ្រងថ្នាំ' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('medicines.*', 'categories.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-cyan-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Medicine Management' : 'គ្រប់គ្រងថ្នាំ' }}
            </span>
        </a>
        @endif

        @if($sidebarShowWarehouseSection)
        <!-- Section Header: Warehouse Operations -->
        <div class="px-3 pt-3 pb-1" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                {{ app()->getLocale() === 'en' ? 'Warehouse Operations' : 'ប្រតិបត្តិការឃ្លាំង' }}
            </span>
        </div>
        @endif

        @if(auth()->user()?->hasPermission('stock.receive') && $sidebarCanSeeModule('receivings'))
        <!-- 4. ទទួលថ្នាំចូល (Stock Receiving) -->
        <a href="{{ route('receivings.index') }}"
           style="--nav-accent: #34d399; --nav-hover-bg: rgba(16, 185, 129, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('receivings.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Stock Receiving' : 'ទទួលថ្នាំចូល' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('receivings.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-emerald-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Stock Receiving' : 'ទទួលថ្នាំចូល' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('stock.issue') && $sidebarCanSeeModule('issuings'))
        <!-- 5. បញ្ចេញថ្នាំ (Stock Issuing) -->
        <a href="{{ route('issuings.index') }}"
           style="--nav-accent: #60a5fa; --nav-hover-bg: rgba(59, 130, 246, 0.22);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('issuings.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Stock Issuing' : 'បញ្ចេញថ្នាំ' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('issuings.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-blue-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Stock Issuing' : 'បញ្ចេញថ្នាំ' }}
            </span>
        </a>
        @endif

        @if((auth()->user()?->hasPermission('requests.manage') || auth()->user()?->hasPermission('requests.approve')) && $sidebarCanSeeModule('requests'))
        <!-- សំណើសុំថ្នាំ (Medicine Requests) -->
        <a href="{{ route('requests.index') }}"
           style="--nav-accent: #818cf8; --nav-hover-bg: rgba(99, 102, 241, 0.22);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('requests.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Medicine Requests' : 'សំណើសុំថ្នាំ' }}">
            <x-icon name="clipboard-list" class="w-5 h-5 shrink-0 {{ request()->routeIs('requests.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-indigo-400' }}" />
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Medicine Requests' : 'សំណើសុំថ្នាំ' }}
            </span>
        </a>
        @endif

        @if((auth()->user()?->hasPermission('transfers.manage') || auth()->user()?->hasPermission('transfers.approve')) && $sidebarCanSeeModule('transfers'))
        <!-- ផ្ទេរថ្នាំរវាងឃ្លាំង (Stock Transfers) -->
        <a href="{{ route('transfers.index') }}"
           style="--nav-accent: #c084fc; --nav-hover-bg: rgba(168, 85, 247, 0.22);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('transfers.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Stock Transfers' : 'ផ្ទេរថ្នាំរវាងឃ្លាំង' }}">
            <x-icon name="swap" class="w-5 h-5 shrink-0 {{ request()->routeIs('transfers.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-purple-400' }}" />
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Stock Transfers' : 'ផ្ទេរថ្នាំរវាងឃ្លាំង' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('warehouses.manage') && $sidebarCanSeeModule('warehouses'))
        <!-- ឃ្លាំងឱសថ (Warehouses) -->
        <a href="{{ route('warehouses.index') }}"
           style="--nav-accent: #2dd4bf; --nav-hover-bg: rgba(20, 184, 166, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('warehouses.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Warehouses' : 'ឃ្លាំងឱសថ' }}">
            <x-icon name="building" class="w-5 h-5 shrink-0 {{ request()->routeIs('warehouses.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-teal-400' }}" />
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Warehouses' : 'ឃ្លាំងឱសថ' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('medicines.view') && $sidebarCanSeeModule('inventory'))
        <!-- 6. គ្រប់គ្រងស្តុក (Warehouse Inventory) -->
        <a href="{{ route('inventory.index') }}"
           style="--nav-accent: #38bdf8; --nav-hover-bg: rgba(14, 165, 233, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('inventory.index') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Warehouse Inventory' : 'គ្រប់គ្រងស្តុក' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('inventory.index') ? 'text-blue-600' : 'text-slate-400 group-hover:text-sky-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Warehouse Inventory' : 'គ្រប់គ្រងស្តុក' }}
            </span>
        </a>
        @endif

        @if((auth()->user()?->hasPermission('medicines.view') || auth()->user()?->hasPermission('batches.manage')) && $sidebarCanSeeModule('batches'))
        <!-- 7. គ្រប់គ្រងលេខ Batch (Batch Management) -->
        <a href="{{ route('batches.index') }}"
           style="--nav-accent: #c084fc; --nav-hover-bg: rgba(168, 85, 247, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('batches.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Batch Management' : 'គ្រប់គ្រងលេខ Batch' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('batches.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-purple-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.875 14.25l1.214 1.942a2.25 2.25 0 001.908 1.058h2.006c.776 0 1.497-.4 1.908-1.058l1.214-1.942M2.41 9h4.636a2.25 2.25 0 011.872.992l1.64 2.46a2.25 2.25 0 001.872.992h.744a2.25 2.25 0 001.872-.992l1.64-2.46A2.25 2.25 0 0116.954 9h4.636M2.41 9a2.25 2.25 0 00-1.996 2.443l1.125 9A2.25 2.25 0 003.784 22.5h16.432a2.25 2.25 0 002.245-2.057l1.125-9A2.25 2.25 0 0021.59 9m-19.18 0A2.25 2.25 0 014.654 6.75h14.692a2.25 2.25 0 012.245 2.25" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Batch Management' : 'គ្រប់គ្រងលេខ Batch' }}
            </span>
        </a>
        @endif

        @if((auth()->user()?->hasPermission('medicines.view') || auth()->user()?->hasPermission('batches.manage')) && $sidebarCanSeeModule('expiration'))
        <!-- 8. ថ្ងៃផុតកំណត់ (Expiration Management) -->
        <a href="{{ route('expiration.index') }}"
           style="--nav-accent: #fb7185; --nav-hover-bg: rgba(244, 63, 94, 0.22);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('expiration.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Expiration Management' : 'ថ្ងៃផុតកំណត់' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('expiration.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-rose-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Expiration Management' : 'ថ្ងៃផុតកំណត់' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('suppliers.manage') && $sidebarCanSeeModule('suppliers'))
        <!-- 9. អ្នកផ្គត់ផ្គង់ (Supplier Management) -->
        <a href="{{ route('suppliers.index') }}"
           style="--nav-accent: #fbbf24; --nav-hover-bg: rgba(245, 158, 11, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('suppliers.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Supplier Management' : 'អ្នកផ្គត់ផ្គង់' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('suppliers.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-amber-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Supplier Management' : 'អ្នកផ្គត់ផ្គង់' }}
            </span>
        </a>
        @endif

        @if(auth()->user()?->hasPermission('stock.adjust') && $sidebarCanSeeModule('adjustments'))
        <!-- 10. កែតម្រូវស្តុក (Stock Adjustment) -->
        <a href="{{ route('adjustments.index') }}"
           style="--nav-accent: #fbbf24; --nav-hover-bg: rgba(245, 158, 11, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('adjustments.*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Stock Adjustment' : 'កែតម្រូវស្តុក' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('adjustments.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-amber-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Stock Adjustment' : 'កែតម្រូវស្តុក' }}
            </span>
        </a>
        @endif

        @if((auth()->user()?->hasPermission('medicines.view') || auth()->user()?->hasPermission('reports.view')) && $sidebarCanSeeModule('movements'))
        <!-- 11. ប្រវត្តិចលនាស្តុក (Stock Movement History) -->
        <a href="{{ route('movements.index') }}"
           style="--nav-accent: #818cf8; --nav-hover-bg: rgba(99, 102, 241, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('movements.index') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Stock Movement History' : 'ប្រវត្តិចលនាស្តុក' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('movements.index') ? 'text-blue-600' : 'text-slate-400 group-hover:text-indigo-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Stock Movement History' : 'ប្រវត្តិចលនាស្តុក' }}
            </span>
        </a>
        @endif

        @php
            $showAdminSection = $sidebarFullAccess || auth()->user()?->hasPermission('users.manage') || auth()->user()?->hasPermission('roles.manage') || auth()->user()?->hasPermission('settings.manage') || auth()->user()?->hasPermission('audit_logs.view');
        @endphp
        @if($showAdminSection)
        <!-- Section Header: Administration & Reports -->
        <div class="px-3 pt-3 pb-1" :class="{ 'lg:hidden': sidebarCollapsed }">
            <span class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                {{ app()->getLocale() === 'en' ? 'Administration & Reports' : 'រដ្ឋបាល & របាយការណ៍' }}
            </span>
        </div>
        @endif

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

        @if(auth()->user()?->hasPermission('reports.view') && $sidebarFullAccess)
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

        @if(auth()->user()?->hasPermission('reports.view') && !$sidebarFullAccess && $sidebarAssignedDepartment)
        <!-- Department Reports -->
        <a href="{{ route('departments.reports', $sidebarAssignedDepartment) }}"
           data-department-reports="{{ $sidebarAssignedDepartment->id }}"
           style="--nav-accent: #34d399; --nav-hover-bg: rgba(16, 185, 129, 0.2);"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-l-full text-xs font-semibold transition-all group {{ request()->routeIs('departments.reports*') ? 'nav-curved-active' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}"
           title="{{ app()->getLocale() === 'en' ? 'Department Reports' : 'របាយការណ៍ផ្នែក' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('departments.reports*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-emerald-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
            </svg>
            <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">
                {{ app()->getLocale() === 'en' ? 'Department Reports' : 'របាយការណ៍ផ្នែក' }}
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
