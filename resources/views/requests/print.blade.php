<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <title>ឯកសារសំណើសុំថ្នាំ - {{ $medicineRequest->request_number }}</title>
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Kantumruy Pro', sans-serif; background: #fff; color: #111827; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-8 max-w-5xl mx-auto text-xs">
    <div class="no-print mb-6 flex justify-between items-center p-3 rounded-xl bg-slate-100 border">
        <span class="font-bold">ទម្រង់បោះពុម្ពប័ណ្ណសំណើសុំថ្នាំ (OMCMIS)</span>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-bold">បោះពុម្ព (Print)</button>
    </div>

    <div class="text-center border-b-2 border-slate-800 pb-4 mb-6">
        <div class="font-bold">ព្រះរាជាណាចក្រកម្ពុជា • ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <h1 class="text-lg font-black mt-1">មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ • ឃ្លាំងឱសថស្ថាន (OMCMIS)</h1>
        <h2 class="text-base font-bold text-indigo-700 mt-2">ប័ណ្ណសំណើសុំថ្នាំ ({{ $medicineRequest->type_label }})</h2>
        <div class="mt-1 font-mono">លេខប័ណ្ណ៖ {{ $medicineRequest->request_number }} | គ្រា៖ {{ $medicineRequest->period_label ?: '-' }} | កាលបរិច្ឆេទ៖ {{ $medicineRequest->request_date?->format('d/m/Y') }}</div>
    </div>

    <table class="w-full border-collapse border border-slate-400 text-xs">
        <thead>
            <tr class="bg-slate-100">
                <th class="py-2 px-3 border border-slate-400 text-center">ល.រ</th>
                <th class="py-2 px-3 border border-slate-400">កូដ</th>
                <th class="py-2 px-3 border border-slate-400">ឈ្មោះថ្នាំ / កម្រិត</th>
                <th class="py-2 px-3 border border-slate-400">ឯកតា</th>
                <th class="py-2 px-3 border border-slate-400 text-right">ស្តុកពេលស្នើ</th>
                <th class="py-2 px-3 border border-slate-400 text-right">ប្រើ ៩០ថ្ងៃ</th>
                <th class="py-2 px-3 border border-slate-400 text-right">ចំនួនស្នើ</th>
                <th class="py-2 px-3 border border-slate-400 text-right">ចំនួនអនុម័ត</th>
            </tr>
        </thead>
        <tbody>
            @foreach($medicineRequest->items as $idx => $item)
            <tr>
                <td class="py-2 px-3 border border-slate-400 text-center font-mono">{{ $idx + 1 }}</td>
                <td class="py-2 px-3 border border-slate-400 font-mono">{{ $item->medicine?->code }}</td>
                <td class="py-2 px-3 border border-slate-400 font-bold">{{ $item->medicine?->name }} ({{ $item->medicine?->strength }})</td>
                <td class="py-2 px-3 border border-slate-400">{{ $item->medicine?->unit }}</td>
                <td class="py-2 px-3 border border-slate-400 text-right font-mono">{{ number_format($item->current_stock_snapshot) }}</td>
                <td class="py-2 px-3 border border-slate-400 text-right font-mono">{{ number_format($item->avg_usage_snapshot) }}</td>
                <td class="py-2 px-3 border border-slate-400 text-right font-mono font-bold">{{ number_format($item->requested_quantity) }}</td>
                <td class="py-2 px-3 border border-slate-400 text-right font-mono font-bold">{{ $item->approved_quantity !== null ? number_format($item->approved_quantity) : '' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-6 p-3 rounded-lg border border-slate-300 bg-slate-50 text-xs flex flex-wrap justify-between gap-2">
        <div>
            <span class="font-bold">ការអនុញ្ញាតពីប្រធានមន្ទីរសុខាភិបាលខេត្ត (PHD Permission) មុនបញ្ជូនក្រសួងសុខាភិបាល៖</span>
            <span class="font-semibold">{{ $medicineRequest->phd_status_badge['text'] }}</span>
        </div>
        <div class="font-mono text-slate-700">
            កាលបរិច្ឆេទ៖ {{ $medicineRequest->phd_permission_date?->format('d/m/Y') ?? '..../..../......' }}
            | លេខយោង៖ {{ $medicineRequest->phd_permission_reference ?: '....................' }}
        </div>
    </div>

    <div class="grid grid-cols-3 gap-8 mt-10 text-center">
        <div>
            <div class="font-bold">អ្នករៀបចំសំណើ / របាយការណ៍</div>
            <div class="text-[11px] text-slate-500">(Report / Request Preparer)</div>
            <div class="h-16"></div>
            <div class="font-bold">{{ $medicineRequest->requester?->name ?? '....................' }}</div>
        </div>
        <div>
            <div class="font-bold">ប្រធានឃ្លាំងឱសថ</div>
            <div class="text-[11px] text-slate-500">(Medicine Warehouse Head)</div>
            <div class="h-16"></div>
            <div class="font-bold">{{ $medicineRequest->approver?->name ?? '....................' }}</div>
        </div>
        <div>
            <div class="font-bold">បានឃើញ និងឯកភាព • នាយកមន្ទីរពេទ្យ</div>
            <div class="text-[11px] text-slate-500">(Hospital Director)</div>
            <div class="h-16"></div>
            <div class="font-bold">........................................</div>
        </div>
    </div>
</body>
</html>
