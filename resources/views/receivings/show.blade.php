<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('receivings.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline mb-1 inline-flex items-center gap-1">
                    ← ត្រឡប់ទៅបញ្ជីទទួលចូល
                </a>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                    <span>ប័ណ្ណទទួលថ្នាំចូលឃ្លាំង</span>
                    <span class="font-mono text-emerald-600 dark:text-emerald-400">#{{ $receiving->receiving_number }}</span>
                </h1>
            </div>

            <div class="flex items-center gap-2">
                 @if($receiving->canBeEditedBy(auth()->user()))
                 <a href="{{ route('receivings.edit', $receiving) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95">
                     <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                     <span>កែប្រែ</span>
                 </a>
                 @endif
                 @if($receiving->canBeDeletedBy(auth()->user()))
                 <form action="{{ route('receivings.destroy', $receiving) }}" method="POST" class="inline" onsubmit="return confirm('តើអ្នកប្រាកដថាចង់លុបប័ណ្ណនេះមែនទេ?');">
                     @csrf
                     @method('DELETE')
                     <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer">
                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                         <span>លុបប័ណ្ណ</span>
                     </button>
                 </form>
                 @endif
                <button onclick="window.print()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>បោះពុម្ពប័ណ្ណ (Print)</span>
                </button>
            </div>
        </div>
    </x-slot>

    <!-- Printable Voucher Container -->
    <div class="max-w-5xl mx-auto">
        <div class="p-6 sm:p-10 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm print:shadow-none print:border-none print:p-0 print:bg-white print:text-black">
            
            <!-- 1. Official Cambodian Hospital Letterhead -->
            <div class="text-center mb-5">
                <div class="font-khmer-moul text-sm sm:text-base text-slate-900 dark:text-white tracking-wide">
                    ព្រះរាជាណាចក្រកម្ពុជា
                </div>
                <div class="font-khmer-moul text-xs sm:text-sm text-slate-800 dark:text-slate-200 mt-0.5">
                    ជាតិ សាសនា ព្រះមហាក្សត្រ
                </div>
                <div class="flex items-center justify-center mt-0.5" aria-label="Khmer Tacteing Divider">
                    <svg class="h-3 w-36 text-slate-800 dark:text-slate-200 print:text-black" viewBox="0 0 360 28" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                        {{-- Outer horizontal lines --}}
                        <path d="M8 14H100M260 14H352" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                        {{-- Outer beads --}}
                        <circle cx="100" cy="14" r="2.8"/>
                        <circle cx="260" cy="14" r="2.8"/>
                        {{-- Inner stems --}}
                        <path d="M100 14H152M208 14H260" stroke="currentColor" stroke-width="1.3"/>
                        {{-- Flanking dot pairs (left & right) --}}
                        <circle cx="113" cy="9.5" r="1.2"/>
                        <circle cx="113" cy="18.5" r="1.2"/>
                        <ellipse cx="120" cy="8.8" rx="1.4" ry="1.8"/>
                        <ellipse cx="120" cy="19.2" rx="1.4" ry="1.8"/>
                        <circle cx="247" cy="9.5" r="1.2"/>
                        <circle cx="247" cy="18.5" r="1.2"/>
                        <ellipse cx="240" cy="8.8" rx="1.4" ry="1.8"/>
                        <ellipse cx="240" cy="19.2" rx="1.4" ry="1.8"/>
                        {{-- Tapering parallel accent strokes --}}
                        <path d="M125 11.2L146 10.5V11.7Z"/>
                        <path d="M125 16.8L146 17.5V16.3Z"/>
                        <path d="M235 11.2L214 10.5V11.7Z"/>
                        <path d="M235 16.8L214 17.5V16.3Z"/>
                        {{-- Outward-curling scroll tips --}}
                        <path d="M145 11.5C145 7.6 146.5 5.2 149.2 5.2C151.2 5.2 152 6.8 150.5 8.5C149.2 9.8 148 10.6 148 11.7Z"/>
                        <path d="M145 16.5C145 20.4 146.5 22.8 149.2 22.8C151.2 22.8 152 21.2 150.5 19.5C149.2 18.2 148 17.4 148 16.3Z"/>
                        <path d="M215 11.5C215 7.6 213.5 5.2 210.8 5.2C208.8 5.2 208 6.8 209.5 8.5C210.8 9.8 212 10.6 212 11.7Z"/>
                        <path d="M215 16.5C215 20.4 213.5 22.8 210.8 22.8C208.8 22.8 208 21.2 209.5 19.5C210.8 18.2 212 17.4 212 16.3Z"/>
                        {{-- Left & right crescent petals --}}
                        <path d="M149 14C153 13.5 156 8.5 162.5 8.2C166.5 8 169.5 10.2 170.5 12.5C168.5 10.8 165.5 10 163.5 10.5C161.2 11.1 160.2 12.5 160.2 14C160.2 15.5 161.2 16.9 163.5 17.5C165.5 18 168.5 17.2 170.5 15.5C169.5 17.8 166.5 20 162.5 19.8C156 19.5 153 14.5 149 14Z"/>
                        <path d="M211 14C207 13.5 204 8.5 197.5 8.2C193.5 8 190.5 10.2 189.5 12.5C191.5 10.8 194.5 10 196.5 10.5C198.8 11.1 199.8 12.5 199.8 14C199.8 15.5 198.8 16.9 196.5 17.5C194.5 18 191.5 17.2 189.5 15.5C190.5 17.8 193.5 20 197.5 19.8C204 19.5 207 14.5 211 14Z"/>
                        {{-- Center medallion ring & gem --}}
                        <path fill-rule="evenodd" d="M180 4.5C185.5 4.8 189 9 189 14C189 19 185.5 23.2 180 23.5C174.5 23.2 171 19 171 14C171 9 174.5 4.8 180 4.5ZM180 7.4C176.6 7.4 174.2 10.3 174.2 14C174.2 17.7 176.6 20.6 180 20.6C183.4 20.6 185.8 17.7 185.8 14C185.8 10.3 183.4 7.4 180 7.4Z"/>
                        <ellipse cx="180" cy="14" rx="3.4" ry="4.2"/>
                    </svg>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-6 border-b-2 border-slate-800 dark:border-slate-700">
                <!-- Left: Hospital Identity -->
                <div class="flex items-start gap-3.5">
                    <img src="{{ asset('images/logo.png') }}" alt="Hospital Logo" class="w-16 h-16 object-contain rounded-xl bg-white p-1 border border-slate-200 shrink-0">
                    <div class="space-y-0.5">
                        <div class="text-xs font-bold text-slate-600 dark:text-slate-400">មន្ទីរសុខាភិបាលខេត្តឧត្តរមានជ័យ</div>
                        <div class="font-khmer-moul text-sm sm:text-base text-slate-900 dark:text-white">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</div>
                        <div class="text-xs font-bold text-blue-700 dark:text-blue-400">ឃ្លាំងឱសថស្ថាន (OMCMIS)</div>
                        <div class="text-[11px] text-slate-500">ភូមិសំរោង សង្កាត់សំរោង ក្រុងសំរោង ខេត្តឧត្តរមានជ័យ</div>
                    </div>
                </div>

                <!-- Right: Official Voucher Stamp Box -->
                <div class="sm:text-right bg-slate-50 dark:bg-slate-800/60 print:bg-slate-50 border border-slate-200 dark:border-slate-700 rounded-2xl px-4 py-3 shrink-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">លេខប័ណ្ណទទួលចូល</div>
                    <div class="text-base sm:text-lg font-black font-mono text-indigo-700 dark:text-indigo-400">
                        {{ $receiving->receiving_number }}
                    </div>
                    <div class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                        កាលបរិច្ឆេទ៖ <strong class="font-mono">{{ $receiving->receiving_date->format('d/m/Y') }}</strong>
                    </div>
                    <div class="mt-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $receiving->status_badge['class'] }}">
                            {{ $receiving->status_badge['text'] }}
                        </span>
                    </div>
                </div>
            </div>

            @if($receiving->status !== 'cancelled' && ($receiving->verification_status === 'pending' || auth()->user()?->hasPermission('receivings.verify')))
            <div class="no-print mt-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="space-y-0.5">
                    <div class="font-bold text-slate-800 dark:text-white">
                        ឃ្លាំងគោលដៅ៖ {{ $receiving->warehouse?->name ?? 'ឃ្លាំងមេ' }}
                        @if($receiving->verifier) • ផ្ទៀងផ្ទាត់ដោយ៖ {{ $receiving->verifier->name }} @endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($receiving->verification_status === 'pending' && auth()->user()?->hasPermission('receivings.verify'))
                        <form action="{{ route('receivings.verify', $receiving) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">✓ ផ្ទៀងផ្ទាត់ និងបញ្ចូលស្តុក</button>
                        </form>
                        <form action="{{ route('receivings.reject', $receiving) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold">✕ បដិសេធ</button>
                        </form>
                    @endif
                    @if($receiving->status !== 'cancelled' && (auth()->user()?->hasPermission('receivings.verify') || auth()->user()?->hasPermission('stock.receive')))
                        <form action="{{ route('receivings.cancel', $receiving) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200 font-bold">បោះបង់ប័ណ្ណ (Void)</button>
                        </form>
                    @endif
                </div>
            </div>
            @endif

            <!-- Document Title -->
            <div class="text-center py-5">
                <h2 class="font-khmer-moul text-base sm:text-lg text-slate-900 dark:text-white tracking-wide">
                    ប័ណ្ណទទួលថ្នាំ និងបរិក្ខារពេទ្យចូលឃ្លាំង
                </h2>
                <p class="text-[11px] text-slate-500 font-mono uppercase tracking-widest mt-0.5">
                    Official Pharmacy Warehouse Stock Receiving Voucher
                </p>
            </div>

            <!-- 2. Two-Column Structured Info Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-6 text-xs">
                <!-- Supplier Information Card -->
                <div class="p-4 rounded-2xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <div class="text-[11px] font-black uppercase tracking-wider text-indigo-700 dark:text-indigo-400 border-b border-slate-200 dark:border-slate-700 pb-1.5 mb-2">
                        ព័ត៌មានអ្នកផ្គត់ផ្គង់ (Supplier Details)
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">ក្រុមហ៊ុន / អង្គភាព៖</span>
                        <span class="font-bold text-slate-900 dark:text-white text-right">{{ $receiving->supplier->name }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">អ្នកទំនាក់ទំនង៖</span>
                        <span class="font-medium text-slate-800 dark:text-slate-200 text-right">{{ $receiving->supplier->contact_person ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">លេខទូរស័ព្ទ៖</span>
                        <span class="font-mono text-slate-800 dark:text-slate-200 text-right">{{ $receiving->supplier->phone ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">អាសយដ្ឋាន៖</span>
                        <span class="text-slate-700 dark:text-slate-300 text-right truncate">{{ $receiving->supplier->address ?: '-' }}</span>
                    </div>
                </div>

                <!-- Warehouse Receiving Info Card -->
                <div class="p-4 rounded-2xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <div class="text-[11px] font-black uppercase tracking-wider text-blue-700 dark:text-blue-400 border-b border-slate-200 dark:border-slate-700 pb-1.5 mb-2">
                        ព័ត៌មានការទទួលចូលឃ្លាំង (Receiving Info)
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">លេខវិក្កយបត្រយោង៖</span>
                        <span class="font-mono font-bold text-slate-900 dark:text-white text-right">{{ $receiving->invoice_bill_number ?? 'គ្មាន' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">អ្នកទទួលខុសត្រូវ៖</span>
                        <span class="font-bold text-slate-900 dark:text-white text-right">{{ $receiving->receiver?->name ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">ចំនួនមុខថ្នាំសរុប៖</span>
                        <span class="font-bold font-mono text-slate-900 dark:text-white text-right">{{ $receiving->items->count() }} មុខ</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">បរិមាណទទួលសរុប៖</span>
                        <span class="font-bold font-mono text-indigo-700 dark:text-indigo-400 text-right">{{ number_format($receiving->items->sum('quantity')) }} ឯកតា</span>
                    </div>
                </div>
            </div>

            <!-- 3. Formal Bordered Items Table -->
            <div class="overflow-x-auto w-full">
                <table class="w-full min-w-175 text-left text-xs border-collapse border border-slate-300 dark:border-slate-700">
                    <thead>
                        <tr class="bg-slate-100 dark:bg-slate-800 text-[11px] uppercase tracking-wider text-slate-800 dark:text-slate-200">
                            <th class="py-2.5 px-2 font-bold w-10 text-center border border-slate-300 dark:border-slate-700">ល.រ</th>
                            <th class="py-2.5 px-3 font-bold border border-slate-300 dark:border-slate-700">ថ្នាំ</th>
                            <th class="py-2.5 px-3 font-bold border border-slate-300 dark:border-slate-700">ជំងឺ</th>
                            <th class="py-2.5 px-3 font-bold border border-slate-300 dark:border-slate-700">លេខ Batch</th>
                            <th class="py-2.5 px-3 font-bold text-center border border-slate-300 dark:border-slate-700">ថ្ងៃផុតកំណត់</th>
                            <th class="py-2.5 px-3 font-bold text-center border border-slate-300 dark:border-slate-700">ចំនួនទទួល</th>
                            <th class="py-2.5 px-3 font-bold border border-slate-300 dark:border-slate-700">ឯកតា</th>
                            <th class="py-2.5 px-3 font-bold text-right border border-slate-300 dark:border-slate-700">តម្លៃឯកតា</th>
                            <th class="py-2.5 px-3 font-bold text-right border border-slate-300 dark:border-slate-700">សរុប</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-800 dark:text-slate-200">
                        @if($receiving->items->isEmpty() && !empty($receiving->pending_items))
                            @foreach($receiving->pending_items as $idx => $pItem)
                                @php $pMed = \App\Models\Medicine::find($pItem['medicine_id'] ?? null); @endphp
                                <tr class="bg-amber-50/40 dark:bg-amber-950/10">
                                    <td class="py-2.5 px-2 text-center font-mono text-slate-500 border border-slate-200 dark:border-slate-700">{{ $idx + 1 }}</td>
                                    <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $pMed?->name ?? 'N/A' }}</div>
                                        <div class="text-[10px] text-slate-500 font-mono">{{ $pMed?->code ?? '' }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700 text-amber-700">រង់ចាំផ្ទៀងផ្ទាត់</td>
                                    <td class="py-2.5 px-3 font-mono font-bold border border-slate-200 dark:border-slate-700">{{ $pItem['batch_number'] ?? '-' }}</td>
                                    <td class="py-2.5 px-3 text-center font-mono border border-slate-200 dark:border-slate-700">{{ $pItem['exp_date'] ?? '-' }}</td>
                                    <td class="py-2.5 px-3 text-center font-black text-sm border border-slate-200 dark:border-slate-700">{{ number_format((int) ($pItem['quantity'] ?? 0)) }}</td>
                                    <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">{{ $pMed?->unit ?? '' }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono border border-slate-200 dark:border-slate-700">${{ number_format((float) ($pItem['unit_price'] ?? 0), 2) }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold border border-slate-200 dark:border-slate-700">${{ number_format(((int) ($pItem['quantity'] ?? 0)) * ((float) ($pItem['unit_price'] ?? 0)), 2) }}</td>
                                </tr>
                            @endforeach
                        @else
                        @foreach($receiving->items as $idx => $item)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                <td class="py-2.5 px-2 text-center font-mono text-slate-500 border border-slate-200 dark:border-slate-700">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $item->medicine->name }}</div>
                                    <div class="text-[10px] text-slate-500 font-mono">{{ $item->medicine->code }}</div>
                                </td>
                                <td class="py-2.5 px-3 border border-slate-200 dark:border-slate-700">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold">
                                        {{ $item->medicine->disease_indication }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 font-mono font-bold border border-slate-200 dark:border-slate-700">{{ $item->batch_number }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-medium border border-slate-200 dark:border-slate-700">{{ $item->expiration_date->format('d/m/Y') }}</td>
                                <td class="py-2.5 px-3 text-center font-black text-sm border border-slate-200 dark:border-slate-700">{{ number_format($item->quantity) }}</td>
                                <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">{{ $item->medicine->unit }}</td>
                                <td class="py-2.5 px-3 text-right font-mono border border-slate-200 dark:border-slate-700">${{ number_format($item->unit_price, 2) }}</td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold border border-slate-200 dark:border-slate-700">${{ number_format($item->total_price, 2) }}</td>
                            </tr>
                        @endforeach
                        @endif
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 dark:bg-slate-800/80 font-bold">
                            <td colspan="5" class="py-3 px-3 text-right uppercase text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700">
                                សរុបបរិមាណ និងទឹកប្រាក់រួម (Total)៖
                            </td>
                            <td class="py-3 px-3 text-center font-black text-sm text-slate-900 dark:text-white border border-slate-300 dark:border-slate-700">
                                {{ number_format($receiving->items->sum('quantity')) }}
                            </td>
                            <td colspan="2" class="py-3 px-3 text-right text-[11px] text-slate-500 font-mono border border-slate-300 dark:border-slate-700">
                                ≈ {{ number_format($receiving->total_amount * 4000) }} ៛
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-base font-black text-indigo-700 dark:text-indigo-400 border border-slate-300 dark:border-slate-700">
                                ${{ number_format($receiving->total_amount, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($receiving->notes)
                <div class="mt-5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300">
                    <strong>កំណត់សម្គាល់៖</strong> {{ $receiving->notes }}
                </div>
            @endif

            <!-- 4. Official 3-Party Hospital Signatures & Seal -->
            <div class="grid grid-cols-3 gap-6 pt-10 text-center text-xs text-slate-700 dark:text-slate-300">
                <div>
                    <div class="font-bold text-slate-900 dark:text-white">អ្នកប្រគល់ (អ្នកផ្គត់ផ្គង់)</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">ថ្ងៃទី....... ខែ....... ឆ្នាំ២០២....</div>
                    <div class="h-20"></div>
                    <div class="border-t border-slate-300 dark:border-slate-700 pt-1.5 text-slate-500">ហត្ថលេខា & ឈ្មោះ</div>
                </div>
                <div>
                    <div class="font-bold text-slate-900 dark:text-white">អ្នកទទួល (បុគ្គលិកឃ្លាំងថ្នាំ)</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">ថ្ងៃទី {{ $receiving->receiving_date->format('d') }} ខែ {{ $receiving->receiving_date->format('m') }} ឆ្នាំ {{ $receiving->receiving_date->format('Y') }}</div>
                    <div class="h-20"></div>
                    <div class="border-t border-slate-300 dark:border-slate-700 pt-1.5 text-slate-900 dark:text-white font-bold">{{ $receiving->receiver?->name ?? '........................' }}</div>
                </div>
                <div>
                    <div class="font-bold text-slate-900 dark:text-white">បានពិនិត្យ និងឯកភាព</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">ប្រធានផ្នែកឱសថស្ថាន / នាយកមន្ទីរពេទ្យ</div>
                    <div class="h-20"></div>
                    <div class="border-t border-slate-300 dark:border-slate-700 pt-1.5 text-slate-500">ហត្ថលេខា & ត្រាមន្ទីរពេទ្យ</div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
