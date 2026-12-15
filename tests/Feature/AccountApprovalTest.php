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
            'gender' => 'female',
            'date_of_birth' => '1996-02-10',
            'phone_number' => '012345678',
            'email' => 'new.staff@example.test',
            'username' => 'new.staff',
            'department_id' => $department->id,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info', AuthenticatedSessionController::PENDING_APPROVAL_MESSAGE);

        $user = User::where('email', 'new.staff@example.test')->firstOrFail();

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
}
