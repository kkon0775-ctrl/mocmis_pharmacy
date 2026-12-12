<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('suppliers.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← {{ __('ត្រឡប់ទៅបញ្ជីអ្នកផ្គត់ផ្គង់') }}</a>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="font-mono text-xs text-slate-400">{{ $supplier->code }}</span>
                </div>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1 flex items-center gap-3">
                    @if($supplier->logo_url)
                        <img src="{{ $supplier->logo_url }}" alt="{{ $supplier->name }}" class="w-11 h-11 rounded-xl object-contain bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-1 shrink-0">
                    @else
                        <span class="w-11 h-11 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 flex items-center justify-center font-black text-sm shrink-0">{{ $supplier->initials }}</span>
                    @endif
                    <span>{{ $supplier->name }}</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $supplier->status === 'active' ? 'bg-emerald-500/10 text-emerald-600 border border-emerald-500/20' : 'bg-slate-500/10 text-slate-500 border border-slate-500/20' }}">
                        {{ $supplier->status === 'active' ? '● សកម្ម (Active)' : '○ អសកម្ម (Inactive)' }}
                    </span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('ព័ត៌មានលម្អិតអ្នកផ្គត់ផ្គង់ និងប្រវត្តិនៃការទទួលថ្នាំចូលឃ្លាំង') }}
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                @if(auth()->user()?->hasPermission('stock.receive'))
                <a href="{{ route('receivings.create', ['supplier_id' => $supplier->id]) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-indigo-600/20 active:scale-95 transition-all">
                    <x-icon name="download" class="w-4 h-4" />
                    <span>{{ __('ទទួលថ្នាំពីអ្នកផ្គត់ផ្គង់នេះ') }}</span>
                </a>
                @endif
                @if(auth()->user()?->isAdmin() && auth()->user()?->hasPermission('suppliers.manage'))
                <a href="{{ route('suppliers.edit', $supplier) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs sm:text-sm font-bold hover:bg-slate-800 dark:hover:bg-slate-100 transition-all">
                    <x-icon name="pencil" class="w-4 h-4" />
                    <span>{{ __('កែប្រែ') }}</span>
                </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        @if(session('success'))
        <div class="p-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 rounded-2xl flex items-center justify-between gap-3 shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0"><x-icon name="check" class="w-4 h-4" /></span>
                <p class="text-sm font-semibold">{{ session('success') }}</p>
            </div>
            <button type="button" @click="show = false" class="text-emerald-500 hover:text-emerald-800 p-1"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
        @endif

        <!-- Supplier Overview & Stats -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Contact Card -->
            <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 p-6 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">ព័ត៌មានទំនាក់ទំនងផ្លូវការ</h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <span class="block text-xs text-slate-400">បុគ្គលទំនាក់ទំនង៖</span>
                        <span class="font-bold text-slate-900 dark:text-white">{{ $supplier->contact_person ?: 'មិនបានបញ្ជាក់' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">លេខទូរស័ព្ទ៖</span>
                        <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $supplier->phone ?: 'មិនបានបញ្ជាក់' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">អ៊ីមែល៖</span>
                        <span class="font-mono text-slate-900 dark:text-white">{{ $supplier->email ?: 'មិនបានបញ្ជាក់' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-400">អាសយដ្ឋាន៖</span>
                        <span class="text-slate-700 dark:text-slate-300">{{ $supplier->address ?: 'មិនបានបញ្ជាក់' }}</span>
                    </div>
                    @if($supplier->description)
                    <div>
                        <span class="block text-xs text-slate-400">កំណត់សម្គាល់៖</span>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-xl">{{ $supplier->description }}</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Stats -->
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="glass-card p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 flex flex-col justify-between">
                    <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">ប័ណ្ណនាំចូលសរុប</div>
                    <div class="text-3xl font-black text-slate-900 dark:text-white mt-2">{{ $supplier->receivings->count() }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">ប្រតិបត្តិការទទួលចូលឃ្លាំង</div>
                </div>

                <div class="glass-card p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 flex flex-col justify-between">
                    <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">ចំនួន Batch សរុប</div>
                    <div class="text-3xl font-black text-blue-600 dark:text-blue-400 mt-2">{{ $supplier->batches->count() }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">ឡូត៍ថ្នាំដែលបានផ្គត់ផ្គង់</div>
                </div>

                <div class="glass-card p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 flex flex-col justify-between">
                    <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">ស្តុកកំពុងសល់ក្នុងឃ្លាំង</div>
                    <div class="text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-2">
                        {{ number_format($supplier->batches->sum('remaining_quantity')) }}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1">ឯកតាថ្នាំក្នុងស្តុក</div>
                </div>

                <!-- Fast Actions / Highlights -->
                <div class="sm:col-span-3 glass-card p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 bg-linear-to-r from-blue-50/50 via-white to-slate-50 dark:from-slate-900 dark:via-slate-800/80 dark:to-slate-900">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0"><x-icon name="clipboard-list" class="w-5 h-5" /></span>
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">ទាញយករបាយការណ៍ផ្គត់ផ្គង់</div>
                            <div class="text-xs text-slate-500">មើលនិងបោះពុម្ពបញ្ជីថ្នាំដែលក្រុមហ៊ុនបានផ្គត់ផ្គង់មកមន្ទីរពេទ្យ</div>
                        </div>
                    </div>
                    <a href="{{ route('reports.index', ['type' => 'receiving', 'supplier_id' => $supplier->id]) }}" class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 shadow-xs inline-flex items-center gap-1.5">
                        <x-icon name="chart-bar" class="w-4 h-4 text-blue-600" />
                        <span>មើលក្នុងរបាយការណ៍ →</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Supplier Receiving History (Table) -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200/80 dark:border-slate-800/80 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-base text-slate-900 dark:text-white">ប្រវត្តិនៃការទទួលថ្នាំចូល (Stock Receiving History)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">ប័ណ្ណទទួលថ្នាំចុងក្រោយពីអ្នកផ្គត់ផ្គង់នេះ</p>
                </div>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-175 text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">លេខប័ណ្ណទទួល</th>
                            <th class="py-3 px-4">កាលបរិច្ឆេទ</th>
                            <th class="py-3 px-4">ចំនួនមុខថ្នាំ</th>
                            <th class="py-3 px-4">បរិមាណសរុប</th>
                            <th class="py-3 px-4">តម្លៃសរុប</th>
                            <th class="py-3 px-4">អ្នកទទួល</th>
                            <th class="py-3 px-4 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($supplier->receivings as $rcv)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-blue-600 dark:text-blue-400">
                                <a href="{{ route('receivings.show', $rcv) }}" class="hover:underline">
                                    {{ $rcv->receiving_number }}
                                </a>
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                {{ $rcv->receiving_date ? $rcv->receiving_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-800 dark:text-slate-200">
                                {{ $rcv->items_count ?? $rcv->items->count() }} មុខ
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white font-mono">
                                {{ number_format($rcv->items->sum('quantity')) }}
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                ${{ number_format($rcv->total_amount, 2) }}
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                {{ $rcv->receiver->name ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('receivings.show', $rcv) }}" class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 hover:bg-blue-100 text-[11px] font-bold">
                                    មើលប័ណ្ណ
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                មិនទាន់មានប្រតិបត្តិការទទួលថ្នាំពីអ្នកផ្គត់ផ្គង់នេះនៅឡើយទេ
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Supplier Batches Supplied -->
        <div class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200/80 dark:border-slate-800/80">
                <h3 class="font-bold text-base text-slate-900 dark:text-white">បញ្ជីលេខឡូត៍ថ្នាំដែលបានផ្គត់ផ្គង់ (Supplied Batches)</h3>
                <p class="text-xs text-slate-500 mt-0.5">តាមដានស្ថានភាពឡូត៍ថ្នាំ និងកាលបរិច្ឆេទផុតកំណត់</p>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-175 text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-4">លេខ Batch</th>
                            <th class="py-3 px-4">ឈ្មោះថ្នាំ</th>
                            <th class="py-3 px-4">ថ្ងៃផលិត</th>
                            <th class="py-3 px-4">ថ្ងៃផុតកំណត់</th>
                            <th class="py-3 px-4 text-right">ចំនួននាំចូល</th>
                            <th class="py-3 px-4 text-right">ចំនួននៅសល់</th>
                            <th class="py-3 px-4">ស្ថានភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @forelse($supplier->batches as $b)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-white">
                                {{ $b->batch_number }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-900 dark:text-white">
                                {{ $b->medicine->name ?? '-' }}
                                <span class="block text-[11px] text-slate-400 font-mono">{{ $b->medicine->code ?? '' }}</span>
                            </td>
                            <td class="py-3 px-4 text-slate-500">
                                {{ $b->manufacturing_date ? $b->manufacturing_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 px-4 font-medium {{ $b->is_expired ? 'text-rose-600 font-bold' : ($b->is_near_expiry ? 'text-amber-600 font-bold' : 'text-slate-700 dark:text-slate-300') }}">
                                {{ $b->expiration_date ? $b->expiration_date->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-slate-600 dark:text-slate-400">
                                {{ number_format($b->received_quantity) }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $b->remaining_quantity <= 0 ? 'text-slate-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ number_format($b->remaining_quantity) }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $b->expiration_badge['class'] }}">
                                    {{ $b->expiration_badge['text'] }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                មិនទាន់មានទិន្នន័យឡូត៍ថ្នាំពីអ្នកផ្គត់ផ្គង់នេះទេ
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-app-layout>
