<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\Department;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\TelegramNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountApprovalTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Password@123';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('t', 32))]);
        $this->withoutVite();
        Storage::fake('public');

        // Never call Telegram in tests.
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

    private function staffUser(string $username, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => ucfirst($username),
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => Hash::make(self::PASSWORD),
            'is_active' => true,
            'approved_at' => now(),
            'approval_seen_at' => now(),
        ], $overrides));

        $user->roles()->attach($this->role('pharmacy')->id);

        return $user->fresh('roles');
    }

    private function adminUser(string $username = 'admin'): User
    {
        $user = User::factory()->create([
            'name' => 'Administrator',
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => Hash::make(self::PASSWORD),
            'is_active' => true,
            'approved_at' => now(),
            'approval_seen_at' => now(),
        ]);

        $user->roles()->attach($this->role('admin', ['users.manage'])->id);

        return $user->fresh('roles');
    }

    private function pendingUser(string $username = 'pending.staff'): User
    {
        return $this->staffUser($username, [
            'is_active' => false,
            'approved_at' => null,
            'approved_by' => null,
            'suspended_at' => null,
            'approval_seen_at' => null,
        ]);
    }

    public function test_registration_creates_a_pending_account_and_shows_the_pending_message(): void
    {
        $this->role('pharmacy');
        $department = Department::firstOrFail();

        $response = $this->post(route('register'), [
            'profile_photo' => UploadedFile::fake()->image('face.jpg', 300, 300),
            'name' => 'New Staff',
            'employee_id' => 'OMH-000501',
            'job_title' => 'Pharmacy Assistant',
            'gender' => 'female',
            'date_of_birth' => '1996-02-10',
            'phone_number' => '012345678',
            'email_local' => 'new.staff',
            'username' => 'new.staff',
            'department_id' => $department->id,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info', AuthenticatedSessionController::PENDING_APPROVAL_MESSAGE);

        $user = User::where('email', 'new.staff@omcmis.gov.kh')->firstOrFail();
        $response->assertSessionHas('pending_account_id', $user->id);

        $this->assertFalse((bool) $user->is_active);
        $this->assertNull($user->approved_at);
        $this->assertSame(User::ACCOUNT_PENDING, $user->accountStatus());
        $this->assertTrue($user->isPendingApproval());

        // The login page shows the pending notice in a blue information box.
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-account-pending', false)
            ->assertSee('កំពុងរង់ចាំការអនុម័តបើកដំណើរការ', false);
    }

    public function test_a_pending_account_cannot_sign_in(): void
    {
        $user = $this->pendingUser();

        $response = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('info', AuthenticatedSessionController::PENDING_APPROVAL_MESSAGE);
        $this->assertGuest();
    }

    public function test_a_pending_account_cannot_reach_protected_pages(): void
    {
        $user = $this->pendingUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_admin_can_approve_a_pending_account(): void
    {
        $admin = $this->adminUser();
        $user = $this->pendingUser();

        $response = $this->actingAs($admin)->post(route('users.approve', $user));

        $response->assertRedirect();
        $response->assertSessionHas('swal', [
            'icon' => 'success',
            'title' => 'Account Approved!',
            'text' => 'គណនីត្រូវបានអនុម័តដោយជោគជ័យ។',
        ]);

        $user->refresh();

        $this->assertTrue((bool) $user->is_active);
        $this->assertNotNull($user->approved_at);
        $this->assertSame($admin->id, (int) $user->approved_by);
        $this->assertNull($user->suspended_at);
        $this->assertNull($user->approval_seen_at);
        $this->assertSame(User::ACCOUNT_ACTIVE, $user->accountStatus());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'APPROVE',
            'module' => 'Users',
            'record_id' => $user->id,
        ]);
    }

    public function test_an_approved_user_can_sign_in_and_sees_the_green_approved_message_once(): void
    {
        $admin = $this->adminUser();
        $user = $this->pendingUser();

        $this->actingAs($admin)->post(route('users.approve', $user));
        auth()->logout();

        $login = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $login->assertRedirect(route('dashboard'));
        $login->assertSessionHas('approved', AuthenticatedSessionController::APPROVED_ACCOUNT_MESSAGE);
        $login->assertSessionMissing('info');
        $this->assertAuthenticatedAs($user->fresh());

        // The green box is visible on the page after login.
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-account-approved', false)
            ->assertSee(AuthenticatedSessionController::APPROVED_ACCOUNT_MESSAGE);

        $this->assertNotNull($user->fresh()->approval_seen_at);

        // The next login does not show the approved message again.
        auth()->logout();
        $secondLogin = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $secondLogin->assertRedirect(route('dashboard'));
        $secondLogin->assertSessionMissing('approved');
    }

    public function test_an_admin_can_suspend_an_active_account_and_it_cannot_sign_in(): void
    {
        $admin = $this->adminUser();
        $user = $this->staffUser('active.staff');

        $response = $this->actingAs($admin)->post(route('users.suspend', $user));

        $response->assertRedirect();
        $response->assertSessionHas('swal.icon', 'success');
        $response->assertSessionHas('swal.title', 'Account Suspended!');

        $user->refresh();

        $this->assertFalse((bool) $user->is_active);
        $this->assertNotNull($user->suspended_at);
        $this->assertSame(User::ACCOUNT_SUSPENDED, $user->accountStatus());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'SUSPEND',
            'module' => 'Users',
            'record_id' => $user->id,
        ]);

        auth()->logout();

        $login = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $login->assertSessionHasErrors('login');
        $this->assertGuest();

        // A suspended user with an old session is sent back to login.
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_admin_can_reactivate_a_suspended_account(): void
    {
        $admin = $this->adminUser();
        $user = $this->staffUser('suspended.staff', [
            'is_active' => false,
            'suspended_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($admin)->post(route('users.activate', $user));

        $response->assertRedirect();
        $response->assertSessionHas('swal.icon', 'success');
        $response->assertSessionHas('swal.title', 'Account Activated!');

        $user->refresh();

        $this->assertTrue((bool) $user->is_active);
        $this->assertNull($user->suspended_at);
        $this->assertSame(User::ACCOUNT_ACTIVE, $user->accountStatus());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ACTIVATE',
            'module' => 'Users',
            'record_id' => $user->id,
        ]);

        auth()->logout();

        $login = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $login->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_a_pending_account_must_be_approved_not_activated(): void
    {
        $admin = $this->adminUser();
        $user = $this->pendingUser();

        $response = $this->actingAs($admin)->post(route('users.activate', $user));

        $response->assertSessionHas('swal.icon', 'error');
        $this->assertFalse((bool) $user->fresh()->is_active);
        $this->assertSame(User::ACCOUNT_PENDING, $user->fresh()->accountStatus());
    }

    public function test_an_already_active_account_cannot_be_approved_again(): void
    {
        $admin = $this->adminUser();
        $user = $this->staffUser('active.staff');

        $response = $this->actingAs($admin)->post(route('users.approve', $user));

        $response->assertSessionHas('swal.icon', 'error');
        $this->assertSame(User::ACCOUNT_ACTIVE, $user->fresh()->accountStatus());
    }

    public function test_an_admin_cannot_suspend_their_own_account(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->post(route('users.suspend', $admin));

        $response->assertSessionHas('swal.icon', 'error');
        $this->assertTrue((bool) $admin->fresh()->is_active);
    }

    public function test_ordinary_staff_cannot_approve_suspend_or_reactivate_accounts(): void
    {
        $staff = $this->staffUser('ordinary.staff');
        $pending = $this->pendingUser();
        $active = $this->staffUser('active.staff');
        $suspended = $this->staffUser('suspended.staff', [
            'is_active' => false,
            'suspended_at' => now()->subDay(),
        ]);

        $this->actingAs($staff);

        $this->post(route('users.approve', $pending))->assertForbidden();
        $this->post(route('users.suspend', $active))->assertForbidden();
        $this->post(route('users.activate', $suspended))->assertForbidden();
        $this->patch(route('users.toggle-active', $pending))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('users.show', $pending))->assertForbidden();

        $this->assertFalse((bool) $pending->fresh()->is_active);
        $this->assertTrue((bool) $active->fresh()->is_active);
        $this->assertFalse((bool) $suspended->fresh()->is_active);
    }

    public function test_a_pharmacist_has_full_access_and_can_approve_accounts(): void
    {
        $pharmacist = User::factory()->create([
            'name' => 'Pharmacist',
            'username' => 'pharmacist',
            'email' => 'pharmacist@example.test',
            'password' => Hash::make(self::PASSWORD),
            'is_active' => true,
            'approved_at' => now(),
            'approval_seen_at' => now(),
        ]);

        $pharmacist->roles()->attach($this->role('pharmacist')->id);

        $pending = $this->pendingUser();

        $this->actingAs($pharmacist)
            ->post(route('users.approve', $pending))
            ->assertSessionHas('swal.icon', 'success');

        $this->assertTrue((bool) $pending->fresh()->is_active);
    }

    public function test_user_management_lists_the_three_account_statuses_and_action_icons(): void
    {
        $admin = $this->adminUser();
        $pending = $this->pendingUser('pending.staff');
        $active = $this->staffUser('active.staff');
        $suspended = $this->staffUser('suspended.staff', [
            'is_active' => false,
            'suspended_at' => now()->subDay(),
        ]);

        $html = $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('រង់ចាំការអនុម័ត (Pending Approval)', $html);
        $this->assertStringContainsString('សកម្ម (Active)', $html);
        $this->assertStringContainsString('ផ្អាកដំណើរការ (Suspended)', $html);

        // Status actions for each account.
        $this->assertStringContainsString(route('users.approve', $pending), $html);
        $this->assertStringContainsString(route('users.suspend', $active), $html);
        $this->assertStringContainsString(route('users.activate', $suspended), $html);
        $this->assertStringContainsString(route('users.show', $pending), $html);
        $this->assertStringContainsString(route('users.edit', $pending), $html);

        // Tooltips and confirmation labels.
        $this->assertStringContainsString('អនុម័តគណនី (Approve Account)', $html);
        $this->assertStringContainsString('Suspend Account?', $html);
        $this->assertStringContainsString('Yes, Suspend', $html);
        $this->assertStringContainsString('Reactivate Account?', $html);
        $this->assertStringContainsString('Approve Account?', $html);
        $this->assertStringContainsString('Are you sure you want to approve this account?', $html);

        // Status filter offers the three statuses.
        $this->assertStringContainsString('name="status"', $html);
        $this->assertStringContainsString('value="pending"', $html);
        $this->assertStringContainsString('value="suspended"', $html);

        // The status filter works on the backend.
        $this->actingAs($admin)
            ->get(route('users.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($pending->username)
            ->assertDontSee($active->username)
            ->assertDontSee($suspended->username);

        $this->actingAs($admin)
            ->get(route('users.index', ['status' => 'suspended']))
            ->assertOk()
            ->assertSee($suspended->username)
            ->assertDontSee($pending->username);
    }

    public function test_the_view_details_page_shows_the_account(): void
    {
        $admin = $this->adminUser();
        $user = $this->staffUser('details.staff');

        $this->actingAs($admin)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->username)
            ->assertSee($user->email);
    }

    public function test_a_wrong_password_gives_the_same_answer_for_any_account(): void
    {
        $pending = $this->pendingUser();

        $response = $this->post(route('login'), [
            'login' => $pending->username,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('login');
        $response->assertSessionMissing('info');
        $this->assertGuest();
    }


    public function test_a_pending_account_gets_a_sweet_alert_payload_and_keeps_the_login_value(): void
    {
        $user = $this->pendingUser();

        $response = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('info', AuthenticatedSessionController::PENDING_APPROVAL_MESSAGE);
        $response->assertSessionHasErrors('login');
        $response->assertSessionHasInput('login', $user->username);
        $this->assertGuest();
    }

    public function test_a_suspended_account_gets_a_sweet_alert_payload(): void
    {
        $user = $this->staffUser('suspended.already', [
            'is_active' => false,
            'suspended_at' => now()->subDay(),
        ]);

        $response = $this->post(route('login'), [
            'login' => $user->email,
            'password' => self::PASSWORD,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $response->assertSessionHasErrors('login');
        $response->assertSessionHasInput('login', $user->email);
        $this->assertGuest();
    }

    public function test_invalid_credentials_give_a_login_failed_sweet_alert(): void
    {
        $this->staffUser('valid.login');

        $response = $this->post(route('login'), [
            'login' => 'valid.login',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $response->assertSessionHas('swal_alert.text', 'ឈ្មោះអ្នកប្រើប្រាស់ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវទេ។');
        $response->assertSessionHasErrors('login');
        $response->assertSessionHasInput('login', 'valid.login');
        $this->assertGuest();
    }

    public function test_an_admin_sees_one_success_alert_after_approving_a_account(): void
    {
        $admin = $this->adminUser();
        $user = $this->pendingUser();

        $response = $this->actingAs($admin)->post(route('users.approve', $user));

        $response->assertSessionHas('swal.icon', 'success');
        $response->assertSessionHas('swal.title', 'Account Approved!');
        $response->assertSessionHasNoErrors();
        $this->assertTrue((bool) $user->fresh()->is_active);
    }

    public function test_an_admin_sees_one_error_alert_when_approving_an_active_account(): void
    {
        $admin = $this->adminUser();
        $active = $this->staffUser('already.active');

        $response = $this->actingAs($admin)->post(route('users.approve', $active));

        $response->assertSessionHas('swal.icon', 'error');
        $response->assertSessionHas('swal.title', 'Cannot Approve Account');
        $response->assertSessionHasNoErrors();
        $this->assertTrue((bool) $active->fresh()->is_active);
    }

    public function test_an_approved_account_uses_the_onetime_alert_key(): void
    {
        $admin = $this->adminUser();
        $user = $this->pendingUser();

        $this->actingAs($admin)->post(route('users.approve', $user));
        auth()->logout();

        $first = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $first->assertRedirect(route('dashboard'));
        $first->assertSessionHas('approved', AuthenticatedSessionController::APPROVED_ACCOUNT_MESSAGE);
        $first->assertSessionHas('approved', AuthenticatedSessionController::APPROVED_ACCOUNT_MESSAGE);
        $this->assertAuthenticatedAs($user->fresh());

        auth()->logout();

        $second = $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ]);

        $second->assertRedirect(route('dashboard'));
        $second->assertSessionMissing('swal_alert');
        $second->assertSessionMissing('approved');
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_the_status_endpoint_returns_only_the_pending_status_of_one_account(): void
    {
        $pending = $this->pendingUser('poll.pending');

        // Pending: the browser keeps polling and shows the waiting indicator.
        $this->post(route('account.status'), ['login' => $pending->username, 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('pending', true)
            ->assertJsonPath('approved', false)
            ->assertJsonPath('suspended', false);

        // The account is approved by an administrator in the database first.
        $admin = $this->adminUser();
        $this->actingAs($admin)->post(route('users.approve', $pending));
        auth()->logout();

        // The next check returns the new status, which triggers the approval alert.
        // The password is required so the endpoint cannot confirm that an
        // identifier exists: a wrong password and an unknown name both stop.
        $this->post(route('account.status'), [
            'login' => $pending->email,
            'password' => self::PASSWORD,
        ])
            ->assertOk()
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('pending', false)
            ->assertJsonPath('approved', true);

        $this->assertSame(User::ACCOUNT_ACTIVE, $pending->fresh()->accountStatus());
    }

    public function test_the_status_endpoint_reports_a_suspended_account_and_stops_polling(): void
    {
        $suspended = $this->staffUser('poll.suspended', [
            'is_active' => false,
            'suspended_at' => now()->subDay(),
        ]);

        $this->post(route('account.status'), ['login' => $suspended->username, 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('status', 'suspended')
            ->assertJsonPath('suspended', true)
            ->assertJsonPath('pending', false);
    }

    public function test_the_status_endpoint_does_not_reveal_whether_an_identifier_exists(): void
    {
        $this->pendingUser('real.user');

        $wrongPassword = ['password' => 'wrong-password'];
        $exists = $this->post(route('account.status'), array_merge(
            ['login' => 'real.user', 'password' => self::PASSWORD],
            $wrongPassword
        ));
        $missing = $this->post(route('account.status'), array_merge(
            ['login' => 'no.such.user', 'password' => self::PASSWORD],
            $wrongPassword
        ));

        $exists->assertOk();
        $missing->assertOk();

        $this->assertSame($exists->json('status'), $missing->json('status'));
        $this->assertSame($exists->json('pending'), $missing->json('pending'));
        $this->assertSame($exists->json('approved'), $missing->json('approved'));
        $this->assertSame($exists->json('suspended'), $missing->json('suspended'));
        $this->assertSame('blocked', $missing->json('code'));

        // No secrets or personal data in the answer.
        foreach (['password', 'remember_token', 'email', 'username', 'name', 'approved_by', 'suspended_at'] as $key) {
            $this->assertArrayNotHasKey($key, $missing->json());
        }
    }

    public function test_the_status_endpoint_returns_one_account_only_and_no_secrets(): void
    {
        $other = $this->pendingUser('someone.else');

        $answer = $this->post(route('account.status'), [
            'login' => $other->username,
            'password' => self::PASSWORD,
        ])->getContent();

        // The answer says nothing about another account and holds no secrets.
        $this->assertStringNotContainsString('someone.else@example.test', $answer);
        $this->assertStringNotContainsString('password', $answer);
        $this->assertFalse((bool) $other->fresh()->is_active);
    }

    public function test_the_status_endpoint_requires_a_login_value(): void
    {
        $this->post(route('account.status'), [])->assertStatus(422);
        $this->post(route('account.status'), ['login' => '   '])->assertStatus(422);
        $this->post(route('account.status'), ['login' => str_repeat('x', 300)])->assertStatus(422);
    }

    public function test_a_pending_browser_session_gets_the_approval_status_without_typing_again(): void
    {
        $pending = $this->pendingUser('session.pending');

        // The waiting browser session sees the pending status and keeps polling.
        $this->withSession(['pending_account_id' => $pending->id])
            ->post(route('account.status.pending'))
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('pending', true);

        // The administrator approves the account.
        $admin = $this->adminUser();
        $this->actingAs($admin)->post(route('users.approve', $pending));
        auth()->logout();

        // The same browser session now sees the approved status and stops polling.
        $this->withSession(['pending_account_id' => $pending->id])
            ->post(route('account.status.pending'))
            ->assertOk()
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('approved', true)
            ->assertSessionMissing('pending_account_id');

        // With no pending account in the session the answer is the generic blocked reply.
        $this->post(route('account.status.pending'))
            ->assertOk()
            ->assertJsonPath('status', 'blocked');
    }

    public function test_the_pending_status_endpoint_cannot_look_up_other_accounts(): void
    {
        $other = $this->pendingUser('someone.else');

        // No pending account in the session: nothing is returned.
        $this->post(route('account.status.pending'))
            ->assertOk()
            ->assertJsonPath('status', 'blocked');

        // A login identifier in the body is ignored, so it cannot confirm an account.
        $answer = $this->post(route('account.status.pending'), [
            'login' => $other->username,
            'password' => self::PASSWORD,
        ]);

        $answer->assertOk()->assertJsonPath('status', 'blocked');
        $this->assertStringNotContainsString('someone.else', $answer->getContent());

        foreach (['password', 'remember_token', 'email', 'username', 'name', 'approved_by', 'suspended_at'] as $key) {
            $this->assertArrayNotHasKey($key, $answer->json());
        }
    }

    public function test_trying_to_sign_in_while_pending_keeps_the_waiting_check_active(): void
    {
        $user = $this->pendingUser('waiting.staff');

        $this->post(route('login'), [
            'login' => $user->username,
            'password' => self::PASSWORD,
        ])->assertRedirect();

        $this->assertSame($user->id, session('pending_account_id'));

        $this->post(route('account.status.pending'))
            ->assertOk()
            ->assertJsonPath('status', 'pending');
    }

    public function test_the_sign_in_page_has_the_redesigned_account_approved_popup(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            // Header branding uses the existing logo and hospital name.
            ->assertSee('omcmis-approved-popup', false)
            ->assertSee('images/logo.png', false)
            ->assertSee('OMCMIS <span>PHARMACY</span>', false)
            ->assertSee('មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ', false)
            // Title, Khmer badge and both descriptions.
            ->assertSee('Account Approved!', false)
            ->assertSee('គណនីត្រូវបានអនុម័ត', false)
            ->assertSee('គណនីរបស់អ្នកត្រូវបានអនុម័តដោយជោគជ័យ!', false)
            ->assertSee('Your account has been successfully approved!', false)
            ->assertSee('Continue to Sign In', false)
            // Continue goes to the existing Laravel sign in route.
            ->assertSee("const loginUrl = '" . route('login') . "'", false)
            // The popup still waits for the server status before it shows.
            ->assertSee("const pendingStatusUrl = '" . route('account.status.pending') . "'", false)
            ->assertSee('window.location.href = loginUrl', false);
    }
}