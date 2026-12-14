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

        return Department::active()->orderBy('name')->get(['id', 'code', 'name', 'name_km']);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request)
    {
        $departmentsAvailable = $this->availableDepartments()->isNotEmpty();

        $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'username'              => ['required', 'string', 'max:50', 'alpha_dash', 'unique:' . User::class],
            'email'                 => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'phone_number'          => ['nullable', 'string', 'max:30'],
            'department_id'         => $departmentsAvailable
                ? ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)]
                : ['nullable'],
            'password'              => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required'         => 'សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក',
            'username.required'     => 'សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់ (Username)',
            'username.unique'       => 'ឈ្មោះអ្នកប្រើប្រាស់នេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'username.alpha_dash'   => 'ឈ្មោះអ្នកប្រើប្រាស់អាចផ្ទុកតែអក្សរ លេខ និងសញ្ញាដក ឬគូសក្រោមប៉ុណ្ណោះ',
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
                'username'     => strtolower(trim($request->username)),
                'email'        => strtolower(trim($request->email)),
                'phone_number' => $request->phone_number,
                'department_id' => $request->department_id ?: null,
                'password'     => Hash::make($request->password),
                'is_active'    => false,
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
