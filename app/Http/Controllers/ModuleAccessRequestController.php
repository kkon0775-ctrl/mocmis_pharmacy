<?php

namespace App\Http\Controllers;

use App\Models\ModuleAccessRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModuleAccessRequestController extends Controller
{
    private function ensureAdministrator(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function index()
    {
        $this->ensureAdministrator();

        $requests = ModuleAccessRequest::with(['user', 'permission', 'reviewer'])
            ->latest('id')->paginate(30);

        return view('module-access-requests.index', compact('requests'));
    }

    public function approve(ModuleAccessRequest $moduleAccessRequest)
    {
        $this->ensureAdministrator();

        DB::transaction(function () use ($moduleAccessRequest) {
            $request = ModuleAccessRequest::query()->lockForUpdate()->findOrFail($moduleAccessRequest->id);
            if ($request->status !== 'pending') {
                return;
            }

            $request->user->directPermissions()->syncWithoutDetaching([$request->permission_id]);
            $request->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);
        });

        return back()->with('success', 'Module access approved successfully.');
    }

    public function reject(Request $request, ModuleAccessRequest $moduleAccessRequest)
    {
        $this->ensureAdministrator();

        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($moduleAccessRequest->status === 'pending') {
            $moduleAccessRequest->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => $data['rejection_reason'] ?? null,
            ]);
        }

        return back()->with('success', 'Module access rejected.');
    }

    public function bulkApprove(Request $request)
    {
        $this->ensureAdministrator();

        $data = $request->validate([
            'request_ids' => ['required', 'array', 'min:1'],
            'request_ids.*' => ['integer', 'distinct', 'exists:module_access_requests,id'],
        ]);

        DB::transaction(function () use ($data) {
            $requests = ModuleAccessRequest::whereIn('id', $data['request_ids'])
                ->where('status', 'pending')->lockForUpdate()->get();

            foreach ($requests as $moduleRequest) {
                $moduleRequest->user->directPermissions()->syncWithoutDetaching([$moduleRequest->permission_id]);
                $moduleRequest->update([
                    'status' => 'approved',
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                    'rejection_reason' => null,
                ]);
            }
        });

        return back()->with('success', 'Selected module access requests approved.');
    }
}
