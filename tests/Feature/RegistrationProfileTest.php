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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationProfileTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Password@123';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('p', 32))]);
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

    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'profile_photo' => UploadedFile::fake()->image('face.jpg', 300, 300),
            'name' => 'Sok Chanta',
            'employee_id' => 'OMH-000001',
            'gender' => 'male',
            'date_of_birth' => '1995-04-12',
            'phone_number' => '012345678',
            'email_local' => 'sok.chanta',
            'username' => 'sok.chanta',
            'department_id' => Department::firstOrFail()->id,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }

    // Test A — Registration

    public function test_registration_with_all_required_fields_saves_profile_and_pending_status(): void
    {
        $this->role('pharmacy');

        // The registration form asks for the username, Employee ID and Job Position.
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="username"', false)
            ->assertSee('name="employee_id"', false)
            ->assertDontSee('name="job_title"', false)
            ->assertSee('name="email_local"', false)
            ->assertSee('@omcmis.gov.kh');

        $response = $this->post(route('register'), $this->validRegistration());

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info', AuthenticatedSessionController::PENDING_APPROVAL_MESSAGE);

        $user = User::where('email', 'sok.chanta@omcmis.gov.kh')->firstOrFail();

        $this->assertSame('Sok Chanta', $user->name);
        $this->assertSame('sok.chanta@omcmis.gov.kh', $user->email);
        $this->assertSame('sok.chanta', $user->username);
        $this->assertSame('OMH-000001', $user->employee_id);
        $this->assertSame('male', $user->gender);
        $this->assertSame('1995-04-12', $user->date_of_birth?->toDateString());
        $this->assertSame('012345678', $user->phone_number);
        $this->assertSame(Department::firstOrFail()->id, $user->department_id);

        // The account waits as Pending Approval, also after a photo upload.
        $this->assertFalse((bool) $user->is_active);
        $this->assertNull($user->approved_at);
        $this->assertNull($user->approved_by);
        $this->assertNull($user->suspended_at);
        $this->assertSame(User::ACCOUNT_PENDING, $user->accountStatus());

        // The photo uses a generated filename and never the original upload name.
        $this->assertNotNull($user->profile_photo);
        $this->assertStringStartsWith('profile-photos/', $user->profile_photo);
        $this->assertStringNotContainsString('face.jpg', $user->profile_photo);
        Storage::disk('public')->assertExists($user->profile_photo);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'REGISTER',
            'module' => 'Authentication',
            'record_id' => $user->id,
        ]);
    }

    public function test_registration_requires_a_profile_photo(): void
    {
        $payload = $this->validRegistration();
        unset($payload['profile_photo']);

        $response = $this->post(route('register'), $payload);

        $response->assertSessionHasErrors('profile_photo');
        $this->assertStringContainsString('រូបថត Profile', (string) session('errors')->first('profile_photo'));
        $this->assertDatabaseMissing('users', ['email' => 'sok.chanta@omcmis.gov.kh']);
        $this->assertCount(0, Storage::disk('public')->files('profile-photos'));
    }

    public function test_registration_rejects_an_invalid_or_disguised_file(): void
    {
        // A PHP script that pretends to be a JPG file.
        $disguised = UploadedFile::fake()->createWithContent('face.jpg', '<?php echo "not an image"; ?>');

        $this->post(route('register'), $this->validRegistration(['profile_photo' => $disguised]))
            ->assertSessionHasErrors('profile_photo');

        // A PDF file is not an allowed image type.
        $pdf = UploadedFile::fake()->create('face.pdf', 10, 'application/pdf');

        $this->post(route('register'), $this->validRegistration(['profile_photo' => $pdf]))
            ->assertSessionHasErrors('profile_photo');

        // A file larger than 2 MB is rejected.
        $large = UploadedFile::fake()->image('big.jpg')->size(3000);

        $this->post(route('register'), $this->validRegistration(['profile_photo' => $large]))
            ->assertSessionHasErrors('profile_photo');

        $this->assertDatabaseMissing('users', ['email' => 'sok.chanta@omcmis.gov.kh']);
        $this->assertCount(0, Storage::disk('public')->files('profile-photos'));
    }

    public function test_registration_accepts_jpg_png_and_webp_photos(): void
    {
        $this->role('pharmacy');

        $png = UploadedFile::fake()->image('face.png', 200, 200);
        $this->post(route('register'), $this->validRegistration([
            'profile_photo' => $png,
            'email_local' => 'png.user',
            'username' => 'png.user',
            'employee_id' => 'OMH-000011',
        ]))->assertSessionHasNoErrors();

        $webp = UploadedFile::fake()->image('face.webp', 200, 200);
        $this->post(route('register'), $this->validRegistration([
            'profile_photo' => $webp,
            'email_local' => 'webp.user',
            'username' => 'webp.user',
            'employee_id' => 'OMH-000012',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'png.user@omcmis.gov.kh']);
        $this->assertDatabaseHas('users', ['email' => 'webp.user@omcmis.gov.kh']);
    }

    public function test_registration_rejects_a_future_date_of_birth(): void
    {
        $this->post(route('register'), $this->validRegistration([
            'date_of_birth' => now()->addDay()->format('Y-m-d'),
        ]))->assertSessionHasErrors('date_of_birth');

        $this->post(route('register'), $this->validRegistration([
            'date_of_birth' => '12/04/1995',
        ]))->assertSessionHasErrors('date_of_birth');

        $this->assertDatabaseMissing('users', ['email' => 'sok.chanta@omcmis.gov.kh']);
    }

    public function test_registration_rejects_a_duplicate_email_username_and_employee_id(): void
    {
        $this->role('pharmacy');

        $this->post(route('register'), $this->validRegistration())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'sok.chanta@omcmis.gov.kh',
            'username' => 'sok.chanta',
            'employee_id' => 'OMH-000001',
        ]);

        // The complete email address is already in use.
        $other = $this->staffUser('other.user');
        $other->update(['email' => 'staff01@omcmis.gov.kh', 'employee_id' => 'OMH-000002']);

        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'staff01',
            'username' => 'other.staff01',
            'employee_id' => 'OMH-000003',
        ]))->assertSessionHasErrors('email_local');

        // The username is already in use.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'new.person',
            'username' => 'sok.chanta',
            'employee_id' => 'OMH-000004',
        ]))->assertSessionHasErrors('username');

        // The Employee ID is already in use.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'new.person2',
            'username' => 'new.person2',
            'employee_id' => 'OMH-000001',
        ]))->assertSessionHasErrors('employee_id');

        $this->assertDatabaseMissing('users', ['email' => 'staff01@omcmis.gov.kh', 'name' => 'Sok Chanta']);
        $this->assertDatabaseMissing('users', ['username' => 'new.person']);
        $this->assertDatabaseMissing('users', ['username' => 'new.person2']);
    }

    public function test_registration_validates_employee_id_job_title_username_and_password(): void
    {
        $this->role('pharmacy');

        // Employee ID is required and must follow the OMH-000001 format.
        $payload = $this->validRegistration();
        unset($payload['employee_id']);
        $this->post(route('register'), $payload)->assertSessionHasErrors('employee_id');

        foreach (['12345', 'OMH-1', 'OMH-0000001', 'EMP-000001', 'omh-000001x'] as $bad) {
            $this->post(route('register'), $this->validRegistration(['employee_id' => $bad]))
                ->assertSessionHasErrors('employee_id');
        }

        // Username is required and unique.
        $payload = $this->validRegistration();
        unset($payload['username']);
        $this->post(route('register'), $payload)->assertSessionHasErrors('username');

        foreach (['ab', 'bad name', 'bad@name', 'sok/chanta'] as $bad) {
            $this->post(route('register'), $this->validRegistration(['username' => $bad]))
                ->assertSessionHasErrors('username');
        }

        // Passwords must match.
        $this->post(route('register'), $this->validRegistration([
            'password_confirmation' => 'Different@123',
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'sok.chanta@omcmis.gov.kh']);

        // Lower case employee id is normalized to upper case, username to lower case.
        $this->post(route('register'), $this->validRegistration([
            'employee_id' => 'omh-000777',
            'username' => 'Sok.Chanta',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'employee_id' => 'OMH-000777',
            'username' => 'sok.chanta',
            'email' => 'sok.chanta@omcmis.gov.kh',
        ]);
    }

    public function test_registration_enforces_the_exact_password_rules(): void
    {
        $this->role('pharmacy');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('លក្ខខណ្ឌពាក្យសម្ងាត់')
            ->assertSee('pwCount')
            ->assertSee('matchState');

        // Each bad password fails one rule: min 8, max 15, upper, lower, number, special.
        foreach ([
            'Ab1@xyz',          // 7 characters, too short
            'Abcdefgh12345@xy', // 16 characters, too long
            'abcdefgh1@',       // no uppercase letter
            'ABCDEFGH1@',       // no lowercase letter
            'Abcdefgh@',        // no number
            'Abcdefgh12',       // no special character
        ] as $bad) {
            $this->post(route('register'), $this->validRegistration([
                'password' => $bad,
                'password_confirmation' => $bad,
            ]))->assertSessionHasErrors('password');
        }

        $this->assertDatabaseMissing('users', ['email' => 'sok.chanta@omcmis.gov.kh']);

        // 8 characters is the shortest allowed password.
        $this->post(route('register'), $this->validRegistration([
            'password' => 'Ab1@efgh',
            'password_confirmation' => 'Ab1@efgh',
        ]))->assertSessionHasNoErrors();

        // 15 characters is the longest allowed password.
        $this->post(route('register'), $this->validRegistration([
            'employee_id' => 'OMH-000015',
            'email_local' => 'sok.fifteen',
            'username' => 'sok.fifteen',
            'password' => 'Abcdefgh1234@xy',
            'password_confirmation' => 'Abcdefgh1234@xy',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'sok.chanta@omcmis.gov.kh', 'is_active' => false]);
        $this->assertDatabaseHas('users', ['email' => 'sok.fifteen@omcmis.gov.kh', 'is_active' => false]);
    }

    public function test_email_uses_the_fixed_omcmis_domain_and_rejects_other_domains(): void
    {
        $this->role('pharmacy');

        // A plain name is accepted and stored with the fixed domain.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'name',
            'username' => 'name',
            'employee_id' => 'OMH-000021',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'name@omcmis.gov.kh']);

        // A name with digits is accepted too.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'staff01',
            'username' => 'staff01',
            'employee_id' => 'OMH-000022',
            'phone_number' => '012345679',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'staff01@omcmis.gov.kh']);

        // An upper-case local part is normalized to lowercase.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'Sok.Chanta2',
            'username' => 'sok.chanta2',
            'employee_id' => 'OMH-000023',
            'phone_number' => '012345680',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'sok.chanta2@omcmis.gov.kh']);

        // A duplicate complete email is rejected.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'name',
            'username' => 'name2',
            'employee_id' => 'OMH-000024',
        ]))->assertSessionHasErrors('email_local');

        // Another domain in the local part field is rejected.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'name@gmail.com',
        ]))->assertSessionHasErrors('email_local');

        $this->post(route('register'), $this->validRegistration([
            'email_local' => 'name@yahoo.com',
        ]))->assertSessionHasErrors('email_local');

        // An empty local part is rejected.
        $this->post(route('register'), $this->validRegistration([
            'email_local' => '',
        ]))->assertSessionHasErrors('email_local');

        // A direct request that sends the full email field cannot bypass the rule.
        $payload = $this->validRegistration();
        unset($payload['email_local']);
        $payload['email'] = 'bypass@gmail.com';
        $this->post(route('register'), $payload)->assertSessionHasErrors('email_local');

        $this->assertDatabaseMissing('users', ['email' => 'name@gmail.com']);
        $this->assertDatabaseMissing('users', ['email' => 'bypass@gmail.com']);
        $this->assertDatabaseMissing('users', ['email' => 'name@yahoo.com']);
        $this->assertDatabaseMissing('users', ['email' => '@omcmis.gov.kh']);
    }

    public function test_registration_requires_personal_fields(): void
    {
        $payload = $this->validRegistration();
        unset($payload['name'], $payload['gender'], $payload['date_of_birth'], $payload['phone_number']);

        $this->post(route('register'), $payload)
            ->assertSessionHasErrors(['name', 'gender', 'date_of_birth', 'phone_number']);
    }

    // Test B — Pending account

    public function test_a_pending_account_cannot_bypass_approval_through_direct_urls(): void
    {
        $user = $this->staffUser('pending.staff', [
            'is_active' => false,
            'approved_at' => null,
            'approval_seen_at' => null,
        ]);

        foreach (['dashboard', 'profile.show', 'users.index'] as $route) {
            $this->actingAs($user)->get(route($route))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    // Test C — Admin review and approval

    public function test_admin_can_review_the_registered_profile_photo_and_personal_details(): void
    {
        $admin = $this->adminUser();
        $department = Department::firstOrFail();

        $user = $this->staffUser('review.staff', [
            'name' => 'Review Staff',
            'employee_id' => 'OMH-000321',
            'job_title' => 'Warehouse Keeper',
            'gender' => 'female',
            'date_of_birth' => '1995-04-12',
            'phone_number' => '098765432',
            'department_id' => $department->id,
            'profile_photo' => 'profile-photos/review-photo.jpg',
            'is_active' => false,
            'approved_at' => null,
            'approval_seen_at' => null,
        ]);
        Storage::disk('public')->put('profile-photos/review-photo.jpg', 'image-bytes');

        $this->actingAs($admin)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('Review Staff')
            ->assertSee('OMH-000321')
            ->assertSee('Warehouse Keeper')
            ->assertSee('review.staff')
            ->assertSee('review.staff@example.test')
            ->assertSee('098765432')
            ->assertSee('ស្រី (Female)')
            ->assertSee('12/04/1995')
            ->assertSee($department->name)
            ->assertSee($user->profile_photo_url)
            ->assertSee('រង់ចាំការអនុម័ត (Pending Approval)');

        // The uploaded photo alone never approves the account.
        $this->assertSame(User::ACCOUNT_PENDING, $user->fresh()->accountStatus());
    }

    // Test D — Suspension

    public function test_suspending_an_account_invalidates_its_database_sessions_and_remember_token(): void
    {
        config(['session.driver' => 'database']);

        $admin = $this->adminUser();
        $user = $this->staffUser('session.staff', ['remember_token' => 'old-remember-token']);

        DB::table('sessions')->insert([
            'id' => 'old-session-id',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->post(route('users.suspend', $user))
            ->assertSessionHas('swal.icon', 'success');

        $this->assertDatabaseMissing('sessions', ['id' => 'old-session-id']);
        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);
        $this->assertSame(User::ACCOUNT_SUSPENDED, $user->fresh()->accountStatus());

        auth()->logout();
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // Test F — Authorization and profile self-management

    public function test_a_user_can_update_their_own_personal_profile_fields(): void
    {
        $user = $this->staffUser('self.staff');
        $oldPhoto = 'profile-photos/old-photo.jpg';
        Storage::disk('public')->put($oldPhoto, 'old-bytes');
        $user->update(['profile_photo' => $oldPhoto]);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Updated Name',
            'email_local' => 'self.staff',
            'phone_number' => '011222333',
            'gender' => 'female',
            'date_of_birth' => '1990-01-15',
            'profile_photo' => UploadedFile::fake()->image('new-face.png', 200, 200),
        ]);

        $response->assertRedirect(route('profile.show'));
        $response->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('self.staff@omcmis.gov.kh', $user->email);
        $this->assertSame('011222333', $user->phone_number);
        $this->assertSame('female', $user->gender);
        $this->assertSame('1990-01-15', $user->date_of_birth?->toDateString());
        $this->assertNotSame($oldPhoto, $user->profile_photo);
        $this->assertStringStartsWith('profile-photos/', $user->profile_photo);

        Storage::disk('public')->assertExists($user->profile_photo);
        Storage::disk('public')->assertMissing($oldPhoto);

        // The photo must also be served from the database (needed on Vercel).
        $this->assertNotNull($user->profile_photo_stored_at);
        $this->actingAs($user)->get($user->profile_photo_url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_a_user_cannot_change_their_role_department_status_or_permissions_through_the_profile(): void
    {
        $originalDepartment = Department::firstOrFail();
        $otherDepartment = Department::where('id', '!=', $originalDepartment->id)->firstOrFail();

        $user = $this->staffUser('locked.staff', ['department_id' => $originalDepartment->id]);
        $originalRoleIds = $user->roles->pluck('id')->all();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Allowed Name',
            'email_local' => 'locked.staff',
            'phone_number' => '011222333',
            'gender' => 'male',
            'date_of_birth' => '1992-06-01',
            'role_ids' => [$this->role('admin', ['users.manage'])->id],
            'department_id' => $otherDepartment->id,
            'is_active' => '0',
            'approved_at' => null,
            'approved_by' => 1,
            'suspended_at' => now()->format('Y-m-d H:i:s'),
            'permissions' => ['users.manage'],
            'employee_id' => 'OMH-999999',
            'job_title' => 'Director',
        ])->assertRedirect(route('profile.show'));

        $user->refresh();

        $this->assertSame('Allowed Name', $user->name);
        $this->assertTrue((bool) $user->is_active);
        $this->assertNull($user->suspended_at);
        $this->assertNull($user->approved_by);
        $this->assertSame($originalDepartment->id, $user->department_id);
        $this->assertNotSame('OMH-999999', $user->employee_id);
        $this->assertNotSame('Director', $user->job_title);
        $this->assertSame($originalRoleIds, $user->roles()->pluck('id')->all());
        $this->assertFalse($user->hasPermission('users.manage'));
    }

    public function test_profile_update_rejects_a_future_date_of_birth_and_invalid_photo(): void
    {
        $user = $this->staffUser('validate.staff');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email_local' => 'validate.staff',
            'date_of_birth' => now()->addDay()->format('Y-m-d'),
            'profile_photo' => UploadedFile::fake()->create('bad.jpg', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['date_of_birth', 'profile_photo']);

        $this->assertNull($user->fresh()->date_of_birth);
        $this->assertNull($user->fresh()->profile_photo);
    }

    public function test_profile_email_update_uses_the_fixed_domain_and_rejects_other_domains(): void
    {
        $user = $this->staffUser('profile.mail');

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('name="email_local"', false)
            ->assertSee('@omcmis.gov.kh');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email_local' => 'staff01',
        ])->assertRedirect(route('profile.show'))->assertSessionHasNoErrors();

        $this->assertSame('staff01@omcmis.gov.kh', $user->fresh()->email);

        // Another account already uses staff01@omcmis.gov.kh.
        $other = $this->staffUser('other.mail');
        $this->actingAs($other)->put(route('profile.update'), [
            'name' => $other->name,
            'email_local' => 'staff01',
        ])->assertSessionHasErrors('email_local');

        foreach (['staff01@gmail.com', 'staff01@yahoo.com', '', 'bad name', '@omcmis.gov.kh'] as $bad) {
            $this->actingAs($user)->put(route('profile.update'), [
                'name' => $user->name,
                'email_local' => $bad,
            ])->assertSessionHasErrors('email_local');
        }

        // A direct request that sends a full email field cannot bypass the rule.
        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => 'staff01@gmail.com',
        ])->assertSessionHasErrors('email_local');

        $this->assertSame('staff01@omcmis.gov.kh', $user->fresh()->email);
        $this->assertSame('other.mail@example.test', $other->fresh()->email);
    }

    // Test G — Existing admin user management still works

    public function test_admin_can_create_and_update_a_user_with_personal_profile_fields(): void
    {
        $admin = $this->adminUser();
        $department = Department::firstOrFail();
        $role = $this->role('pharmacy');

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Created Staff',
            'username' => 'created_staff',
            'email' => 'created_staff@example.test',
            'phone_number' => '012999888',
            'gender' => 'other',
            'date_of_birth' => '1998-03-20',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role_ids' => [$role->id],
            'is_active' => 1,
            'department_id' => $department->id,
        ])->assertRedirect(route('users.index'));

        $created = User::where('username', 'created_staff')->firstOrFail();

        $this->assertSame('other', $created->gender);
        $this->assertSame('1998-03-20', $created->date_of_birth?->toDateString());
        $this->assertTrue((bool) $created->is_active);

        $this->actingAs($admin)->put(route('users.update', $created), [
            'name' => 'Created Staff Edited',
            'username' => 'created_staff',
            'email' => 'created_staff@example.test',
            'phone_number' => '012999888',
            'gender' => 'female',
            'date_of_birth' => '1998-03-20',
            'profile_photo' => UploadedFile::fake()->image('admin-upload.webp', 200, 200),
            'role_ids' => [$role->id],
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $created->refresh();

        $this->assertSame('Created Staff Edited', $created->name);
        $this->assertSame('female', $created->gender);
        $this->assertNotNull($created->profile_photo);
        Storage::disk('public')->assertExists($created->profile_photo);
    }
}
