<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Throwable;

class RegisteredUserController extends Controller
{
    /** Fixed email domain for staff accounts. */
    public const EMAIL_DOMAIN = '@omcmis.gov.kh';

    /** Allowed form of the email local part: lowercase letters, digits, dot, underscore and hyphen. */
    public const EMAIL_LOCAL_REGEX = '/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/';

    /**
     * Normalize the local part of the email address.
     */
    public static function normalizeEmailLocal(string $value): string
    {
        return strtolower(trim($value));
    }

    /**
     * Build the complete email address from a local part.
     */
    public static function buildEmail(string $local): string
    {
        return self::normalizeEmailLocal($local) . self::EMAIL_DOMAIN;
    }

    /**
     * Validation rules for the email local part.
     *
     * The server builds the complete address and checks its uniqueness.
     * A full email address, or another domain, fails the regex rule.
     *
     * @return array<int, mixed>
     */
    public static function emailLocalRules(?int $ignoreUserId = null): array
    {
        return [
            'required',
            'string',
            'max:64',
            'regex:' . self::EMAIL_LOCAL_REGEX,
            function (string $attribute, $value, \Closure $fail) use ($ignoreUserId): void {
                $query = User::where('email', self::buildEmail((string) $value));

                if ($ignoreUserId !== null) {
                    $query->where('id', '!=', $ignoreUserId);
                }

                if ($query->exists()) {
                    $fail('អ៊ីមែលនេះត្រូវបានប្រើប្រាស់រួចហើយ។');
                }
            },
        ];
    }

    /**
     * Shared password rules for registration, reset password and admin forms.
     *
     * @return array<int, mixed>
     */
    public static function passwordRules(): array
    {
        return [
            'required',
            'confirmed',
            Rules\Password::min(8)->max(15)->mixedCase()->numbers()->symbols(),
        ];
    }

    /**
     * Khmer password validation messages shared by the same forms.
     *
     * @return array<string, string>
     */
    public static function passwordMessages(): array
    {
        return [
            'password.required'      => 'សូមបញ្ចូលពាក្យសម្ងាត់',
            'password.confirmed'     => 'ការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាឡើយ',
            'password.min'           => 'ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច 8 តួអក្សរ។',
            'password.max'           => 'ពាក្យសម្ងាត់មិនត្រូវលើសពី 15 តួអក្សរឡើយ។',
            'password.letters'       => 'ពាក្យសម្ងាត់ត្រូវមានអក្សរយ៉ាងតិចមួយ។',
            'password.mixed'         => 'ពាក្យសម្ងាត់ត្រូវមានអក្សរធំ (A–Z) និងអក្សរតូច (a–z) យ៉ាងតិចមួយ។',
            'password.numbers'       => 'ពាក្យសម្ងាត់ត្រូវមានលេខយ៉ាងតិចមួយ (0–9)។',
            'password.symbols'       => 'ពាក្យសម្ងាត់ត្រូវមានសញ្ញាពិសេសយ៉ាងតិចមួយ (ឧ. @, #, !, $, %)។',
            'password.uncompromised' => 'ពាក្យសម្ងាត់នេះលេចធ្លោរួចហើយ។ សូមជ្រើសរើសពាក្យសម្ងាត់ផ្សេង។',
        ];
    }

    /**
     * Validation rules for a profile photo.
     *
     * The photo must be a real image (JPG, JPEG, PNG or WEBP), not only a
     * file with an image extension. The maximum size is 2 MB.
     *
     * @return array<int, string>
     */
    public static function photoRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:2048',
            // Check the real file content, not only the file name or the MIME header.
            function (string $attribute, $value, \Closure $fail): void {
                if (!($value instanceof \Illuminate\Http\UploadedFile)) {
                    return;
                }

                $path = $value->getRealPath();
                $info = ($path && is_file($path)) ? @getimagesize($path) : false;
                $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

                if ($info === false || !in_array($info[2] ?? null, $allowedTypes, true)) {
                    $fail('រូបថត Profile ត្រូវតែជារូបភាពដែលត្រឹមត្រូវ (JPG, JPEG, PNG ឬ WEBP)។');
                }
            },
        ];
    }

    /**
     * Khmer validation messages shared by registration, profile and user forms.
     *
     * @return array<string, string>
     */
    public static function profileMessages(): array
    {
        return [
            'profile_photo.required'    => 'សូមផ្ទុកឡើងរូបថត Profile របស់អ្នក។ រូបថត Profile គឺចាំបាច់សម្រាប់ការចុះឈ្មោះ។',
            'profile_photo.uploaded'    => 'មិនអាចផ្ទុករូបថត Profile ឡើងបានឡើយ។ សូមព្យាយាមម្តងទៀត។',
            'profile_photo.file'        => 'រូបថត Profile ត្រូវតែជាឯកសាររូបភាព។',
            'profile_photo.image'       => 'រូបថត Profile ត្រូវតែជារូបភាពដែលត្រឹមត្រូវ (JPG, JPEG, PNG ឬ WEBP)។',
            'profile_photo.mimes'       => 'រូបថត Profile ត្រូវតែជា JPG, JPEG, PNG ឬ WEBP ប៉ុណ្ណោះ។',
            'profile_photo.mimetypes'   => 'រូបថត Profile ត្រូវតែជា JPG, JPEG, PNG ឬ WEBP ប៉ុណ្ណោះ។',
            'profile_photo.max'         => 'រូបថត Profile មិនត្រូវលើសពី 2 MB ឡើយ។',
            'gender.required'           => 'សូមជ្រើសរើសភេទរបស់អ្នក។',
            'gender.in'                 => 'ភេទដែលបានជ្រើសរើសមិនត្រឹមត្រូវឡើយ។',
            'date_of_birth.required'    => 'សូមបញ្ចូលថ្ងៃខែឆ្នាំកំណើត។',
            'date_of_birth.date'        => 'ថ្ងៃខែឆ្នាំកំណើតមិនត្រឹមត្រូវឡើយ។',
            'date_of_birth.date_format' => 'ថ្ងៃខែឆ្នាំកំណើតមិនត្រឹមត្រូវឡើយ។ សូមប្រើទម្រង់ YYYY-MM-DD។',
            'date_of_birth.before_or_equal' => 'ថ្ងៃខែឆ្នាំកំណើតមិនអាចជាថ្ងៃអនាគតបានឡើយ។',
            'date_of_birth.after'       => 'សូមបញ្ចូលថ្ងៃខែឆ្នាំកំណើតឱ្យបានត្រឹមត្រូវ។',
            'phone_number.required'     => 'សូមបញ្ចូលលេខទូរស័ព្ទរបស់អ្នក។',
            'phone_number.regex'        => 'លេខទូរស័ព្ទមិនត្រឹមត្រូវឡើយ។',
            'email_local.required'      => 'សូមបញ្ចូលឈ្មោះអ៊ីមែល (ផ្នែកខាងមុខ @omcmis.gov.kh)។',
            'email_local.string'        => 'ឈ្មោះអ៊ីមែលមិនត្រឹមត្រូវឡើយ។',
            'email_local.max'           => 'ឈ្មោះអ៊ីមែលមិនត្រូវលើសពី 64 តួអក្សរឡើយ។',
            'email_local.regex'         => 'ឈ្មោះអ៊ីមែលអាចមានតែអក្សរឡាតាំងតូច លេខ សញ្ញាចុច និងសញ្ញាគូសប៉ុណ្ណោះ។ សូមមិនត្រូវដាក់ @ ឬឈ្មោះដែនផ្សេងឡើយ។',
        ];
    }

    /**
     * Display the registration view.
     */
    public function create()
    {
        User::ensureAccountColumns();
        Department::ensureReady();

        return view('auth.register', [
            'departments' => $this->availableDepartments(),
            'suggestedEmployeeId' => User::nextEmployeeId(),
        ]);
    }

    /**
     * Active departments, or an empty list when the table is not migrated yet.
     */
    private function availableDepartments()
    {
        if (!Schema::hasTable('departments')) {
            return collect();
        }

        return Department::active()->orderBy('id')->get(['id', 'code', 'name', 'name_km']);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request)
    {
        // Old databases may not have the profile and approval columns yet.
        User::ensureAccountColumns();

        $departmentsAvailable = $this->availableDepartments()->isNotEmpty();

        $request->merge([
            'email_local' => self::normalizeEmailLocal((string) $request->input('email_local')),
            'username'    => mb_strtolower(trim((string) $request->input('username'))),
            'employee_id' => User::normalizeEmployeeId((string) $request->input('employee_id')),
        ]);

        $validated = $request->validate([
            'profile_photo' => self::photoRules(true),
            'name'          => ['required', 'string', 'max:255'],
            'employee_id'   => ['required', 'string', 'max:20', 'regex:' . User::EMPLOYEE_ID_REGEX, 'unique:users,employee_id'],
            'gender'        => ['required', Rule::in(User::GENDERS)],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'phone_number'  => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'email_local'   => self::emailLocalRules(),
            'username'      => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9][a-z0-9._-]{2,49}$/', 'unique:users,username'],
            'department_id' => $departmentsAvailable
                ? ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)]
                : ['nullable'],
            'password'      => self::passwordRules(),
        ], array_merge(self::profileMessages(), [
            'name.required'          => 'សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក',
            'employee_id.required'   => 'សូមបញ្ចូលលេខសម្គាល់បុគ្គលិក (Employee ID)។',
            'employee_id.regex'      => 'លេខសម្គាល់បុគ្គលិកត្រូវមានទម្រង់ OMH-000001។',
            'employee_id.unique'     => 'លេខសម្គាល់បុគ្គលិកនេះត្រូវបានប្រើប្រាស់រួចហើយ។',
            'username.required'      => 'សូមបញ្ចូលឈ្មោះគណនី (Username)។',
            'username.min'           => 'ឈ្មោះគណនីត្រូវមានយ៉ាងតិច 3 តួអក្សរ។',
            'username.max'           => 'ឈ្មោះគណនីមិនត្រូវលើសពី 50 តួអក្សរឡើយ។',
            'username.regex'         => 'ឈ្មោះគណនីអាចមានតែអក្សរឡាតាំងតូច លេខ សញ្ញាចុច និងសញ្ញាគូសប៉ុណ្ណោះ ហើយត្រូវចាប់ផ្តើមដោយអក្សរ ឬលេខ។',
            'username.unique'        => 'ឈ្មោះគណនីនេះត្រូវបានប្រើប្រាស់រួចហើយ។',
            'department_id.required' => 'សូមជ្រើសរើសផ្នែករបស់អ្នក',
            'department_id.exists'   => 'ផ្នែកដែលបានជ្រើសរើសមិនមានក្នុងប្រព័ន្ធទេ',
        ]) + self::passwordMessages());

        // Build the complete address on the server with the fixed domain.
        $email = self::buildEmail($validated['email_local']);

        $username = $validated['username'];

        // The stored filename is random and never comes from the uploaded file name.
        $photoPath = $request->file('profile_photo')->store('profile-photos', 'public');

        try {
            $user = DB::transaction(function () use ($request, $validated, $photoPath, $username, $email) {
                $user = User::create([
                    'employee_id'   => $validated['employee_id'],
                    'name'          => $validated['name'],
                    'username'      => $username,
                    'email'         => $email,
                    'phone_number'  => $validated['phone_number'],
                    'gender'        => $validated['gender'],
                    'date_of_birth' => $validated['date_of_birth'],
                    'profile_photo' => $photoPath,
                    'department_id' => $validated['department_id'] ?? null,
                    'password'      => Hash::make($validated['password']),
                    'is_active'     => false,
                    // A new account waits as Pending Approval until an administrator approves it.
                    'approved_at'   => null,
                    'approved_by'   => null,
                    'suspended_at'  => null,
                    'approval_seen_at' => null,
                ]);

                $defaultRole = Role::where('name', 'pharmacy')->first()
                    ?? Role::where('name', 'viewer')->first();

                if ($defaultRole) {
                    $user->roles()->attach($defaultRole->id);
                }

                User::storePhotoData($user->id, $request->file('profile_photo'));

                AuditLog::log('REGISTER', 'Authentication', $user->id, null, [
                    'employee_id' => $user->employee_id,
                    'username' => $user->username,
                    'email'    => $user->email,
                    'gender'   => $user->gender,
                    'role'     => $defaultRole?->name ?? 'none',
                    'department_id' => $user->department_id,
                    'status'   => 'pending_approval',
                ]);

                return $user->fresh('roles');
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($photoPath);

            throw $e;
        }

        app(TelegramNotificationService::class)->sendUserCreatedSafely(
            $user,
            null,
            $user->roles->pluck('name')->all()
        );

        // The login page uses this to wait for approval and show the approval alert.
        $request->session()->put('pending_account_id', $user->id);

        return redirect()->route('login')
            ->with('info', 'គណនីរបស់អ្នកត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័តបើកដំណើរការពីអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator)។');
    }
}
