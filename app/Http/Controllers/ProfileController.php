<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\StockReceiving;
use App\Models\StockIssuing;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = Auth::user();
        $user->load('roles');

        $stats = [
            'total_receivings'  => StockReceiving::where('received_by', $user->id)->count(),
            'total_issuings'    => StockIssuing::where('issued_by', $user->id)->count(),
            'total_adjustments' => StockAdjustment::where('adjusted_by', $user->id)->count(),
            'total_movements'   => StockMovement::where('user_id', $user->id)->count(),
        ];

        return view('profile.show', compact('user', 'stats'));
    }

    /**
     * Personal settings for the sign-in user: language and theme.
     * System-wide settings stay in SettingController behind settings.manage.
     */
    public function settings()
    {
        return view('profile.settings');
    }

    /**
     * A user can change only their own personal data.
     * Role, department, account status and permissions are never accepted here.
     */
    public function update(Request $request)
    {
        User::ensureAccountColumns();

        $user = Auth::user();

        $request->merge([
            'email' => RegisteredUserController::normalizeEmail((string) $request->input('email')),
        ]);

        $oldUserData = [
            'name'          => $user->name,
            'email'         => $user->email,
            'phone_number'  => $user->phone_number,
            'gender'        => $user->gender,
            'date_of_birth' => $user->date_of_birth?->toDateString(),
            'profile_photo' => $user->profile_photo,
        ];

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => RegisteredUserController::emailRules($user->id),
            'phone_number'  => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'gender'        => ['nullable', Rule::in(User::GENDERS)],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'profile_photo' => RegisteredUserController::photoRules(false),
        ], RegisteredUserController::profileMessages());

        // Whitelist only the personal profile fields.
        $userData = Arr::only($validated, ['name', 'email', 'phone_number', 'gender', 'date_of_birth']);

        // Keep an existing email address exactly as stored when the user did not change it.
        if (mb_strtolower(trim((string) $user->email)) === $userData['email']) {
            $userData['email'] = $user->email;
        }

        $oldPhoto = $user->profile_photo;
        $newPhoto = null;

        if ($request->hasFile('profile_photo')) {
            $newPhoto = $request->file('profile_photo')->store('profile-photos', 'public');
            $userData['profile_photo'] = $newPhoto;
        }

        $user->update($userData);

        if ($newPhoto !== null) {
            User::storePhotoData($user->id, $request->file('profile_photo'));
        }

        if ($newPhoto !== null && $oldPhoto && $oldPhoto !== $newPhoto && Storage::disk('public')->exists($oldPhoto)) {
            Storage::disk('public')->delete($oldPhoto);
        }

        $fresh = $user->fresh();
        $newUserData = [
            'name'          => $fresh->name,
            'email'         => $fresh->email,
            'phone_number'  => $fresh->phone_number,
            'gender'        => $fresh->gender,
            'date_of_birth' => $fresh->date_of_birth?->toDateString(),
            'profile_photo' => $fresh->profile_photo,
        ];
        $changedFields = array_keys(array_filter(
            $oldUserData,
            fn ($oldValue, $field): bool => $oldValue !== $newUserData[$field],
            ARRAY_FILTER_USE_BOTH
        ));

        if ($changedFields !== []) {
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserInfoChangedSafely(
                $fresh,
                $changedFields,
                $fresh,
                'profile-' . ($fresh->updated_at?->format('YmdHis.u') ?? 'updated')
            ));
        }

        return redirect()->route('profile.show')
            ->with('success', 'បានធ្វើបច្ចុប្បន្នភាពព័ត៌មាន និងរូបថត Profile ដោយជោគជ័យ!');
    }

    public function destroyPhoto(Request $request)
    {
        $user = Auth::user();

        if ($user->profile_photo && Storage::disk('public')->exists($user->profile_photo)) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $user->update(['profile_photo' => null]);
        User::clearPhotoData($user->id);

        return redirect()->route('profile.show')
            ->with('success', 'បានលុបរូបថត Profile រួចរាល់!');
    }

    /**
     * Serve a stored profile photo from the database.
     */
    public function photo(User $user)
    {
        $row = DB::table('user_profile_photos')->where('user_id', $user->id)->first();

        if (!$row) {
            return redirect(asset('images/default-avatar.png'));
        }

        $bytes = base64_decode($row->data, true);
        if ($bytes === false) {
            return redirect(asset('images/default-avatar.png'));
        }

        return response($bytes, 200, [
            'Content-Type' => $row->mime,
            'Content-Length' => strlen($bytes),
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = Auth::user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);
        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserInfoChangedSafely(
            $user,
            ['password'],
            $user,
            'password-' . ($user->updated_at?->format('YmdHis.u') ?? 'updated')
        ));

        // Keep current session valid while invalidating stale tokens in other sessions
        $request->session()->regenerate();
        $request->session()->put([
            'session_auth_user_id' => $user->id,
            'session_password_hash' => EnsureUserIsActive::passwordSessionToken($user->fresh()->password),
        ]);

        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        AuditLog::log('CHANGE_PASSWORD', 'Profile', $user->id);

        return redirect()->route('profile.show')
            ->with('success', 'បានផ្លាស់ប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ!');
    }
}
