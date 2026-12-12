<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('users.index') }}" class="text-xs text-blue-600 dark:text-blue-400 hover:underline">← ត្រឡប់ទៅបញ្ជីអ្នកប្រើប្រាស់</a>
                <h2 class="font-black text-2xl sm:text-3xl text-slate-900 dark:text-white tracking-tight mt-1">ព័ត៌មានបុគ្គលិក</h2>
            </div>
            <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-bold">កែប្រែ</a>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto glass-card rounded-2xl border border-slate-200/80 dark:border-slate-800/80 shadow-md p-6 sm:p-8 space-y-6">
        <div class="flex items-center gap-4">
            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-2xl object-cover border border-slate-200 dark:border-slate-700">
            <div>
                <h3 class="text-xl font-black text-slate-900 dark:text-white">{{ $user->name }}</h3>
                <p class="text-sm text-slate-500">{{ '@' . $user->username }}</p>
            </div>
        </div>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-slate-500">អ៊ីមែល</dt><dd class="font-semibold text-slate-900 dark:text-white">{{ $user->email }}</dd></div>
            <div><dt class="text-slate-500">ទូរស័ព្ទ</dt><dd class="font-semibold text-slate-900 dark:text-white">{{ $user->phone_number ?: '-' }}</dd></div>
            <div><dt class="text-slate-500">ស្ថានភាព</dt><dd class="font-semibold {{ $user->is_active ? 'text-emerald-600' : 'text-rose-600' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</dd></div>
            <div><dt class="text-slate-500">ផ្នែក / Role</dt><dd class="flex flex-wrap gap-1 mt-1">@foreach($user->roles as $role)<span class="px-2 py-0.5 rounded-lg bg-violet-500/10 text-violet-700 dark:text-violet-300 text-xs font-bold">{{ $role->display_name_km }}</span>@endforeach</dd></div>
        </dl>
    </div>
</x-app-layout>
