<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /** Shown while an account waits for an administrator. */
    public const PENDING_APPROVAL_MESSAGE = 'គណនីរបស់អ្នកត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័តបើកដំណើរការពីអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator)។';

    /** Shown once after an administrator approved the account. */
    public const APPROVED_ACCOUNT_MESSAGE = 'គណនីរបស់អ្នកត្រូវបានអនុម័តដោយជោគជ័យ! អ្នកអាចចូលប្រើប្រាស់ប្រព័ន្ធ OMCMIS Pharmacy បានហើយ។';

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

        /** @var User|null $user */
        $user = User::where($fieldType, $loginInput)->first();

        // The account status is checked only after the password is verified, so an
        // unknown account and a wrong password give the same answer.
        if (!$user || !Hash::check((string) $request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'login' => 'ឈ្មោះអ្នកប្រើប្រាស់/អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវឡើយ។',
            ])->onlyInput('login');
        }

        if (!$user->is_active) {
            RateLimiter::hit($throttleKey, 60);

            if ($user->isPendingApproval()) {
                return back()->with('info', self::PENDING_APPROVAL_MESSAGE)->onlyInput('login');
            }

            return back()->withErrors([
                'login' => 'គណនីរបស់អ្នកត្រូវបានផ្អាកដំណើរការ។ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ។',
            ])->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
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

        $redirect = redirect()->intended(route('dashboard'))
            ->with('success', 'សូមស្វាគមន៍មកកាន់ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន OMCMIS!');

        // Show the green approval notice once, on the first login after approval.
        if ($user->approved_at !== null && $user->approval_seen_at === null) {
            $user->forceFill(['approval_seen_at' => now()])->save();

            $redirect->with('approved', self::APPROVED_ACCOUNT_MESSAGE);
        }

        return $redirect;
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
