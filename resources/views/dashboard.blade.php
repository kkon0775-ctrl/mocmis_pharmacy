<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo" class="w-12 h-12 rounded-2xl object-contain bg-white p-1 border border-slate-200 dark:border-slate-700 shadow-xs shrink-0">
                <div>
                    <div class="flex items-center gap-2 text-xs text-blue-600 dark:text-blue-400 font-bold uppercase tracking-wider mb-0.5">
                        <span>OMCMIS</span>
                        <span>•</span>
                        <span>ផ្ទាំងព័ត៌មានឃ្លាំងឱសថស្ថាន (Dashboard)</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                        ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ
                    </h1>
                    @if(!empty($dashboardDepartment))
                    <div data-dashboard-department="{{ $dashboardDepartment->id }}"
                         class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 text-[11px] font-bold border border-cyan-200 dark:border-cyan-900">
                        <x-icon name="building" class="w-3.5 h-3.5" />
                        <span>{{ app()->getLocale() === 'en' ? 'Department' : 'ផ្នែក' }}: {{ $dashboardDepartment->name }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex items-center gap-2.5 flex-wrap">
                @if(auth()->user()?->hasPermission('stock.receive'))
                <a href="{{ route('receivings.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>{{ __('+ ទទួលថ្នាំចូល') }}</span>
                </a>
                @endif
                @if(auth()->user()?->hasPermission('stock.issue'))
                <a href="{{ route('issuings.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    <span>{{ __('+ បញ្ចេញថ្នាំ') }}</span>
                </a>
                @endif
                @if(auth()->user()?->hasPermission('requests.manage'))
                <a href="{{ route('requests.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95">
                    <span>{{ __('+ សំណើសុំថ្នាំ') }}</span>
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- 1. Top Statistics Row (10 Core Metrics) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4">
            
            <!-- Total Medicines -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ថ្នាំសរុប</div>
                    <div class="text-lg sm:text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($totalMedicines) }} <span class="text-xs font-normal text-slate-400">មុខ</span></div>
                </div>
            </div>

            <!-- Total Categories -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ប្រភេទថ្នាំ</div>
                    <div class="text-lg sm:text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($totalCategories) }} <span class="text-xs font-normal text-slate-400">ប្រភេទ</span></div>
                </div>
            </div>

            <!-- Total Usable Stock Quantity (Non-Expired) -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5"
                 title="បរិមាណឱសថដែលអាចប្រើប្រាស់បាន ដោយមិនរាប់បញ្ចូលឱសថផុតកំណត់។">
                <div class="w-11 h-11 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ស្តុកប្រើបានសរុប (មិនផុតកំណត់)</div>
                    <div class="text-lg sm:text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($totalStockQuantity) }} <span class="text-xs font-normal text-slate-400">ឯកតា</span></div>
                    <p class="text-[10px] text-slate-400 leading-tight mt-0.5">បរិមាណឱសថដែលអាចប្រើប្រាស់បាន ដោយមិនរាប់បញ្ចូលឱសថផុតកំណត់។</p>
                </div>
            </div>

            <!-- Low Stock Medicines -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ស្តុកទាប (Low Stock)</div>
                    <div class="text-lg sm:text-xl font-black text-amber-600 dark:text-amber-400 mt-0.5">{{ number_format($lowStockCount) }} <span class="text-xs font-normal text-slate-400">មុខ</span></div>
                </div>
            </div>

            <!-- Out of Stock Medicines -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">អស់ពីស្តុក (Out of Stock)</div>
                    <div class="text-lg sm:text-xl font-black text-rose-600 dark:text-rose-400 mt-0.5">{{ number_format($outOfStockCount) }} <span class="text-xs font-normal text-slate-400">មុខ</span></div>
                </div>
            </div>

            <!-- Expired Medicines -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ផុតកំណត់ (Expired)</div>
                    <div class="text-lg sm:text-xl font-black text-rose-600 dark:text-rose-400 mt-0.5">{{ number_format($expiredMedicinesCount) }} <span class="text-xs font-normal text-slate-400">Batch</span></div>
                </div>
            </div>

            <!-- Near Expiration (<=90 days) -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ជិតផុតកំណត់ (≤90 ថ្ងៃ)</div>
                    <div class="text-lg sm:text-xl font-black text-amber-600 dark:text-amber-400 mt-0.5">{{ number_format($nearExpirationCount) }} <span class="text-xs font-normal text-slate-400">Batch</span></div>
                </div>
            </div>

            <!-- Today's Receiving -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ទទួលចូលថ្ងៃនេះ</div>
                    <div class="text-lg sm:text-xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5">{{ number_format($todayReceivingQty) }} <span class="text-xs font-normal text-slate-400">({{ $todayReceivingsCount }} ប័ណ្ណ)</span></div>
                </div>
            </div>

            <!-- Today's Issuing -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">បញ្ចេញថ្ងៃនេះ</div>
                    <div class="text-lg sm:text-xl font-black text-blue-600 dark:text-blue-400 mt-0.5">{{ number_format($todayIssuingQty) }} <span class="text-xs font-normal text-slate-400">({{ $todayIssuingsCount }} ប័ណ្ណ)</span></div>
                </div>
            </div>

            <!-- Total Suppliers -->
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                </div>
                <div>
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">អ្នកផ្គត់ផ្គង់</div>
                    <div class="text-lg sm:text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($totalSuppliers) }} <span class="text-xs font-normal text-slate-400">ក្រុមហ៊ុន</span></div>
                </div>
            </div>

        </div>

        <!-- 2. Charts Row: Monthly Receiving vs Issuing & Inventory by Category -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Monthly Trends Chart (lg:col-span-8) -->
            <div class="lg:col-span-8 p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">ស្ថិតិចលនាទទួលចូល និងបញ្ចេញថ្នាំប្រចាំខែ</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">ប្រៀបធៀបបរិមាណទទួលចូល (Receiving) និងបញ្ចេញ (Issuing) រយៈពេល ៦ ខែចុងក្រោយ</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/60">Live Analytics</span>
                </div>
                <div class="h-72">
                    <canvas id="monthlyOperationsChart"></canvas>
                </div>
            </div>

            <!-- Category Stock Distribution Chart (lg:col-span-4) -->
            <div class="lg:col-span-4 p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white mb-1">សមាមាត្រស្តុកតាមប្រភេទ</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">ការបែងចែកបរិមាណថ្នាំក្នុងឃ្លាំងតាមប្រភេទនីមួយៗ</p>
                    <div class="h-56 relative flex items-center justify-center">
                        <canvas id="categoryStockChart"></canvas>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500">
                    <span>ប្រភេទថ្នាំសរុប៖ {{ $totalCategories }}</span>
                    <a href="{{ route('categories.index') }}" class="text-blue-600 dark:text-blue-400 font-bold hover:underline">មើលទាំងអស់ →</a>
                </div>
            </div>

        </div>

        <!-- 3. Urgent Alerts & Recent Activities -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Urgent Near Expiry & Low Stock Alerts (lg:col-span-6) -->
            <div class="lg:col-span-6 space-y-6">
                
                <!-- Urgent Near Expiry (<=60 days) -->
                <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">ការព្រមាន៖ ថ្នាំជិតផុតកំណត់ (Urgent Expiry)</h3>
                        </div>
                        <a href="{{ route('expiration.index') }}" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">មើលទាំងអស់ →</a>
                    </div>

                    @if($urgentNearExpiry->isEmpty())
                        <div class="text-center py-8 text-xs text-slate-400">
                            ពុំមានកញ្ចប់ថ្នាំណាជិតផុតកំណត់ក្នុងរយៈពេល ៦០ ថ្ងៃខាងមុខឡើយ
                        </div>
                    @else
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($urgentNearExpiry as $ub)
                                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 dark:text-white truncate">{{ $ub->medicine->name }}</div>
                                        <div class="text-[11px] text-slate-500 flex items-center gap-2 mt-0.5">
                                            <span>Batch: <strong class="text-slate-700 dark:text-slate-300">{{ $ub->batch_number }}</strong></span>
                                            <span>•</span>
                                            <span>នៅសល់៖ <strong class="text-blue-600 dark:text-blue-400">{{ $ub->remaining_quantity }} {{ $ub->medicine->unit }}</strong></span>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold border shrink-0 {{ $ub->expiration_badge['class'] }}">
                                        {{ $ub->expiration_badge['text'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Urgent Low Stock Alert -->
                <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">ថ្នាំស្តុកទាប & អស់ពីស្តុក</h3>
                        </div>
                        <a href="{{ route('inventory.index', ['stock_status' => 'low_stock']) }}" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">ពិនិត្យស្តុក →</a>
                    </div>

                    @if($urgentLowStock->isEmpty())
                        <div class="text-center py-6 text-xs text-slate-400">
                            ថ្នាំទាំងអស់សុទ្ធតែមានស្តុកគ្រប់គ្រាន់
                        </div>
                    @else
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($urgentLowStock as $ls)
                                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 dark:text-white truncate">{{ $ls->name }}</div>
                                        <div class="text-[11px] text-slate-500 flex items-center gap-2 mt-0.5">
                                            <span>កូដ៖ {{ $ls->code }}</span>
                                            <span>•</span>
                                            <span>កម្រិតអប្បបរមា៖ {{ $ls->min_stock_level }} {{ $ls->unit }}</span>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="font-bold {{ $ls->total_stock == 0 ? 'text-rose-600' : 'text-amber-600' }}">
                                            {{ $ls->total_stock }} {{ $ls->unit }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">{{ $ls->stock_status_label }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

            <!-- Recent Stock Movements Audit Trail (lg:col-span-6) -->
            <div class="lg:col-span-6 p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">សកម្មភាពចលនាស្តុកថ្មីៗ (Recent Movements)</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">កំណត់ត្រាទទួលចូល បញ្ចេញ និងកែតម្រូវស្តុកចុងក្រោយ</p>
                    </div>
                    <a href="{{ route('movements.index') }}" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">ប្រវត្តិពេញលេញ →</a>
                </div>

                @if($recentMovements->isEmpty())
                    <div class="text-center py-12 text-xs text-slate-400">
                        ពុំទាន់មានសកម្មភាពចលនាស្តុកនៅឡើយទេ
                    </div>
                @else
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($recentMovements as $mv)
                            <div class="py-3 flex items-start justify-between gap-3 text-xs">
                                <div class="flex items-start gap-3 min-w-0">
                                    <img src="{{ $mv->user?->profile_photo_url ?? asset('images/default-avatar.png') }}"
                                         alt="{{ $mv->user?->name ?? 'System' }}"
                                         class="w-8 h-8 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0 mt-0.5">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $mv->type_badge['class'] }}">
                                                {{ $mv->type_badge['text'] }}
                                            </span>
                                            <span class="font-bold text-slate-900 dark:text-white truncate">{{ $mv->medicine->name }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-1">
                                            <span>លេខប័ណ្ណ៖ <strong class="text-slate-700 dark:text-slate-300">{{ $mv->reference_number ?? 'N/A' }}</strong></span>
                                            @if($mv->batch)
                                                <span class="ml-2">• Batch: {{ $mv->batch->batch_number }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            <span>{{ $mv->movement_date?->format('d/m/Y') }}</span>
                                            <span class="ml-1">• ដោយ៖ {{ $mv->user?->name ?? 'System' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="font-bold text-sm {{ $mv->quantity > 0 ? 'text-emerald-600' : 'text-blue-600' }}">
                                        {{ $mv->quantity > 0 ? '+' . $mv->quantity : $mv->quantity }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">ស្តុកនៅសល់៖ {{ $mv->current_stock }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <!-- 4. Recent Receivings, Issuings, Requests & Transfers (Real DB Records) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Receivings & Issuings -->
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">ប្រតិបត្តិការទទួល & បញ្ចេញថ្មីៗ</h3>
                    <div class="flex gap-3 text-xs font-bold">
                        @if(auth()->user()?->hasPermission('stock.receive'))<a href="{{ route('receivings.index') }}" class="text-emerald-600 hover:underline">ទទួលចូល</a>@endif
                        @if(auth()->user()?->hasPermission('stock.issue'))<a href="{{ route('issuings.index') }}" class="text-blue-600 hover:underline">បញ្ចេញ</a>@endif
                    </div>
                </div>
                <div class="space-y-2 text-xs">
                    @forelse($recentReceivings as $rc)
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-mono font-bold text-emerald-700 dark:text-emerald-400">{{ $rc->receiving_number }}</span>
                                <span class="text-slate-500 ml-1 truncate">• {{ $rc->supplier?->name }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $rc->status_badge['class'] }}">{{ $rc->receiving_date?->format('d/m/Y') }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4 text-slate-400">មិនទាន់មានកំណត់ត្រាទទួលចូល</div>
                    @endforelse
                    @forelse($recentIssuings as $is)
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-mono font-bold text-blue-700 dark:text-blue-400">{{ $is->issuing_number }}</span>
                                <span class="text-slate-500 ml-1 truncate">• {{ $is->receiving_department }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $is->status_badge['class'] }}">{{ $is->issuing_date?->format('d/m/Y') }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4 text-slate-400">មិនទាន់មានកំណត់ត្រាបញ្ចេញថ្នាំ</div>
                    @endforelse
                </div>
            </div>

            <!-- Recent Requests & Transfers -->
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">សំណើសុំថ្នាំ & ផ្ទេររវាងឃ្លាំងថ្មីៗ ({{ $pendingRequestsCount }} សំណើ / {{ $pendingTransfersCount }} ផ្ទេរកំពុងរង់ចាំ)</h3>
                    <div class="flex gap-3 text-xs font-bold">
                        @if(auth()->user()?->hasPermission('requests.manage') || auth()->user()?->hasPermission('requests.approve'))<a href="{{ route('requests.index') }}" class="text-indigo-600 hover:underline">សំណើ</a>@endif
                        @if(auth()->user()?->hasPermission('transfers.manage') || auth()->user()?->hasPermission('transfers.approve'))<a href="{{ route('transfers.index') }}" class="text-purple-600 hover:underline">ផ្ទេរឃ្លាំង</a>@endif
                    </div>
                </div>
                <div class="space-y-2 text-xs">
                    @forelse($recentRequests as $rq)
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-mono font-bold text-indigo-700 dark:text-indigo-400">{{ $rq->request_number }}</span>
                                <span class="text-slate-500 ml-1 truncate">• {{ $rq->type_label }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $rq->status_badge['class'] }}">{{ $rq->status_badge['text'] }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4 text-slate-400">មិនទាន់មានសំណើសុំថ្នាំ</div>
                    @endforelse
                    @forelse($recentTransfers as $tr)
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-mono font-bold text-purple-700 dark:text-purple-400">{{ $tr->transfer_number }}</span>
                                <span class="text-slate-500 ml-1 truncate">• {{ $tr->sourceWarehouse?->code }} → {{ $tr->destinationWarehouse?->code }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $tr->status_badge['class'] }}">{{ $tr->status_badge['text'] }}</span>
                        </div>
                    @empty
                        <div class="text-center py-4 text-slate-400">មិនទាន់មានការផ្ទេររវាងឃ្លាំង</div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

    <!-- Chart.js Script for Live Charts -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Monthly Receiving vs Issuing Bar/Line Chart
            const ctxMonthly = document.getElementById('monthlyOperationsChart')?.getContext('2d');
            if (ctxMonthly) {
                new Chart(ctxMonthly, {
                    type: 'bar',
                    data: {
                        labels: @json($months),
                        datasets: [
                            {
                                label: 'ទទួលចូល (Receiving)',
                                data: @json($receivingChartData),
                                backgroundColor: 'rgba(16, 185, 129, 0.8)',
                                borderColor: 'rgb(16, 185, 129)',
                                borderWidth: 1,
                                borderRadius: 8,
                            },
                            {
                                label: 'បញ្ចេញ (Issuing)',
                                data: @json($issuingChartData),
                                backgroundColor: 'rgba(37, 99, 235, 0.8)',
                                borderColor: 'rgb(37, 99, 235)',
                                borderWidth: 1,
                                borderRadius: 8,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    font: { family: "'Plus Jakarta Sans', 'Kantumruy Pro', sans-serif", size: 11 }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(148, 163, 184, 0.1)' }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // 2. Category Stock Doughnut Chart
            const ctxCategory = document.getElementById('categoryStockChart')?.getContext('2d');
            const categoryData = @json($categoriesStock);
            if (ctxCategory && categoryData.length > 0) {
                new Chart(ctxCategory, {
                    type: 'doughnut',
                    data: {
                        labels: categoryData.map(c => c.name),
                        datasets: [{
                            data: categoryData.map(c => c.stock),
                            backgroundColor: [
                                '#3b82f6', '#10b981', '#f59e0b', '#8b5cf6',
                                '#ec4899', '#06b6d4', '#6366f1', '#14b8a6'
                            ],
                            borderWidth: 2,
                            borderColor: document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        cutout: '65%'
                    }
                });
            }
        });
    </script>
</x-app-layout>
