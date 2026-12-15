<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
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
     * Build a unique username from the email address, since the user does not type one.
     */
    private function makeUsername(string $email): string
    {
        $base = Str::lower(Str::before($email, '@'));
        $base = preg_replace('/[^a-z0-9_.-]/', '', $base) ?: 'user';
        $base = trim($base, '.-_') ?: 'user';
        $base = substr($base, 0, 40);

        $username = $base;
        $suffix = 1;

        while (User::where('username', $username)->exists()) {
            $suffix++;
            $username = $base . $suffix;
        }

        return $username;
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request)
    {
        $departmentsAvailable = $this->availableDepartments()->isNotEmpty();

        $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'phone_number'          => ['nullable', 'string', 'max:30'],
            'department_id'         => $departmentsAvailable
                ? ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)]
                : ['nullable'],
            'password'              => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required'         => 'សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក',
            'email.required'        => 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែល',
            'email.unique'          => 'អ៊ីមែលនេះត្រូវបានប្រើប្រាស់រួចហើយ',
            'department_id.required' => 'សូមជ្រើសរើសផ្នែករបស់អ្នក',
            'department_id.exists'   => 'ផ្នែកដែលបានជ្រើសរើសមិនមានក្នុងប្រព័ន្ធទេ',
            'password.required'     => 'សូមបញ្ចូលពាក្យសម្ងាត់',
            'password.confirmed'    => 'ការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាឡើយ',
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name'         => $request->name,
                'username'     => $this->makeUsername($request->email),
                'email'        => strtolower(trim($request->email)),
                'phone_number' => $request->phone_number,
                'department_id' => $request->department_id ?: null,
                'password'     => Hash::make($request->password),
                'is_active'    => false,
                // A new account waits as Pending Approval until an administrator approves it.
                'approved_at'  => null,
                'approved_by'  => null,
                'suspended_at' => null,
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
                'role'     => $defaultRole?->name ?? 'none',
                'department_id' => $user->department_id,
                'status'   => 'pending_activation',
            ]);

            return $user->fresh('roles');
        });

        app(TelegramNotificationService::class)->sendUserCreatedSafely(
            $user,
            null,
            $user->roles->pluck('name')->all()
        );

        return redirect()->route('login')
            ->with('info', 'គណនីរបស់អ្នកត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័តបើកដំណើរការពីអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator)។');
    }
}
