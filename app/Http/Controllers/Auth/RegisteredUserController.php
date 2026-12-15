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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Throwable;

class RegisteredUserController extends Controller
{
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
        ];
    }

    /**
     * Display the registration view.
     */
    public function create()
    {
        Department::ensureReady();

        return view('auth.register', [
            'departments' => $this->availableDepartments(),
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
        $departmentsAvailable = $this->availableDepartments()->isNotEmpty();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'profile_photo' => self::photoRules(true),
            'name'          => ['required', 'string', 'max:255'],
            'gender'        => ['required', Rule::in(User::GENDERS)],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'phone_number'  => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'email'         => ['required', 'string', 'email', 'max:255', 'unique:' . User::class],
            'department_id' => $departmentsAvailable
                ? ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)]
                : ['nullable'],
            'password'      => ['required', 'confirmed', Rules\Password::defaults()],
        ], array_merge(self::profileMessages(), [
            'name.required'          => 'សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក',
            'email.required'         => 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែល',
            'email.email'            => 'អាសយដ្ឋានអ៊ីមែលមិនត្រឹមត្រូវឡើយ',
            'email.unique'           => 'អ៊ីមែលនេះត្រូវបានប្រើប្រាស់រួចហើយ',
            'department_id.required' => 'សូមជ្រើសរើសផ្នែករបស់អ្នក',
            'department_id.exists'   => 'ផ្នែកដែលបានជ្រើសរើសមិនមានក្នុងប្រព័ន្ធទេ',
            'password.required'      => 'សូមបញ្ចូលពាក្យសម្ងាត់',
            'password.confirmed'     => 'ការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាឡើយ',
        ]));

        // Username is not asked on the form. Build it from the email and keep it unique.
        $username = $this->generateUsername($validated['email']);

        // The stored filename is random and never comes from the uploaded file name.
        $photoPath = $request->file('profile_photo')->store('profile-photos', 'public');

        try {
            $user = DB::transaction(function () use ($validated, $photoPath, $username) {
                $user = User::create([
                    'name'          => $validated['name'],
                    'username'      => $username,
                    'email'         => $validated['email'],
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

                AuditLog::log('REGISTER', 'Authentication', $user->id, null, [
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

        return redirect()->route('login')
            ->with('info', 'គណនីរបស់អ្នកត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័តបើកដំណើរការពីអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator)។');
    }

    /**
     * Build a unique username from the email address, for example sok.chanta.
     */
    private function generateUsername(string $email): string
    {
        $base = Str::lower(Str::before($email, '@'));
        $base = (string) preg_replace('/[^a-z0-9_.-]+/', '.', $base);
        $base = trim($base, '.-_');
        $base = substr($base, 0, 40);

        if ($base === '') {
            $base = 'user';
        }

        $candidate = $base;
        $suffix = 2;

        while (User::where('username', $candidate)->exists()) {
            $candidate = $base . '_' . $suffix;
            $suffix++;
        }

        return $candidate;
    }
}
