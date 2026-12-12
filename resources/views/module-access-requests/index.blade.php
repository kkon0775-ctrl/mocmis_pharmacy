<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-xl text-slate-900 dark:text-white">Module Access Requests</h2>
                <p class="text-xs text-slate-500 mt-1">Review pending access requests before granting permissions.</p>
            </div>
            <a href="{{ route('users.index') }}" class="text-sm text-blue-600 hover:underline">Back to Users</a>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('module-access-requests.bulk-approve') }}">
            @csrf
            <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-left text-xs uppercase text-slate-500">
                        <tr><th class="p-4">Select</th><th class="p-4">User</th><th class="p-4">Module</th><th class="p-4">Permission</th><th class="p-4">Status</th><th class="p-4">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($requests as $moduleRequest)
                            <tr>
                                <td class="p-4"><input type="checkbox" name="request_ids[]" value="{{ $moduleRequest->id }}" @disabled($moduleRequest->status !== 'pending')></td>
                                <td class="p-4"><div class="font-bold text-slate-800 dark:text-white">{{ $moduleRequest->user->name }}</div><div class="text-xs text-slate-500">{{ $moduleRequest->user->username }}</div></td>
                                <td class="p-4">{{ config("module_access.modules.{$moduleRequest->module_key}.label", $moduleRequest->module_key) }}</td>
                                <td class="p-4 font-mono text-xs">{{ $moduleRequest->permission->name }}</td>
                                <td class="p-4"><span class="rounded-full px-2 py-1 text-xs {{ $moduleRequest->status === 'pending' ? 'bg-amber-100 text-amber-700' : ($moduleRequest->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700') }}">{{ ucfirst($moduleRequest->status) }}</span></td>
                                <td class="p-4">
                                    @if ($moduleRequest->status === 'pending')
                                        <div class="flex gap-2">
                                            <button formaction="{{ route('module-access-requests.approve', $moduleRequest) }}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white">Approve</button>
                                            <input name="rejection_reason" placeholder="Reason (optional)" class="w-32 rounded-lg border border-slate-200 px-2 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-800">
                                            <button formaction="{{ route('module-access-requests.reject', $moduleRequest) }}" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold text-white">Reject</button>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-500">{{ optional($moduleRequest->reviewed_at)->format('Y-m-d H:i') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-8 text-center text-slate-500">No module access requests found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <button type="submit" class="mt-4 rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white">Approve Selected</button>
        </form>
        <div class="mt-4">{{ $requests->links() }}</div>
    </div>
</x-app-layout>
