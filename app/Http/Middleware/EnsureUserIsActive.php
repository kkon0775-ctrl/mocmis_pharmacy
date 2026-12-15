<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Ensure authenticated users remain active and invalidate stale sessions if password changed.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->is_active) {
            $pending = $user->isPendingApproval();

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($pending) {
                return redirect()->route('login')
                    ->with('info', 'គណនីរបស់អ្នកត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័តបើកដំណើរការពីអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator)។');
            }

            return redirect()->route('login')->withErrors([
                'login' => 'គណនីរបស់អ្នកត្រូវបានផ្អាកដំណើរការ។ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ។',
            ]);
        }

        if ($user && $request->hasSession() && $user->password) {
            $currentToken = self::passwordSessionToken($user->password);
            $sessionUserId = $request->session()->get('session_auth_user_id');
            $sessionToken = $request->session()->get('session_password_hash');

            if ($sessionUserId === $user->id && is_string($sessionToken) && !hash_equals($currentToken, $sessionToken)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'login' => 'សម័យប្រើប្រាស់របស់អ្នកផុតកំណត់ដោយសារការផ្លាស់ប្តូរពាក្យសម្ងាត់។ សូមចូលប្រើប្រាស់ម្តងទៀត។',
                ]);
            }

            $request->session()->put([
                'session_auth_user_id' => $user->id,
                'session_password_hash' => $currentToken,
            ]);
        }

        return $next($request);
    }

    public static function passwordSessionToken(string $passwordHash): string
    {
        return hash_hmac('sha256', $passwordHash, (string) config('app.key'));
    }
}
