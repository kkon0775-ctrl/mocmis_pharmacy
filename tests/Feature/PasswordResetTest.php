<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\TelegramNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use App\Mail\PasswordResetMailMessage;
use App\Notifications\ResetPasswordMail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_PASSWORD = 'OldPass@123';

    private const NEW_PASSWORD = 'NewPass@456';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'base64:' . base64_encode(str_repeat('r', 32)),
            // A real sender and a non-log mailer so the flow counts as available.
            'mail.default' => 'array',
            'mail.from.address' => 'no-reply@omcmis.gov.kh',
        ]);

        $this->withoutVite();
        Storage::fake('public');

        $this->mock(TelegramNotificationService::class, function ($mock) {
            $mock->shouldIgnoreMissing();
        });
    }

    private function role(string $name, array $permissions = []): Role
    {
        $role = Role::firstOrCreate(
            ['name' => $name],
            ['display_name' => ucfirst($name), 'display_name_km' => ucfirst($name)]
        );

        $ids = [];

        foreach ($permissions as $permission) {
            $ids[] = Permission::firstOrCreate(
                ['name' => $permission],
                ['display_name' => $permission, 'display_name_km' => $permission, 'group' => 'Test']
            )->id;
        }

        if ($ids !== []) {
            $role->permissions()->syncWithoutDetaching($ids);
        }

        return $role;
    }

    private function staffUser(string $username = 'sok.chanta', array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => 'Sok Chanta',
            'username' => $username,
            'email' => $username . '@omcmis.gov.kh',
            'password' => Hash::make(self::OLD_PASSWORD),
            'is_active' => true,
            'approved_at' => now(),
            'approval_seen_at' => now(),
            'department_id' => Department::firstOrFail()->id,
        ], $overrides));

        $user->roles()->attach($this->role('pharmacy')->id);

        return $user->fresh('roles');
    }

    private function adminUser(): User
    {
        $admin = User::factory()->create([
            'name' => 'Administrator',
            'username' => 'admin.reset',
            'email' => 'admin.reset@omcmis.gov.kh',
            'password' => Hash::make(self::OLD_PASSWORD),
            'is_active' => true,
            'approved_at' => now(),
            'approval_seen_at' => now(),
        ]);

        $admin->roles()->attach($this->role('admin', ['users.manage'])->id);

        return $admin->fresh('roles');
    }

    /**
     * Request a reset link and return the plain token from the mail notification.
     */
    private function requestToken(User $user): string
    {
        Notification::fake();

        $token = null;

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('swal_alert.alert', 'reset_sent');

        Notification::assertSentTo($user, ResetPasswordMail::class, function (ResetPasswordMail $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->assertNotEmpty($token);

        return (string) $token;
    }

    public function test_sign_in_page_has_a_forgot_password_link_to_the_new_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('href="' . route('password.request') . '"', false)
            ->assertDontSee('showForgotNotice');
    }

    public function test_forgot_password_page_renders_with_admin_assisted_help(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('example@gmail.com')
            ->assertDontSee('@omcmis.gov.kh')
            ->assertSee(route('password.email'), false)
            ->assertSee('Administrator Assisted Reset');
    }

    public function test_reset_link_is_sent_and_token_is_stored_hashed(): void
    {
        $user = $this->staffUser();

        $token = $this->requestToken($user);

        $row = DB::table('password_reset_tokens')->where('email', $user->email)->first();

        $this->assertNotNull($row);
        $this->assertNotSame($token, $row->token, 'The stored token must be hashed.');
        $this->assertTrue(Hash::check($token, $row->token));
        $this->assertSame(15, (int) config('auth.passwords.users.expire'));
    }

    public function test_unknown_email_gets_the_same_answer_and_no_mail(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@omcmis.gov.kh'])
            ->assertSessionHas('swal_alert.alert', 'reset_sent')
            ->assertSessionHas('swal_alert.title', PasswordResetLinkController::SENT_TITLE);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_personal_email_addresses_are_accepted_for_forgot_password(): void
    {
        Notification::fake();

        foreach ([
            'gmail.user@gmail.com',
            'outlook.user@outlook.com',
            'yahoo.user@yahoo.com',
            'other.user@company.kh',
        ] as $index => $email) {
            $user = $this->staffUser('personal' . $index, ['email' => $email]);
            $token = $this->requestToken($user);
            $this->assertNotEmpty($token);
        }
    }

    public function test_invalid_email_format_is_rejected_for_forgot_password(): void
    {
        Notification::fake();

        foreach (['', 'not-an-email', 'name@', '@gmail.com', 'name gmail.com'] as $bad) {
            $this->post(route('password.email'), ['email' => $bad])
                ->assertSessionHasErrors('email');
        }

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_log_mailer_is_treated_as_unavailable_and_no_token_is_created(): void
    {
        $user = $this->staffUser();
        config(['mail.default' => 'log']);
        Notification::fake();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('swal_alert.alert', 'reset_unavailable');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee(PasswordResetLinkController::UNAVAILABLE_TITLE);
    }

    public function test_reset_link_expires_after_fifteen_minutes(): void
    {
        $user = $this->staffUser();
        $token = $this->requestToken($user);

        $this->travel(16)->minutes();

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
    }

    public function test_valid_token_resets_the_password_once_and_keeps_account_data(): void
    {
        $user = $this->staffUser();
        $oldRemember = $user->remember_token;
        $oldRoleIds = $user->roles->pluck('id')->all();
        $oldDepartment = $user->department_id;
        $oldApprovedAt = $user->approved_at?->toDateTimeString();
        $oldStatus = $user->accountStatus();

        $token = $this->requestToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'))
            ->assertSessionHas('swal_alert.alert', 'password_reset')
            ->assertSessionHas('swal_alert.icon', 'success');

        $fresh = $user->fresh('roles');

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $fresh->password));
        $this->assertFalse(Hash::check(self::OLD_PASSWORD, $fresh->password));
        $this->assertNotSame($oldRemember, $fresh->remember_token);

        // Roles, department, approval status and permissions stay the same.
        $this->assertSame($oldRoleIds, $fresh->roles->pluck('id')->all());
        $this->assertSame($oldDepartment, $fresh->department_id);
        $this->assertSame($oldApprovedAt, $fresh->approved_at?->toDateTimeString());
        $this->assertSame($oldStatus, $fresh->accountStatus());
        $this->assertTrue($fresh->is_active);

        // Audit log records the reset without any password or token.
        $log = AuditLog::where('action', 'PASSWORD_RESET')->where('record_id', $user->id)->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, json_encode($log->new_values));

        // The link is single use.
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'OtherPass@789',
            'password_confirmation' => 'OtherPass@789',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $fresh->fresh()->password));
    }

    public function test_reset_keeps_a_suspended_account_suspended(): void
    {
        $user = $this->staffUser('suspended.staff', [
            'is_active' => false,
            'suspended_at' => now(),
        ]);

        $token = $this->requestToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'));

        $fresh = $user->fresh();
        $this->assertFalse($fresh->is_active);
        $this->assertSame(User::ACCOUNT_SUSPENDED, $fresh->accountStatus());
    }

    public function test_weak_or_mismatched_password_is_rejected_and_token_is_not_used(): void
    {
        $user = $this->staffUser();
        $token = $this->requestToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => 'Different@456',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));

        // The unused token still works for a valid password.
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_reset_password_page_has_the_shared_checklist_and_hides_the_token(): void
    {
        $response = $this->get(route('password.reset', [
            'token' => 'sample-token-value',
            'email' => 'sok.chanta@omcmis.gov.kh',
        ]));

        $response->assertOk()
            ->assertSee('លក្ខខណ្ឌពាក្យសម្ងាត់')
            ->assertSee('omcmisPasswordFields', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="token"', false);
    }

    public function test_forgot_password_endpoint_is_rate_limited(): void
    {
        Notification::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('password.email'), ['email' => "user{$i}@omcmis.gov.kh"])
                ->assertStatus(302);
        }

        $this->post(route('password.email'), ['email' => 'user99@omcmis.gov.kh'])
            ->assertStatus(429);
    }

    public function test_broker_throttles_repeat_requests_for_the_same_email(): void
    {
        $user = $this->staffUser();

        $first = Password::sendResetLink(['email' => $user->email]);
        $second = Password::sendResetLink(['email' => $user->email]);

        $this->assertSame(Password::RESET_LINK_SENT, $first);
        $this->assertSame(Password::RESET_THROTTLED, $second);
    }

    public function test_admin_assisted_reset_generates_a_single_use_reset_link(): void
    {
        $admin = $this->adminUser();
        $staff = $this->staffUser('help.desu');
        $oldRoleIds = $staff->roles->pluck('id')->all();
        $oldDepartment = $staff->department_id;

        // An old email token must stop working after the admin reset.
        DB::table('password_reset_tokens')->insert([
            'email' => $staff->email,
            'token' => Hash::make('old-token'),
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->from(route('users.index'))
            ->post(route('users.reset-password', $staff));

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('swal.icon', 'success');

        $swal = session('swal');
        $html = (string) ($swal['html'] ?? '');
        $this->assertStringContainsString('select-all', $html);

        // The reset link is shown to the admin once.
        preg_match('/reset-password\/([^?\s]+)/', $html, $matches);
        $token = $matches[1] ?? null;
        $this->assertNotNull($token, 'The admin must receive the reset link.');

        // Only the hashed token is stored.
        $rows = DB::table('password_reset_tokens')->where('email', $staff->email)->get();
        $this->assertCount(1, $rows);
        $this->assertTrue(Hash::check($token, $rows[0]->token), 'The stored token must be a hash.');

        // The staff password and account data stay unchanged.
        $fresh = $staff->fresh('roles');
        $this->assertSame($oldRoleIds, $fresh->roles->pluck('id')->all());
        $this->assertSame($oldDepartment, $fresh->department_id);
        $this->assertTrue($fresh->is_active);
        $this->assertSame(User::ACCOUNT_ACTIVE, $fresh->accountStatus());
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $fresh->password));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'RESET_PASSWORD_ADMIN',
            'record_id' => $staff->id,
        ]);
    }

    public function test_staff_without_permission_cannot_use_admin_assisted_reset(): void
    {
        $staff = $this->staffUser('plain.staff');
        $other = $this->staffUser('other.staff');

        $this->actingAs($staff)
            ->post(route('users.reset-password', $other))
            ->assertForbidden();

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $other->fresh()->password));
    }

    public function test_admin_cannot_reset_their_own_password_with_the_admin_action(): void
    {
        $admin = $this->adminUser();
        $oldHash = $admin->password;

        $this->actingAs($admin)
            ->from(route('users.index'))
            ->post(route('users.reset-password', $admin))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('swal.icon', 'error');

        $this->assertSame($oldHash, $admin->fresh()->password);
    }

    public function test_shared_password_rules_match_registration_rule(): void
    {
        $rules = RegisteredUserController::passwordRules();

        $this->assertSame('required', $rules[0]);
        $this->assertSame('confirmed', $rules[1]);
        $this->assertNotEmpty(RegisteredUserController::passwordMessages()['password.symbols']);
        $this->assertStringContainsString('8–15', file_get_contents(resource_path('views/auth/partials/password-fields.blade.php')));
        $this->assertStringContainsString('passwordOk', file_get_contents(resource_path('views/auth/partials/password-rules-script.blade.php')));
    }
    public function test_reset_email_uses_the_custom_html_and_text_views(): void
    {
        $user = $this->staffUser('mail.check');

        $notification = new ResetPasswordMail('test-token');
        $mailable = $notification->toMail($user);

        $this->assertInstanceOf(PasswordResetMailMessage::class, $mailable);
        $this->assertSame('OMCMIS Pharmacy – Password Reset Request', $mailable->subject);
        $this->assertStringContainsString('/reset-password/test-token', (string) $mailable->actionUrl);
        $this->assertSame('emails.reset-password-html', $mailable->view);
        $this->assertSame('emails.reset-password-plain', $mailable->textView);
        $this->assertTrue(view()->exists('emails.reset-password-html'));
        $this->assertTrue(view()->exists('emails.reset-password-plain'));
    }
    public function test_a_user_with_manage_permission_cannot_reset_an_admin_account(): void
    {
        $actor = $this->staffUser('manage.actor');
        $actor->roles()->attach($this->role('manage.actor', ['users.manage'])->id);
        $actor = $actor->fresh();

        $adminTarget = $this->adminUser();

        $this->actingAs($actor)
            ->from(route('users.index'))
            ->post(route('users.reset-password', $adminTarget))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('swal.icon', 'error');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $adminTarget->fresh()->password));
    }

    public function test_resend_mailer_requires_an_api_key(): void
    {
        config(['mail.default' => 'resend', 'services.resend.key' => null]);

        $this->assertSame('resend_api_key_missing', PasswordResetLinkController::mailDeliveryProblem());
        $this->assertFalse(PasswordResetLinkController::mailDeliveryAvailable());

        config(['services.resend.key' => 're_test_key']);

        $this->assertNull(PasswordResetLinkController::mailDeliveryProblem());
        $this->assertTrue(PasswordResetLinkController::mailDeliveryAvailable());
    }

    public function test_resend_delivery_failure_is_reported_as_unavailable_and_not_sent(): void
    {
        $user = $this->staffUser('resend.fail', ['email' => 'resend.fail@gmail.com']);

        config([
            'mail.default' => 'resend',
            'services.resend.key' => 're_test_key',
        ]);

        Notification::fake();

        Password::shouldReceive('sendResetLink')
            ->once()
            ->andThrow(new \RuntimeException('Resend testing mode recipient restriction'));

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('swal_alert.alert', 'reset_unavailable')
            ->assertSessionHas('swal_alert.title', PasswordResetLinkController::UNAVAILABLE_TITLE);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'PASSWORD_RESET_UNAVAILABLE',
            'record_id' => $user->id,
        ]);
    }

    public function test_unconfirmed_reset_delivery_is_not_reported_as_sent(): void
    {
        $user = $this->staffUser('resend.status', ['email' => 'resend.status@outlook.com']);

        config([
            'mail.default' => 'resend',
            'services.resend.key' => 're_test_key',
        ]);

        Notification::fake();

        Password::shouldReceive('sendResetLink')
            ->once()
            ->andReturn(Password::INVALID_USER);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('swal_alert.alert', 'reset_unavailable');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
}
