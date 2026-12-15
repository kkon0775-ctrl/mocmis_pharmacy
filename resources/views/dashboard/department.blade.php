<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.png') }}" alt="OMCMIS Logo" class="w-12 h-12 rounded-2xl object-contain bg-white p-1 border border-slate-200 dark:border-slate-700 shadow-xs shrink-0">
                <div>
                    <div class="flex items-center gap-2 text-xs text-blue-600 dark:text-blue-400 font-bold uppercase tracking-wider mb-0.5">
                        <span>OMCMIS</span>
                        <span>•</span>
                        <span>{{ app()->getLocale() === 'en' ? 'Department Dashboard' : 'ផ្ទាំងព័ត៌មានផ្នែក' }}</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                        {{ $dashboardDepartment?->name ?? (app()->getLocale() === 'en' ? 'My Department' : 'ផ្នែករបស់ខ្ញុំ') }}
                    </h1>
                    @if($dashboardDepartment)
                    <div data-dashboard-department="{{ $dashboardDepartment->id }}"
                         class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 text-[11px] font-bold border border-cyan-200 dark:border-cyan-900">
                        <x-icon name="building" class="w-3.5 h-3.5" />
                        <span>{{ app()->getLocale() === 'en' ? 'Department' : 'ផ្នែក' }}: {{ $dashboardDepartment->name }}</span>
                    </div>
                    @endif
                </div>
            </div>

            @if($moduleUrl && $modulePermission && auth()->user()?->hasPermission($modulePermission))
            <a href="{{ $moduleUrl }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95">
                <span>{{ $moduleLabel }}</span>
                <span>→</span>
            </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">

        @if(!empty($notice))
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs font-semibold text-amber-800 dark:text-amber-300">
            {{ $notice }}
        </div>
        @endif

        @php
            $toneClasses = [
                'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400',
                'blue' => 'bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400',
                'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400',
                'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400',
                'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400',
                'purple' => 'bg-purple-50 text-purple-600 dark:bg-purple-950/60 dark:text-purple-400',
                'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400',
                'teal' => 'bg-teal-50 text-teal-600 dark:bg-teal-950/60 dark:text-teal-400',
                'slate' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            ];

            $badgeClasses = [
                'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-900',
                'blue' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-900',
                'amber' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-900',
                'rose' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-900',
                'slate' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            ];
        @endphp

        @if(!empty($cards))
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            @foreach($cards as $card)
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl {{ $toneClasses[$card['tone']] ?? $toneClasses['slate'] }} flex items-center justify-center shrink-0">
                    <x-icon :name="$card['icon']" class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400 truncate">{{ $card['label'] }}</div>
                    <div class="text-lg sm:text-xl font-black text-slate-900 dark:text-white mt-0.5">
                        {{ number_format((int) $card['value']) }}
                        <span class="text-xs font-normal text-slate-400">{{ $card['unit'] }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            @if(!empty($chart))
            <div class="lg:col-span-7 p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $chart['title'] }}</h2>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 border border-blue-200 dark:border-blue-900/60">
                        {{ app()->getLocale() === 'en' ? 'My department' : 'ផ្នែករបស់ខ្ញុំ' }}
                    </span>
                </div>
                <div class="h-72">
                    <canvas id="departmentChart"></canvas>
                </div>
            </div>
            @endif

            <div class="{{ !empty($chart) ? 'lg:col-span-5' : 'lg:col-span-12' }} p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $recent['title'] }}</h3>
                    @if($moduleUrl && $modulePermission && auth()->user()?->hasPermission($modulePermission))
                    <a href="{{ $moduleUrl }}" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                        {{ app()->getLocale() === 'en' ? 'View all' : 'មើលទាំងអស់' }} →
                    </a>
                    @endif
                </div>

                @if(empty($recent['rows']))
                <div class="text-center py-10 text-xs text-slate-400">
                    {{ $recent['empty'] }}
                </div>
                @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($recent['rows'] as $row)
                    <a href="{{ $row['url'] }}"
                       class="py-3 px-1 flex items-center justify-between gap-3 text-xs rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 dark:text-white truncate">{{ $row['title'] }}</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $row['meta'] }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $badgeClasses[$row['tone']] ?? $badgeClasses['slate'] }}">
                            {{ $row['badge'] }}
                        </span>
                    </a>
                    @endforeach
                </div>
                @endif
            </div>

        </div>
    </div>

    @if(!empty($chart))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('departmentChart');
            if (!canvas) return;

            new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: @json($chart['labels']),
                    datasets: [{
                        label: @json($chart['label']),
                        data: @json($chart['data']),
                        backgroundColor: 'rgba({{ $chart['color'] }}, 0.8)',
                        borderColor: 'rgb({{ $chart['color'] }})',
                        borderWidth: 1,
                        borderRadius: 8,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.1)' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        });
    </script>
    @endif
</x-app-layout>
