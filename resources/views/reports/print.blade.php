@php
    $reportTitleMap = [
        'current_stock'   => 'ស្តុកបច្ចុប្បន្ន (Current Stock)',
        'daily_summary'   => 'របាយការណ៍ប្រចាំថ្ងៃ (Daily Summary)',
        'monthly_balance' => 'តារាងសរុបប្រចាំខែ (សល់ដើមគ្រា + ចូល - ចេញ = សល់ចុងគ្រា)',
        'inventory'       => 'សារពើភ័ណ្ឌថ្នាំ (Inventory)',
        'receiving'       => 'ទទួលថ្នាំចូល (Receiving)',
        'issuing'         => 'បញ្ចេញថ្នាំ (Issuing)',
        'requests'        => 'សំណើសុំថ្នាំ (Requests)',
        'transfers'       => 'ផ្ទេររវាងឃ្លាំង (Transfers)',
        'slow_moving'     => 'ឱសថកកស្ទះ / ដើរយឺត (Stagnant / Slow-Moving)',
        'damaged_quality' => 'ខូច / បញ្ហាគុណភាព (Damaged / Quality)',
        'low_stock'       => 'ស្តុកទាប (Low Stock)',
        'out_of_stock'    => 'អស់ពីស្តុក (Out of Stock)',
        'expired'         => 'ថ្នាំផុតកំណត់ (Expired)',
        'near_expiration' => 'ជិតផុតកំណត់ (Near Expiry)',
        'movements'       => 'ចលនាស្តុក (Movements)',
        'suppliers'       => 'អ្នកផ្គត់ផ្គង់ (Suppliers)',
        'adjustments'     => 'កែតម្រូវស្តុក (Adjustments)',
    ];
    $localizedReportTitle = $reportTitleMap[$reportType] ?? strtoupper(str_replace('_', ' ', $reportType));
@endphp
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>របាយការណ៍ OMCMIS - {{ $localizedReportTitle }}</title>

    @vite(['resources/css/app.css'])

    <style>
        body {
            font-family: 'Kantumruy Pro', 'Plus Jakarta Sans', sans-serif;
            background-color: white;
            color: #111827;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0 !important; margin: 0 !important; }
            @page {
                size: A4 landscape;
                margin: 12mm;
            }
        }
    </style>
</head>
<body class="p-6 text-xs antialiased max-w-7xl mx-auto">

    <!-- Print Action Bar -->
    <div class="no-print mb-6 p-4 rounded-2xl bg-slate-100 flex items-center justify-between border border-slate-200">
        <div class="text-xs font-bold text-slate-700 flex items-center gap-2">
            <x-icon name="printer" class="w-4 h-4 text-blue-600" />
            <span>កំពុងមើលទម្រង់បោះពុម្ព (Print Preview)</span>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.close()" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition-colors">
                បិទផ្ទាំង
            </button>
            <button onclick="window.print()" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md transition-colors">
                បោះពុម្ពរបាយការណ៍ (Print Now)
            </button>
        </div>
    </div>

    <!-- Official Header -->
    <div class="text-center space-y-1 mb-6 border-b-2 border-slate-800 pb-4">
        <div class="text-sm font-bold tracking-wider uppercase text-slate-600">ព្រះរាជាណាចក្រកម្ពុជា • ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <h1 class="text-lg font-black text-slate-900 mt-1">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</h1>
        <h2 class="text-sm font-bold text-blue-700">ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន (OMCMIS)</h2>
        <div class="pt-2 text-base font-bold tracking-wide text-slate-900">
            របាយការណ៍៖ {{ $localizedReportTitle }}
        </div>
        <div class="text-[11px] text-slate-500 font-mono">
            ចន្លោះកាលបរិច្ឆេទ៖ {{ $fromDate }} ដល់ {{ $toDate }} | កាលបរិច្ឆេទបង្កើតរបាយការណ៍៖ {{ date('d/m/Y H:i:s') }}
        </div>
    </div>

    <!-- Report Table -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-300 font-bold text-slate-800 text-[11px]">
                    <th class="py-2 px-3 border-r border-slate-300 w-10 text-center">#</th>
                    @if(in_array($reportType, ['current_stock', 'inventory', 'low_stock', 'out_of_stock']))
                        <th class="py-2 px-3 border-r border-slate-300">កូដថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឈ្មោះថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ប្រភេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ទម្រង់/ឯកតា</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-center">ស្តុកអប្បបរមា</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">ស្តុកបច្ចុប្បន្ន</th>
                        <th class="py-2 px-3 text-center">ស្ថានភាព</th>
                    @elseif($reportType === 'monthly_balance')
                        <th class="py-2 px-3 border-r border-slate-300">កូដថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឈ្មោះថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ប្រភេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឯកតា</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">សល់ដើមគ្រា</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">ចូលក្នុងគ្រា (+)</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">ចេញក្នុងគ្រា (-)</th>
                        <th class="py-2 px-3 text-right">សល់ចុងគ្រា (=)</th>
                    @elseif(in_array($reportType, ['expired', 'near_expiration']))
                        <th class="py-2 px-3 border-r border-slate-300">លេខ Batch</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឈ្មោះថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">អ្នកផ្គត់ផ្គង់</th>
                        <th class="py-2 px-3 border-r border-slate-300">ថ្ងៃផុតកំណត់</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">ស្តុកនៅសល់</th>
                        <th class="py-2 px-3 text-center">ស្ថានភាព</th>
                    @elseif($reportType === 'receiving')
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">លេខប័ណ្ណ</th>
                        <th class="py-2 px-3 border-r border-slate-300">អ្នកផ្គត់ផ្គង់</th>
                        <th class="py-2 px-3 border-r border-slate-300">ថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">លេខ Batch</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">បរិមាណ</th>
                        <th class="py-2 px-3 text-right">តម្លៃសរុប</th>
                    @elseif($reportType === 'issuing')
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">លេខប័ណ្ណ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ដេប៉ាតឺម៉ង់ទទួល</th>
                        <th class="py-2 px-3 border-r border-slate-300">ថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">លេខ Batch</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">បរិមាណ</th>
                        <th class="py-2 px-3">អ្នកបញ្ចេញ</th>
                    @elseif($reportType === 'suppliers')
                        <th class="py-2 px-3 border-r border-slate-300">កូដ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឈ្មោះអ្នកផ្គត់ផ្គង់</th>
                        <th class="py-2 px-3 border-r border-slate-300">អ្នកទំនាក់ទំនង</th>
                        <th class="py-2 px-3 border-r border-slate-300">ទូរស័ព្ទ</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-center">ប័ណ្ណនាំចូល</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-center">ចំនួន Batch</th>
                        <th class="py-2 px-3 text-center">ស្ថានភាព</th>
                    @elseif($reportType === 'adjustments')
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">លេខប័ណ្ណកែតម្រូវ</th>
                        <th class="py-2 px-3 border-r border-slate-300">មូលហេតុ</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-center">ចំនួនមុខថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">អ្នករៀបចំ</th>
                        <th class="py-2 px-3">អ្នកអនុម័ត</th>
                    @elseif($reportType === 'daily_summary')
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">កូដ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឈ្មោះថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">ចូល (+)</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">ចេញ (-)</th>
                        <th class="py-2 px-3 text-right">ស្តុកចុងគ្រា</th>
                    @elseif($reportType === 'requests')
                        <th class="py-2 px-3 border-r border-slate-300">លេខសំណើ</th>
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ប្រភេទ / គ្រា</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-center">មុខថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-center">ស្ថានភាព</th>
                        <th class="py-2 px-3">អ្នកស្នើសុំ</th>
                    @elseif($reportType === 'transfers')
                        <th class="py-2 px-3 border-r border-slate-300">លេខផ្ទេរ</th>
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឃ្លាំងប្រភព</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឃ្លាំងគោលដៅ</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-center">អនុម័ត</th>
                        <th class="py-2 px-3 text-center">ស្ថានភាព</th>
                    @elseif($reportType === 'slow_moving')
                        <th class="py-2 px-3 border-r border-slate-300">កូដ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ឈ្មោះថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ប្រភេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">ស្តុកនៅសល់</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">បញ្ចេញក្នុងគ្រា</th>
                        <th class="py-2 px-3">ចលនាចុងក្រោយ</th>
                    @elseif($reportType === 'damaged_quality')
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">លេខយោង</th>
                        <th class="py-2 px-3 border-r border-slate-300">ថ្នាំ / Batch</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">បរិមាណ</th>
                        <th class="py-2 px-3 border-r border-slate-300">មូលហេតុ/ស្ថានភាព</th>
                        <th class="py-2 px-3">អ្នកកត់ត្រា</th>
                    @else
                        <th class="py-2 px-3 border-r border-slate-300">កាលបរិច្ឆេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">លេខយោង</th>
                        <th class="py-2 px-3 border-r border-slate-300">ប្រភេទ</th>
                        <th class="py-2 px-3 border-r border-slate-300">ថ្នាំ</th>
                        <th class="py-2 px-3 border-r border-slate-300">Batch</th>
                        <th class="py-2 px-3 border-r border-slate-300 text-right">បរិមាណ</th>
                        <th class="py-2 px-3">អ្នកទទួលខុសត្រូវ</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($data as $index => $row)
                <tr>
                    <td class="py-2 px-3 border-r border-slate-300 text-center font-mono">{{ $index + 1 }}</td>
                    @if(in_array($reportType, ['current_stock', 'inventory', 'low_stock', 'out_of_stock']))
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->code }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->name }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->category->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->dosage_form }} / {{ $row->unit }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-center font-mono">{{ number_format($row->min_stock_level) }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold">{{ number_format($row->total_stock) }}</td>
                        <td class="py-2 px-3 text-center font-bold">{{ $row->stock_status_label }}</td>
                    @elseif($reportType === 'monthly_balance')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->code }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->name }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->category_name }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->unit }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono">{{ number_format($row->opening_stock) }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold text-emerald-700">+{{ number_format($row->total_in) }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold text-rose-700">-{{ number_format($row->total_out) }}</td>
                        <td class="py-2 px-3 text-right font-mono font-black">{{ number_format($row->closing_stock) }}</td>
                    @elseif(in_array($reportType, ['expired', 'near_expiration']))
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->batch_number }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->medicine->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->supplier->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->expiration_date ? $row->expiration_date->format('d/m/Y') : '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold">{{ number_format($row->remaining_quantity) }} {{ $row->medicine->unit ?? '' }}</td>
                        <td class="py-2 px-3 text-center font-bold">{{ $row->expiration_badge['text'] }}</td>
                    @elseif($reportType === 'receiving')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->receiving->receiving_date ? $row->receiving->receiving_date->format('d/m/Y') : '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->receiving->receiving_number ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->receiving->supplier->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->medicine->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->batch_number }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold">{{ number_format($row->quantity) }}</td>
                        <td class="py-2 px-3 text-right font-mono font-bold">${{ number_format($row->total_price, 2) }}</td>
                    @elseif($reportType === 'issuing')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->issuing->issuing_date ? $row->issuing->issuing_date->format('d/m/Y') : '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->issuing->issuing_number ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->issuing->receiving_department ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->medicine->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->batch->batch_number ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold">{{ number_format($row->quantity) }}</td>
                        <td class="py-2 px-3">{{ $row->issuing->issuer->name ?? '-' }}</td>
                    @elseif($reportType === 'suppliers')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->code }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->name }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->contact_person ?: '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->phone ?: '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-center font-mono font-bold">{{ $row->receivings_count ?? 0 }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-center font-mono font-bold">{{ $row->batches_count ?? 0 }}</td>
                        <td class="py-2 px-3 text-center font-bold">{{ $row->status === 'active' ? 'សកម្ម' : 'អសកម្ម' }}</td>
                    @elseif($reportType === 'adjustments')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->adjustment_date ? $row->adjustment_date->format('d/m/Y') : '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->adjustment_number }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->reason_label }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-center font-mono font-bold">{{ $row->items->count() }} មុខ</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->adjuster->name ?? '-' }}</td>
                        <td class="py-2 px-3">{{ $row->authorizer->name ?? ($row->adjuster->name ?? '-') }}</td>
                    @elseif($reportType === 'daily_summary')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->date }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->code }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->name }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono">+{{ number_format($row->received_qty) }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono">-{{ number_format($row->issued_qty) }}</td>
                        <td class="py-2 px-3 text-right font-mono font-bold">{{ number_format($row->closing_stock) }}</td>
                    @elseif($reportType === 'requests')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->request_number }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->request_date?->format('d/m/Y') }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->type_label }} ({{ $row->period_label ?: '-' }})</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-center font-mono">{{ $row->items->count() }} មុខ</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-center font-bold">{{ $row->status_badge['text'] }}</td>
                        <td class="py-2 px-3">{{ $row->requester?->name ?? '-' }}</td>
                    @elseif($reportType === 'transfers')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->transfer_number }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->transfer_date?->format('d/m/Y') }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->sourceWarehouse?->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->destinationWarehouse?->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-center font-mono">{{ $row->approved_count }}/{{ $row->required_approvals }}</td>
                        <td class="py-2 px-3 text-center font-bold">{{ $row->status_badge['text'] }}</td>
                    @elseif($reportType === 'slow_moving')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->code }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->name }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->category_name }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold">{{ number_format($row->total_stock) }} {{ $row->unit }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono">{{ number_format($row->issued_recent) }}</td>
                        <td class="py-2 px-3 font-mono">{{ $row->last_movement_date }}</td>
                    @elseif($reportType === 'damaged_quality')
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->date }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->reference }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->medicine_name }} ({{ $row->batch_number }})</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold">{{ number_format($row->quantity) }} {{ $row->unit }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->issue_label }}</td>
                        <td class="py-2 px-3">{{ $row->actor }}</td>
                    @else
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->movement_date ? $row->movement_date->format('d/m/Y') : '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono font-bold">{{ $row->reference_number }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-bold">{{ $row->type_label }}</td>
                        <td class="py-2 px-3 border-r border-slate-300">{{ $row->medicine->name ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 font-mono">{{ $row->batch->batch_number ?? '-' }}</td>
                        <td class="py-2 px-3 border-r border-slate-300 text-right font-mono font-bold">{{ number_format($row->quantity) }}</td>
                        <td class="py-2 px-3">{{ $row->user->name ?? 'System' }}</td>
                    @endif
                </tr>
                @endforeach
            </tbody>
            @if($reportType === 'monthly_balance' && count($data) > 0)
            <tfoot>
                <tr class="bg-slate-100 border-t-2 border-slate-400 font-black text-xs">
                    <td colspan="5" class="py-2 px-3 border-r border-slate-300 text-right">សរុបរួមទាំងអស់៖</td>
                    <td class="py-2 px-3 border-r border-slate-300 text-right font-mono">{{ number_format($data->sum('opening_stock')) }}</td>
                    <td class="py-2 px-3 border-r border-slate-300 text-right font-mono text-emerald-700">+{{ number_format($data->sum('total_in')) }}</td>
                    <td class="py-2 px-3 border-r border-slate-300 text-right font-mono text-rose-700">-{{ number_format($data->sum('total_out')) }}</td>
                    <td class="py-2 px-3 text-right font-mono">{{ number_format($data->sum('closing_stock')) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    <!-- Signatures -->
    <div class="mt-12 pt-6 grid grid-cols-3 gap-6 text-center text-xs">
        <div>
            <p class="font-bold text-slate-800">អ្នករៀបចំរបាយការណ៍</p>
            <div class="h-20"></div>
            <p class="font-mono font-bold text-slate-900">{{ auth()->user()->name }}</p>
            <p class="text-[10px] text-slate-500">កាលបរិច្ឆេទ៖ {{ date('d/m/Y') }}</p>
        </div>
        <div>
            <p class="font-bold text-slate-800">ប្រធានផ្នែកឃ្លាំងឱសថស្ថាន</p>
            <div class="h-20"></div>
            <p class="font-bold text-slate-400">.........................................</p>
            <p class="text-[10px] text-slate-500">ហត្ថលេខា និងត្រា</p>
        </div>
        <div>
            <p class="font-bold text-slate-800">ប្រធានមន្ទីរពេទ្យ / អនុម័ត</p>
            <div class="h-20"></div>
            <p class="font-bold text-slate-400">.........................................</p>
            <p class="text-[10px] text-slate-500">ហត្ថលេខា និងត្រា</p>
        </div>
    </div>

</body>
</html>
