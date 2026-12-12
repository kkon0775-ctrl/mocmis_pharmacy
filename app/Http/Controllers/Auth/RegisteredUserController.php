<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ModuleAccessRequest;
use App\Services\ModuleAccessCatalog;
use App\Models\User;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create()
    {
        return view('auth.register', ['modules' => app(ModuleAccessCatalog::class)->all()]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'username'              => ['required', 'string', 'max:50', 'alpha_dash', 'unique:' . User::class],
            'email'                 => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'phone_number'          => ['nullable', 'string', 'max:30'],
            'password'              => ['required', 'confirmed', Rules\Password::defaults()],
            'module_keys'           => ['required', 'array', 'min:1'],
            'module_keys.*'         => ['string', 'distinct'],
        ], [
            'name.required'         => 'សូមបញ្ចូលឈ្មោះពេញរបស់អ្នក',
            'username.required'     => 'សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់ (Username)',
            'username.unique'       => 'ឈ្មោះអ្នកប្រើប្រាស់នេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'username.alpha_dash'   => 'ឈ្មោះអ្នកប្រើប្រាស់អាចផ្ទុកតែអក្សរ លេខ និងសញ្ញាដក ឬគូសក្រោមប៉ុណ្ណោះ',
            'email.required'        => 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែល',
            'email.unique'          => 'អ៊ីមែលនេះត្រូវបានប្រើប្រាស់រួចហើយ',
            'password.required'     => 'សូមបញ្ចូលពាក្យសម្ងាត់',
            'password.confirmed'    => 'ការបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាឡើយ',
            'module_keys.required'  => 'សូមជ្រើសរើសផ្នែកដែលអ្នកត្រូវការយ៉ាងហោចណាស់មួយ',
            'module_keys.min'       => 'សូមជ្រើសរើសផ្នែកដែលអ្នកត្រូវការយ៉ាងហោចណាស់មួយ',
        ]);

        $moduleRequests = app(ModuleAccessCatalog::class)->resolve($request->input('module_keys', []));

        $user = DB::transaction(function () use ($request, $moduleRequests) {
            $user = User::create([
                'name'         => $request->name,
                'username'     => strtolower(trim($request->username)),
                'email'        => strtolower(trim($request->email)),
                'phone_number' => $request->phone_number,
                'password'     => Hash::make($request->password),
                'is_active'    => false,
            ]);

            foreach ($moduleRequests as $moduleKey => $module) {
                foreach ($module['permissions'] as $permission) {
                    ModuleAccessRequest::firstOrCreate([
                        'user_id' => $user->id,
                        'module_key' => $moduleKey,
                    ], [
                        'permission_id' => $permission->id,
                        'status' => 'pending',
                    ]);
                }
            }

            AuditLog::log('REGISTER', 'Authentication', $user->id, null, [
                'username' => $user->username,
                'email'    => $user->email,
                'role'     => 'none_until_approval',
                'module_keys' => array_keys($moduleRequests->all()),
                'status'   => 'pending_activation',
            ]);

            return $user->fresh('roles');
        });

        app(TelegramNotificationService::class)->sendUserCreatedSafely(
            $user,
            null,
            []
        );

        return redirect()->route('login')
            ->with('info', 'គណនីរបស់អ្នកត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័តបើកដំណើរការពីអ្នកគ្រប់គ្រងប្រព័ន្ធ (Administrator)។');
    }
}
