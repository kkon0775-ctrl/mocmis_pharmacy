<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Throwable;

/**
 * Sends a secure, single-use, 15 minute password reset link to a registered email.
 *
 * The response never says whether an email exists, so the page cannot be used
 * to list accounts. When mail delivery is not configured, no token is created
 * and no token is written to the log. The page then points the staff member to
 * the Administrator assisted reset.
 */
class PasswordResetLinkController extends Controller
{
    public const SENT_TITLE = 'Reset Link Sent';

    public const SENT_MESSAGE = 'ប្រសិនបើអ៊ីមែលនេះមានក្នុងប្រព័ន្ធ យើងបានផ្ញើតំណកំណត់ពាក្យសម្ងាត់ថ្មីទៅអ្នកហើយ។ សូមពិនិត្យប្រអប់សំបុត្ររបស់អ្នកក្នុងរយៈពេល ១៥ នាទី។';

    public const THROTTLE_TITLE = 'Please Wait';

    public const THROTTLE_MESSAGE = 'អ្នកបានស្នើសុំតំណកំណត់ពាក្យសម្ងាត់ច្រើនដងពេក។ សូមរង់ចាំមួយភ្លែត រួចព្យាយាមម្តងទៀត។';

    public const UNAVAILABLE_TITLE = 'Email Delivery Unavailable';

    public const UNAVAILABLE_MESSAGE = 'ប្រព័ន្ធមិនអាចផ្ញើ Email បានទេ។ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator) ដើម្បីស្នើសុំកំណត់ពាក្យសម្ងាត់ថ្មី។';

    public const REQUEST_RECEIVED_TITLE = 'Request Received';

    public const REQUEST_RECEIVED_MESSAGE = 'សំណើរបស់អ្នកត្រូវបានកត់ត្រា។ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator) ដើម្បីកំណត់ពាក្យសម្ងាត់ថ្មីជូនអ្នក។';

    /**
     * True only when a real mail transport and sender are configured.
     *
     * The "log" mailer writes the reset link to the log file, which exposes a
     * live token. It is treated as unavailable, not as a delivery method.
     */
    public static function mailDeliveryAvailable(): bool
    {
        return self::mailDeliveryProblem() === null;
    }

    /**
     * A short, credential-free reason why reset mail delivery is unavailable.
     */
    public static function mailDeliveryProblem(): ?string
    {
        $mailer = (string) config('mail.default', 'log');

        if ($mailer === '' || in_array($mailer, ['log', 'null'], true)) {
            return 'mail_mailer_not_configured';
        }

        if ($mailer === 'smtp') {
            $problem = self::smtpConfigurationProblem();

            if ($problem !== null) {
                return $problem;
            }
        }

        if ($mailer === 'resend') {
            $resendKey = trim((string) config('services.resend.key', ''));

            if ($resendKey === '') {
                return 'resend_api_key_missing';
            }
        }

        $from = (string) config('mail.from.address', '');

        if ($from === '' || str_ends_with(strtolower($from), '@example.com') || $from === 'hello@example.com') {
            return 'mail_from_address_invalid';
        }

        return null;
    }

    /**
     * Validate the SMTP mailer settings. Returns null when the SMTP
     * configuration is usable, otherwise a short reason code. The SMTP
     * password is never read or logged here.
     */
    public static function smtpConfigurationProblem(): ?string
    {
        $smtp = config('mail.mailers.smtp', []);

        if (empty($smtp['host'])) {
            return 'smtp_host_missing';
        }

        $port = $smtp['port'] ?? null;

        if (!is_int($port) || $port < 1 || $port > 65535) {
            return 'smtp_port_invalid';
        }

        $encryption = $smtp['encryption'] ?? $smtp['scheme'] ?? null;

        if ($encryption !== null && !in_array($encryption, ['tls', 'ssl'], true)) {
            return 'smtp_encryption_unsupported';
        }

        return null;
    }

    public function create(): View
    {
        return view('auth.forgot-password', [
            'mailAvailable' => self::mailDeliveryAvailable(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],
        ], [
            'email.required' => 'សូមបញ្ចូលអ៊ីមែលរបស់អ្នក។',
            'email.email' => 'អ៊ីមែលមិនត្រឹមត្រូវឡើយ។',
            'email.max' => 'អ៊ីមែលមិនត្រូវលើសពី 255 តួអក្សរឡើយ។',
        ]);

        $email = $request->input('email');

        if (!self::mailDeliveryAvailable()) {
            // Diagnostic log only: a short reason code, never credentials or tokens.
            Log::warning('Password reset email delivery unavailable: ' . (self::mailDeliveryProblem() ?? 'unknown'));

            AuditLog::log('PASSWORD_RESET_UNAVAILABLE', 'Authentication', null, null, [
                'reason' => 'mail_delivery_unavailable',
            ]);

            return back()
                ->withInput(['email' => $email])
                ->with('swal_alert', [
                    'alert' => 'reset_unavailable',
                    'icon' => 'warning',
                    'title' => self::UNAVAILABLE_TITLE,
                    'text' => self::UNAVAILABLE_MESSAGE,
                ]);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // Always answer the same way for a known and an unknown email.
        if ($user === null) {
            return back()
                ->withInput(['email' => $email])
                ->with('swal_alert', [
                    'alert' => 'reset_sent',
                    'icon' => 'success',
                    'title' => self::SENT_TITLE,
                    'text' => self::SENT_MESSAGE,
                ]);
        }

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $e) {
            // Do not show the transport error to the user. It may include server details.
            report($e);

            AuditLog::log('PASSWORD_RESET_UNAVAILABLE', 'Authentication', $user->id, null, [
                'reason' => 'mail_transport_error',
            ]);

            return back()
                ->withInput(['email' => $email])
                ->with('swal_alert', [
                    'alert' => 'reset_unavailable',
                    'icon' => 'warning',
                    'title' => self::UNAVAILABLE_TITLE,
                    'text' => self::UNAVAILABLE_MESSAGE,
                ]);
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withInput(['email' => $email])
                ->with('swal_alert', [
                    'alert' => 'reset_throttled',
                    'icon' => 'info',
                    'title' => self::THROTTLE_TITLE,
                    'text' => self::THROTTLE_MESSAGE,
                ]);
        }

        // Never say that an email was sent when the broker did not confirm it.
        if ($status !== Password::RESET_LINK_SENT) {
            Log::warning('Password reset email was not sent: status=' . (string) $status);

            AuditLog::log('PASSWORD_RESET_UNAVAILABLE', 'Authentication', $user->id, null, [
                'reason' => 'mail_not_delivered',
            ]);

            return back()
                ->withInput(['email' => $email])
                ->with('swal_alert', [
                    'alert' => 'reset_unavailable',
                    'icon' => 'warning',
                    'title' => self::UNAVAILABLE_TITLE,
                    'text' => self::UNAVAILABLE_MESSAGE,
                ]);
        }

        // Never record the token or password. Only the event and the account id.
        AuditLog::log('PASSWORD_RESET_REQUESTED', 'Authentication', $user->id, null, [
            'channel' => 'email',
        ]);

        return back()
            ->withInput(['email' => $email])
            ->with('swal_alert', [
                'alert' => 'reset_sent',
                'icon' => 'success',
                'title' => self::SENT_TITLE,
                'text' => self::SENT_MESSAGE,
            ]);
    }
}
