<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_cannot_access_user_management(): void
    {
        $this->get(route('admin.users'))->assertRedirect(route('login'));
        $this->get(route('admin.users.create'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get(route('admin.users'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.users.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.users.store'), [
                'name' => 'Hacker User',
                'email' => 'hacker@test.com',
                'password' => 'secret12345',
                'password_confirmation' => 'secret12345',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_view_users_list_and_filter(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Super Erwin']);
        $customer = User::factory()->create(['is_admin' => false, 'name' => 'Klien Hebat', 'email' => 'klien@hebat.com']);

        $response = $this->actingAs($admin)->get(lroute('admin.users', [], 'id'));
        $response->assertOk();
        $response->assertSee('Manajemen Pengguna &amp; Hak Akses', false);
        $response->assertSee('Super Erwin');
        $response->assertSee('Klien Hebat');

        // Test search
        $searchResponse = $this->actingAs($admin)->get(route('admin.users', ['search' => 'klien@hebat.com']));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Klien Hebat');

        // Test role filter
        $adminOnlyResponse = $this->actingAs($admin)->get(route('admin.users', ['role' => 'admin']));
        $adminOnlyResponse->assertOk();
        $adminOnlyResponse->assertSee('Super Erwin');
    }

    public function test_admin_can_create_new_user_and_assign_admin_role(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $payload = [
            'name' => 'Staff Support',
            'email' => 'staff@multibasa.id',
            'whatsapp' => '081299998888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_admin' => '1',
        ];

        $response = $this->actingAs($admin)->post(route('admin.users.store'), $payload);
        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'name' => 'Staff Support',
            'email' => 'staff@multibasa.id',
            'whatsapp' => '081299998888',
            'is_admin' => true,
        ]);

        $created = User::where('email', 'staff@multibasa.id')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $created->password));
    }

    public function test_admin_can_edit_user_and_optionally_reset_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $targetUser = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'namalama@test.com',
            'is_admin' => false,
            'password' => Hash::make('oldpassword123'),
        ]);

        // Can view edit page
        $editPage = $this->actingAs($admin)->get(route('admin.users.edit', $targetUser));
        $editPage->assertOk();
        $editPage->assertSee('Nama Lama');

        // Can update data with new password
        $response = $this->actingAs($admin)->post(route('admin.users.update', $targetUser), [
            'name' => 'Nama Baru',
            'email' => 'namabaru@test.com',
            'whatsapp' => '081122334455',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'is_admin' => '1',
        ]);

        $response->assertRedirect(route('admin.users.edit', $targetUser));
        $response->assertSessionHas('status');

        $targetUser->refresh();
        $this->assertSame('Nama Baru', $targetUser->name);
        $this->assertSame('namabaru@test.com', $targetUser->email);
        $this->assertSame('081122334455', $targetUser->whatsapp);
        $this->assertTrue($targetUser->is_admin);
        $this->assertTrue(Hash::check('newpassword123', $targetUser->password));
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('admin.users.update', $admin), [
            'name' => 'Super Admin Updated',
            'email' => $admin->email,
            'is_admin' => '0', // Attempt self-demotion
        ]);

        $response->assertRedirect(route('admin.users.edit', $admin));
        $admin->refresh();
        $this->assertTrue($admin->is_admin, 'Admin should not be able to revoke their own admin rights.');
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->delete(route('admin.users.delete', $admin));
        $response->assertSessionHasErrors(['user']);

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_user_with_active_licenses(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create(['is_admin' => false]);
        $plan = Plan::query()->firstOrFail();

        License::query()->create([
            'user_id' => $customer->id,
            'plan_id' => $plan->id,
            'license_key' => 'MLBS-TEST-AAAA-BBBB-CCCC',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 1,
            'expires_at' => now()->addYear(),
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.users.delete', $customer));
        $response->assertSessionHasErrors(['user']);

        $this->assertDatabaseHas('users', ['id' => $customer->id]);
    }

    public function test_admin_can_delete_user_without_active_licenses(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($admin)->delete(route('admin.users.delete', $customer));
        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }

    public function test_customer_can_update_their_own_profile_in_portal(): void
    {
        $customer = User::factory()->create([
            'name' => 'Client Original',
            'email' => 'client@store.com',
            'whatsapp' => null,
        ]);

        // Can access profile / security page
        $this->actingAs($customer)->get(lroute('portal.profile', [], 'id'))->assertOk()->assertSee('Editor Profil Pelanggan');

        // Can update profile
        $response = $this->actingAs($customer)->post(route('portal.profile.update'), [
            'name' => 'Client Updated',
            'email' => 'client.updated@store.com',
            'whatsapp' => '081234567890',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $customer->refresh();
        $this->assertSame('Client Updated', $customer->name);
        $this->assertSame('client.updated@store.com', $customer->email);
        $this->assertSame('081234567890', $customer->whatsapp);
    }

    public function test_customer_cannot_update_profile_with_duplicate_email(): void
    {
        $user1 = User::factory()->create(['email' => 'existing@store.com']);
        $user2 = User::factory()->create(['email' => 'user2@store.com']);

        $response = $this->actingAs($user2)->post(route('portal.profile.update'), [
            'name' => 'User 2',
            'email' => 'existing@store.com',
        ]);

        $response->assertSessionHasErrors(['email']);
        $user2->refresh();
        $this->assertSame('user2@store.com', $user2->email);
    }

    public function test_admin_can_manually_verify_user_email(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $unverifiedUser = User::factory()->create(['email_verified_at' => null]);

        $this->assertFalse($unverifiedUser->hasVerifiedEmail());

        $response = $this->actingAs($admin)->post(route('admin.users.verify', $unverifiedUser));
        $response->assertRedirect();
        $response->assertSessionHas('status');

        $unverifiedUser->refresh();
        $this->assertTrue($unverifiedUser->hasVerifiedEmail());
    }

    public function test_admin_can_trigger_resend_user_verification_email(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['is_admin' => true]);
        $unverifiedUser = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@gmail.com',
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.users.send-verification', $unverifiedUser));
        $response->assertRedirect();
        $response->assertSessionHas('status');

        Mail::assertSent(\App\Mail\VerifyEmailAddressMail::class, function ($mail) use ($unverifiedUser): bool {
            return $mail->hasTo($unverifiedUser->email)
                && $mail->recipientName === 'Budi Santoso';
        });
    }
}
