<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CompanySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminRoleAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(Admin $admin): string
    {
        return $admin->createToken('test')->plainTextToken;
    }

    private function authHeaders(Admin $admin): array
    {
        return ['Authorization' => 'Bearer '.$this->tokenFor($admin)];
    }

    public function test_health_endpoint_is_public(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_login_returns_token_and_role(): void
    {
        $admin = Admin::factory()->superAdmin()->create([
            'username' => 'boss',
            'password' => 'Password1!',
        ]);

        $this->postJson('/api/admin/login', [
            'username' => 'boss',
            'password' => 'Password1!',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('admin.role', Admin::ROLE_SUPER_ADMIN)
            ->assertJsonPath('admin.username', 'boss')
            ->assertJsonStructure(['token', 'admin' => ['id', 'name', 'email', 'photo_url', 'role']]);

        $this->assertNotNull($admin->fresh());
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->getJson('/api/customers')->assertUnauthorized();
        $this->getJson('/api/admins')->assertUnauthorized();
        $this->getJson('/api/settings/company')->assertUnauthorized();
    }

    public function test_super_admin_can_list_all_users(): void
    {
        $super = Admin::factory()->superAdmin()->create();
        $admin = Admin::factory()->admin()->create();
        $staff = Admin::factory()->staffManager()->create();

        $this->withHeaders($this->authHeaders($super))
            ->getJson('/api/admins')
            ->assertOk()
            ->assertJsonCount(3, 'admins');

        $this->assertTrue(collect($this->withHeaders($this->authHeaders($super))->getJson('/api/admins')->json('admins'))
            ->pluck('id')
            ->contains($admin->id));
        $this->assertTrue(collect($this->withHeaders($this->authHeaders($super))->getJson('/api/admins')->json('admins'))
            ->pluck('id')
            ->contains($staff->id));
    }

    public function test_admin_list_contains_only_staff_managers(): void
    {
        $admin = Admin::factory()->admin()->create();
        Admin::factory()->superAdmin()->create();
        Admin::factory()->admin()->create();
        $staff = Admin::factory()->staffManager()->create();

        $ids = collect($this->withHeaders($this->authHeaders($admin))
            ->getJson('/api/admins')
            ->assertOk()
            ->json('admins'))->pluck('id');

        $this->assertEqualsCanonicalizing([$staff->id], $ids->all());
    }

    public function test_staff_manager_cannot_access_user_management(): void
    {
        $staff = Admin::factory()->staffManager()->create();

        $this->withHeaders($this->authHeaders($staff))
            ->getJson('/api/admins')
            ->assertForbidden();
    }

    public function test_super_admin_can_create_admin(): void
    {
        $super = Admin::factory()->superAdmin()->create();

        $this->withHeaders($this->authHeaders($super))
            ->postJson('/api/admins', [
                'name' => 'Office Admin',
                'username' => 'officeadmin',
                'email' => 'office@example.com',
                'phone' => '+966500000001',
                'role' => Admin::ROLE_ADMIN,
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ])
            ->assertCreated()
            ->assertJsonPath('admin.role', Admin::ROLE_ADMIN)
            ->assertJsonPath('admin.username', 'officeadmin');
    }

    public function test_admin_can_create_staff_manager(): void
    {
        $admin = Admin::factory()->admin()->create();

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/admins', [
                'name' => 'Floor Staff',
                'username' => 'floorstaff',
                'email' => 'staff@example.com',
                'role' => Admin::ROLE_STAFF_MANAGER,
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ])
            ->assertCreated()
            ->assertJsonPath('admin.role', Admin::ROLE_STAFF_MANAGER);
    }

    public function test_admin_cannot_create_admin(): void
    {
        $admin = Admin::factory()->admin()->create();

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/admins', [
                'name' => 'Other Admin',
                'username' => 'otheradmin',
                'email' => 'otheradmin@example.com',
                'role' => Admin::ROLE_ADMIN,
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ])
            ->assertStatus(422);
    }

    public function test_nobody_can_create_super_admin_from_api(): void
    {
        $super = Admin::factory()->superAdmin()->create();

        $this->withHeaders($this->authHeaders($super))
            ->postJson('/api/admins', [
                'name' => 'Another Super',
                'username' => 'supersuper',
                'email' => 'super2@example.com',
                'role' => Admin::ROLE_SUPER_ADMIN,
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ])
            ->assertStatus(422);
    }

    public function test_email_and_username_are_ignored_on_update(): void
    {
        $super = Admin::factory()->superAdmin()->create();
        $staff = Admin::factory()->staffManager()->create([
            'username' => 'lockeduser',
            'email' => 'locked@example.com',
            'name' => 'Old Name',
        ]);

        $this->withHeaders($this->authHeaders($super))
            ->putJson('/api/admins/'.$staff->id, [
                'name' => 'New Name',
                'username' => 'hackeduser',
                'email' => 'hacked@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('admin.name', 'New Name')
            ->assertJsonPath('admin.username', 'lockeduser')
            ->assertJsonPath('admin.email', 'locked@example.com');

        $staff->refresh();
        $this->assertSame('lockeduser', $staff->username);
        $this->assertSame('locked@example.com', $staff->email);
    }

    public function test_own_password_change_rejects_wrong_current_password(): void
    {
        $admin = Admin::factory()->admin()->create(['password' => 'Password1!']);

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/admin/me', [
                'current_password' => 'WrongPass1',
                'password' => 'NewPass12',
                'password_confirmation' => 'NewPass12',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        $this->assertTrue(Hash::check('Password1!', $admin->fresh()->password));
    }

    public function test_own_password_change_succeeds_with_current_password(): void
    {
        $admin = Admin::factory()->admin()->create(['password' => 'Password1!']);

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/admin/me', [
                'name' => $admin->name,
                'current_password' => 'Password1!',
                'password' => 'NewPass12',
                'password_confirmation' => 'NewPass12',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('NewPass12', $admin->fresh()->password));
    }

    public function test_profile_can_update_without_changing_password(): void
    {
        $staff = Admin::factory()->staffManager()->create([
            'name' => 'Old Staff',
            'password' => 'Password1!',
        ]);

        $this->withHeaders($this->authHeaders($staff))
            ->postJson('/api/admin/me', [
                'name' => 'New Staff',
                'phone' => '+966500000099',
            ])
            ->assertOk()
            ->assertJsonPath('admin.name', 'New Staff')
            ->assertJsonPath('admin.phone', '+966500000099');

        $this->assertTrue(Hash::check('Password1!', $staff->fresh()->password));
    }

    public function test_profile_photo_can_be_updated(): void
    {
        Storage::fake('public');
        $staff = Admin::factory()->staffManager()->create();
        $photo = $this->fakeJpegUpload();

        $this->withHeaders($this->authHeaders($staff))
            ->post('/api/admin/me', [
                'name' => $staff->name,
                'photo' => $photo,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $staff->refresh();
        $this->assertNotEmpty($staff->photo);
        Storage::disk('public')->assertExists($staff->photo);
    }

    private function fakeJpegUpload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'avt').'.jpg';
        file_put_contents($path, base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wgALCAABAAEBAREA/8QAFgABAQEAAAAAAAAAAAAAAAAAAAUH/9oACAEBAAA/AL+f/9k='
        ));

        return new UploadedFile($path, 'avatar.jpg', 'image/jpeg', null, true);
    }

    public function test_cannot_delete_own_account(): void
    {
        $super = Admin::factory()->superAdmin()->create();

        $this->withHeaders($this->authHeaders($super))
            ->deleteJson('/api/admins/'.$super->id)
            ->assertForbidden();

        $this->assertDatabaseHas('admins', ['id' => $super->id]);
    }

    public function test_cannot_delete_super_admin(): void
    {
        $super = Admin::factory()->superAdmin()->create();
        $otherSuper = Admin::factory()->superAdmin()->create();

        $this->withHeaders($this->authHeaders($super))
            ->deleteJson('/api/admins/'.$otherSuper->id)
            ->assertForbidden();
    }

    public function test_super_admin_can_delete_admin_and_staff_manager(): void
    {
        $super = Admin::factory()->superAdmin()->create();
        $admin = Admin::factory()->admin()->create();
        $staff = Admin::factory()->staffManager()->create();

        $this->withHeaders($this->authHeaders($super))
            ->deleteJson('/api/admins/'.$admin->id)
            ->assertOk();
        $this->withHeaders($this->authHeaders($super))
            ->deleteJson('/api/admins/'.$staff->id)
            ->assertOk();

        $this->assertDatabaseMissing('admins', ['id' => $admin->id]);
        $this->assertDatabaseMissing('admins', ['id' => $staff->id]);
    }

    public function test_admin_cannot_update_another_admin(): void
    {
        $admin = Admin::factory()->admin()->create();
        $otherAdmin = Admin::factory()->admin()->create(['name' => 'Keep Name']);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson('/api/admins/'.$otherAdmin->id, [
                'name' => 'Hacked',
            ])
            ->assertForbidden();

        $this->assertSame('Keep Name', $otherAdmin->fresh()->name);
    }

    public function test_admin_cannot_reset_another_admin_password(): void
    {
        $admin = Admin::factory()->admin()->create();
        $otherAdmin = Admin::factory()->admin()->create(['password' => 'Password1!']);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson('/api/admins/'.$otherAdmin->id, [
                'password' => 'Hacked123',
                'password_confirmation' => 'Hacked123',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('Password1!', $otherAdmin->fresh()->password));
    }

    public function test_admin_can_reset_staff_manager_password(): void
    {
        $admin = Admin::factory()->admin()->create();
        $staff = Admin::factory()->staffManager()->create(['password' => 'Password1!']);

        $this->withHeaders($this->authHeaders($admin))
            ->putJson('/api/admins/'.$staff->id, [
                'password' => 'ResetPass1',
                'password_confirmation' => 'ResetPass1',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('ResetPass1', $staff->fresh()->password));
    }

    public function test_staff_manager_cannot_update_company_settings(): void
    {
        CompanySetting::create([
            'name' => 'Noor Sign',
            'logo_path' => null,
            'vat_number' => '',
            'cr_number' => '',
            'email' => '',
            'website' => '',
            'phone' => '',
            'address' => '',
        ]);

        $staff = Admin::factory()->staffManager()->create();

        $this->withHeaders($this->authHeaders($staff))
            ->postJson('/api/settings/company', [
                'name' => 'Hacked Co',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_update_company_settings(): void
    {
        CompanySetting::create([
            'name' => 'Noor Sign',
            'logo_path' => null,
            'vat_number' => '',
            'cr_number' => '',
            'email' => '',
            'website' => '',
            'phone' => '',
            'address' => '',
        ]);

        $admin = Admin::factory()->admin()->create();

        $this->withHeaders($this->authHeaders($admin))
            ->postJson('/api/settings/company', [
                'name' => 'Noor Sign Riyadh',
                'building_no' => '7032',
                'street_name' => 'King Fahd Road',
                'district_name' => 'Al Olaya',
                'city' => 'Riyadh',
                'zip_code' => '12211',
            ])
            ->assertOk()
            ->assertJsonPath('settings.name', 'Noor Sign Riyadh')
            ->assertJsonPath('settings.building_no', '7032')
            ->assertJsonPath('settings.street_name', 'King Fahd Road')
            ->assertJsonPath('settings.district_name', 'Al Olaya')
            ->assertJsonPath('settings.city', 'Riyadh')
            ->assertJsonPath('settings.zip_code', '12211');
    }

    public function test_authenticated_roles_can_read_business_data(): void
    {
        CompanySetting::create([
            'name' => 'Noor Sign',
            'logo_path' => null,
            'vat_number' => '',
            'cr_number' => '',
            'email' => '',
            'website' => '',
            'phone' => '',
            'address' => '',
        ]);

        $staff = Admin::factory()->staffManager()->create();

        $this->withHeaders($this->authHeaders($staff))
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->withHeaders($this->authHeaders($staff))
            ->getJson('/api/settings/company')
            ->assertOk()
            ->assertJsonPath('settings.name', 'Noor Sign');
    }
}
