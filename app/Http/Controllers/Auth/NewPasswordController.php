<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Shows the Reset Password page and saves the new password.
 *
 * The Laravel password broker checks the token hash, the 15 minute expiry, the
 * single use rule and the email throttle. Only the password and remember token
 * change. Roles, departments, approval status and permissions stay the same.
 */
class NewPasswordController extends Controller
{
    public const SUCCESS_TITLE = 'Password Reset Successful!';

    public const SUCCESS_MESSAGE = 'ពាក្យសម្ងាត់របស់អ្នកត្រូវបានកំណត់ថ្មីដោយជោគជ័យ។ សូមចូលប្រើប្រាស់ប្រព័ន្ធ OMCMIS Pharmacy ម្តងទៀត។';

    public const INVALID_TOKEN_MESSAGE = 'តំណកំណត់ពាក្យសម្ងាត់នេះមិនត្រឹមត្រូវ ឬផុតកំណត់រួចហើយ។ សូមស្នើសុំតំណថ្មីម្តងទៀត។';

    public const INVALID_USER_MESSAGE = 'មិនអាចកំណត់ពាក្យសម្ងាត់សម្រាប់អ៊ីមែលនេះបានឡើយ។ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ។';

    public const THROTTLE_MESSAGE = 'អ្នកបានព្យាយាមច្រើនដងពេក។ សូមរង់ចាំមួយភ្លែត រួចព្យាយាមម្តងទៀត។';

    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => mb_strtolower(trim((string) $request->query('email', ''))),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $request->validate([
            'token' => ['required', 'string'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],
            'password' => RegisteredUserController::passwordRules(),
        ], array_merge(RegisteredUserController::passwordMessages(), [
            'token.required' => self::INVALID_TOKEN_MESSAGE,
            'email.required' => 'សូមបញ្ចូលអ៊ីមែលរបស់អ្នក។',
            'email.email' => 'អ៊ីមែលមិនត្រឹមត្រូវឡើយ។',
            'email.max' => 'អ៊ីមែលមិនត្រូវលើសពី 255 តួអក្សរឡើយ។',
        ]));

        // Use the stored email address for the broker lookup, so older records
        // with upper-case letters still work. The input email stays normalized.
        $storedEmail = User::whereRaw('LOWER(email) = ?', [$request->input('email')])->value('email')
            ?? $request->input('email');

        $status = Password::reset(
            [
                'email' => $storedEmail,
                'token' => $request->input('token'),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function (User $user, string $password): void {
                // Save only the new password hash and a new remember token.
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                AuditLog::log('PASSWORD_RESET', 'Authentication', $user->id, null, [
                    'channel' => 'email_link',
                ]);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('success', self::SUCCESS_MESSAGE)
                ->with('swal_alert', [
                    'alert' => 'password_reset',
                    'icon' => 'success',
                    'title' => self::SUCCESS_TITLE,
                    'text' => self::SUCCESS_MESSAGE,
                ]);
        }

        $message = match ($status) {
            Password::INVALID_TOKEN => self::INVALID_TOKEN_MESSAGE,
            Password::INVALID_USER => self::INVALID_USER_MESSAGE,
            Password::RESET_THROTTLED => self::THROTTLE_MESSAGE,
            default => self::INVALID_TOKEN_MESSAGE,
        };

        throw ValidationException::withMessages([
            'email' => [$message],
        ]);
    }
}
