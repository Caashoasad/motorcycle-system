<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Continue with Google');
    }

    public function test_google_login_redirects_to_google(): void
    {
        Socialite::fake('google');

        $this->get(route('auth.google.redirect'))->assertRedirect();
    }

    public function test_google_login_creates_a_customer_with_a_verified_email(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-user-123',
            'name' => 'Amina Yusuf',
            'email' => 'AMINA@example.com',
            'verified_email' => true,
        ]));

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $user = User::where('email', 'amina@example.com')->firstOrFail();
        $this->assertSame('google-user-123', $user->google_id);
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertNull($user->phone);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_login_links_an_existing_account_by_verified_email(): void
    {
        $user = User::factory()->create(['email' => 'amina@example.com', 'google_id' => null]);
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-user-456',
            'email' => 'amina@example.com',
            'verified_email' => true,
        ]));

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertSame('google-user-456', $user->fresh()->google_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_login_rejects_an_unverified_email(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-user-789',
            'email' => 'unverified@example.com',
            'verified_email' => false,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_login_does_not_link_an_email_to_a_different_google_account(): void
    {
        User::factory()->create([
            'email' => 'already-linked@example.com',
            'google_id' => 'google-user-existing',
        ]);
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-user-other',
            'email' => 'already-linked@example.com',
            'verified_email' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'already-linked@example.com',
            'google_id' => 'google-user-existing',
        ]);
    }

    public function test_blocked_account_cannot_sign_in_with_google(): void
    {
        User::factory()->blocked()->create([
            'email' => 'blocked@example.com',
            'google_id' => 'google-user-blocked',
        ]);
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-user-blocked',
            'email' => 'blocked@example.com',
            'verified_email' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_user_can_login_with_phone_in_any_format(): void
    {
        $user = User::factory()->create(['phone' => '+252901234567']);

        $this->post('/login', ['login' => '+252 90 123-4567', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_email(): void
    {
        $user = User::factory()->create(['email' => 'amina@example.com']);

        $this->post('/login', ['login' => 'Amina@Example.com', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['login' => $user->phone, 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_blocked_user_cannot_login(): void
    {
        $user = User::factory()->blocked()->create();

        $this->post('/login', ['login' => $user->phone, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Your account is blocked. Please contact support.']);

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => $user->phone, 'password' => 'nope']);
        }

        $this->post('/login', ['login' => $user->phone, 'password' => 'password'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_each_role_is_sent_to_its_own_dashboard(): void
    {
        foreach (['admin', 'customer'] as $role) {
            $user = User::factory()->role(UserRole::from($role))->create();

            $this->actingAs($user)->get('/dashboard')->assertRedirect(route("{$role}.dashboard"));
            $this->actingAs($user)->get(route("{$role}.dashboard"))->assertOk();
        }
    }

    public function test_roles_cannot_open_other_roles_dashboards(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/driver/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/merchant/dashboard')->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_user_blocked_mid_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->update(['status' => 'blocked']);

        $this->get('/customer/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_login_and_logout_are_audited(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', ['login' => $admin->phone, 'password' => 'password']);
        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertSame(['auth.login', 'auth.logout'], AdminActivityLog::orderBy('id')->pluck('action')->all());
        $this->assertGuest();
    }

    public function test_customer_registers_with_email_only(): void
    {
        $this->post('/register', [
            'role' => 'customer',
            'full_name' => 'Amina Yusuf',
            'email' => 'Amina@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'amina@example.com')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertNull($user->phone);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->post('/login', ['login' => 'amina@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_requires_an_email_and_partners_need_a_phone(): void
    {
        $base = ['full_name' => 'X', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1'];

        $this->post('/register', $base + ['role' => 'customer'])->assertSessionHasErrors('email');
        $this->post('/register', $base + ['role' => 'driver', 'email' => 'd@example.com'])->assertSessionHasErrors('phone');

        User::factory()->create(['email' => 'taken@example.com']);
        $this->post('/register', $base + ['role' => 'customer', 'email' => 'taken@example.com'])->assertSessionHasErrors('email');
    }

    public function test_guest_ordering_goes_through_login_and_returns_to_ordering(): void
    {
        $this->get('/customer/services')->assertRedirect(route('login'));
        $this->get('/login')->assertSee('Sign in to place your order');

        $this->post('/register', [
            'role' => 'customer', 'full_name' => 'New Buyer', 'email' => 'buyer@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ])->assertRedirect('/customer/services');
    }

    public function test_driver_registration_creates_pending_profile(): void
    {
        $this->post('/register', [
            'role' => 'driver',
            'full_name' => 'Abdi Warsame',
            'phone' => '+252901111111',
            'email' => 'abdi@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'license_number' => 'pl-12345',
            'motorcycle_plate' => 'bs 4521',
            'motorcycle_model' => 'Bajaj Boxer',
            'district' => 'bandar_qaasim',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $profile = User::where('phone', '+252901111111')->firstOrFail()->driverProfile;
        $this->assertSame('PL-12345', $profile->license_number);
        $this->assertSame(ApprovalStatus::Pending, $profile->verification_status);

        $this->followingRedirects()->get('/dashboard')
            ->assertOk()
            ->assertSee('Verification pending')
            ->assertSee('pending admin verification'); // flash survived the role redirect
    }

    public function test_merchant_registration_creates_pending_business(): void
    {
        $this->post('/register', [
            'role' => 'merchant',
            'full_name' => 'Hodan Ali',
            'phone' => '+252902222222',
            'email' => 'hodan@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'shop_name' => 'Hodan Restaurant',
            'shop_type' => 'restaurant',
            'shop_address' => 'Laanta Hawada, Bosaso',
            'district' => 'baalade',
            'latitude' => '11.2842',
            'longitude' => '49.1816',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $shop = User::where('phone', '+252902222222')->firstOrFail()->merchant;
        $this->assertSame('Hodan Restaurant', $shop->shop_name);
        $this->assertSame(ApprovalStatus::Pending, $shop->status);
    }

    public function test_driver_registration_requires_licence_and_plate(): void
    {
        $this->post('/register', [
            'role' => 'driver',
            'full_name' => 'No Licence',
            'phone' => '+252903333333',
            'email' => 'nolicence@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => '1',
        ])->assertSessionHasErrors(['license_number', 'motorcycle_plate']);

        $this->assertDatabaseMissing('users', ['phone' => '+252903333333']);
    }

    public function test_nobody_can_self_register_as_admin(): void
    {
        $this->post('/register', [
            'role' => 'admin',
            'full_name' => 'Sneaky',
            'phone' => '+252904444444',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['phone' => '+252904444444']);
    }
}
