<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Returns the account status for one identifier, without telling whether the
 * identifier exists. The caller only learns that a login is blocked or not.
 */
class AccountStatusController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $login = trim((string) $request->input('login', ''));

        if ($login === '' || mb_strlen($login) > 255) {
            return response()->json([
                'code' => 'invalid',
                'status' => 'invalid',
                'pending' => false,
                'approved' => false,
                'suspended' => false,
                'message' => 'Please enter your username or email.',
            ], 422, [
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // Use the same lookup and same password rule as the login form.
        $fieldType = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($fieldType, $login)->first();

        // An unknown identifier, or a wrong password, gives the same answer.
        if ($user === null || !Hash::check((string) $request->input('password', ''), $user->password)) {
            return $this->respond('blocked');
        }

        // Never send the password hash, remember token or any personal data.
        return $this->respond($user->accountStatus());
    }

    /**
     * Returns the status for the pending account that this browser session
     * registered or tried to sign in with. It takes no identifier input, so
     * the caller cannot use it to look up other accounts.
     */
    public function pending(Request $request): JsonResponse
    {
        $userId = $request->session()->get('pending_account_id');

        if (!is_int($userId) && !is_numeric($userId)) {
            return $this->respond('blocked');
        }

        $user = User::find((int) $userId);

        if ($user === null) {
            $request->session()->forget('pending_account_id');

            return $this->respond('blocked');
        }

        $status = $user->accountStatus();

        // The waiting check is done once the account is approved or suspended.
        if ($status !== User::ACCOUNT_PENDING) {
            $request->session()->forget('pending_account_id');
        }

        return $this->respond($status);
    }

    private function respond(string $status): JsonResponse
    {
        return response()->json([
            'code' => $status,
            'status' => $status,
            'pending' => $status === User::ACCOUNT_PENDING,
            'approved' => $status === User::ACCOUNT_ACTIVE,
            'suspended' => $status === User::ACCOUNT_SUSPENDED,
        ], 200, [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}