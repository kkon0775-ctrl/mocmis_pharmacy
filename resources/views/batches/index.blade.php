<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-xs text-purple-600 dark:text-purple-400 font-bold uppercase tracking-wider mb-1">
                    គ្រប់គ្រងកញ្ចប់ថ្នាំ (Batch Tracking)
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    គ្រប់គ្រងលេខ Batch និងប្រវត្តិកញ្ចប់ថ្នាំ
                </h1>
            </div>

            @if(auth()->user()?->hasPermission('stock.receive'))
            <a href="{{ route('receivings.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition-all active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>{{ __('+ ទទួល Batch ថ្មី') }}</span>
            </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">

        <!-- Search & Filter Bar -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <form action="{{ route('batches.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្វែងរក (Search)</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="លេខ Batch, ឈ្មោះថ្នាំ..."
                        class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-purple-500/30"
                    >
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ថ្នាំ (Medicine)</label>
                    <select name="medicine_id" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-purple-500/30">
                        <option value="">-- គ្រប់ថ្នាំទាំងអស់ --</option>
                        @foreach($medicines as $med)
                            <option value="{{ $med->id }}" {{ request('medicine_id') == $med->id ? 'selected' : '' }}>
                                {{ $med->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">ស្ថានភាព Batch</label>
                    <select name="status" class="w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-purple-500/30">
                        <option value="">-- គ្រប់ស្ថានភាព --</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                        <option value="depleted" {{ request('status') === 'depleted' ? 'selected' : '' }}>អស់ពីស្តុក (Depleted)</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>ផុតកំណត់ (Expired)</option>
                        <option value="quarantined" {{ request('status') === 'quarantined' ? 'selected' : '' }}>ផ្អាកប្រើបណ្តោះអាសន្ន (Quarantined)</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2 px-3 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                        {{ __('ស្វែងរក') }}
                    </button>
                    <a href="{{ route('batches.index') }}" class="py-2 px-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs rounded-xl transition-colors">
                        {{ __('សម្អាត') }}
                    </a>
                </div>
            </form>
        </div>

        <!-- Batches Table -->
        <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-212.5 text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200/80 dark:border-slate-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3.5 px-4 font-bold">លេខ Batch</th>
                            <th class="py-3.5 px-4 font-bold">ឈ្មោះថ្នាំ</th>
                            <th class="py-3.5 px-4 font-bold">អ្នកផ្គត់ផ្គង់</th>
                            <th class="py-3.5 px-4 font-bold">ថ្ងៃផលិត</th>
                            <th class="py-3.5 px-4 font-bold">ថ្ងៃផុតកំណត់ (EXP)</th>
                            <th class="py-3.5 px-4 font-bold text-center">ទទួលសរុប</th>
                            <th class="py-3.5 px-4 font-bold text-center">នៅសល់</th>
                            <th class="py-3.5 px-4 font-bold text-right">ថ្លៃដើម ($)</th>
                            <th class="py-3.5 px-4 font-bold text-center">ការព្រមានផុតកំណត់</th>
                            <th class="py-3.5 px-4 font-bold text-center">ស្ថានភាព Batch</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($batches as $batch)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-900 dark:text-white">
                                    {{ $batch->batch_number }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <a href="{{ route('medicines.show', $batch->medicine) }}" class="font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                        {{ $batch->medicine->name }}
                                    </a>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $batch->medicine->code }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $batch->supplier?->name ?? 'N/A' }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $batch->manufacturing_date?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 font-bold">
                                    {{ $batch->expiration_date->format('d/m/Y') }}
                                </td>
                                <td class="py-3.5 px-4 text-center text-slate-500">
                                    {{ number_format($batch->received_quantity) }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="font-black text-sm {{ $batch->remaining_quantity == 0 ? 'text-slate-400' : 'text-blue-600 dark:text-blue-400' }}">
                                        {{ number_format($batch->remaining_quantity) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-slate-600 dark:text-slate-300">
                                    ${{ number_format($batch->unit_cost, 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $batch->expiration_badge['class'] }}">
                                        {{ $batch->expiration_badge['text'] }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if(auth()->user()?->hasPermission('batches.manage'))
                                    <form action="{{ route('batches.status.update', $batch) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="status"
                                            onchange="this.form.submit()"
                                            class="text-[10px] font-bold py-1 px-2 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 focus:outline-none"
                                        >
                                            <option value="active" {{ $batch->status === 'active' ? 'selected' : '' }}>សកម្ម (Active)</option>
                                            <option value="quarantined" {{ $batch->status === 'quarantined' ? 'selected' : '' }}>ផ្អាក (Quarantine)</option>
                                            <option value="expired" {{ $batch->status === 'expired' ? 'selected' : '' }}>ផុតកំណត់ (Expired)</option>
                                            <option value="depleted" {{ $batch->status === 'depleted' ? 'selected' : '' }}>អស់ (Depleted)</option>
                                        </select>
                                    </form>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ ucfirst($batch->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-400">
                                    ពុំមានទិន្នន័យកញ្ចប់ថ្នាំ (Batch) ត្រូវនឹងលក្ខខណ្ឌឡើយ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($batches->hasPages())
                <div class="p-4 border-t border-slate-200/80 dark:border-slate-800">
                    {{ $batches->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
