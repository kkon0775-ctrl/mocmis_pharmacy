<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     * Supports login via username OR email.
     */
    public function store(Request $request)
    {
        $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($request->input('login'));
        $throttleKey = Str::transliterate(Str::lower($loginInput) . '|' . $request->ip());

        // Rate limiting: 5 attempts per 60 seconds
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "អ្នកបានព្យាយាម Login ខុសច្រើនដងពេក។ សូមរង់ចាំ {$seconds} វិនាទីទៀតទើបអាចសាកល្បងម្ដងទៀត។",
            ]);
        }

        // Determine if input is email or username
        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Require is_active directly inside credentials so deactivated accounts cannot be enumerated before password verification
        $credentials = [
            $fieldType  => $loginInput,
            'password'  => $request->input('password'),
            'is_active' => true,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $request->session()->put([
                'session_auth_user_id' => auth()->id(),
                'session_password_hash' => EnsureUserIsActive::passwordSessionToken(auth()->user()->password),
            ]);

            // Record audit log
            AuditLog::log('LOGIN', 'Authentication', auth()->id(), null, [
                'username' => auth()->user()->username,
                'name' => auth()->user()->name,
            ]);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'សូមស្វាគមន៍មកកាន់ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន OMCMIS!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'login' => 'ឈ្មោះអ្នកប្រើប្រាស់/អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវឡើយ។',
        ])->onlyInput('login');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request)
    {
        if (Auth::check()) {
            AuditLog::log('LOGOUT', 'Authentication', auth()->id());
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'អ្នកបានចាកចេញពីប្រព័ន្ធដោយជោគជ័យ។');
    }
}
