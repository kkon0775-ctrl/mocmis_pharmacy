<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('warehouses.index') }}" class="text-xs text-blue-600 dark:text-blue-400 font-bold hover:underline">← ត្រឡប់ទៅបញ្ជីឃ្លាំង</a>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight mt-1">បង្កើតឃ្លាំងឱសថថ្មី</h1>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto">
        <form action="{{ route('warehouses.store') }}" method="POST" class="glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800 p-6 space-y-5">
            @csrf
            @if($errors->any())
            <div class="p-4 bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 rounded-xl text-xs">
                <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">កូដឃ្លាំង</label>
                    <input type="text" name="code" value="{{ old('code', $nextCode) }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">ប្រភេទឃ្លាំង *</label>
                    <select name="type" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
                        @foreach(\App\Models\Warehouse::TYPE_LABELS as $tKey => $tLabel)
                            <option value="{{ $tKey }}" {{ old('type', 'general_pharmacy') === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">ឈ្មោះឃ្លាំង *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">ទីតាំង / អគារ</label>
                <input type="text" name="location" value="{{ old('location') }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">ការពិពណ៌នា</label>
                <textarea name="description" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm">{{ old('description') }}</textarea>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" id="is_active" name="is_active" value="1" checked class="rounded text-teal-600">
                <label for="is_active" class="text-xs font-bold text-slate-700 dark:text-slate-300">បើកដំណើរការឃ្លាំងនេះ (Active)</label>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('warehouses.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold">បោះបង់</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm">រក្សាទុកឃ្លាំង</button>
            </div>
        </form>
    </div>
</x-app-layout>
